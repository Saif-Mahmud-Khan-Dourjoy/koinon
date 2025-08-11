<?php

namespace koinon\time_tracking\helpers;

use DateInterval;
use DateTime;
use koinon\time_tracking\dtos\TimeTrackingLeaveRequestDTO;

class HolidayCalculator
{
    /**
     * Calculate holiday segments based on contract configurations
     * @param array $configurations Array of contract configurations
     * @return array Array of segments with calculated working days
     */
    public function calculateHolidaySegments($configurations)
    {
        // Sort configurations by start date
        usort($configurations, fn ($a, $b) => strtotime((string) $a['start_date']) - strtotime((string) $b['start_date']));

        // Get all unique dates to create segments
        $dates = $this->getAllUniqueDates($configurations);
        sort($dates);

        $segments = [];

        // Create segments between consecutive dates
        for ($i = 0; $i < count($dates) - 1; $i++) {
            $segmentStart = $dates[$i];
            $segmentEnd = date('Y-m-d', strtotime($dates[$i + 1] . ' -1 day'));

            // Skip if segment end is before start (edge case)
            if (strtotime($segmentEnd) < strtotime((string) $segmentStart)) {
                continue;
            }

            // Find all configurations that apply to this segment
            $applicableConfigs = $this->getApplicableConfigurations($configurations, $segmentStart, $segmentEnd);

            if (!empty($applicableConfigs)) {
                $segment = $this->createSegment($segmentStart, $segmentEnd, $applicableConfigs);
                $segments[] = $segment;
            }
        }

        return $segments;
    }

    /**
     * Get all unique dates from configurations (start and end dates + 1 day after end + year boundaries)
     */
    private function getAllUniqueDates($configurations)
    {
        $dates = [];

        foreach ($configurations as $config) {
            $dates[] = $config['start_date'];
            $dates[] = date('Y-m-d', strtotime($config['end_date'] . ' +1 day'));
        }

        // Add year boundary dates
        $yearBoundaryDates = $this->getYearBoundaryDates($configurations);
        $dates = array_merge($dates, $yearBoundaryDates);

        return array_unique($dates);
    }

    /**
     * Get year boundary dates (January 1st for each year in the range)
     */
    private function getYearBoundaryDates($configurations)
    {
        $yearBoundaryDates = [];

        // Find min and max years from all configurations
        $minYear = null;
        $maxYear = null;

        foreach ($configurations as $config) {
            $startYear = date('Y', strtotime((string) $config['start_date']));
            $endYear = date('Y', strtotime((string) $config['end_date']));

            if ($minYear === null || $startYear < $minYear) {
                $minYear = $startYear;
            }
            if ($maxYear === null || $endYear > $maxYear) {
                $maxYear = $endYear;
            }
        }

        // Add January 1st for each year in the range (except the first year)
        for ($year = $minYear + 1; $year <= $maxYear; $year++) {
            $yearBoundaryDates[] = $year . '-01-01';
        }

        return $yearBoundaryDates;
    }

    /**
     * Get configurations that apply to a specific segment
     */
    private function getApplicableConfigurations($configurations, $segmentStart, $segmentEnd)
    {
        $applicable = [];

        foreach ($configurations as $config) {
            $configStart = $config['start_date'];
            $configEnd = $config['end_date'];

            // Check if configuration overlaps with segment
            if (strtotime((string) $configStart) <= strtotime((string) $segmentEnd) &&
                strtotime((string) $configEnd) >= strtotime((string) $segmentStart)) {
                $applicable[] = $config;
            }
        }

        return $applicable;
    }

    /**
     * Create a segment with calculated working days
     */
    private function createSegment($startDate, $endDate, $applicableConfigs)
    {
        $startDateObj = new \DateTime($startDate);
        $endDateObj = new \DateTime($endDate);

        $totalDays = $endDateObj->diff($startDateObj)->days + 1; // Include end date

        $segment = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'year' => date('Y', strtotime((string) $startDate)),
            'configurations' => $applicableConfigs,
            'total_working_days' => 0,
            'working_days_breakdown' => [],
            'total_days' => $totalDays
        ];

        // If multiple configurations, merge working days
        if (count($applicableConfigs) > 1) {
            $mergedWorkingDays = $this->mergeWorkingDays($applicableConfigs);
            $segment['merged_working_days'] = $mergedWorkingDays;
            $segment['total_working_days'] = $this->calculateWorkingDays($startDate, $endDate, $mergedWorkingDays);
        } else {
            $config = $applicableConfigs[0];
            $workingDays = explode(',', (string) $config['working_days']);
            $segment['working_days'] = $workingDays;
            $segment['total_working_days'] = $this->calculateWorkingDays($startDate, $endDate, $workingDays);
        }

        return $segment;
    }

    /**
     * Merge working days from multiple configurations
     */
    private function mergeWorkingDays($configurations)
    {
        $allWorkingDays = [];

        foreach ($configurations as $config) {
            $workingDays = explode(',', (string) $config['working_days']);
            $allWorkingDays = array_merge($allWorkingDays, $workingDays);
        }

        // Remove duplicates and return unique working days
        return array_unique($allWorkingDays);
    }

    /**
     * Calculate actual working days in a date range
     */
    private function calculateWorkingDays($startDate, $endDate, $workingDays)
    {
        $dayMapping = [
            'Mon' => 1, 'Tue' => 2, 'Wed' => 3, 'Thu' => 4,
            'Fri' => 5, 'Sat' => 6, 'Sun' => 0
        ];

        $workingDayNumbers = [];
        foreach ($workingDays as $day) {
            if (isset($dayMapping[$day])) {
                $workingDayNumbers[] = $dayMapping[$day];
            }
        }

        $count = 0;
        $currentDate = strtotime((string) $startDate);
        $endDateTimestamp = strtotime((string) $endDate);

        while ($currentDate <= $endDateTimestamp) {
            $dayOfWeek = date('w', $currentDate);
            if (in_array($dayOfWeek, $workingDayNumbers)) {
                $count++;
            }
            $currentDate = strtotime('+1 day', $currentDate);
        }

        return $count;
    }

    /**
     * Display segments in a readable format
     */
    public function displaySegments($segments): void
    {
        global $db;
        $vacation_day_by_year = [];
        echo "=== HOLIDAY CALCULATION SEGMENTS (Year-wise) ===<br>";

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
            echo "=== YEAR {$year} ===<br>";

            foreach ($yearSegments as $index => $segment) {
                echo "Segment " . ($index + 1) . ":<br>";
                echo "Period: {$segment['start_date']} to {$segment['end_date']}<br>";
                echo "Total Working Days: {$segment['total_working_days']}<br>";

                if (isset($segment['merged_working_days'])) {
                    echo "Merged Working Days: " . implode(', ', $segment['merged_working_days']) . "<br>";
                    echo "Number of Configurations: " . count($segment['configurations']) . "<br>";
                    $count = count($segment['merged_working_days']);
                } else {
                    echo "Working Days: " . implode(', ', $segment['working_days']) . "<br>";
                    $count = count($segment['working_days']);
                }
                echo "Count of Working Days: {$count}<br>";

                $vacation_days = ($segment['total_days'] * 20 * $count) / (5 * $this->daysInYear($segment['year']));

                echo "Vacation Days: {$vacation_days}<br>";

                $vacation_day_by_year[$segment['year']] = isset($vacation_day_by_year[$segment['year']]) ? ($vacation_day_by_year[$segment['year']] + $vacation_days) : $vacation_days;
                echo "Vacation Days by Year: {$vacation_day_by_year[$segment['year']]}<br>";

                echo "Applied Configurations:<br>";
                foreach ($segment['configurations'] as $configIndex => $config) {
                    echo "  Config " . ($configIndex + 1) . ": {$config['start_date']} to {$config['end_date']} ";
                    echo "({$config['working_days']}) - {$config['working_day_per_week']} days/week<br>";
                }
                echo "<br>";
            }
            echo "<br>";
        }

        // Display vacation days by year
        echo "=== VACATION DAYS BY YEAR ===<br>";
        foreach ($vacation_day_by_year as $year => $vacationDays) {
            echo "Year {$year}: {$vacationDays} vacation days<br>";
        }

        // Display year-wise summary
        echo "=== YEAR-WISE SUMMARY ===\n";
        foreach ($segmentsByYear as $year => $yearSegments) {
            $totalWorkingDays = array_sum(array_column($yearSegments, 'total_working_days'));
            echo "Year {$year}: {$totalWorkingDays} total working days across " . count($yearSegments) . " segments\n";
        }

        foreach ($vacation_day_by_year as $year => $vacationDays) {
            echo "Year {$year}: {$vacationDays} vacation days\n";
            $username = "go42tum";
            $result = $db->execute_query("select * from time_tracking_contract_leave_balances where username = ? AND year = ?", [$username,$year]);
            if ($result->num_rows) {
                $db->execute_query("update time_tracking_contract_leave_balances set entitled_days = ? WHERE username = ? AND year = ?", [$vacationDays, $username, $year]);
            } else {
                // insert new record
                $db->execute_query("INSERT INTO time_tracking_contract_leave_balances (username, year, entitled_days) VALUES (?, ?, ?)", [$username, $year, $vacationDays]);
            }
        }
    }

    private function daysInYear(mixed $year): int
    {
        return (date('L', mktime(0, 0, 0, 1, 1, $year)) == 1) ? 366 : 365;
    }

    public function processSegement($segments): void
    {
        global $db, $request;
        $vacation_day_by_year = [];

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
                $vacation_days = ($segment['total_days'] * 20 * $count) / (5 * $this->daysInYear($segment['year']));
                $vacation_day_by_year[$segment['year']] = isset($vacation_day_by_year[$segment['year']]) ? ($vacation_day_by_year[$segment['year']] + $vacation_days) : $vacation_days;
            }
        }

        foreach ($vacation_day_by_year as $year => $vacationDays) {
            $username = $request['db']['lrz'];
            $result = $db->execute_query("select * from time_tracking_contract_leave_balances where username = ? AND year = ?", [$username,$year]);
            if ($result->num_rows) {
                $db->execute_query("update time_tracking_contract_leave_balances set entitled_days = ? WHERE username = ? AND year = ?", [$vacationDays, $username, $year]);
            } else {
                // insert new record
                $db->execute_query("INSERT INTO time_tracking_contract_leave_balances (username, year, entitled_days) VALUES (?, ?, ?)", [$username, $year, $vacationDays]);
            }
        }
    }

    /**
     * @throws \Exception
     */
    public function calculateActualHolidays($all_config, TimeTrackingLeaveRequestDTO $leave_request)
    {
        $totalHolidayDays = 0;

        $leaveStartDate = new DateTime($leave_request->leaveStartDate);
        $leaveEndDate = new DateTime($leave_request->leaveEndDate);

        // Iterate through each day in the leave period
        $currentDate = clone $leaveStartDate;
        while ($currentDate <= $leaveEndDate) {
            $dayOfWeek = $currentDate->format('D'); // Gets 3-letter day abbreviation

            // Check if current date falls within any holiday configuration
            foreach ($all_config as $config) {
                $holidayStartDate = new DateTime($config['start_date']);
                $holidayEndDate = new DateTime($config['end_date']);

                // Check if current date is within this holiday period
                if ($currentDate >= $holidayStartDate && $currentDate <= $holidayEndDate) {
                    // Get working days from config (default to Mon-Fri if not provided)
                    $workingDays = $config['working_days'] ?? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

                    // Check if current day is in the working days array
                    if (in_array($dayOfWeek, $workingDays)) {
                        $totalHolidayDays++;
                        break; // Break to avoid counting the same day multiple times if it falls in multiple configs
                    }
                }
            }

            // Move to next day
            $currentDate->add(new DateInterval('P1D'));
        }

        return $totalHolidayDays;
    }
}
