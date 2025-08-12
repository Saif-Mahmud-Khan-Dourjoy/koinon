<?php

namespace koinon\time_tracking\models;

use DateTime;
use Exception;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\dtos\TimeTrackingLogDTO;
use koinon\time_tracking\dtos\TimeTrackingWorkingHourDTO;
use koinon\time_tracking\helpers\HolidayCalculator;
use mysqli_ext;
use mysqli_result;

class TimeTrackingContractModel
{
    public function __construct(protected mysqli_ext $db)
    {
    }

    /**
     * Checks if the given username belongs to a current student assistant.
     *
     * @param string $username The TUMOnline ID of the user to check.
     * @return bool True if the user is a current student assistant, false otherwise.
     */
    public function isActiveContract(string $username): bool
    {
        $result = $this->db->execute_query(
            "SELECT id FROM time_tracking_contracts WHERE username = ? AND active = 1",
            [$username]
        );

        if ($result instanceof mysqli_result) {
            return $result->num_rows > 0;
        }

        return false;
    }

    /**
     * Retrieves the name of a contract person by their ID.
     *
     * @param int $id The ID of the contract to retrieve.
     * @return string|null The name of the contract person (firstname_lastname), or null if not found or error.
     */
    public function getFullNameByContractId(int $id): ?string
    {
        $query_result = $this->db->execute_query("SELECT firstname, lastname FROM time_tracking_contracts WHERE id = ?", [$id]);
        if (!($query_result instanceof mysqli_result)) {
            return null;
        }
        /** @var array{firstname: string, lastname: string}|null $result_row */
        $result_row = $query_result->fetch_assoc();
        if ($result_row === null) {
            return null;
        }
        return $result_row['firstname'] . '_' . $result_row['lastname'];
    }

    /**
     * Retrieves the current contract details for a given contract id.
     *
     * @return list<TimeTrackingContractDTO>
     */
    public function getAllCurrentContracts(string $username): array
    {
        $result = $this->db->execute_query(
            "SELECT * FROM time_tracking_contracts WHERE username = ? AND contract_end_date >= CURDATE() AND contract_start_date <= CURDATE() AND active = 1",
            [$username]
        );
        if (!($result instanceof mysqli_result)) {
            return [];
        }

        $contractsData = $result->fetch_all(MYSQLI_ASSOC);
        // Map the raw array data to a list of DTOs
        return array_map([TimeTrackingContractDTO::class, 'fromArray'], $contractsData);
    }

    /**
     * Retrieves contract data for a given username based on view type.
     *
     * @return list<TimeTrackingContractDTO> A list of contract data objects.
     */
    public function getContracts(int $view = 2, ?string $username = null): array
    {
        // ... query logic is the same ...
        if ($view == 2) {
            $query = "SELECT * FROM time_tracking_contracts WHERE active = 1 AND contract_end_date >= CURDATE() AND username = ? ORDER BY contract_start_date";
        } else {
            $query = "SELECT * FROM time_tracking_contracts WHERE active = 1 AND contract_end_date < CURDATE() AND username = ? ORDER BY contract_end_date";
        }

        $result = $this->db->execute_query($query, [$username]);
        if (!($result instanceof mysqli_result)) {
            return [];
        }

        $data = $result->fetch_all(MYSQLI_ASSOC);
        return array_map([TimeTrackingContractDTO::class, 'fromArray'], $data);
    }

    /**
     * Retrieves all contract details for a given ID (contract ID).
     *
     * @return TimeTrackingContractDTO|null The contract details object, or null if not found.
     * @throws Exception
     */
    public function getTimeTrackingContractDetails(int $id): ?TimeTrackingContractDTO
    {
        $result = $this->db->execute_query("SELECT * FROM time_tracking_contracts WHERE id = ?", [$id]);
        if (!($result instanceof mysqli_result)) {
            return null;
        }
        $details = $result->fetch_assoc();

        return $details ? TimeTrackingContractDTO::fromArray($details) : null;
    }

    /**
     * Retrieves scheduled edits for a specific contract.
     *
     * @param int $contract_id The ID of the contract to retrieve scheduled edits for.
     * @return array<int, array<string, mixed>>|null A list of scheduled edits, or null if none found or on error.
     */
    public function getScheduleEdit(int $contract_id): ?array
    {
        $result = $this->db->execute_query("
                SELECT * FROM time_tracking_scheduled_edits 
                WHERE contract_id = ? 
                ORDER BY effective_date
            ", [$contract_id]);

        if (!($result instanceof mysqli_result)) {
            return null;
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Retrieves logs for a specific contract.
     *
     * @return list<TimeTrackingLogDTO> A list of log entry objects.
     */
    public function getContractLogs(int $id): array
    {
        $result = $this->db->execute_query("SELECT * FROM time_tracking_logs WHERE contract_id = ?", [$id]);
        if (!($result instanceof mysqli_result)) {
            return [];
        }
        $logsData = $result->fetch_all(MYSQLI_ASSOC);
        return array_map([TimeTrackingLogDTO::class, 'fromArray'], $logsData);
    }

    /**
     * Retrieves working hours for a contract within a date range.
     *
     * @return list<TimeTrackingWorkingHourDTO> A list of working hour objects.
     */
    public function getContractWorkingHours(int $contract_id, string $username, string $startDate, string $endDate): array
    {
        $result = $this->db->execute_query("
            SELECT *
            FROM time_tracking_working_hours
            WHERE username = ? AND contract_id = ?
            AND date BETWEEN ? AND ?
        ", [$username, $contract_id, $startDate, $endDate]);

        if (!($result instanceof mysqli_result)) {
            return [];
        }
        $hoursData = $result->fetch_all(MYSQLI_ASSOC);
        return array_map([TimeTrackingWorkingHourDTO::class, 'fromArray'], $hoursData);
    }

    /**
     * Retrieves a filtered list of contracts.
     *
     * @param array{contract_start_date?: string, contract_end_date?: string, username?: string|int|null} $filterParams
     * @return list<TimeTrackingContractDTO>
     */
    public function getContractsList(array $filterParams = []): array
    {
        global $userrights, $user_type, $userdata;

        $chair = $userdata['org'] ?? 0;
        if (!is_int($chair)) {
            $chair = 0;
        }

        $query = "SELECT * FROM time_tracking_contracts WHERE active = 1"; // Explicit active status
        /** @var list<mixed> $params */
        $params = [];

        $currentUserType = $user_type ?? null;
        $currentUserId = $userdata['id'] ?? null;

        if (in_array(20, $userrights, true)) {
            if ($currentUserType === 2) { // Strict comparison for type safety
                $query .= " AND chair = ?";
                $params[] = $chair;
            } elseif (is_int($currentUserType) && $currentUserType < 2) {
                // Intentionally return no results for this condition
                $query .= " AND 1 = 0";
            }
        } elseif (isUserSupervisor()) {
            if ($currentUserId !== null) {
                $query .= " AND (responsible_person_user_id = ? OR responsible_person_user_id_2 = ?)";
                $params[] = $currentUserId;
                $params[] = $currentUserId;
            } else {
                // Supervisor role but no ID available - effectively return no results.
                $query .= " AND 1 = 0";
            }
        }

        if (!empty($filterParams['contract_start_date']) && !empty($filterParams['contract_end_date'])) {
            // check for any overlap
            $query .= " AND contract_start_date <= ? AND contract_end_date >= ?";
            $params[] = $filterParams['contract_end_date'];
            $params[] = $filterParams['contract_start_date'];
        } elseif (!empty($filterParams['contract_start_date'])) {
            // include contracts that end after this date
            $query .= " AND contract_end_date >= ?";
            $params[] = $filterParams['contract_start_date'];
        } elseif (!empty($filterParams['contract_end_date'])) {
            // include contracts that start before this date
            $query .= " AND contract_start_date <= ?";
            $params[] = $filterParams['contract_end_date'];
        }

        $filtered_contract_username = $filterParams['username'] ?? null;
        if ($filtered_contract_username !== null && $filtered_contract_username !== 0 && $filtered_contract_username !== '' && $filtered_contract_username !== '0') {
            $query .= " AND username = ?";
            $params[] = $filtered_contract_username;
        }

        $final_result = $this->db->execute_query($query, $params);
        if (!($final_result instanceof mysqli_result)) {
            return [];
        }

        $filteredData = $final_result->fetch_all(MYSQLI_ASSOC);
        return array_map([TimeTrackingContractDTO::class, 'fromArray'], $filteredData);
    }

    /**
     * Retrieves a list of students for dropdown selection.
     * This method returns a map of [username => "firstname lastname"] with an additional entry for "All Students".
     *
     * @return array<string|int, string> A map of student usernames to their full names, plus an entry for all students.
     */
    public function getStudentListForDropdown(): array
    {
        global $userrights, $user_type, $userdata;

        /** @var array<int|string, string> $student_list */
        $student_list = [];

        $allStudentsLabel = vars('all_students');
        $student_list[0] = $allStudentsLabel;

        $chair = $userdata['org'] ?? 0;
        if (!is_int($chair)) {
            $chair = 0;
        }

        $query = "SELECT * FROM time_tracking_contracts WHERE active = 1";
        /** @var list<mixed> $params */
        $params = [];

        $currentUserType = $user_type ?? null;
        $currentUserId = $userdata['id'] ?? null;

        if (in_array(20, $userrights, true)) {
            if ($currentUserType === 2) {
                $query .= " AND chair = ?";
                $params[] = $chair;
            } elseif (is_int($currentUserType) && $currentUserType < 2) {
                // Intentionally return no results for this condition
                $query .= " AND 1 = 0";
            }
        } elseif (isUserSupervisor()) {
            if ($currentUserId !== null) {
                $query .= " AND responsible_person_user_id = ? OR responsible_person_user_id_2 = ?";
                $params[] = $currentUserId;
                $params[] = $currentUserId;
            } else {
                // Supervisor role but no ID available - effectively return no results.
                $query .= " AND 1 = 0";
            }
        }

        $students_result = $this->db->execute_query($query, $params);
        if ($students_result instanceof mysqli_result) {
            while ($row = $students_result->fetch_assoc()) {
                // Ensure keys exist and are strings before concatenation
                if (isset($row['username'], $row['firstname'], $row['lastname']) &&
                    is_string($row['username']) && is_string($row['firstname']) && is_string($row['lastname'])) {
                    $student_list[$row['username']] = $row['firstname'] . " " . $row['lastname'];
                }
            }
        }
        return $student_list;
    }

    /**
     * Executes a raw query string. This method bypasses prepared statements and parameter binding.
     * WARNING: Use with extreme caution. Highly vulnerable to SQL injection if $query incorporates any user-supplied data.
     * Prefer `execute_query()` with parameters for any data-related queries.
     *
     * @param string $query The SQL query to execute.
     * @return bool|mysqli_result The result from `mysqli_ext->query()` (typically `mysqli_result` for SELECT, `bool` for DML, or `false` on error if not configured to throw exceptions).
     */
    public function query(string $query): bool|mysqli_result
    {
        return $this->db->query($query);
    }

    /**
     * Executes a prepared query with given parameters.
     * This is a wrapper for the injected db object's execute_query method.
     *
     * @param string $query The SQL query with '?' placeholders.
     * @param list<mixed> $params A list of parameters to bind to the query placeholders. Defaults to an empty list.
     *                            The types of elements in $params should correspond to what the database expects for the placeholders.
     * @return bool|mysqli_result The result from `mysqli_ext->execute_query()` (typically `mysqli_result` for SELECT, `true` for successful DML, `false` on error, or throws if configured).
     */
    public function execute_query(string $query, array $params = []): bool|mysqli_result
    {
        return $this->db->execute_query($query, $params);
    }

    /**
     * Deactivates a contract by its ID by setting the 'active' flag to 0.
     *
     * @param int $id The ID of the contract record in the 'time_tracking_contracts' table to deactivate.
     * @return bool True if the update was successful (e.g., query executed and at least one row affected, or simply executed if that's the success criterion),
     *              false otherwise (e.g., query failed). Behavior depends on how `mysqli_ext->execute_query` signals success for DML.
     */
    public function deactivateContract(int $id): bool
    {
        $result = $this->db->execute_query("UPDATE time_tracking_contracts SET active = 0 WHERE id = ?", [$id]);
        return $result === true;
    }

    /**
     * @param array<string, mixed> $contract_data
     * @throws Exception
     */
    private function calculateLeaveEntitlement(array &$contract_data): void
    {
        global $request;
        $configurations = getContractConfigurations($request['get']['edit']);
        $totalLeaveHours = 0;
        $counter = count($configurations);

        for ($i = 0; $i < $counter; $i++) {
            $start = new DateTime($configurations[$i]['start_date']);
            $end = new DateTime($configurations[$i]['end_date']);
            $months = calculateFullMonths($start->format('Y-m-d'), $end->format('Y-m-d'));

            $workingHours = $configurations[$i]['working_hours'];
            $annualLeaveHours = (20 * $workingHours) / 5; // 20 days per year
            $entitlement = ($months / 12) * $annualLeaveHours;

            $totalLeaveHours += $entitlement;
        }

        $contract_data['leave_entitlement_hours'] = (float)number_format((float)$totalLeaveHours, 2, '.', '');
    }

    /**
     * Handle Contract record creation or update
     *
     * @param array<string, mixed>|null $contract_old_data
     * @param array<string, mixed> $changes
     * @throws Exception
     */
    public function handleContract(int $view, ?array $contract_old_data = null, bool $is_edit = false, array $changes = []): void
    {
        global $userdata, $url_lang, $file_url, $request;
        $supervisor_id = validate_ldap_user($request['post']['supervisor']);
        $second_supervisor_id = 0;
        if (isset($request['post']['supervisor_2']) && $request['post']['supervisor_2'] != '' && $request['post']['supervisor_2'] != 0) {
            $second_supervisor_id = validate_ldap_user($request['post']['supervisor_2']);
        }

        $start_date = safe_format_date($request['db']['start_contract']);
        $end_date = safe_format_date($request['db']['end_contract']);

        if (!$start_date || !$end_date) {
            throw new Exception("invalid contract dates");
        }

        // Calculate contract length in months
        $contract_length_in_months = calculateFullMonths(
            $start_date,
            $end_date
        );

        // Fixed values for leave calculations
        $annual_leave_days = 20; // 20 days of annual leave entitlement
        $working_hours_per_week = $request['db']['working_hours']; // From user input

        // Calculate leave entitlement in hours per year
        $annual_leave_hours = ($annual_leave_days * $working_hours_per_week) / 5;

        // Pro-rate leave entitlement based on contract length
        $leave_entitlement_hours = ($contract_length_in_months / 12) * $annual_leave_hours;

        // Construct new data
        $contract_data = [
            'username' => $request['db']['lrz'],
            'firstname' => $request['post']['firstname'],
            'lastname' => $request['post']['lastname'],
            'email' => $request['post']['email'],
            'contract_start_date' => safe_format_date($request['post']['start_contract']),
            'contract_end_date' => safe_format_date($request['post']['end_contract']),
            'working_day_per_week' => $request['post']['working_day_per_week'],
            'eu_project' => (bool)$request['post']['eu_project'],
            'working_on_weekend' => (bool)$request['post']['working_on_weekend'],
            'working_on_public_holidays' => (bool)$request['post']['working_on_public_holidays'],
            'working_at_night' => (bool)$request['post']['working_at_night'],
            'extra_hours_allowed' => (bool)$request['post']['extra_hours_allowed'],
            'chair' => $request['post']['chair'],
            'associated_project' => $request['post']['associated_project'],
            'state' => $request['post']['state'],
            'working_days' => implode(',', $request['post']['working_days']),
            'working_hours' => $request['post']['working_hours'],
            'flexible_edit_period_days' => $request['post']['flexible_edit_period_days'],
            'responsible_person_user_id' => $supervisor_id,
            'responsible_person_user_id_2' => $second_supervisor_id,
            'leave_entitlement_hours' => (float)number_format((float)$leave_entitlement_hours, 2, '.', '')
        ];

        // Determine if this is an update (edit)
        if ($is_edit && $contract_old_data) {

            // Always ensure contract_start_date has a full snapshot of old data
            $contractStartDate = safe_format_date($request['db']['start_contract']);
            $existingScheduledChange = $this->db->execute_query("
                SELECT * FROM time_tracking_scheduled_edits 
                WHERE contract_id = ? 
                AND effective_date = ?
            ", [$request['get']['edit'],$contractStartDate]);

            if ($changes !== []) {
                // Prepare and normalize effective date
                $effectiveDate = safe_format_date($request['db']['effective_date']);

                $initialData = $contract_old_data;
                unset($initialData['created_at'], $initialData['updated_at'], $initialData['id'], $initialData['active'], $initialData['leave_taken_hours'], $initialData['carryover_hours'], $initialData['leave_expiry_date']);
                if (($existingScheduledChange instanceof mysqli_result) && $existingScheduledChange->num_rows == 0) {

                    // Insert full old data snapshot at contract start date
                    $this->db->execute_query("
                    INSERT INTO time_tracking_scheduled_edits (contract_id, applied, fields_to_update, effective_date)
                    VALUES (?, 1, ?, ?)
                ", [$request['get']['edit'],json_encode($initialData),$contractStartDate]);
                }

                // Delete any future conflicting scheduled changes
                $this->db->execute_query("
                DELETE FROM time_tracking_scheduled_edits 
                WHERE contract_id = ? 
                AND effective_date >= ?
            ", [$request['get']['edit'],$effectiveDate]);

                // Determine whether to apply immediately
                $applied = ($effectiveDate == date('Y-m-d')) ? 1 : 0;

                // Determine what to insert: full data or just changes
                $dataToInsert = ($effectiveDate == $contractStartDate) ? $contract_data : $changes;

                // Insert new scheduled change
                $this->db->execute_query("
                INSERT INTO time_tracking_scheduled_edits (contract_id, applied, fields_to_update, effective_date)
                VALUES (?, ?, ?, ?)
            ", [$request['get']['edit'],$applied,json_encode($dataToInsert),$effectiveDate]);

                if ($applied === 0) {
                    // If not applied immediately, update the $contract_data for previewing/staging
                    foreach (array_keys($changes) as $field) {
                        $contract_data[$field] = $contract_old_data[$field];
                    }
                } else {
                    // If applied immediately, update the $contract_data for immediate application
                    // update contract start and end date to effectively calculate leave entitlement
                    $this->db->execute_query("
                        UPDATE time_tracking_contracts 
                        SET contract_start_date = ?, 
                            contract_end_date = ?
                        WHERE id = ?", [safe_format_date($request['db']['start_contract']),safe_format_date($request['db']['end_contract']),$request['db']['edit']]);
                    $this->calculateLeaveEntitlement($contract_data);
                }
            }

            $existingScheduledChange = $this->db->execute_query("
                SELECT * FROM time_tracking_scheduled_edits 
                WHERE contract_id = ? 
                AND effective_date = ?
            ", [$request['get']['edit'],$contractStartDate]);

            // Get old data snapshot
            $OldDataSnapshot = $this->db->execute_query("
                SELECT id FROM time_tracking_scheduled_edits 
                WHERE contract_id = ? 
                AND effective_date = ?
            ", [$request['get']['edit'],safe_format_date($contract_old_data['contract_start_date'])]);


            if ((($existingScheduledChange instanceof mysqli_result) && $existingScheduledChange->num_rows == 0) && $OldDataSnapshot->num_rows == 0) {
                // Insert full old data snapshot at contract start date
                $this->db->execute_query("
                    INSERT INTO time_tracking_scheduled_edits (contract_id, applied, fields_to_update, effective_date)
                    VALUES (?, 1, ?, ?)
                ", [$request['get']['edit'],json_encode($contract_data),$contractStartDate]);
            } else {
                // Update with full old data snapshot in case it was partial
                $this->db->execute_query("
                    UPDATE time_tracking_scheduled_edits
                    SET effective_date = ?
                    WHERE contract_id = ?
                 AND id = ?
                ", [$contractStartDate,$request['get']['edit'],$OldDataSnapshot->fetch_assoc()['id']]);

                // update contract start and end date to effectively calculate leave entitlement
                $this->db->execute_query("
                        UPDATE time_tracking_contracts 
                        SET contract_start_date = ?, 
                            contract_end_date = ?
                        WHERE id = ?", [safe_format_date($request['db']['start_contract']),safe_format_date($request['db']['end_contract']),$request['db']['edit']]);

                $this->calculateLeaveEntitlement($contract_data);
            }

            // Compare old data with new data to detect changes
            unset($contract_old_data['created_at'], $contract_old_data['updated_at'], $contract_old_data['id'], $contract_old_data['active'], $contract_old_data['leave_taken_hours'], $contract_old_data['carryover_hours'], $contract_old_data['leave_expiry_date']);

            if (array_diff_assoc($contract_old_data, $contract_data) === []) {
                $_SESSION['success'] = vars('no_changes');
                redirect($url_lang . $file_url . $view);
            } else {
                $changes = [];

                // Log changes for audit
                foreach ($contract_old_data as $key => $oldValue) {
                    if (isset($contract_data[$key]) && $contract_data[$key] != $oldValue) {
                        $changes[$key] = [
                            'from' => $oldValue,
                            'to' => $contract_data[$key]
                        ];
                    }
                }

                $logData = [
                    'contract_id' => $request['get']['edit'],
                    'edited_by' => $userdata['id'],
                    'edited_on' => date('Y-m-d H:i:s'),
                    'changes' => $changes
                ];

                $logQuery = "INSERT INTO time_tracking_logs 
                                SET contract_id = ?, edited_by = ?, edited_on = ?, changes = ?";
                $logResult = $this->db->execute_query($logQuery, [$logData['contract_id'],$logData['edited_by'],$logData['edited_on'],json_encode($logData['changes'])]);

                if (!$logResult) {
                    $_SESSION['error'] = vars('database_error');
                    redirect($url_lang . $file_url);
                }
            }

            $setParts = [];
            $params = [];
            foreach ($contract_data as $column => $value) {
                $setParts[] = "$column = ?";
                $params[] = $value;
            }

            $updateQuery = "UPDATE time_tracking_contracts 
                            SET " . implode(', ', $setParts) . " 
                            WHERE id = ?";
            $result = $this->db->execute_query($updateQuery, array_merge($params, [$request['get']['edit']]));

            $this->calculateAndUpsertEntitledLeaveBalance($request['db']['lrz']);

            if ($result) {
                $_SESSION['success'] = vars('contract_updated');
                redirect($url_lang . $file_url . $view);
            } else {
                $_SESSION['error'] = vars('database_error');
                redirect($url_lang . $file_url);
            }

        } else {
            $this->handleContractCreation($view, $contract_data);
        }
    }

    /**
     * Handles the creation of a new contract.
     *
     * @param int $view The view type (e.g., current or past contracts).
     * @param array<string, mixed> $data The data for the new contract.
     * @throws Exception
     */
    private function handleContractCreation(int $view, array $data): void
    {
        global $url_lang, $file_url, $request;
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        $query = "INSERT INTO time_tracking_contracts (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $params = array_values($data);

        $result = $this->db->execute_query($query, $params);

        $this->calculateAndUpsertEntitledLeaveBalance($request['db']['lrz']);

        if (!$result) {
            $_SESSION['error'] = vars('database_error');
            redirect($url_lang . $file_url);
        }

        $_SESSION['success'] = vars('contract_added');
        redirect($url_lang . $file_url . $view);
    }

    /**
     * Copy working hours from the previous week to the current week.
     * @throws Exception
     */
    public function copyPreviousWeek(): void
    {
        global $request;
        $date = $request['post']['date'];
        $monday = (new DateTime($date))->modify('this week monday')->format('Y-m-d');
        $sunday = (new DateTime($date))->modify('this week sunday')->format('Y-m-d');

        $previousWeekMonday = (new DateTime($date))->modify('previous week monday')->format('Y-m-d');
        $previousWeekSunday = (new DateTime($date))->modify('previous week sunday')->format('Y-m-d');
        $contract_id = $_SESSION['contract_id'];
        $contract_username = getTimeTrackingContractUsername();

        // Check if the working hours for the previous week are in the future
        // Fetch working hours for the previous week
        $workingHoursForPreviousWeek = $this->getContractWorkingHours($contract_id, $contract_username, $previousWeekMonday, $previousWeekSunday);

        $tomorrow = (new DateTime(date('Y-m-d')))->modify('+1 day')->format('Y-m-d');

        $updatedWorkingHours = array_map(function (TimeTrackingWorkingHourDTO $workingHour): array {
            $workingHourData['date'] = (new DateTime($workingHour->date))->modify('+7 days')->format('Y-m-d');
            $workingHourData['working_hour'] = $workingHour->workingHour;
            return $workingHourData;
        }, $workingHoursForPreviousWeek);


        $workingHoursForThisWeek = array_filter($updatedWorkingHours, fn ($workingHour): bool => $workingHour['date'] < $tomorrow);

        // delete working hours for this week
        $delete_query = "DELETE FROM time_tracking_working_hours
                            WHERE username = ? AND contract_id = ?
                            AND date BETWEEN ? AND ?
                        ";
        $delete = $this->db->execute_query($delete_query, [$contract_username,$_SESSION['contract_id'],$monday, $sunday]);
        if (!$delete) {
            $_SESSION['error']	= vars('database_error');
        }

        if (!empty($workingHoursForThisWeek)) {
            $placeholders = [];
            $params = [];

            foreach ($workingHoursForThisWeek as $workingHour) {
                $placeholders[] = "(?, ?, ?, ?)";
                $params[] = $_SESSION['contract_id'];
                $params[] = $contract_username;
                $params[] = $workingHour['date'];
                $params[] = $workingHour['working_hour'];
            }

            $query = "INSERT INTO time_tracking_working_hours (contract_id, username, date, working_hour) VALUES "
                . implode(", ", $placeholders);

            $result = $this->db->execute_query($query, $params);

            if ($result) {
                $_SESSION['success'] = vars('working_hour_copy_success');
            }
        }
        redirect(generateHistoryPageUrlWithWeekViewAndDate(date : $date));
    }

    public function addWorkingHour(): void
    {
        global $url_lang, $file_url, $request;
        $start = $request['post']['start_beginn'];
        $end = $request['post']['end'];
        $start_break = $request['post']['start_break'];
        $end_break = $request['post']['end_break'];


        // Process form submission if no errors
        $contract_username = getTimeTrackingContractUsername();
        if (!$contract_username) {
            $_SESSION['error'] = vars('user_not_found');
            unset($request['post']['presence']);
            redirect($url_lang . $file_url);
        }

        // Format working and break hours
        $working_hours = "$start-$end";
        $break_hours = (validateTime($start_break) && validateTime($end_break)) ? "$start_break-$end_break" : null;
        $new_working_hours = "$working_hours,$break_hours,";
        $date = isset($request['post']['date']) ? safe_format_date($request['post']['date']) : date('Y-m-d');

        // Check for existing entry in the database
        $query = "SELECT * 
                            FROM time_tracking_working_hours 
                            WHERE username = ? 
                              AND contract_id = ? 
                              AND date = ?";
        $result = $this->db->execute_query($query, [$contract_username,$_SESSION['contract_id'],$date]);

        if ($result->num_rows > 0) {
            // Update working hours
            $existing_data = $result->fetch_assoc();
            $existing_working_hours = $existing_data['working_hour'];

            $updated_working_hours = $existing_working_hours . $new_working_hours;
            $update_query = "UPDATE time_tracking_working_hours 
                                        SET working_hour = ? 
                                        WHERE username = ? 
                                          AND contract_id = ? 
                                          AND date = ?";
            if ($this->db->execute_query($update_query, [$updated_working_hours,$contract_username,$_SESSION['contract_id'],$date])) {
                $_SESSION['success'] = vars('working_success');
            } else {
                $_SESSION['error'] = vars('database_error');
            }
        } else {
            // Insert working hours
            $insert_query = "INSERT INTO time_tracking_working_hours 
                                        (contract_id, username, date, working_hour) 
                                        VALUES (?, ?, ?, ?)";
            if ($this->db->execute_query($insert_query, [$_SESSION['contract_id'],$contract_username,$date,$new_working_hours])) {
                $_SESSION['success'] = vars('working_success');
            } else {
                $_SESSION['error'] = vars('database_error');
            }
        }

        redirect($url_lang . $file_url);
    }

    /**
     * @throws Exception
     */
    public function deleteWorkingHours(string $contract_username): mysqli_result|bool
    {
        global $request;
        $tmp = $request['get']['index'];
        $dateTime = new DateTime($request['get']['date']); // Your DateTime object

        $date = $dateTime->format('Y-m-d');
        $result = $this->getWorkingHours($contract_username, $_SESSION['contract_id'], $date);
        $existing_data = [];
        if ($result instanceof mysqli_result && $result->num_rows > 0) {
            while ($working_hour_row = $result->fetch_assoc()) {
                $existing_data[] = $working_hour_row;
            }
        }
        $tmpDate = $date;
        $time = parseTimingString($existing_data[0]['working_hour']);
        if (array_key_exists($tmp, $time)) {
            unset($time[$tmp]); // Remove the value at the specified index
        }
        $new_time_ranges_full = extractTimeRanges($time, true);
        $working = implode('', $new_time_ranges_full);
        if ($working !== '' && $working !== '0') {
            return $this->updateWorkingHours($contract_username, $_SESSION['contract_id'], $tmpDate, $working);
        } else {
            $update_query = "DELETE FROM time_tracking_working_hours
                                WHERE username = ? AND contract_id = ?
                                AND date = ?";
            return $this->db->execute_query($update_query, [$contract_username, $_SESSION['contract_id'], $tmpDate]);
        }
    }

    public function getWorkingHours(string $contract_username, int $contract_id, string $currentDate): mysqli_result|bool
    {
        $query = "SELECT * FROM time_tracking_working_hours 
                        WHERE username = ? 
                        AND contract_id = ? 
                        AND date = ?";
        return $this->db->execute_query($query, [$contract_username, $contract_id, $currentDate]);
    }

    public function updateWorkingHours(string $contract_username, int $contract_id, string $currentDate, string $working_hours): bool
    {
        $query = "UPDATE time_tracking_working_hours 
                        SET working_hour = ? 
                        WHERE username = ? 
                        AND contract_id = ? 
                        AND date = ?";
        return $this->db->execute_query($query, [$working_hours, $contract_username, $contract_id, $currentDate]);
    }

    public function getTimeTrackingData(int $view, bool $filter = false): mysqli_result
    {
        global $userdata, $userrights, $request;
        $params = [];
        if ($view == 2) {
            $contract_query = "SELECT * FROM time_tracking_contracts
                            WHERE active and contract_end_date >= CURDATE()";
        } else {
            $contract_query = "SELECT * FROM time_tracking_contracts
                            WHERE active and contract_end_date < CURDATE()";
        }

        $chair = $userdata['org'] ?? 0;
        if ($userdata['user_type'] == 2 && in_array(20, $userrights)) {
            // if normal chair then he can see the details of his chair's contract only
            $contract_query .= " and chair = ?";
            $params[] = $chair;
        }

        if (!$filter) {
            return $this->db->execute_query($contract_query, $params);
        }

        if (isset($request['sess']['view_student']) && $request['sess']['view_student'] != 0) {
            $contract_query .= " AND username = ?";
            $params[] = $request['sess']['view_student'];
        }

        if (isset($request['sess']['view_supervisor']) && $request['sess']['view_supervisor'] != 0) {
            $contract_query .= " AND (responsible_person_user_id = ? OR responsible_person_user_id_2 = ?)";
            $params[] = $request['sess']['view_supervisor'];
            $params[] = $request['sess']['view_supervisor'];
        }

        return $this->db->execute_query($contract_query, $params);
    }

    /**
     * @param int $month
     * @param int $year
     *
     * @return list<array{
     *     username: string,
     *     firstname: string,
     *     lastname: string,
     *     date: string,
     *     working_hour: string,
     *     associated_project: string
     * }>|array{}
     */
    public function getWorkingHoursByMonthAndYear(int $month, int $year): array
    {
        $sql = "
        SELECT 
            c.username,
            c.firstname,
            c.lastname,
            c.chair,
            wh.date,
            wh.working_hour,
            c.associated_project
        FROM time_tracking_working_hours wh
        JOIN time_tracking_contracts c ON wh.contract_id = c.id
        WHERE MONTH(wh.date) = ? AND YEAR(wh.date) = ?
    ";

        $result = $this->db->execute_query($sql, [$month, $year]);

        if ($result instanceof mysqli_result) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }

        return [];
    }

    private function calculateAndUpsertEntitledLeaveBalance(string $username): void
    {
        $get_contracts = $this->db->execute_query("select id from time_tracking_contracts where username = ? AND active = 1", [$username])->fetch_all(MYSQLI_ASSOC);

        $all_config = [];
        foreach ($get_contracts as $contract) {
            $configurations = getContractConfigurations($contract['id']);
            if ($configurations) {
                foreach ($configurations as $config) {
                    $data['start_date'] = $config['start_date'];
                    $data['end_date'] = $config['end_date'];
                    $data['working_days'] = $config['working_days'];
                    $data['working_day_per_week'] = $config['working_day_per_week'];
                    $all_config[] = $data;
                }
            }
        }
        $calculator = new HolidayCalculator();
        $segments = $calculator->calculateHolidaySegments($all_config);

        $calculator->processSegement($segments);
    }

    public function getContractbalances(int $contract_id): array
    {
        $result = $this->db->execute_query(
            "SELECT * 
             FROM time_tracking_contract_leave_balances 
             WHERE username IN (
                 SELECT username 
                 FROM time_tracking_contracts 
                 WHERE id = ? AND active = 1
             )",
            [$contract_id]
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
