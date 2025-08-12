<?php

declare(strict_types=1);

require_once __DIR__."/../../src/time_tracking/helpers/HolidayCalculator.php";
require_once __DIR__."/../../src/time_tracking/enums/LeaveStatusEnum.php";
require_once __DIR__."/../../src/time_tracking/enums/LeaveReasonEnum.php";
require_once __DIR__."/../../src/time_tracking/dtos/TimeTrackingLeaveRequestDTO.php";

use koinon\time_tracking\dtos\TimeTrackingLeaveRequestDTO;
use koinon\time_tracking\helpers\HolidayCalculator;
use Phinx\Migration\AbstractMigration;

final class MigrateHolidayCalculationsForAllUsers extends AbstractMigration
{
    public function up()
    {
        // Get all unique usernames from time_tracking_contracts
        $uniqueUsernames = $this->fetchUniqueUsernames();

        $this->output->writeln("Found " . count($uniqueUsernames) . " unique usernames to process");

        $batchSize = 100; // Process in batches to avoid memory issues
        $totalUsers = count($uniqueUsernames);
        $processed = 0;
        $errors = 0;


        for ($i = 0; $i < $totalUsers; $i += $batchSize) {
            $batch = array_slice($uniqueUsernames, $i, $batchSize);

            foreach ($batch as $userRow) {
                $username = $userRow['username'];
                try {
                    $this->processUserHolidayCalculations($username);
                    $processed++;

                    if ($processed % 10 == 0) {
                        $this->output->writeln("Processed {$processed}/{$totalUsers} users");
                    }
                } catch (Exception $e) {
                    $errors++;
                    $this->output->writeln("Error processing user {$username}: " . $e->getMessage());

                    // Log to a table for later review
                    $this->logMigrationError($username, $e->getMessage());
                }
            }

            // Clear memory after each batch
            gc_collect_cycles();
        }

        $this->output->writeln("Migration completed. Processed: {$processed}, Errors: {$errors}");
    }

    public function down()
    {
        $this->output->writeln("Rolling back holiday calculations migration");
    }

    private function fetchUniqueUsernames()
    {
        $sql = "SELECT DISTINCT username as username FROM time_tracking_contracts WHERE username IS NOT NULL AND username != ''";
        return $this->fetchAll($sql);
    }

    private function processUserHolidayCalculations($username)
    {
        $contractQuery = $this->query("SELECT * FROM time_tracking_contracts WHERE username = :username AND active = 1", ['username' => $username]);
        $contracts = $contractQuery->fetchAll();

        if (empty($contracts)) {
            return;
        }

        $all_config = [];

        foreach ($contracts as $contract) {
            $configurations = $this->getContractConfigurations($contract['id']);

            if ($configurations) {
                foreach ($configurations as $config) {
                    $data = [
                        'start_date' => $config['start_date'],
                        'end_date' => $config['end_date'],
                        'working_days' => $config['working_days'],
                        'working_day_per_week' => $config['working_day_per_week']
                    ];
                    $all_config[] = $data;
                }
            }
        }

        if (!empty($all_config)) {
            $calculator = new HolidayCalculator();
            $segments = $calculator->calculateHolidaySegments($all_config);

            $this->processSegement($segments, $username);
        }
    }

    private function getContractConfigurations(int $contract_id)
    {
        $contractQuery = $this->query("SELECT * FROM time_tracking_contracts WHERE id = :id", ['id' => $contract_id]);
        $contract = $contractQuery->fetch();

        if (!is_array($contract) || empty($contract)) {
            return [];
        }

        $contractStart = new DateTime($contract['contract_start_date']);
        $contractEnd = new DateTime($contract['contract_end_date']);

        $scheduledEditsQuery = $this->query(
            "SELECT * FROM time_tracking_scheduled_edits WHERE contract_id = :contract_id AND applied = 1 ORDER BY effective_date",
            ['contract_id' => $contract_id]
        );
        $scheduledEdits = $scheduledEditsQuery->fetchAll();

        $configFields = [
            'working_day_per_week',
            'working_days',
            'working_hours',
            'working_on_weekend',
            'working_on_public_holidays',
            'working_at_night',
            'extra_hours_allowed',
        ];

        $results = [];

        $currentStart = clone $contractStart;

        foreach ($scheduledEdits as $edit) {
            if (!is_array($edit) || !isset($edit['effective_date'], $edit['fields_to_update'])) {
                continue;
            }

            $effectiveDate = new DateTime($edit['effective_date']);
            $effectiveDateMinusOne = clone $effectiveDate;
            $effectiveDateMinusOne->modify('-1 day');

            if ($currentStart <= $effectiveDateMinusOne) {
                $results[] = array_merge(
                    ['start_date' => $currentStart->format('Y-m-d'), 'end_date' => $effectiveDateMinusOne->format('Y-m-d')],
                    array_intersect_key($contract, array_flip($configFields))
                );
            }
            $editFields = json_decode((string) $edit['fields_to_update'], true);
            if (!is_array($editFields)) {
                $editFields = [];
            }
            $updated = array_merge($contract, $editFields);

            $currentStart = clone $effectiveDate;

            $nextEdit = next($scheduledEdits);
            $nextEffectiveDate = is_array($nextEdit) && isset($nextEdit['effective_date'])
                ? new DateTime($nextEdit['effective_date'])
                : clone $contractEnd;

            $segmentEnd = is_array($nextEdit)
                ? (clone $nextEffectiveDate)->modify('-1 day')
                : $contractEnd;

            $results[] = array_merge(
                ['start_date' => $currentStart->format('Y-m-d'), 'end_date' => $segmentEnd->format('Y-m-d')],
                array_intersect_key($updated, array_flip($configFields))
            );

            if (!is_array($nextEdit)) {
                break;
            }
            $currentStart = $segmentEnd->modify('+1 day');
        }

        if (empty($scheduledEdits)) {
            $results[] = array_merge(
                ['start_date' => $contractStart->format('Y-m-d'), 'end_date' => $contractEnd->format('Y-m-d')],
                array_intersect_key($contract, array_flip($configFields))
            );
        }

        return $results;
    }

    public function processSegement($segments, $username): void
    {
        $leave_requests = $this->query(
            "SELECT * FROM time_tracking_leave_requests WHERE username = :username AND active = 1 AND leave_status = :leave_status AND reason != :reason",
            ['username' => $username, 'leave_status' => 1, 'reason' => 0]
        );
        $leaveRequests = $leave_requests->fetchAll();

        $vacation_day_by_year = [];
        $used_days_by_year = [];

        if(is_array($leaveRequests) && !empty($leaveRequests)) {
            foreach ($leaveRequests as $leaveRequest) {
                $leaveRequestDTO = TimeTrackingLeaveRequestDTO::fromArray($leaveRequest);
                $leave_taken_days = (new HolidayCalculator())->calculateActualHolidays($segments, $leaveRequestDTO);
                $used_days_by_year[date("Y", strtotime($leaveRequest['leave_start_date']))] = isset($used_days_by_year[date("Y", strtotime($leaveRequest['leave_start_date']))]) ? ($used_days_by_year[date("Y", strtotime($leaveRequest['leave_start_date']))]+ $leave_taken_days) : $leave_taken_days;
            }
        }

        // Group segments by year
        $segmentsByYear = [];
        foreach ($segments as $segment) {
            $year = $segment['year'];
            if (!isset($segmentsByYear[$year])) {
                $segmentsByYear[$year] = [];
            }
            $segmentsByYear[$year][] = $segment;
        }

        // Display segments grouped by year
        foreach ($segmentsByYear as $year => $yearSegments) {

            foreach ($yearSegments as $index => $segment) {
                if (isset($segment['merged_working_days'])) {
                    $count = count($segment['merged_working_days']);
                } else {
                    $count = count($segment['working_days']);
                }
                $vacation_days = ($segment['total_days'] * 20 * $count)/(5 * $this->daysInYear((int)$segment['year']));
                $vacation_day_by_year[$segment['year']] = isset($vacation_day_by_year[$segment['year']]) ? ($vacation_day_by_year[$segment['year']]+ $vacation_days) : $vacation_days;
            }
        }

        foreach ($used_days_by_year as $year => $vacationDays) {
            $username = (string) $username;
            $year = (int) $year;
            $vacationDays = (float) $vacationDays;

            $this->execute("INSERT INTO time_tracking_contract_leave_balances (username, year, used_days) 
                VALUES ('{$username}', {$year}, {$vacationDays}) 
                ON DUPLICATE KEY UPDATE 
                used_days = VALUES(used_days), updated_at = NOW()");
        }

        foreach ($vacation_day_by_year as $year => $vacationDays) {
            $username = (string) $username;
            $year = (int) $year;
            $vacationDays = (float) $vacationDays;

            $this->execute("INSERT INTO time_tracking_contract_leave_balances (username, year, entitled_days) 
                VALUES ('{$username}', {$year}, {$vacationDays}) 
                ON DUPLICATE KEY UPDATE 
                entitled_days = VALUES(entitled_days), updated_at = NOW()");
        }
    }

    private function daysInYear(int $year): int
    {
        return (date('L', mktime(0, 0, 0, 1, 1, $year)) == 1) ? 366 : 365;
    }
}
