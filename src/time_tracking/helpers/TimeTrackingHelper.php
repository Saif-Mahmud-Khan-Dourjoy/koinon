<?php

use koinon\time_tracking\enums\LeaveReasonEnum;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * @param string $timingString
 * @return array<int, array{start_time: string, end_time: string, break_start_time: string, break_end_time: string}>
 */
function parseTimingString(string $timingString): array
{
    //// Example usage
    //    $timingString = '7:30 AM-10:00 AM,,7:30 PM-10:00 PM,,';
    //    $timingArray = parseTimingString($timingString);
    $entries = explode(',', rtrim($timingString, ',')); // Split timings
    if (count($entries) % 2 != 0) {
        $entries[] = '';
    }

    $newEntries = concatenateElements($entries);
    $result = [];

    foreach ($newEntries as $entry) {
        $details = explode(',', $entry); // Split into work shift and break details
        if (!$details[1]) {
            $breakShift = [0 => '', 1 => ''];
        } else {
            $breakShift = explode('-', trim($details[1])); // Split break details
        }
        $workShift = explode('-', trim($details[0])); // Split work shift details
        if (count($workShift) === 2) {
            $result[] = [
                'start_time' => $workShift[0],
                'end_time' => $workShift[1],
                'break_start_time' => $breakShift[0],
                'break_end_time' => $breakShift[1]
            ];
        }

    }

    return $result;
}

/**
 * @param array<int, string> $inputArray
 * @return array<int, string>
 */
function concatenateElements(array $inputArray): array
{
    //// Example input array
    //    $input = [
    //        "7:30 AM-10:00 AM",
    //        "9:00 AM-10:00 AM",
    //        "7:30 AM-10:00 AM",
    //        "9:00 AM-10:00 AM"
    //    ];
    //
    //// Call the function with the input array
    //    $result = concatenateElements($input);
    $resultArray = [];
    $count = count($inputArray);

    for ($i = 0; $i < $count; $i += 2) {
        // Concatenate two consecutive elements with ','
        $concatenated = $inputArray[$i];
        if (($i + 1) < $count) {
            if ($inputArray[$i + 1] == null) {
                $concatenated .= ',,';
            } else {
                $concatenated .= ',' . $inputArray[$i + 1];
            }
        }
        // Add concatenated string to the result array
        $resultArray[] = $concatenated;
    }

    return $resultArray;
}

/**
 * @param array<int, array{date: string, working_hour: string}> $array
 * @param string $inputDate
 * @return array<int, array{date: string, working_hour: string}>
 */
function getSubarrayByDate(array $array, string $inputDate): array
{
    $result = [];
    foreach ($array as $subarray) {
        if ($subarray['date'] === $inputDate) {
            $result[] = $subarray;
        }
    }
    return $result;
}

/**
 * @param array<int, array{start_time: string, end_time: string, break_start_time: string|null, break_end_time: string|null}> $array
 * @param bool $full
 * @return array<int, string>
 */
function extractTimeRanges(array $array, bool $full = false): array
{
    // Example usage with  provided array
    //    $inputArray = [
    //        ['start_time' => '7:30 AM', 'end_time' => '10:00 AM', 'break_start_time' => '9:00 AM', 'break_end_time' => '10:00 AM'],
    //        ['start_time' => '7:30 PM', 'end_time' => '10:00 PM', 'break_start_time' => '9:00 PM', 'break_end_time' => '10:00 PM'],
    //        ['start_time' => '7:30 AM', 'end_time' => '10:00 AM', 'break_start_time' => '9:00 AM', 'break_end_time' => '10:00 AM'],
    //        ['start_time' => '7:30 AM', 'end_time' => '10:00 AM', 'break_start_time' => '9:00 AM', 'break_end_time' => '10:00 AM']
    //    ];
    //    $resultArray = extractTimeRanges($timingArray);
    //    print_r($resultArray);
    $result = [];

    foreach ($array as $entry) {

        if ($full) {
            $timeRange = $entry['start_time'] . '-' . $entry['end_time'].','.(($entry['break_start_time'] == null) ? '' : $entry['break_start_time'] . '-' . $entry['break_end_time']).',';
        } else {
            $timeRange = $entry['start_time'] . '-' . $entry['end_time'];
        }
        $result[] = $timeRange;
    }

    return $result;
}

/**
 * @param array<int, array{break_start_time: string|null, break_end_time: string|null}> $array
 * @return array<int, string>
 */
function extractBreakTime(array $array): array
{
    $result = [];

    foreach ($array as $entry) {
        if (!empty($entry['break_start_time'])) {
            $timeRange = $entry['break_start_time'] . '-' . $entry['break_end_time'];
            $result[] = $timeRange;
        }
    }

    return $result;
}

/**
 * @param string $existingString
 * @param string $newTimeString
 * @return bool
 */
function checkTimeConflict(string $existingString, string $newTimeString): bool
{
    // Example usage
    //    $existingString = '11:00 AM-2:00 PM,';
    //    $newTimeString = '9:00 AM-10:00 AM,';
    //
    //    if (!checkTimeConflict($existingString, $newTimeString)) {
    //        // Concatenate the new time entry to the existing string
    //        $resultString = $existingString . $newTimeString;
    //        echo "No conflicts. Result: $resultString <br />";
    //    } else {
    //        echo "Conflicts found. Cannot concatenate the new time entry.";
    //    }
    //
    // Split the existing string into individual time entries
    $existingTimes = explode(',', rtrim($existingString, ','));

    // Extract start and end times from the new time entry
    $newTimes = explode(',', rtrim($newTimeString, ','));

    // Convert existing and new times to timestamps for comparison
    $existingRanges = [];
    $newRanges = [];

    foreach ($existingTimes as $existingTime) {
        $existingParts = explode('-', $existingTime);
        if (count($existingParts) >= 2) {
            $existingRanges[] = [
                'start' => strtotime(trim($existingParts[0])),
                'end' => strtotime(trim($existingParts[1]))
            ];
        }
    }

    foreach ($newTimes as $newTime) {
        $newParts = explode('-', $newTime);
        if (count($newParts) >= 2) {
            $newRanges[] = [
                'start' => strtotime(trim($newParts[0])),
                'end' => strtotime(trim($newParts[1]))
            ];
        }
    }

    foreach ($newRanges as $newRange) {
        foreach ($existingRanges as $existingRange) {
            // Check if strtotime failed
            if ($newRange['start'] === false || $newRange['end'] === false ||
                $existingRange['start'] === false || $existingRange['end'] === false) {
                continue;
            }

            // Check if the new entry's time range is entirely before the existing entry's time range
            if ($newRange['end'] < $existingRange['start'] || $newRange['start'] > $existingRange['end']) {
                continue; // No conflict in this case, move to the next iteration
            }

            // Check for conflicts between every minute of the new time and existing time entry
            for ($time = $newRange['start']; $time <= $newRange['end']; $time += 60) {
                if ($time >= $existingRange['start'] && $time <= $existingRange['end']) {
                    return true; // Conflict found
                }
            }
        }
    }

    return false; // No conflicts found
}

/**
 * @param string $start_of_weeks
 * @param string $end_of_weeks
 * @return array<int, array{week: string, start: string, end: string}>
 * @throws Exception
 */
function getWorkingWeeks(string $start_of_weeks, string $end_of_weeks): array
{
    $kw = [];
    $start_of_week = new DateTime($start_of_weeks);
    $end_of_week = new DateTime($end_of_weeks);

    // Adjust start to the beginning of the week (Monday)
    $start_of_week->modify('Monday this week');

    while ($start_of_week <= $end_of_week) {
        // Get ISO year and week number
        $this_year = $start_of_week->format('o'); // ISO year
        $week_number = $start_of_week->format('W');   // ISO week number

        // Create start and end dates for the current week
        $temp_date = new DateTime();
        $temp_date->setISODate((int)$this_year, (int)$week_number); // Monday
        $start_date = $temp_date->format('Y-m-d');

        $temp_date->setISODate((int)$this_year, (int)$week_number, 7); // Sunday
        $end_date = $temp_date->format('Y-m-d');

        // Check if the current week overlaps with the specified range
        if ($start_date <= $end_of_weeks && $end_date >= $start_of_weeks) {
            $kw[] = [
                'week'  => $week_number,
                'start' => $start_date,
                'end'   => $end_date
            ];
        }

        // Increment to the next week
        $start_of_week->modify('+1 week');
    }

    return $kw;
}

/**
 * @param array<int, string> $time_ranges
 * @return float
 */
function calculateTotalHours(array $time_ranges): float
{
    $total_hours = 0.0;

    foreach ($time_ranges as $range) {
        // Split the range into start and end times
        $times = explode('-', $range);

        // Convert start and end times to DateTime objects
        $start = DateTime::createFromFormat('H:i', trim($times[0]));
        $end = DateTime::createFromFormat('H:i', trim($times[1]));

        // Check if DateTime creation was successful
        if ($start === false || $end === false) {
            continue; // Skip invalid time formats
        }

        // Calculate the difference between start and end times
        $diff = $start->diff($end);

        // Calculate total hours for this range and add to the total
        $total_hours += ($diff->h + ($diff->i / 60));
    }

    return $total_hours;
}

/**
 * @param array{date: string, working_hour: array<int, string>} $subArray
 * @return string
 */
function generateStringFromSubArray(array $subArray): string
{
    $date = $subArray["date"];
    $workingHours = implode(",", $subArray["working_hour"]);

    $timestamp = strtotime($date);
    assert($timestamp !== false);
    $formattedDate = date('d.m.Y', $timestamp);

    return "Date: " . $formattedDate . ", Working Hours: " . $workingHours;
}

/**
 * @param int $contract_id
 * @return void
 * @global mysqli $db
 */
function setContractStartDate(int $contract_id): void
{
    global $db;
    $result = $db->execute_query("SELECT contract_start_date FROM time_tracking_contracts WHERE id = ?", [$contract_id]);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($row !== null && isset($row['contract_start_date'])) {
            $_SESSION['contract_start_date'] = $row['contract_start_date'];
        }
    }
}

/**
 * Generates hours and minutes string based on the given decimal value
 * For examples:
 *   1.5 => 1 hours 30 minutes
 *   1.75 => 1 hours 45 minutes
 *
 * @param float $time
 * @return string
 */
function createComprehensibleTime(float $time): string
{
    global $user_lang;
    $hours = (int)floor($time);
    $minutes = (int)(($time - $hours) * 60);

    $hours_text = $user_lang == 'en' ? ' hours' : ' Stunden';
    $minutes_text = $user_lang == 'en' ? ' minutes' : ' Minuten';
    if ($hours == 1) {
        $hours_text = $user_lang == 'en' ? ' hour' : ' Stunde';
    }
    if ($minutes == 1) {
        $minutes_text = $user_lang == 'en' ? ' minute' : ' Minute';
    }

    $times = $hours > 0 ? $hours . $hours_text : '';
    if ($minutes > 0) {
        $times .= " ".$minutes . $minutes_text;
    }

    return $times;
}

/**
 * @param float $decimalTime
 * @return string
 */
function convertDecimalToTime(float $decimalTime): string
{
    // Determine if the time is negative
    $negative = $decimalTime < 0;

    // Extract absolute hours and minutes
    $absTime = abs($decimalTime);
    $hours = (int)floor($absTime);
    $minutes = (int)round(($absTime - $hours) * 60);

    if ($minutes === 60) {
        $hours += 1;
        $minutes = 0;
    }

    // Format the output with a negative sign if needed
    return sprintf("%s%02d:%02d", $negative ? "-" : "", $hours, $minutes);
}

function createExcelFile(int $contract_id): Spreadsheet|bool
{
    global $db;
    try {
        $configurations = getContractConfigurations($contract_id);

        // Query to fetch data for the first table
        $stmt = $db->execute_query("SELECT * FROM time_tracking_contracts WHERE id = ?", [$contract_id]);

        $contract_data = $stmt->fetch_assoc();

        // Query to fetch working hours
        $contract_working_hour_result = $db->execute_query("SELECT date, working_hour
                            FROM time_tracking_working_hours
                            WHERE contract_id = ?
                            AND date BETWEEN ? AND ?
                            ", [$contract_data['id'],$contract_data['contract_start_date'],$contract_data['contract_end_date']]);
        $workingHoursData = [];

        while ($working_hour_row = $contract_working_hour_result->fetch_assoc()) {
            $workingHoursData[] = $working_hour_row;
        }

        // Query to fetch leave requests
        $leaveRequests = $db->execute_query("SELECT leave_start_date, leave_end_date, leave_hours, reason
                                 FROM time_tracking_leave_requests 
                                 WHERE contract_id = ? AND leave_status = 1", [$contract_data['id']]); // Only approved leaves

        $leaveData = [];
        while ($leave = $leaveRequests->fetch_assoc()) {
            $start_date = new DateTime($leave['leave_start_date']);
            $end_date = new DateTime($leave['leave_end_date']);
            $interval = new DateInterval('P1D');

            // Calculate the total number of days in the leave period (inclusive)
            $dateRange = new DatePeriod($start_date, $interval, $end_date->modify('+1 day'));
            $totalDays = iterator_count($dateRange);  // Get the total number of days

            // Divide the leave hours equally across all the days in the leave period
            $dailyLeaveHours = $leave['leave_hours'] / $totalDays;

            // Reset the date range after counting (rewind the DatePeriod)
            $dateRange = new DatePeriod($start_date, $interval, $end_date->modify('-1 day +1 day'));

            // Mark all dates within the leave period
            foreach ($dateRange as $leaveDate) {
                $leaveData[$leaveDate->format('Y-m-d')] = [
                    'daily_leave_hours' => $dailyLeaveHours,
                    'total_leave_hours' => $leave['leave_hours'],
                    'date' => $leaveDate->format('Y-m-d'),
                    'reason' => $leave['reason']
                ];
            }
        }

        // Create a new PhpSpreadsheet object
        $objPHPExcel = new Spreadsheet();
        $objPHPExcel->getProperties()->setCreator("KOINON@TUM")
            ->setLastModifiedBy("KOINON@TUM")
            ->setTitle("TUM Timesheet")
            ->setSubject("Working Hours Data");
        $objPHPExcel->setActiveSheetIndex(0);
        $objPHPExcel->getActiveSheet()->setTitle('Contract Details');
        // Set active sheet
        $sheet = $objPHPExcel->getActiveSheet();

        $sheet->getColumnDimension('A')->setWidth(18);
        $sheet->getColumnDimension('B')->setWidth(23);

        $sheet->mergeCells('A1:B1');
        $sheet->setCellValue('A1', 'Contract Details');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        // Inserting data into the first table starting from cell B5
        $sheet->setCellValue('A2', 'Name');
        $sheet->setCellValue('B2', $contract_data['firstname'] .", ". $contract_data['lastname']);

        $sheet->setCellValue('A3', 'Contract Start Date');
        $sheet->setCellValue('B3', format_date($contract_data['contract_start_date']));

        $sheet->setCellValue('A4', 'Contract End Date');
        $sheet->setCellValue('B4', format_date($contract_data['contract_end_date']));

        $second_supervisor = "";
        if ($contract_data['responsible_person_user_id_2']) {
            $second_supervisor = " \n". getFullNameByUserId($contract_data['responsible_person_user_id_2']);
        }

        $sheet->setCellValue('A5', 'Supervisor');
        $sheet->setCellValue('B5', getFullNameByUserId($contract_data['responsible_person_user_id']).$second_supervisor);
        $sheet->getStyle('B5')->getAlignment()->setWrapText(true);

        // Get the keys from the first configuration row
        $configKeys = array_keys($configurations[0]);
        $keyCount = count($configKeys);

        // Calculate end column letter for merging
        $lastColumnLetter = Coordinate::stringFromColumnIndex($keyCount);

        // Merge the cell range for "Configuration"
        $sheet->mergeCells("A7:{$lastColumnLetter}7");
        $sheet->setCellValue('A7', 'Configurations');
        $sheet->getStyle('A7')->getFont()->setBold(true)->setSize(14);

        // Set headers (configuration keys)
        $colIndex = 1;
        foreach ($configKeys as $key) {
            $colLetter = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue("{$colLetter}8", vars($key, 'en'));
            $colIndex++;
        }

        // Write configuration data
        $rowIndex = 9;
        foreach ($configurations as $config) {
            $colIndex = 1;
            foreach ($configKeys as $key) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                $sheet->setCellValue("$colLetter$rowIndex", getContractFieldValue($key, $config[$key]));
                $colIndex++;
            }
            $rowIndex++;
        }
        // decrement row index to apply styles correctly
        $rowIndex--;
        $style_range_array = ['A1:B5','A7:I'.$rowIndex];

        $rowIndex += 2; // Leave some space before the next table
        $style_range_array[] = 'A' . $rowIndex . ':B' . $rowIndex;
        foreach ($style_range_array as $dimension) {
            $sheet->getStyle($dimension)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => 'E8E8E8', // Light Gray color code
                    ],
                ],
                'borders' => [
                    'outline' => [ // Outer borders
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => [
                            'rgb' => '000000',
                        ],
                    ],
                    'inside' => [ // Inside cell borders
                        'borderStyle' => Border::BORDER_DOTTED,
                        'color' => [
                            'rgb' => 'DDDDDD',
                        ],
                    ],
                ]
            ]);
        }

        foreach (["A1:B1","A7:I8","A" . $rowIndex .":B" . $rowIndex] as $dimension) {
            $sheet->getStyle($dimension)->applyFromArray([
                'font' => [
                    'bold' => true,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => 'CCCCCC', // Light Gray color code
                    ],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'], // Black color code
                    ],
                ],
            ]);
        }


        // Legend Titles
        $sheet->setCellValue("A" . $rowIndex, 'Legend');
        $sheet->setCellValue("B" . $rowIndex, 'Color');

        // Holiday
        $sheet->setCellValue("A" . ($rowIndex + 1), 'Holiday (Feiertag)');
        $sheet->getStyle("B" . ($rowIndex + 1))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EFA7A7'); // light pink

        // Weekend
        $sheet->setCellValue("A" . ($rowIndex + 2), 'Weekend (Wochenende)');
        $sheet->getStyle("B" . ($rowIndex + 2))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1C232'); // Silver Yellow

        // Sick
        $sheet->setCellValue("A" . ($rowIndex + 3), 'Sick (Krank)');
        $sheet->getStyle("B" . ($rowIndex + 3))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00'); // Yellow

        // Vacation
        $sheet->setCellValue("A" . ($rowIndex + 4), 'Vacation (Urlaub)');
        $sheet->getStyle("B" . ($rowIndex + 4))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('A6C9EC'); // light blue

        // Flextime
        $sheet->setCellValue("A" . ($rowIndex + 5), 'Flextime (Gleittag)');
        $sheet->getStyle("B" . ($rowIndex + 5))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('83E28E'); // light green

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $months = [];
        $months[] = $sheet;

        $monthlySummaries = [];

        $startDate = new DateTime($contract_data['contract_start_date']);
        $endDate = new DateTime($contract_data['contract_end_date']);

        $interval = new DateInterval('P1M');
        $period = new DatePeriod($startDate, $interval, $endDate);

        foreach ($period as $date) {
            $month = $date->format('F');
            $year = $date->format('Y');
            $sheetTitle = $month . ' ' . $year;
            $objPHPExcel->createSheet()->setTitle($sheetTitle);

            $objPHPExcel->setActiveSheetIndexByName($sheetTitle);
            $sheetMonth = $objPHPExcel->getActiveSheet();

            $holidayList = getHolidays($date->format('Y'), $contract_data['state'] ?? 'BY');
            if (!$holidayList) {
                $holidayList = [];
            }
            $holiday_dates = array_keys($holidayList);

            $sheetMonth->setCellValue('A1', $date->format('F Y'));
            $sheetMonth->getStyle("A1")->getFont()->setBold(true)->setSize(14);
            $sheetMonth->mergeCells('A1:F2');
            $sheetMonth->mergeCells('G1:H2');
            $sheetMonth->setCellValue('G1', $contract_data['firstname'].', ' . $contract_data['lastname']);
            $sheetMonth->getStyle("G1")->getFont()->setBold(true);
            $sheetMonth->setCellValue('A3', 'Days');
            $sheetMonth->mergeCells('A3:B3');
            $sheetMonth->setCellValue('C3', 'Holiday');
            $sheetMonth->setCellValue('D3', 'Break');
            $sheetMonth->setCellValue('E3', 'Worked Hours');
            $sheetMonth->setCellValue('F3', 'Should be Working Hours');
            $sheetMonth->setCellValue('G3', '+/-');
            $sheetMonth->setCellValue('H3', 'Total +/-');
            $sheetMonth->getStyle("A3:H3")->getFont()->setBold(true);

            // Apply styles to the merged cells A1 to Q2
            $sheetMonth->getStyle('A1:H2')->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'color' => [
                        'argb' => 'DDDDDD', // Grey color code
                    ],
                ],
                'borders' => [
                    'bottom' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ])->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            // Set alignment for cell P1 (column 16)
            $sheetMonth->getStyle('P1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            // Merge cells and apply styles
            $sheetMonth->mergeCells('A3:B3');
            $sheetMonth->getStyle('A3:H3')->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'argb' => 'DDDDDD', // Grey color code
                    ],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ]);

            $dateTime = $date;

            // Generate and fill dates and days in columns B and A respectively
            $currentDateTmp = $dateTime->modify('first day of')->format('Y-m-d');
            $currentDate = new DateTime($currentDateTmp);
            $endOfMonthTmp = $dateTime->modify('last day of')->format('Y-m-d');
            $endOfMonth = new DateTime($endOfMonthTmp);
            $currentRow = 4; // Start filling dates and days from row 4

            $total = 0;
            $totalWorkedHours = 0;
            $totalExpectedHours = 0;
            $totalLeaveHours = 0;
            $totalSickHours = 0;
            $totalVacationHours = 0;
            $totalFlexTimeHours = 0;
            $totalSickDays = 0;
            $totalVacationDays = 0;
            $totalFlexTimeDays = 0;
            while ($currentDate <= $endOfMonth) {
                $configuration = getConfigurationByDate($currentDate->format('Y-m-d'), $configurations);
                $workingDays = $configuration['working_day_per_week'];
                $workingHoursPerDay = $configuration['working_hours'] / $workingDays;

                // If working days are not stored in the DB Then set default working days
                $workDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
                switch ($workingDays) {
                    case 4:
                        $workDays = ['Mon', 'Tue', 'Wed', 'Thu'];
                        break;
                    case 3:
                        $workDays = ['Mon', 'Tue', 'Wed'];
                        break;
                    case 2:
                        $workDays = ['Mon', 'Tue'];
                        break;
                    case 1:
                        $workDays = ['Mon'];
                        break;
                }
                if ($configuration['working_days']) {
                    $workDays = explode(',', (string) $configuration['working_days']);
                }

                $dayOfWeek = $currentDate->format('D'); // Get the day name (e.g., Mon, Tue, etc.)
                $dateSingle =  $currentDate->format('d');
                settype($dateSingle, "integer");
                $sheetMonth->setCellValue('A' . $currentRow, $dayOfWeek); // Set day name in column A
                $sheetMonth->setCellValue('B' . $currentRow, $dateSingle); // Set date in column B
                $difference = 0;
                $worked_hours = 0;
                $total_break = 0;


                if (in_array($currentDate->format('Y-m-d'), $holiday_dates)) {
                    $sheetMonth->getStyle('A'.$currentRow.':H'.$currentRow)->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => [
                                'rgb' => 'EFA7A7',
                            ],
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_DOTTED,
                                'color' => [
                                    'rgb' => 'DDDDDD',
                                ],
                            ],
                        ],
                    ]);
                    $sheetMonth->setCellValue('C' . $currentRow, $holidayList[$currentDate->format('Y-m-d')]);
                }

                if ($dayOfWeek == 'Sat' || $dayOfWeek == 'Sun') {
                    $sheetMonth->getStyle('A'.$currentRow.':H'.$currentRow)->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => [
                                'rgb' => 'F1C232', // #f1c232 color code
                            ],
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_DOTTED,
                                'color' => [
                                    'rgb' => 'DDDDDD', // Light gray color code
                                ],
                            ],
                        ],
                    ]);
                } else {
                    if (in_array($dayOfWeek, $workDays)) {
                        if ((in_array($currentDate->format('Y-m-d'), array_keys($leaveData)) &&
                                $leaveData[$currentDate->format('Y-m-d')]['reason'] !== LeaveReasonEnum::FlexTime->value) ||
                            in_array($currentDate->format('Y-m-d'), $holiday_dates)) {
                            $shouldBeHours = 0; // If it's a leave day or holiday, no expected working hours
                        } else {
                            $shouldBeHours = $workingHoursPerDay;
                        }
                    } else {
                        $shouldBeHours = 0;
                    }
                    $totalExpectedHours += $shouldBeHours;
                    $background_color = "FFFF00";
                    // Check if the current day is a leave day
                    if (in_array($currentDate->format('Y-m-d'), array_keys($leaveData))) {
                        switch ($leaveData[$currentDate->format('Y-m-d')]['reason']) {
                            case LeaveReasonEnum::SickLeave->value:
                                $background_color = 'FFFF00';
                                $totalSickHours += $leaveData[$currentDate->format('Y-m-d')]['daily_leave_hours'];
                                $totalSickDays++; // Increment sick days count
                                break; // Yellow color for sick leave
                            case LeaveReasonEnum::Vacation->value:
                                $background_color = 'A6C9EC';
                                $totalVacationDays++; // Increment vacation days count
                                $totalVacationHours += $leaveData[$currentDate->format('Y-m-d')]['daily_leave_hours'];
                                break; // Light blue color for vacation
                            case LeaveReasonEnum::FlexTime->value:
                                $background_color = '83E28E';
                                $totalFlexTimeDays++; // Increment flex time days count
                                $totalFlexTimeHours += $leaveData[$currentDate->format('Y-m-d')]['daily_leave_hours'];
                                break; // Light green color for flex time
                        };
                        $sheetMonth->getStyle('A'.$currentRow.':H'.$currentRow)->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => [
                                    'rgb' => $background_color,
                                ],
                            ],
                            'borders' => [
                                'allBorders' => [
                                    'borderStyle' => Border::BORDER_DOTTED,
                                    'color' => [
                                        'rgb' => 'DDDDDD', // Light gray color code
                                    ],
                                ],
                            ],
                        ]);

                        $leaveHours = $leaveData[$currentDate->format('Y-m-d')]['daily_leave_hours'];
                        $totalLeaveHours += $leaveHours;

                        //                        if ($leaveData[$currentDate->format('Y-m-d')]['reason'] == LeaveReasonEnum::FlexTime->value) {
                        //                            $sheetMonth->setCellValue('J' . $currentRow, convertDecimalToTime($shouldBeHours)); // Should be working hours
                        //                            $difference = 0 - $shouldBeHours;
                        //                            $sheetMonth->setCellValue('K' . $currentRow, convertDecimalToTime($difference));
                        //                            $total += $difference;
                        //                            $sheetMonth->setCellValue('L' . $currentRow, convertDecimalToTime($total));
                        //                        }
                        //                        $currentDate->modify('+1 day');
                        //                        $currentRow++;
                        //                        continue;
                    }

                    if (in_array($dayOfWeek, $workDays)) {
                        $sheetMonth->setCellValue('F' . $currentRow, convertDecimalToTime($shouldBeHours));
                    }

                    // Handle working hours as before (if not a leave day)
                    foreach ($workingHoursData as $data) {
                        $date = $data['date'];
                        $tmpDate = new DateTime($date);
                        if ($tmpDate == $currentDate) {
                            $contract_working_hour_data = getSubarrayByDate($workingHoursData, $currentDate->format('Y-m-d'));
                            $time = [];
                            if ($contract_working_hour_data) {
                                $time = parseTimingString($contract_working_hour_data[0]['working_hour']);
                            }

                            if ($time) {
                                $worked_hours = calculateTotalWorkingHours($time);
                                $total_break = calculateBreakIncludeingBetweenTime($time);
                                $sheetMonth->setCellValue('D' . $currentRow, convertDecimalToTime($total_break));
                                $sheetMonth->setCellValue('E' . $currentRow, convertDecimalToTime($worked_hours));
                                //                                if (count($time) > 1) {
                                //                                    $sheetMonth->setCellValue('F' . $currentRow, $time[1]['start_time']);
                                //                                    $sheetMonth->setCellValue('G' . $currentRow, $time[1]['end_time']);
                                //                                }
                                //                                foreach ($time as $t) {
                                //                                    $startTime = new DateTime($t['start_time']);
                                //                                    $endTime = new DateTime($t['end_time']);
                                //                                    $tmp += calculateHoursDifference($startTime, $endTime);
                                //                                    $breakStart = new DateTime($t['break_start_time']);
                                //                                    $breakEnd = new DateTime($t['break_end_time']);
                                //                                    $tmpBreak += calculateHoursDifference($breakStart, $breakEnd);
                                //                                }
                                //                                $sheetMonth->setCellValue('F' . $currentRow, convertDecimalToTime($tmp - $tmpBreak));
                                //                                $sheetMonth->setCellValue('G' . $currentRow, convertDecimalToTime($tmpBreak));
                            }
                        }
                    }
                    $totalWorkedHours += $worked_hours;
                    $difference = $worked_hours - $shouldBeHours;
                    $textColor = ($difference < 0) ? 'FF0000' : '008000';
                    $sheetMonth->getStyle('G' . $currentRow)->getFont()->getColor()->setRGB($textColor);
                    $sheetMonth->setCellValue('G' . $currentRow, convertDecimalToTime($difference));
                }


                $total += $difference;
                $textColor = ($total < 0) ? 'FF0000' : '008000';
                $sheetMonth->getStyle('H' . $currentRow)->getFont()->getColor()->setRGB($textColor);
                $sheetMonth->setCellValue('H' . $currentRow, convertDecimalToTime($total));
                // Move to the next day
                $currentDate->modify('+1 day');
                $currentRow++;

                if ($currentRow > 34) { // Maximum rows for a month in the example (adjust as needed)
                    break; // Break the loop if the maximum row limit is reached
                }

            }

            // Set alignment for the header cells
            $headerCells = ['A3:B3', 'C3:H3'];
            foreach ($headerCells as $cellRange) {
                $sheetMonth->getStyle($cellRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetMonth->getStyle($cellRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            }
            $sheetMonth->getStyle("B4:F$currentRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheetMonth->getStyle("G4:H$currentRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            foreach (range('D', 'H') as $col) {
                $sheetMonth->getColumnDimension($col)->setWidth(15);
                $sheetMonth->getStyle("{$col}3:$col$currentRow")
                    ->getAlignment()
                    ->setWrapText(true);
            }
            $sheetMonth->getRowDimension(3)->setRowHeight(-1);


            $currentRow += 2;

            // Monthly summary
            $startRow = $currentRow;
            $sheetMonth->mergeCells("A$currentRow:C$currentRow");
            $sheetMonth->setCellValue('A' . $currentRow, 'Monthly Total');
            $sheetMonth->setCellValue('D' . $currentRow, convertDecimalToTime($totalWorkedHours));
            //            $sheetMonth->mergeCells("I$currentRow:K$currentRow");
            $sheetMonth->setCellValue('F' . $currentRow, "Days");
            $sheetMonth->setCellValue('G' . $currentRow, 'Sick Type');
            $sheetMonth->setCellValue('H' . $currentRow, "hours");
            $sheetMonth->getStyle("F$currentRow:H$currentRow")->getFont()->setBold(true);
            $currentRow++;
            $sheetMonth->mergeCells("A$currentRow:C$currentRow");
            $sheetMonth->setCellValue('A' . $currentRow, 'Expected Hours');
            $sheetMonth->setCellValue('D' . $currentRow, convertDecimalToTime($totalExpectedHours));
            $sheetMonth->setCellValue('F' . $currentRow, $totalSickDays);
            $sheetMonth->setCellValue('G' . $currentRow, 'Sick (Krank)');
            $sheetMonth->setCellValue('H' . $currentRow, convertDecimalToTime($totalSickHours));
            //            $sheetMonth->mergeCells("I$currentRow:K$currentRow");
            $currentRow++;
            $sheetMonth->mergeCells("A$currentRow:C$currentRow");
            $sheetMonth->setCellValue('A' . $currentRow, 'Leave Hours');
            $sheetMonth->setCellValue('D' . $currentRow, convertDecimalToTime($totalLeaveHours));
            $sheetMonth->setCellValue('F' . $currentRow, $totalVacationDays);
            $sheetMonth->setCellValue('G' . $currentRow, 'Vacation (Urlaub)');
            $sheetMonth->setCellValue('H' . $currentRow, convertDecimalToTime($totalVacationHours));
            //            $sheetMonth->mergeCells("I$currentRow:K$currentRow");

            $currentRow++;
            $sheetMonth->getStyle("F$startRow:K$currentRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheetMonth->getStyle("L$startRow:L$currentRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheetMonth->mergeCells("A$currentRow:C$currentRow");
            $sheetMonth->setCellValue('A' . $currentRow, 'Overall Hours');
            $sheetMonth->setCellValue('D' . $currentRow, convertDecimalToTime($totalWorkedHours - $totalExpectedHours));
            $sheetMonth->setCellValue('F' . $currentRow, $totalFlexTimeDays);
            $sheetMonth->setCellValue('G' . $currentRow, 'Flextime (Gleittag)');
            $sheetMonth->setCellValue('H' . $currentRow, convertDecimalToTime($totalFlexTimeHours));
            $sheetMonth->getStyle("A$startRow:D$currentRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheetMonth->getStyle("A$startRow:A$currentRow")->getFont()->setBold(true);
            $sheetMonth->getStyle("A$startRow:D$currentRow")->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => 'E8E8E8', // #f1c232 color code
                    ],
                ],
                'borders' => [
                    'outline' => [ // Outer borders
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => [
                            'rgb' => '000000',
                        ],
                    ],
                    'inside' => [ // Inside cell borders
                        'borderStyle' => Border::BORDER_DOTTED,
                        'color' => [
                            'rgb' => 'DDDDDD',
                        ],
                    ],
                ]
            ]);
            $sheetMonth->getStyle("F$startRow:H$currentRow")->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => 'E8E8E8', // #f1c232 color code
                    ],
                ],
                'borders' => [
                    'outline' => [ // Outer borders
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => [
                            'rgb' => '000000',
                        ],
                    ],
                    'inside' => [ // Inside cell borders
                        'borderStyle' => Border::BORDER_DOTTED,
                        'color' => [
                            'rgb' => 'DDDDDD',
                        ],
                    ],
                ]
            ]);
            $daysInMonth = (int)$dateTime->format('t');
            // Set black outline border for the range A1:K31
            $styleArrayBorder = [
                'borders' => [
                    'outline' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'], // Black color code
                    ],
                ],
            ];
            $borderCount = $daysInMonth + 3;
            $sheetMonth->getStyle('A1:H'.$borderCount)->applyFromArray($styleArrayBorder);
            $sheetMonth->setSelectedCell('D4');

            $sheetMonth->getStyle('D4:D'.$borderCount)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_TIME4);
            $sheetMonth->getStyle('E4:E'.$borderCount)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_TIME4);
            $sheetMonth->getStyle('F4:F'.$borderCount)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_TIME4);
            $sheetMonth->getStyle('G4:G'.$borderCount)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_TIME4);

            $monthlySummaries[] = [
                'month' => $sheetTitle, // e.g. Jan 2025
                'worked' => $totalWorkedHours,
//                'expected' => $totalExpectedHours + $totalLeaveHours,
//                'difference' => $totalWorkedHours - $totalExpectedHours + $totalLeaveHours,
                'expected' => $totalExpectedHours,
                'difference' => $totalWorkedHours - $totalExpectedHours,
            ];

            $months[] = $sheetMonth;

        }

        // re-size the columns
        foreach ($months as $month) {
            foreach (range('A', 'C') as $col) {
                $month->getColumnDimension($col)->setAutoSize(true);
            }
        }

        // create summary sheet
        $sheetSummary = $objPHPExcel->createSheet();
        $sheetSummary->setTitle('Summary');

        $sheetSummary->setCellValue('A1', 'Month');
        $sheetSummary->setCellValue('B1', 'Worked Hours');
        $sheetSummary->setCellValue('C1', 'Expected Hours');
        $sheetSummary->setCellValue('D1', '+/-');
        $sheetSummary->getStyle('A1:D1')->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'DDDDDD', // Grey color code
                ],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);
        $sheetSummary->getStyle('A1:D1')->getFont()->setBold(true);

        $row = 2;
        $totalWorkedAll = 0;
        $totalExpectedAll = 0;
        $totalDifferenceAll = 0;

        foreach ($monthlySummaries as $summary) {
            $sheetSummary->setCellValue("A$row", $summary['month']);
            $sheetSummary->setCellValue("B$row", convertDecimalToTime($summary['worked']));
            $sheetSummary->setCellValue("C$row", convertDecimalToTime($summary['expected']));
            $sheetSummary->setCellValue("D$row", convertDecimalToTime($summary['difference']));

            $totalWorkedAll += $summary['worked'];
            $totalExpectedAll += $summary['expected'];
            $totalDifferenceAll += $summary['difference'];
            $row++;
        }

        // Totals row
        $sheetSummary->setCellValue("A$row", 'Total');
        $sheetSummary->setCellValue("B$row", convertDecimalToTime($totalWorkedAll));
        $sheetSummary->setCellValue("C$row", convertDecimalToTime($totalExpectedAll));
        $sheetSummary->setCellValue("D$row", convertDecimalToTime($totalDifferenceAll));

        $sheetSummary->getStyle("A$row:D$row")->getFont()->setBold(true);
        $sheetSummary->getStyle("A$row:D$row")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('D9EAD3');

        $sheetSummary->getStyle("A2:D".$row)->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => 'E8E8E8', // Light Gray color code
                ],
            ],
            'borders' => [
                'outline' => [ // Outer borders
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => [
                        'rgb' => '000000',
                    ],
                ],
                'inside' => [ // Inside cell borders
                    'borderStyle' => Border::BORDER_DOTTED,
                    'color' => [
                        'rgb' => 'DDDDDD',
                    ],
                ],
            ]
        ]);

        foreach (range('A', 'D') as $col) {
            $sheetSummary->getColumnDimension($col)->setAutoSize(true);
        }

        return $objPHPExcel;
    } catch (Exception) {
        return false;
    }
}

/**
 * Calculate hours difference between two DateTime objects
 *
 * @param DateTime $start Start time
 * @param DateTime $end End time
 * @return float Hours as decimal (e.g., 2.5 for 2 hours 30 minutes)
 */
function calculateHoursDifference(DateTime $start, DateTime $end): float
{
    $interval = $start->diff($end);

    // Convert to total hours (including minutes as decimal)
    $hours = $interval->h;
    $minutes = $interval->i;

    return $hours + ($minutes / 60);
}

/**
 * @param array<int, array{working_hour: array<int, string>, break_hour?: array<int, string>}> $working_hour_data
 * @param float $requiredHours
 * @return string
 */
function applyClassBasedOnTotalHours(array $working_hour_data, float $requiredHours): string
{
    $weekHours = 0.0;
    foreach ($working_hour_data as $work) {
        $weekHours += calculateTotalHours($work['working_hour']);
        if (!empty($work['break_hour'])) {
            $breakHour = calculateTotalHours($work['break_hour']);
            $weekHours -= $breakHour;
        }
    }
    return match (true) {
        $weekHours === 0.0 => 'bg-danger',
        $weekHours > $requiredHours => 'bg-primary',
        $weekHours < $requiredHours => 'bg-warning',
        default => 'bg-success',
    };
}

/**
 * this function checks if the contract being added or edited for a particular contract does not exceed
 * the maximum working hours per week. so, it checks the existing contract working hours per weeks
 * and the new contract working hours per week not exceeding 20 hours.
 * If it exceeds 20 hours, it returns an error message. otherwise it returns 0.
 *
 * @param int|null $contractId
 * @return int|string
 * @global mysqli $db
 * @global array{db: array{lrz: string}, post: array{working_hours: string}} $request
 */
function checkParallelContractViolation(?int $contractId = null): int|string
{
    global $db, $request;

    if (empty($request['post']['start_contract']) || empty($request['post']['end_contract']) || empty($request['post']['working_hours'])) {
        return 0;
    }

    $username = $request['db']['lrz'];
    $newStartDate = strtotime((string) $request['post']['start_contract']);
    $newEndDate = strtotime((string) $request['post']['end_contract']);
    $newWorkingHours = (int)$request['post']['working_hours'];

    if ($newEndDate === false || $newStartDate === false) {
        return 0;
    }

    $query = "SELECT id, contract_start_date, contract_end_date, working_hours
              FROM time_tracking_contracts
              WHERE username = ? AND active = ?";
    $params = [$username, 1];

    if ($contractId !== null) {
        $query .= " AND id != ?";
        $params[] = $contractId;
    }

    $contract_req = $db->execute_query($query, $params);

    if ($contract_req->num_rows == 0) {
        return 0;
    }

    // Find all contracts that overlap with the new contract
    $overlappingContracts = [];
    while ($contract = $contract_req->fetch_assoc()) {
        if (empty($contract['contract_start_date']) || empty($contract['contract_end_date'])) {
            continue;
        }

        $existingStart = strtotime((string) $contract['contract_start_date']);
        $existingEnd = strtotime((string) $contract['contract_end_date']);

        if ($existingStart === false || $existingEnd === false) {
            continue;
        }

        // Check if there's any overlap
        if (($existingEnd >= $newStartDate) && ($newEndDate >= $existingStart)) {
            // Calculate the overlapping period
            $overlapStart = max($existingStart, $newStartDate);
            $overlapEnd = min($existingEnd, $newEndDate);

            $overlappingContracts[] = [
                'start' => $existingStart,
                'end' => $existingEnd,
                'hours' => (int)$contract['working_hours'],
                'overlap_start' => $overlapStart,
                'overlap_end' => $overlapEnd
            ];
        }
    }

    // If no overlapping contracts, no conflict
    if (empty($overlappingContracts)) {
        return 0;
    }

    // Create all unique time periods from overlapping contracts
    $timePoints = [$newStartDate, $newEndDate];
    foreach ($overlappingContracts as $contract) {
        $timePoints[] = $contract['start'];
        $timePoints[] = $contract['end'];
    }

    // Remove duplicates and sort
    $timePoints = array_unique($timePoints);
    sort($timePoints);

    $maxConflictHours = 0;

    // Check each time segment
    for ($i = 0; $i < count($timePoints) - 1; $i++) {
        $segmentStart = $timePoints[$i];
        $segmentEnd = $timePoints[$i + 1];
        $segmentMidpoint = $segmentStart + (($segmentEnd - $segmentStart) / 2);

        $segmentHours = 0;

        // Check if new contract covers this segment
        if ($segmentMidpoint >= $newStartDate && $segmentMidpoint <= $newEndDate) {
            $segmentHours += $newWorkingHours;
        }

        // Check which existing contracts cover this segment
        foreach ($overlappingContracts as $contract) {
            if ($segmentMidpoint >= $contract['start'] && $segmentMidpoint <= $contract['end']) {
                $segmentHours += $contract['hours'];
            }
        }

        $maxConflictHours = max($maxConflictHours, $segmentHours);
    }

    if ($maxConflictHours > 20) {
        return vars('working_hours_conflict');
    }

    return 0;
}

/**
 * This function checks if the user has been added to a system as a contract or not.
 * If he is, then username will be returned otherwise false
 *
 * @return string|false
 */
function getTimeTrackingContractUsername(): string|false
{
    global $userdata,$db,$request;
    $query = "SELECT id, username, contract_start_date 
                         FROM time_tracking_contracts 
                         WHERE username = ? 
                         AND contract_end_date >= CURDATE() 
                         AND contract_start_date <= CURDATE() 
                         AND active = 1";
    $result = $db->execute_query($query, [$userdata['username']]);
    if ($result->num_rows > 0) {
        $contract = $result->fetch_assoc();
        $_SESSION['contract_id'] ??= $contract['id'];
        $_SESSION['contract_start_date'] ??= $contract['contract_start_date'];
        return $contract['username'];
    } else {
        $request['sess']['error'] = vars('contract_not_found');
    }
    return false;
}

/**
 * @param int|string|null $userId
 * @return string
 * @global mysqli $db
 */
function getEmailByUserId(int|string|null $userId): string
{
    global $db;
    if (!$userId) {
        return '';
    }

    $query = $db->execute_query("SELECT user.firstname, user.lastname, user.contact_mail AS email 
                                FROM user 
                                WHERE id = ?", [$userId]);
    $row = $query->fetch_assoc();
    if ($row === null || empty($row['email'])) {
        return (string)$userId;
    }

    $all_tum_mail = get_all_tum_mail($row['email']);
    assert(is_array($all_tum_mail));
    $emails_with_lastname = array_filter($all_tum_mail, fn ($email) => stripos((string)$email, (string)$row['lastname']) !== false);
    $emails_with_firstname = array_filter($all_tum_mail, fn ($email) => stripos((string)$email, (string)$row['firstname']) !== false);

    if (!empty($emails_with_lastname)) {
        return reset($emails_with_lastname);
    } elseif (!empty($emails_with_firstname)) {
        return reset($emails_with_firstname);
    } else {
        return $row['email'];
    }
}

/**
 * @param string $msg_title
 * @param string $msg
 * @param string|null $msg_recipient
 * @return bool
 * @throws \PHPMailer\PHPMailer\Exception
 * @global array{username: string} $userdata
 * @global mysqli $db
 */
function sendmailToSupervisor(string $msg_title = "Leave Request", string $msg = "A leave request has been made", ?string $msg_recipient = null): bool
{
    global $db;

    if (!isset($_SESSION['contract_id'])) {
        return false;
    }

    $result = $db->execute_query("SELECT responsible_person_user_id, responsible_person_user_id_2, username 
                                FROM time_tracking_contracts 
                                WHERE active = 1 AND id = ?", [$_SESSION['contract_id']]);

    if ($result->num_rows === 0) {
        return false;
    }

    $row = $result->fetch_assoc();

    if ($row === null) {
        return false;
    }

    if ($msg_recipient === null) {
        $msg_recipient = !empty($row['responsible_person_user_id']) ? getEmailByUserId($row['responsible_person_user_id']) : null;
    }
    $second_supervisor_email = !empty($row['responsible_person_user_id_2']) ? getEmailByUserId($row['responsible_person_user_id_2']) : null;

    if (!$msg_recipient && !$second_supervisor_email) {
        return false;
    }

    $mail = new MyMailer($msg, $msg_title, $msg_recipient);
    if ($second_supervisor_email) {
        $mail->addAddress($second_supervisor_email);
    }

    $success = $mail->sendMyMail();
    if (!$success) {
        return false;
    }

    $mail->ClearAddresses();
    $mail->SmtpClose();

    return true;
}


/** * Get the email addresses of the supervisors for the current contract
 *
 * @return array<string>
 */
function getSupervisorAsARecipient(): array
{
    global $db;

    $recipient = [];

    if (!isset($_SESSION['contract_id'])) {
        return $recipient;
    }

    $result = $db->execute_query("SELECT responsible_person_user_id, responsible_person_user_id_2 
                                FROM time_tracking_contracts 
                                WHERE active = 1 AND id = ?", [$_SESSION['contract_id']]);

    if ($result->num_rows === 0) {
        return $recipient;
    }

    $row = $result->fetch_assoc();

    if ($row === null) {
        return $recipient;
    }

    $supervisor_email = !empty($row['responsible_person_user_id']) ? getEmailByUserId($row['responsible_person_user_id']) : null;
    $second_supervisor_email = !empty($row['responsible_person_user_id_2']) ? getEmailByUserId($row['responsible_person_user_id_2']) : null;
    if ($supervisor_email) {
        $recipient[] = $supervisor_email;
    }
    if ($second_supervisor_email) {
        $recipient[] = $second_supervisor_email;
    }

    return $recipient;
}
/**
 * @param int $id
 * @param string $mail_subject
 * @param int $status
 * @return bool
 * @throws \PHPMailer\PHPMailer\Exception
 * @global mysqli $db
 */
function sendMailToHiWi(int $id, string $mail_subject, int $status): bool
{
    global $db;

    $query = $db->execute_query("SELECT time_tracking_contracts.email, hlr.leave_start_date, hlr.leave_end_date 
                                FROM time_tracking_leave_requests hlr 
                                INNER JOIN time_tracking_contracts ON time_tracking_contracts.username = hlr.username 
                                WHERE hlr.id = ?", [$id]);

    $row = $query->fetch_assoc();

    if ($row === null) {
        return false;
    }

    $msg_recipient = $row['email'];
    $leave_start = date('d.m.Y', strtotime((string) $row['leave_start_date']));
    $leave_end = date('d.m.Y', strtotime((string) $row['leave_end_date']));
    $status = $status === 1 ? 'approved' : 'rejected';
    $msg = "Your leave request from $leave_start to $leave_end has been $status";
    $mail = new MyMailer($msg, $mail_subject, $msg_recipient);

    if (!$mail->sendMyMail()) {
        return false;
    }

    $mail->ClearAddresses();
    $mail->SmtpClose();
    return true;
}

/**
 * @param string $date
 * @return bool
 * @throws Exception
 */
function isWeekend(string $date): bool
{
    // Create a DateTime object from the provided date
    $dateTime = new DateTime($date);

    // Get the day of the week (numeric representation)
    // 0 (for Sunday) through 6 (for Saturday)
    $dayOfWeek = $dateTime->format('w');

    // Check if the day is Saturday (6) or Sunday (0)
    return ($dayOfWeek == 0 || $dayOfWeek == 6);
}

/**
 * @param int|null $week_view
 * @param string|null $date
 * @param bool $translations
 * @return string
 */
function generateHistoryPageUrlWithWeekViewAndDate(?int $week_view = null, ?string $date = null, bool $translations = false): string
{
    global $url_lang;

    if ($date === null) {
        if (isset($_SESSION['day']) && isset($_SESSION['month']) && isset($_SESSION['year'])) {
            $dateObj  = new DateTime("{$_SESSION['year']}-{$_SESSION['month']}-{$_SESSION['day']}");
        } else {
            $dateObj  = new DateTime();
        }
        $date = $dateObj ->format('Y-m-d');
    }

    if ($week_view === null) {
        $week_view = $_SESSION['week_view'] ?? 1;
    }

    $day = date('d', strtotime((string) $date));
    $month = date('m', strtotime((string) $date));
    $year = date('Y', strtotime((string) $date));

    if ($translations) {
        return 'Zeiterfassung/Anwesenheiten/history/'.$week_view.'/'.$year.'/'.$month.'/'.$day;
    }
    return $url_lang . 'Zeiterfassung/Anwesenheiten/history/'.$week_view.'/'.$year.'/'.$month.'/'.$day;
}

/**
 * Calculate the number of months between two dates
 *
 * @param string $start_date
 * @param string $end_date
 * @return float
 * @throws Exception
 */
function calculateFullMonths(string $start_date, string $end_date): float
{
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);

    if ($start > $end) {
        return 0.0;
    }

    // Clone dates to avoid modifying original ones
    $start_clone = clone $start;
    $end_clone = clone $end;

    // Move to the 1st of both months for base month difference
    $start_clone->modify('first day of this month');
    $end_clone->modify('first day of this month');

    $diff = $start_clone->diff($end_clone);
    $months = $diff->y * 12 + $diff->m;

    // Now calculate the fractional part for the first and last month

    // Fraction for the start month
    $start_month_days = (int)$start->format('t');
    $start_day = (int)$start->format('d');
    $start_fraction = ($start_month_days - $start_day + 1) / $start_month_days;

    // Fraction for the end month
    $end_day = (int)$end->format('d');
    $end_month_days = (int)$end->format('t');
    $end_fraction = $end_day / $end_month_days;

    // If start and end are in the same month
    if ($months === 0) {
        return round(min(1.0, $end->diff($start)->days / $start_month_days), 2);
    }

    $total_months = $months - 1 + $start_fraction + $end_fraction;

    return round($total_months, 2);
}

/**
 * Function to check if leave request dates are valid within contract period
 *
 * @param int $contract_id
 * @param string $leave_start_date
 * @param string $leave_end_date
 * @return bool
 * @throws Exception
 */
function isLeaveRequestWithinContract(int $contract_id, string $leave_start_date, string $leave_end_date): bool
{
    // Query to fetch contract start and end date for the HiWi
    global $db;
    $result = $db->execute_query("SELECT contract_start_date, contract_end_date FROM time_tracking_contracts WHERE id = ?", [$contract_id]);

    if ($result->num_rows > 0) {
        $contract = $result->fetch_assoc();
        $contract_start_date = new DateTime($contract['contract_start_date']);
        $contract_end_date = new DateTime($contract['contract_end_date']);

        // Convert leave request dates to DateTime objects
        $leave_start_date = new DateTime($leave_start_date);
        $leave_end_date = new DateTime($leave_end_date);

        // Check if leave dates fall within the contract period
        if ($leave_start_date >= $contract_start_date && $leave_end_date <= $contract_end_date) {
            return true; // Leave dates are valid
        }
        return false; // Leave dates are outside the contract period

    }
    return false; // HiWi ID not found

}

/**
 * Validate time format (HH:MM)
 *
 * @param string $time
 * @return bool
 */
function validateTime(string $time): bool
{
    // Ensure the time is in HH:MM format
    return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time);
}

/**
 * Get German states mapping
 *
 * @return array<string, string>
 */
function getGermanStates(): array
{
    return [
        "BW" => "Baden-Württemberg",
        "BY" => "Bayern",
        "BE" => "Berlin",
        "BB" => "Brandenburg",
        "HB" => "Bremen",
        "HH" => "Hamburg",
        "HE" => "Hessen",
        "MV" => "Mecklenburg-Vorpommern",
        "NI" => "Niedersachsen",
        "NW" => "Nordrhein-Westfalen",
        "RP" => "Rheinland-Pfalz",
        "SL" => "Saarland",
        "SN" => "Sachsen",
        "ST" => "Sachsen-Anhalt",
        "SH" => "Schleswig-Holstein",
        "TH" => "Thüringen"
    ];
}

/**
 * Get working days configuration
 *
 * @return array<string, string>
 */
function getWorkingDays(): array
{
    return [
        'Mon' => vars('monday'),
        'Tue' => vars('tuesday'),
        'Wed' => vars('wednesday'),
        'Thu' => vars('thursday'),
        'Fri' => vars('friday')
    ];
}

/**
 * Convert working days array/string to readable string
 *
 * @param string|array<string>|null $workingDays
 * @return string
 */
function getWorkingDaysString(array|string|null $workingDays): string
{
    if (!$workingDays) {
        return '';
    }

    $workingDaysArray = $workingDays;
    if (is_string($workingDays)) {
        $workingDaysArray = explode(',', $workingDays);
    }

    if (!is_array($workingDaysArray)) {
        return '';
    }

    $working_day_config = getWorkingDays();
    $workingDaysString = '';

    foreach ($workingDaysArray as $day) {
        if (isset($working_day_config[trim($day)])) {
            $workingDaysString .= $working_day_config[trim($day)] . ', ';
        }
    }

    return rtrim($workingDaysString, ', ');
}

/**
 * Check if time range is partially in night hours (22:00 - 06:00)
 *
 * @param string $start
 * @param string $end
 * @return bool
 */
function isPartiallyInNightHours(string $start, string $end): bool
{
    // Convert times to timestamps (seconds since midnight)
    $startTime = strtotime($start);
    $endTime = strtotime($end);

    if ($startTime === false || $endTime === false) {
        return false;
    }

    // Define nighttime boundaries (22:00-23:59 and 00:00-05:59)
    $nightStart = strtotime("22:00");
    $nightEnd = strtotime("05:59:59");
    $midnightStart = strtotime("00:00");
    $midnightEnd = strtotime("23:59:59");

    // Handle cases where the end time is past midnight
    if ($endTime < $startTime) {
        $endTime = strtotime($end) + 86400; // Add 24 hours if end time is after midnight
    }

    if ($endTime >= $startTime) {
        return (
            // Overlaps with evening night hours (22:00-23:59)
            ($startTime >= $nightStart && $startTime <= $midnightEnd) ||
            ($endTime >= $nightStart && $endTime <= $midnightEnd) ||
            ($startTime <= $nightStart && $endTime >= $nightStart) ||

            // Overlaps with morning night hours (00:00-05:59)
            ($startTime >= $midnightStart && $startTime <= $nightEnd) ||
            ($endTime >= $midnightStart && $endTime <= $nightEnd) ||
            ($startTime <= $nightEnd && $endTime >= $nightEnd)
        );
    }
    // Case 2: Overnight shift (start > end) - crosses midnight
    else {
        return (
            // Start time is in evening night hours (22:00-23:59)
            ($startTime >= $nightStart) ||
            // End time is in morning night hours (00:00-05:59)
            ($endTime <= $nightEnd) ||
            // Shift spans the entire night period
            ($startTime <= $nightStart && $endTime >= $nightEnd)
        );
    }
}

/**
 * Calculate weekly hours for a given date
 *
 * @param string $date
 * @param bool $isEdit
 * @return float
 * @throws Exception
 */
function calculateWeeklyHours(string $date, bool $isEdit = false): float
{
    global $userdata, $db;

    $monday = date('Y-m-d', strtotime('monday this week', strtotime($date)));
    $sunday = date('Y-m-d', strtotime('sunday this week', strtotime($date)));

    $query = "SELECT date, working_hour FROM time_tracking_working_hours 
          WHERE username = ? AND contract_id = ? 
          AND date BETWEEN ? AND ?";

    $params = [$userdata['username'], $_SESSION['contract_id'], $monday, $sunday];

    if ($isEdit) {
        $query .= " AND date != ?";
        $params[] = $date;
    }

    $result = $db->execute_query($query, $params);
    $workHours = $result->fetch_all(MYSQLI_ASSOC);

    $totalHours = 0.0;
    foreach ($workHours as $entry) {
        if (!is_array($entry) || !isset($entry['working_hour'])) {
            continue;
        }
        $workingHour = parseTimingString($entry['working_hour']);
        $breakHour = extractBreakTime($workingHour);
        $workTime = extractTimeRanges($workingHour);
        $totalHours += calculateTotalHours($workTime) - calculateTotalHours($breakHour);
    }

    return $totalHours;
}

/**
 * Check if date is after flexible period
 *
 * @param int $daysBehind
 * @param string $checkDate
 * @return bool
 * @throws Exception
 */
function isDateAfterFlexiblePeriod(int $daysBehind, string $checkDate): bool
{
    // Today's date as a reference date
    $reference = new DateTime();

    // Subtract X days from the reference date
    $reference->modify("-$daysBehind days");

    // Convert the check date to DateTime
    $check = new DateTime($checkDate);

    // Return true if checkDate is after the calculated date
    return $check > $reference;
}

/**
 * Check if copy is allowed from previous week
 *
 * @param int $daysBehind
 * @param string $checkDate
 * @return bool
 * @throws Exception
 */
function isCopyAllowedFromPreviousWeek(int $daysBehind, string $checkDate): bool
{
    // Check if copy is restricted from flexible edit days
    $mondayTimestamp = strtotime('monday this week', strtotime($checkDate));
    $sundayTimestamp = strtotime('sunday this week', strtotime(date('Y-m-d')));

    if (!$mondayTimestamp || !$sundayTimestamp) {
        return false;
    }

    $monday = date('Y-m-d', $mondayTimestamp);
    $sunday = date('Y-m-d', $sundayTimestamp);

    return ($monday <= $sunday) && (isDateAfterFlexiblePeriod($daysBehind, $checkDate));
}

/**
 * Get HiWi configurations with date ranges
 *
 * @param int $contract_id
 * @return array<int, array<string, mixed>>
 * @throws Exception
 */
function getContractConfigurations(int $contract_id): array
{
    global $db;
    $result = $db->execute_query("SELECT * FROM time_tracking_contracts WHERE id = ?", [$contract_id]);
    $contract = $result->fetch_assoc();

    if (!is_array($contract) || empty($contract)) {
        return [];
    }

    $contractStart = new DateTime($contract['contract_start_date']);
    $contractEnd = new DateTime($contract['contract_end_date']);

    $result = $db->execute_query("SELECT * FROM time_tracking_scheduled_edits WHERE contract_id = ? AND applied = 1 ORDER BY effective_date", [$contract_id]);
    $scheduledEdits = $result->fetch_all(MYSQLI_ASSOC);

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

/**
 * Get configuration that matches a specific date from configurations array
 *
 * @param string $date Date to check (YYYY-MM-DD format)
 * @param array<int, array<string, mixed>> $configurations Array of configuration objects with start_date and end_date
 * @return array<string, mixed> Configuration array that matches the date, or first configuration if none match
 * @throws Exception If date parsing fails
 */
function getConfigurationByDate(string $date, array $configurations): array
{
    if (empty($configurations)) {
        return [];
    }

    $checkDate = new DateTime($date);

    foreach ($configurations as $configuration) {
        if (!isset($configuration['start_date'], $configuration['end_date'])) {
            continue;
        }

        $start = new DateTime($configuration['start_date']);
        $end = new DateTime($configuration['end_date']);

        if ($checkDate >= $start && $checkDate <= $end) {
            return $configuration;
        }
    }

    // Return first configuration if no match found
    return reset($configurations);
}


/**
 * Format contract field values for display based on field type
 *
 * @param string $key Field name/key
 * @param mixed $value Field value to format
 * @return string Formatted value for display
 * @throws Exception If date parsing fails
 */
function getContractFieldValue(string $key, mixed $value): string
{
    if ($value === null) {
        return '';
    }

    $chairs = getChairsList();
    $state = getGermanStates();

    switch ($key) {
        case 'eu_project':
        case 'working_on_weekend':
        case 'working_on_public_holidays':
        case 'working_at_night':
        case 'extra_hours_allowed':
            $boolValue = (int) $value === 1;
            return $boolValue ? vars('yes', 'en') : vars('no', 'en');
        case 'chair':
            if (is_string($value) && isset($chairs[$value])) {
                return $chairs[$value];
            }
            return (string) $value;
        case 'responsible_person_user_id':
            if (is_numeric($value)) {
                return getFullNameByUserId((int) $value);
            }
            return (string) $value;
        case 'working_day_per_week':
            return $value . ' ' . vars('days', 'en');
        case 'working_hours':
            return $value . ' ' . vars('hours', 'en');
        case 'state':
            if (is_string($value) && isset($state[$value])) {
                return $state[$value];
            }
            return (string) $value;
        case 'working_days':
            return getWorkingDaysString($value);
        case 'start_date':
        case 'end_date':
            $timestamp = strtotime((string) $value);
            if ($timestamp === false) {
                return (string) $value;
            }
            return date('d.m.Y', $timestamp);
        default:
            return (string) $value;
    }
}

/**
 * Generate localized date text based on user language
 *
 * @param string $date Date string to format
 * @return string Formatted date text in user's language
 * @throws RuntimeException If global user_lang is not set
 */
function generate_date_text(string $date): string
{
    global $user_lang;

    // Alternative implementation using IntlDateFormatter (commented out in original)
    /*
    $locale = 'en_US';
    $timezone = 'America/New_York';
    $pattern = 'MMMM d';

    if ($user_lang === 'de') {
        $locale = 'de_DE';
        $timezone = 'Europe/Berlin';
        $pattern = 'd. MMMM';
    }

    $formatter = new IntlDateFormatter(
        $locale,
        IntlDateFormatter::NONE,
        IntlDateFormatter::NONE,
        $timezone,
        IntlDateFormatter::GREGORIAN,
        $pattern
    );

    $dateTime = new DateTime($date);
    $result = $formatter->format($dateTime);

    return $result !== false ? $result : $date;
    */

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return $date; // Return original if parsing fails
    }
    $day = date('j', $timestamp);
    $monthShort = vars(date('M', $timestamp));

    return $user_lang === 'de'
        ? "$day. $monthShort"
        : "$monthShort $day";
}

function fetchWorkingHours(int $contract_id, string $date): mysqli_result|bool
{
    global $db, $userdata;
    $query = "SELECT * FROM time_tracking_working_hours WHERE username = ? AND contract_id = ? AND date = ?";
    return $db->execute_query($query, [$userdata['username'],$contract_id,$date]);
}

/**
 * Formats a date string safely with error handling
 *
 * @param mixed $dateString Date string to format (can be null)
 * @param string $format Desired output format (default 'Y-m-d')
 * @return string|null Formatted date or null if invalid
 */
function safe_format_date(mixed $dateString, string $format = 'Y-m-d'): ?string
{
    if ($dateString === null) {
        return null;
    }

    $timestamp = strtotime((string) $dateString);

    return $timestamp !== false ? date($format, $timestamp) : null;
}


/**
 * Validates if adding a new contract exceeds the 6-year total employment limit for a student.
 * Implements a "merge intervals" algorithm to correctly calculate total duration across all contracts.
 *
 * @param string $username The ID of the student.
 * @param string $newContractStartDate The start date of the proposed new contract (e.g., '2024-10-01').
 * @param string $newContractEndDate The end date of the proposed new contract (e.g., '2025-09-30').
 * @throws Exception
 */
function validateTotalEmploymentDuration(string $username, string $newContractStartDate, string $newContractEndDate, ?int $edit_id = null): bool
{
    // --- Step 1: Fetch ALL existing contracts for the student ---
    // IMPORTANT: We do NOT filter by "active = 1". We need all past and present contracts.
    global $db;
    $query = "SELECT contract_start_date, contract_end_date FROM time_tracking_contracts WHERE username = ? AND active = 1";
    $params = [$username];
    if ($edit_id !== null) {
        $query .= " AND id != ?";
        $params[] = $edit_id;
    }
    $result = $db->execute_query(
        $query,
        $params
    );

    $contracts = $result->fetch_all(MYSQLI_ASSOC);

    // --- Step 2: Add the proposed new contract to the list for validation ---
    $contracts[] = [
        'contract_start_date' => $newContractStartDate,
        'contract_end_date' => $newContractEndDate
    ];

    if (count($contracts) < 1) {
        //        return ['isValid' => true, 'message' => 'No contracts to validate.'];
        return false;
    }

    // --- Step 3: Sort all intervals by their start date ---
    usort($contracts, fn ($a, $b) => strtotime((string) $a['contract_start_date']) <=> strtotime((string) $b['contract_start_date']));

    // --- Step 4: Merge the overlapping intervals ---
    $mergedIntervals = [];
    $currentMerge = null;

    foreach ($contracts as $contract) {
        $startDate = new DateTime($contract['contract_start_date']);
        // Add 1 day to the end date to make the interval inclusive. e.g., 2020-12-31 becomes 2021-01-01 for calculations.
        $endDate = (new DateTime($contract['contract_end_date']))->modify('+1 day');

        if ($currentMerge === null) {
            // This is the first interval
            $currentMerge = ['start' => $startDate, 'end' => $endDate];
        } else {
            // Compare with the last merged interval
            if ($startDate < $currentMerge['end']) {
                // There is an overlap, extend the current merged interval if necessary
                if ($endDate > $currentMerge['end']) {
                    $currentMerge['end'] = $endDate;
                }
            } else {
                // No overlap, this is a new interval. Finalize the previous one and start a new one.
                $mergedIntervals[] = $currentMerge;
                $currentMerge = ['start' => $startDate, 'end' => $endDate];
            }
        }
    }
    // Add the last processed interval
    if ($currentMerge !== null) {
        $mergedIntervals[] = $currentMerge;
    }

    // --- Step 5: Calculate the total duration from the merged intervals ---
    $totalDurationInSeconds = 0;
    foreach ($mergedIntervals as $interval) {
        $diff = $interval['end']->getTimestamp() - $interval['start']->getTimestamp();
        $totalDurationInSeconds += $diff;
    }

    // --- Step 6: Validate against the 6-year limit ---
    // 6 years * 365.25 days (to account for leap years) * 24 hours * 60 minutes * 60 seconds
    $sixYearsInSeconds = 6 * 365.25 * 24 * 60 * 60;

    if ($totalDurationInSeconds > $sixYearsInSeconds) {
        $totalDays = round($totalDurationInSeconds / (24 * 60 * 60));
        //        return [
        //            'isValid' => false,
        //            'message' => "Validation Failed: With this new contract, the student's total employment duration would be approximately {$totalDays} days, which exceeds the 6-year limit."
        //        ];
        return true;
    }

    //    return [
    //        'isValid' => true,
    //        'message' => 'Total employment duration is within the 6-year limit.'
    //    ];
    return false;
}

/**
 * Calculate total working hours from time entries
 *
 * @param array<int, array{start_time: string, end_time: string, break_start_time: string, break_end_time: string}> $timeEntries Array of time entries with 'start_time', 'end_time', 'break_start_time', and 'break_end_time'
 * @return float|int Total working hours
 */
function calculateTotalWorkingHours(array $timeEntries): float|int
{
    $total_hours = 0;

    foreach ($timeEntries as $entry) {
        $start_ts = strtotime((string) $entry['start_time']);
        $end_ts = strtotime((string) $entry['end_time']);

        // Calculate worked hours without breaks
        $diff = $end_ts - $start_ts;
        $hours = $diff / 3600; // Convert seconds to hours

        // Check for breaks and subtract break time
        if ($entry['break_start_time'] && $entry['break_end_time']) {
            $break_start_ts = strtotime((string) $entry['break_start_time']);
            $break_end_ts = strtotime((string) $entry['break_end_time']);
            $break_diff = ($break_end_ts - $break_start_ts) / 3600; // Convert break time to hours
            $hours -= $break_diff; // Subtract break hours
        }

        $total_hours += $hours;
    }

    return $total_hours;
}

/**
 * Calculate the maximum continuous break time from time entries
 *
 * @param array<int, array{start_time: string, end_time: string, break_start_time: string, break_end_time: string}> $timeEntries Array of time entries with 'start_time', 'end_time', 'break_start_time', and 'break_end_time'
 * @return float|int Maximum continuous break time in hours
 */
function calculateMaxContinuousBreakTime(array $timeEntries): float|int
{
    // Sort time entries by start_time to ensure proper chronological order
    usort($timeEntries, function ($a, $b) {
        $start_a = strtotime((string) $a['start_time']);
        $start_b = strtotime((string) $b['start_time']);
        return $start_a - $start_b;
    });

    $max_break_time = 0;

    // Check individual break times within entries
    foreach ($timeEntries as $entry) {
        if ($entry['break_start_time'] && $entry['break_end_time']) {
            $break_start_ts = strtotime((string) $entry['break_start_time']);
            $break_end_ts = strtotime((string) $entry['break_end_time']);
            $break_diff = ($break_end_ts - $break_start_ts) / 3600; // Convert break time to hours

            if ($break_diff > $max_break_time) {
                $max_break_time = $break_diff;
            }
        }
    }

    // Check break time between consecutive entries
    if (count($timeEntries) > 1) {
        for ($i = 0; $i < count($timeEntries) - 1; $i++) {
            $current_end = strtotime((string) $timeEntries[$i]['end_time']);
            $next_start = strtotime((string) $timeEntries[$i + 1]['start_time']);

            if ($next_start > $current_end) {
                $break_diff = ($next_start - $current_end) / 3600; // Convert to hours

                if ($break_diff > $max_break_time) {
                    $max_break_time = $break_diff;
                }
            }
        }
    }

    return $max_break_time;
}

/** Calculate the total break time from time entries
 *
 * @param array<int, array{start_time: string, end_time: string, break_start_time: string, break_end_time: string}> $timeEntries Array of time entries with 'break_start_time' and 'break_end_time'
 * @return float|int Total break time in hours
 */
function calculateTotalBreakTime(array $timeEntries): float|int
{
    $total_break_time = 0;

    foreach ($timeEntries as $entry) {
        if ($entry['break_start_time'] && $entry['break_end_time']) {
            $break_start_ts = strtotime((string) $entry['break_start_time']);
            $break_end_ts = strtotime((string) $entry['break_end_time']);
            $break_diff = ($break_end_ts - $break_start_ts) / 3600; // Convert break time to hours
            $total_break_time += $break_diff;
        }
    }

    return $total_break_time;
}

/**
 * Calculate the total break time between entries
 *
 * @param array<int, array{start_time: string, end_time: string, break_start_time: string, break_end_time: string}> $timeEntries Array of time entries with 'start_time' and 'end_time'
 * @return float|int Total break time in hours
 */
function calculateBreakTimeBetweenEntries(array $timeEntries): float|int
{
    $break_time_between = 0;

    if (count($timeEntries) > 1) {
        for ($i = 0; $i < count($timeEntries) - 1; $i++) {
            $current_end = strtotime((string) $timeEntries[$i]['end_time']);
            $next_start = strtotime((string) $timeEntries[$i + 1]['start_time']);

            if ($next_start > $current_end) {
                $break_diff = ($next_start - $current_end) / 3600; // Convert to hours
                $break_time_between += $break_diff;
            }
        }
    }

    return $break_time_between;
}

/**
 * Calculate total break time including breaks between time entries
 *
 * @param array<int, array{start_time: string, end_time: string, break_start_time: string, break_end_time: string}> $timeEntries Array of time entries with 'start_time', 'end_time', 'break_start_time', and 'break_end_time'
 * @return float|int Total break time in hours
 */
function calculateBreakIncludeingBetweenTime(array $timeEntries): float|int
{
    $total_break_time = 0;

    usort($timeEntries, function ($a, $b) {
        $start_a = strtotime((string) $a['start_time']);
        $start_b = strtotime((string) $b['start_time']);
        return $start_a - $start_b;
    });

    // Calculate break time
    $total_break_time += calculateTotalBreakTime($timeEntries);
    // Calculate break time between entries
    $total_break_time += calculateBreakTimeBetweenEntries($timeEntries);


    return $total_break_time;
}

/**
 * @param array<int, array{
 *     start_time: string,
 *     end_time: string,
 *     break_start_time?: string|null,
 *     break_end_time?: string|null
 * }> $timeEntries
 * @return array<int, array{
 *     type: 'worked_hour'|'break',
 *     start: string,
 *     end: string,
 *     duration: float
 * }>
 */
function buildTimeLineWithBreaks(array $timeEntries): array
{
    $timeline = [];

    // Sort entries by start_time
    usort($timeEntries, fn (array $a, array $b): int => strtotime((string)$a['start_time']) <=> strtotime((string)$b['start_time']));

    $entryCount = count($timeEntries);

    for ($i = 0; $i < $entryCount; $i++) {
        $entry = $timeEntries[$i];

        if (!empty($entry['break_start_time']) && !empty($entry['break_end_time'])) {
            // Worked time before break
            $timeline[] = buildSegment('worked_hour', $entry['start_time'], $entry['break_start_time']);

            // Break period
            $timeline[] = buildSegment('break', $entry['break_start_time'], $entry['break_end_time']);

            // Worked time after break
            $timeline[] = buildSegment('worked_hour', $entry['break_end_time'], $entry['end_time']);
        } else {
            // No explicit break
            $timeline[] = buildSegment('worked_hour', $entry['start_time'], $entry['end_time']);
        }

        // Break between entries
        if ($i < $entryCount - 1) {
            $currentEnd = strtotime((string)$entry['end_time']);
            $nextStart = strtotime((string)$timeEntries[$i + 1]['start_time']);

            if ($nextStart > $currentEnd && $nextStart && $currentEnd) {
                $timeline[] = buildSegment(
                    'break',
                    date('H:i', $currentEnd),
                    date('H:i', $nextStart)
                );
            }
        }
    }

    return $timeline;
}

/**
 * Build a time segment array with type, start, end, and duration in hours
 *
 * @param 'worked_hour'|'break' $type
 * @param string $start
 * @param string $end
 * @return array{
 *     type: 'worked_hour'|'break',
 *     start: string,
 *     end: string,
 *     duration: float
 * }
 */
function buildSegment(string $type, string $start, string $end): array
{
    $startTs = strtotime($start);
    $endTs = strtotime($end);
    $duration = ($endTs - $startTs) / 3600;

    return [
        'type' => $type,
        'start' => $start,
        'end' => $end,
        'duration' => round($duration, 2)
    ];
}
