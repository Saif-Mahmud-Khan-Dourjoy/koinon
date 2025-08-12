<?php

namespace koinon\time_tracking\models;

use DateInterval;
use DatePeriod;
use DateTime;
use Exception;
use mysqli_result;
use LogicException;

/**
 *
 * @phpstan-type CalendarViewData array{
 *   dates: string[],
 *   start: string,
 *   end: string,
 *   existing_data: list<array<string, mixed>>,
 *   previous_url: string,
 *   next_url: string,
 *   contract_working_hours: list<array<string, mixed>>,
 *   statistic_details : non-falsy-string,
 *   leave_requests: array<string, array<string, mixed>>,
 *   region: string,
 *   flexible_edit_period_days: int,
 *   configuration: array<int, array<string, mixed>>
 * }
 */
class TimeTrackingCalendarModel extends TimeTrackingContractModel
{
    /**
     * Prepares data for the calendar view (month or week).
     *
     * @param int $week_view 0 for month view, 1 for week view.
     * @return CalendarViewData
     * @throws LogicException
     * @throws Exception
     */
    public function prepareCalendarViewData(int $week_view): array
    {
        $username = getTimeTrackingContractUsername();
        $contract_id = $_SESSION['contract_id'];
        $year = $_GET['year'] ?? $_SESSION['year'] ?? date('Y');
        $month = $_GET['month'] ?? $_SESSION['month'] ?? date('m');
        $day = $_GET['day'] ?? $_SESSION['day'] ?? date('d');
        $date_time = new DateTime("$year-$month-$day");
        $current_date = $date_time->format('Y-m-d');

        if ($week_view == 0) {
            // Month view logic
            $date_time->modify('first day of this month');
            $month_start = $date_time->format('Y-m-d');
            $date_time->modify('last day of this month');
            $month_end = $date_time->format('Y-m-d');

            $query_start_date = $month_start;
            $query_end_date = $month_end;
            $date_ranges = $this->generateDateRange($month_start, $month_end);

            $previous_month = (new DateTime($current_date))->modify('-1 month')->format('Y-m-d');
            $next_month = (new DateTime($current_date))->modify('+1 month')->format('Y-m-d');
            $previous_url = generateHistoryPageUrlWithWeekViewAndDate($week_view, $previous_month);
            $next_url = generateHistoryPageUrlWithWeekViewAndDate($week_view, $next_month);
        } else {
            // Week view logic
            if ($date_time->format('D') !== 'Mon') {
                $date_time->modify('last Monday');
            }
            $week_dates = $this->generateDateRange($date_time->format('Y-m-d'), $date_time->modify('+6 days')->format('Y-m-d'));

            $query_start_date = $week_dates[0];
            $query_end_date = $week_dates[6];
            $date_ranges = $week_dates;

            $previous_monday = (new DateTime($current_date))->modify('previous monday')->format('Y-m-d');
            $next_monday = (new DateTime($current_date))->modify('next monday')->format('Y-m-d');
            $previous_url = generateHistoryPageUrlWithWeekViewAndDate($week_view, $previous_monday);
            $next_url = generateHistoryPageUrlWithWeekViewAndDate($week_view, $next_monday);
        }

        // Fetch work hours using prepared statements (better security)
        $contract_working_hours = $this->fetchWorkingHours($username, $contract_id, $query_start_date, $query_end_date);
        $existing_data = $this->fetchWorkingHours($username, $contract_id, $query_start_date, $query_end_date);

        // Calculate total work hours
        $accumulated_hours = $this->calculateTotalWorkHours($contract_working_hours, $query_start_date, $query_end_date);

        // Fetch leave requests
        $leave_requests = $this->fetchLeaveRequests($contract_id, $query_start_date, $query_end_date);

        $statistic_label = $week_view == 0 ? 'monthly_total_hours' : 'weekly_total_hours';
        $statistic_details = vars($statistic_label) . " : " . ($accumulated_hours ?: vars('no_data'));

        $current_contract = $this->getTimeTrackingContractDetails($contract_id);

        return [
            'dates' => $date_ranges,
            'start' => $query_start_date,
            'end' => $query_end_date,
            'existing_data' => $existing_data,
            'previous_url' => $previous_url,
            'next_url' => $next_url,
            'contract_working_hours' => $contract_working_hours,
            'statistic_details' => $statistic_details,
            'leave_requests' => $leave_requests,
            'region' => $current_contract->state ?? 'BY',
            'flexible_edit_period_days' => $current_contract->flexibleEditPeriodDays,
            'configuration' => getContractConfigurations($contract_id),
        ];
    }

    /**
     * Generate a date range array between two dates.
     *
     * @return string[]
     * @throws Exception
     */
    private function generateDateRange(string $startDate, string $endDate): array
    {
        $dateRange = [];
        $currentDate = new DateTime($startDate);
        while ($currentDate->format('Y-m-d') <= $endDate) {
            $dateRange[] = $currentDate->format('Y-m-d');
            $currentDate->modify('+1 day');
        }
        return $dateRange;
    }

    /**
     * Fetch work hours for a contract.
     *
     * @return list<array<string, mixed>>
     */
    private function fetchWorkingHours(string $username, int $contract_id, string $start_date, string $end_date): array
    {
        $result = $this->db->execute_query(
            "SELECT date, working_hour 
                                                FROM time_tracking_working_hours 
                                                WHERE username = ? 
                                                  AND contract_id = ? 
                                                  AND date BETWEEN ? AND ?",
            [$username, $contract_id, $start_date, $end_date]
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Calculate total work hours, accounting for breaks.
     *
     * @param list<array{date: string, working_hour: string|null}> $workHours List of work hours entries.
     * @throws Exception
     */
    private function calculateTotalWorkHours(array $workHours, string $startDate, string $endDate): string
    {
        $totalHours = 0;

        foreach (getWorkingWeeks($startDate, $endDate) as $week) {
            $start = $week['start'];
            $end = $week['end'];

            foreach ($workHours as $entry) {
                if ($entry['date'] >= $start && $entry['date'] <= $end) {
                    $workingHour = parseTimingString($entry['working_hour']);
                    $breakHour = extractBreakTime($workingHour);
                    $workTime = extractTimeRanges($workingHour);
                    $totalHours += calculateTotalHours($workTime) - calculateTotalHours($breakHour);
                }
            }
        }
        return createComprehensibleTime($totalHours);
    }

    /**
     * Fetch leave requests that overlap with the given date range and map them to specific dates within that range.
     * @param string $view_start_date (YYYY-MM-DD) The start of the calendar view.
     * @param string $view_end_date (YYYY-MM-DD) The end of the calendar view.
     * @return array<string, array<string, mixed>> Date string (within view range) as key, leave request data as value.
     */
    private function fetchLeaveRequests(int $contract_id, string $view_start_date, string $view_end_date): array
    {
        $query = "SELECT * FROM time_tracking_leave_requests 
                  WHERE active = 1 AND contract_id = ? 
                  AND leave_start_date >= ? AND leave_end_date <= ?";
        $params = [$contract_id, $view_start_date, $view_end_date];
        $result = $this->db->execute_query($query, $params);

        if (!($result instanceof mysqli_result)) {
            return [];
        }

        $leaveRequestsMap = [];

        while ($leave = $result->fetch_assoc()) {

            $leaveStartDateStr = $leave['leave_start_date'] ?? null;
            $leaveEndDateStr = $leave['leave_end_date'] ?? null;
            if (!is_string($leaveStartDateStr)) {
                continue;
            }
            if (!is_string($leaveEndDateStr)) {
                continue;
            }

            try {
                $iterationStartDate = new DateTime(max($leaveStartDateStr, $view_start_date));
                $iterationEndDate = new DateTime(min($leaveEndDateStr, $view_end_date));

                $periodEndDateTimeForDatePeriod = (clone $iterationEndDate)->modify('+1 day');
                $interval = new DateInterval('P1D');

                if ($iterationStartDate <= $iterationEndDate) { // Ensure period is valid
                    $dateRange = new DatePeriod($iterationStartDate, $interval, $periodEndDateTimeForDatePeriod);
                    foreach ($dateRange as $dateInPeriod) {
                        $leaveRequestsMap[$dateInPeriod->format('Y-m-d')] = $leave;
                    }
                }
            } catch (Exception) {
                continue;
            }
        }
        return $leaveRequestsMap;
    }

}
