<?php

namespace koinon\time_tracking\views;

use DateTime;
use Exception;
use Form;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\enums\LeaveStatusEnum;

class TimeTrackingCalendarView
{
    /**
     * Render the contracts' dropdown.
     *
     * @param list<TimeTrackingContractDTO> $contracts List of contracts to render.
     */
    public function renderContracts(array $contracts): void
    {
        echo '<div class="contract d-flex justify-content-end">';
        $form = new Form();
        $form->initialize(generateHistoryPageUrlWithWeekViewAndDate(), 'contract', 'post');
        $options = [];
        foreach ($contracts as $contract) {
            $options[$contract->id] = date("d M Y", strtotime((string) $contract->contractStartDate)) . ' to ' . date("d M Y", strtotime((string) $contract->contractEndDate)) . ' | ' . createComprehensibleTime($contract->workingHours) . ' / ' . vars("week");
        }
        $form->select('select_contract', $options, $_SESSION['contract_id']);
        $form->transact(vars('select'));
        echo '</div>';
    }

    /**
     * Render the calendar view for the history page.
     *
     * @param string $url_lang The base URL for language-specific links.
     * @param list<TimeTrackingContractDTO> $activeContracts List of active contracts.
     * @param string $currentDate The current date in 'Y-m-d' format.
     * @param int $week_view The week view mode (1 for week, 0 for month).
     * @param array<string, mixed> $calendar_data Data required for rendering the calendar.
     * @throws Exception
     */
    public function render(string $url_lang, array $activeContracts, string $currentDate, int $week_view, array $calendar_data): void
    {
        global $config;

        echo '<div class="container">';

        // Show render contracts
        if (count($activeContracts) > 1) {
            $this->renderContracts($activeContracts);
        }

        $configurations = $calendar_data['configuration'];
        $configuration = getConfigurationByDate($currentDate, $configurations);

        $flexiblePeriodDays = $calendar_data['flexible_edit_period_days'];
        $workingOnWeekend = $configuration['working_on_weekend'];
        $workingOnPublicHolidays = $configuration['working_on_public_holidays'];

        echo '<h1>' . vars("week_history") . '</h1>';

        if (!isDateAfterFlexiblePeriod($flexiblePeriodDays, $currentDate)) {
            echo '<div class="alert alert-info" role="alert">'.sprintf(vars('flexible_period_notice'), $flexiblePeriodDays).'</div>';
        }

        $month_and_year_text =  vars(date('M', strtotime($currentDate))). " ".date('Y', strtotime($currentDate));
        $today_url = generateHistoryPageUrlWithWeekViewAndDate($week_view, date('Y-m-d'));

        echo "<div class='d-flex flex-sm-row flex-column justify-content-between align-items-center mt-3'>";
        echo "<div class='mx-2 d-flex justify-content-between' style='font-size: 20px; font-weight: bold'>";
        echo "<span>".$month_and_year_text."</span>";
        echo "<button type='button' class='btn btn-light' style='margin-left: 1rem;' onclick='window.location.href=\"".$today_url."\"'>".vars('today')."</button>";

        echo '</div>';
        echo '<div class="d-flex flex-sm-row flex-column justify-content-between">';

        if ($week_view == 1) {
            $week_selected = 'selected';
            $month_selected = '';
        } else {
            $week_selected = '';
            $month_selected = 'selected';
        }

        $startDate = new DateTime($calendar_data['start']);
        $endDate = new DateTime($calendar_data['end']);
        $previous_url = $calendar_data['previous_url'];
        $next_url = $calendar_data['next_url'];

        echo "<select class='form-select' onchange='changeWeekView(this)'>
                <option value='1' ".$week_selected.">".vars('week')."</option>
                <option value='0' ".$month_selected.">".vars('month')."</option>
              </select>";

        echo '<div class="d-flex justify-content-between align-items-center">';
        echo '<button type="button" class="btn btn-light mx-1" data-bs-toggle="tooltip" data-bs-placement="top" title="'.vars('prev').'" onclick="window.location.href = \''.$previous_url.'\'"><span class="glyphicon glyphicon-chevron-left"></span></button> ';
        echo '<div class="text-nowrap px-2 fw-bold">';
        echo $startDate->format('d.m.Y') . ' - ' . $endDate->format('d.m.Y');
        echo '</div>';
        echo ' <button type="button" class="btn btn-light mx-1" data-bs-toggle="tooltip" data-bs-placement="top" title="'.vars('next').'" onclick="window.location.href = \''.$next_url.'\'"><span class="glyphicon glyphicon-chevron-right"></span></button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        $config['js'] = $config['js'] . ' <script>
                function changeWeekView(e) {
                    window.location.href = "' . $url_lang . 'Zeiterfassung/Anwesenheiten/history/" + e.value + "/' . date('Y', strtotime($currentDate)) . '/' . date('m', strtotime($currentDate)) . '/' . date('d', strtotime($currentDate)) . '";
                }
            </script>';

        echo '<div class="alert alert-secondary" role="alert">'.$calendar_data["statistic_details"].'</div>';

        if ($week_view == 1 && isCopyAllowedFromPreviousWeek($flexiblePeriodDays, $currentDate)) {
            $config['js'] .= " <script>
                document.addEventListener(\"DOMContentLoaded\", function () {
                    let tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle=\"tooltip\"]'));
                    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
                        new bootstrap.Tooltip(tooltipTriggerEl);
                    });
                });
            </script>";
            echo '<form action="' . $url_lang . 'Zeiterfassung/Anwesenheiten/copy" method="post" class="d-flex justify-content-end mb-3">
                    <input type="hidden" id="date" name="date" value="' . $currentDate . '" >
                    <button type="submit" class="btn btn-primary"><span class="glyphicon glyphicon-duplicate" aria-hidden="true"></span> ' . vars("copy_hours_previous_week") . '</a></button>
                    <div class="d-flex align-items-center fs-3 mx-2" data-bs-toggle="tooltip" data-bs-placement="top" title="'.vars("copy_hours_help").'">
                      <span class="glyphicon glyphicon-question-sign"></span>
                    </div>
                  </form>';
        }
        echo '<div class="custom">';

        $currentYear = (new DateTime($currentDate))->format('Y');
        $region = $calendar_data['region'] ?? 'BY';
        $holidays = getHolidays($currentYear, $region);
        $contract_start_date = $_SESSION['contract_start_date'];

        $leaveRequests = $calendar_data['leave_requests'];
        $existing_data = $calendar_data['existing_data'];
        if ($week_view == 0) {
            // Month view
            $firstDayOfMonth = new DateTime($calendar_data['start']);

            // Fetch holidays for the month
            $holidaysForMonth = array_filter($holidays, fn ($holidayDate): bool => $holidayDate >= $calendar_data['start'] && $holidayDate <= $calendar_data['end'], ARRAY_FILTER_USE_KEY);

            // Fetch attendance data for the month
            $attendanceData = [];
            foreach ($calendar_data['dates'] as $date) {
                $working_hour_data = getSubarrayByDate($calendar_data['existing_data'], $date);
                if ($working_hour_data) {
                    $time = parseTimingString($working_hour_data[0]['working_hour']);
                    $attendanceData[$date] = '<div class="existing-hours rounded-rectangle-bar"><span class="glyphicon glyphicon-time"></span>  ' . $time[0]['start_time'] . ' - ' . $time[0]['end_time'] . '</div>';
                } else {
                    $attendanceData[$date] = '<div class="no-data rounded-rectangle-bar">'.vars('no_data').'</div>';
                }
            }


            echo '<div class="month-grid">';
            echo '<div class="day-header">Mon</div><div class="day-header">Tue</div><div class="day-header">Wed</div><div class="day-header">Thu</div><div class="day-header">Fri</div><div class="day-header">Sat</div><div class="day-header">Sun</div>';

            // Add empty boxes for days before the 1st of the month
            $emptyDays = $firstDayOfMonth->format('N') - 1;
            for ($i = 0; $i < $emptyDays; $i++) {
                echo '<div class="day-box empty"></div>';
            }

            foreach ($calendar_data['dates'] as $date) {
                $configuration = getConfigurationByDate($date, $configurations);
                $workingOnPublicHolidays = $configuration['working_on_public_holidays'];
                $workingOnWeekend = $configuration['working_on_weekend'];
                $tomorrow = date('Y-m-d', strtotime('+1 day'));
                $holiday = '';
                $existing = $attendanceData[$date] ?? vars('no_data'); // Pre-fetched attendance data
                $leaveStatus = '';

                if (array_key_exists($date, $holidaysForMonth)) {
                    $holiday = $holidaysForMonth[$date];
                }

                // Check if there's a leave request that covers this date
                $can_add_hours = true;
                if (array_key_exists($date, $leaveRequests)) {
                    $leaveRequest = $leaveRequests[$date];
                    $can_add_hours = false;
                    if ($leaveRequest['leave_status'] == 0) {
                        $leaveStatus = '<div class="applied-leave rounded-rectangle-bar"><span class="glyphicon glyphicon-hourglass"></span> ' . vars('leave_applied') . '</div>';
                    } elseif ($leaveRequest['leave_status'] == 1) {
                        $leaveStatus = '<div class="approved-leave rounded-rectangle-bar"><span class="glyphicon glyphicon-ok-sign"></span> ' . vars('leave_approved') . '</div>';
                    } elseif ($leaveRequest['leave_status'] == 2) {
                        $can_add_hours = true;
                        $leaveStatus = '<div class="rejected-leave rounded-rectangle-bar"><span class="glyphicon glyphicon-remove-sign"></span> ' . vars('leave_rejected') . '</div>';
                    }
                }

                if (!isDateAfterFlexiblePeriod($flexiblePeriodDays, $date)) {
                    $can_add_hours = false;
                }

                echo '<div class="day-box ' . ($date == $currentDate ? 'today-elevate' : '') . '">
        <form action="" method="post" style="display: flex; justify-content: center; align-items: center; margin-bottom: 10px; flex-direction: column;">
        <input type="date" id="today" name="today" value="' . $date . '" style="display: none;">
           <button type="button" class="containerBtn" onclick="window.location.href = \'' . generateHistoryPageUrlWithWeekViewAndDate($week_view, $date) . '\'">
            <p class="day-date">' . date('j', strtotime((string)$date)) . '</p>';
                if (!empty($holiday)) {
                    echo '<p class="day-date holiday-color">' . $holiday . '</p>';
                    if ($workingOnPublicHolidays) {
                        echo $attendanceData[$date] ?? vars('no_data');
                    }
                } elseif ($leaveStatus !== '' && $leaveStatus !== '0') {
                    // Display leave status (no add hours button for approved or applied leaves)
                    echo $leaveStatus;
                } else {
                    echo $existing;
                }
                echo '</button></form>';

                $add_hours_on_holiday = empty($holiday) || $workingOnPublicHolidays;
                $add_hours_on_weekend = !isWeekend($date) || $workingOnWeekend;

                // Show the "Add Hours" button only if certain conditions are met
                if ($add_hours_on_holiday && $can_add_hours && $date < $tomorrow && $add_hours_on_weekend && $date >= $contract_start_date) {
                    echo '<form action="' . $url_lang . 'Zeiterfassung/Anwesenheiten/" method="post">
            <input type="date" id="dateDay" name="date" value="' . $date . '" style="display: none;">
            <button type="submit" class="btn add-hours-button btn-primary" style="margin-top: 10%">
                <span class="glyphicon glyphicon-plus" aria-hidden="true"></span>
            </button>
        </form>';
                }

                echo '</div>';
            }

            echo '</div>'; // Close month-grid
        } else {
            // Week view
            // Fetch holidays for the week
            $holidaysForWeek = array_filter($holidays, fn ($holidayDate): bool => $holidayDate >= $calendar_data['start'] && $holidayDate <= $calendar_data['end'], ARRAY_FILTER_USE_KEY);

            // Fetch attendance data for the week
            $attendanceData = [];
            foreach ($calendar_data['dates'] as $date) {
                $working_hour_data = getSubarrayByDate($existing_data, $date);
                if ($working_hour_data) {
                    $time = parseTimingString($working_hour_data[0]['working_hour']);
                    $attendanceData[$date] = '<div class="existing-hours rounded-rectangle-bar"><span class="glyphicon glyphicon-time"></span>  ' . $time[0]['start_time'] . ' - ' . $time[0]['end_time'] . '</div>';
                } else {
                    $attendanceData[$date] = '<div class="no-data rounded-rectangle-bar">'.vars('no_data').'</div>';
                }
            }

            foreach ($calendar_data['dates'] as $date) {
                $configuration = getConfigurationByDate($date, $configurations);
                $workingOnPublicHolidays = $configuration['working_on_public_holidays'];
                $workingOnWeekend = $configuration['working_on_weekend'];
                $tomorrow = date('Y-m-d', strtotime('+1 day'));
                $holiday = '';
                $existing = $attendanceData[$date] ?? vars('no_data'); // Pre-fetched attendance data
                $leaveStatus = '';

                // Check for holidays
                if (array_key_exists($date, $holidaysForWeek)) {
                    $holiday = $holidaysForWeek[$date];
                }

                // Check if there's a leave request that covers this date
                $can_add_hours = true;
                if (array_key_exists($date, $leaveRequests)) {
                    $leaveRequest = $leaveRequests[$date];
                    $can_add_hours = false; // Don't allow adding hours if leave is applied or approved

                    if ($leaveRequest['leave_status'] == LeaveStatusEnum::Pending->value) {
                        $leaveStatus = '<div class="applied-leave rounded-rectangle-bar"><span class="glyphicon glyphicon-hourglass"></span> ' . vars('leave_applied') . '</div>';
                    } elseif ($leaveRequest['leave_status'] == LeaveStatusEnum::Approved->value) {
                        $leaveStatus = '<div class="approved-leave rounded-rectangle-bar"><span class="glyphicon glyphicon-ok-sign"></span> ' . vars('leave_approved') . '</div>';
                    } elseif ($leaveRequest['leave_status'] == LeaveStatusEnum::Rejected->value) {
                        $can_add_hours = true; // Allow adding hours for rejected leave
                        $leaveStatus = '<div class="rejected-leave rounded-rectangle-bar"><span class="glyphicon glyphicon-remove-sign"></span> ' . vars('leave_rejected') . '</div>';
                    }
                }

                if (!isDateAfterFlexiblePeriod($flexiblePeriodDays, $date)) {
                    $can_add_hours = false;
                }

                // Display the day box
                echo '<div class="day-box ' . ($date == $currentDate ? 'today-elevate' : '') . '">
<form action="" method="post" style="display: flex; justify-content: center; align-items: center; margin-bottom: 10px; flex-direction: column;">
<input type="date" id="today" name="today" value="' . $date . '" style="display: none;">
   <button type="button" class="containerBtn" onclick="window.location.href = \'' . generateHistoryPageUrlWithWeekViewAndDate($week_view, $date) . '\'">
    <p class="day-name">' . date('D', strtotime((string)$date)) . '</p>
    <p class="day-date">' . generate_date_text($date) . '</p>';

                // If it's a holiday
                if (!empty($holiday)) {
                    echo '<p class="day-date holiday-color">' . $holiday . '</p>';
                    if ($workingOnPublicHolidays) {
                        echo $attendanceData[$date] ?? vars('no_data');
                    }
                }
                // If it's a leave day (applied/approved/rejected)
                elseif ($leaveStatus !== '' && $leaveStatus !== '0') {
                    echo $leaveStatus;
                }
                // Otherwise, display attendance or no data message
                else {
                    echo $existing;
                }

                echo '</button></form>';

                $add_hours_on_holiday = empty($holiday) || $workingOnPublicHolidays;
                $add_hours_on_weekend = !isWeekend($date) || $workingOnWeekend;

                // Show the "Add Hours" button only if certain conditions are met
                if ($add_hours_on_holiday && $can_add_hours && $date < $tomorrow && $add_hours_on_weekend && $date >= $contract_start_date) {
                    echo '<form action="' . $url_lang . 'Zeiterfassung/Anwesenheiten/" method="post">
    <input type="date" id="dateDay" name="date" value="' . $date . '" style="display: none;">
    <button type="submit" class="btn add-hours-button btn-primary" style="margin-top: 10%">
        <span class="glyphicon glyphicon-plus" aria-hidden="true"></span>
    </button>
    </form>';
                }

                echo '</div>'; // Close day-box
            }
        }
        $tmp = new DateTime($currentDate);
        $working_hour_data = getSubarrayByDate($existing_data, $tmp->format('Y-m-d'));
        $time = [];
        if ($working_hour_data) {
            $time = parseTimingString($working_hour_data[0]['working_hour']);
        }

        // Check for holidays and leave requests
        $holiday = '';
        $leaveStatus = '';
        $disable_add_hours = false;

        // Check if the current date is a holiday
        if (array_key_exists($currentDate, $holidays)) {
            $holiday = $holidays[$currentDate];
        }

        if (array_key_exists($currentDate, $leaveRequests)) {
            $leaveRequest = $leaveRequests[$currentDate];
            if ($leaveRequest['leave_status'] == LeaveStatusEnum::Pending->value) {
                $disable_add_hours = true;
                $leaveStatus = '<div class="applied-leave rounded-rectangle-bar p-1"><span class="glyphicon glyphicon-hourglass"></span> ' . vars('leave_applied') . '</div>';
            } elseif ($leaveRequest['leave_status'] == LeaveStatusEnum::Approved->value) {
                $disable_add_hours = true;
                $leaveStatus = '<div class="approved-leave rounded-rectangle-bar p-1"><span class="glyphicon glyphicon-ok-sign"></span> ' . vars('leave_approved') . '</div>';
            } elseif ($leaveRequest['leave_status'] == LeaveStatusEnum::Rejected->value) {
                $leaveStatus = '<div class="rejected-leave rounded-rectangle-bar p-1"><span class="glyphicon glyphicon-remove-sign"></span> ' . vars('leave_rejected') . '</div>';
            }
        }

        echo '<div class="day-info-card bg-white border p-3 w-100 my-4 text-center d-flex flex-column flex-sm-row justify-content-between">
                    <div class="col-sm-2 d-flex flex-column justify-content-center align-items-center" style="border-right:1px solid #ddd;">
                        <div style="font-size: xxx-large; margin-top: 40px">' . date('d', strtotime($currentDate)) . '</div>
                        <div class="day-date" style="margin-bottom: 40px">' . date('M Y', strtotime($currentDate)) . '</div>
                    </div>
                    <div class="col-sm-6">
                        <table style="width: 100%; margin-top: 5%;">
                          <thead class="border-bottom">
                          <th class="thCustom" >' . vars("today_time") . '</th>
                          <th class="thCustom">' . vars("break") . '</th>
                          </thead>
                          <tbody>';

        if ($holiday) {
            if ($workingOnPublicHolidays && $time) {
                foreach ($time as $t) {
                    $range = $t['start_time'] . ' - ' . $t['end_time'];
                    $range2 = $t['break_start_time'] . ' - ' . $t['break_end_time'];
                    echo '<tr style="height: 3rem"><td>' . $range . '</td><td>' . ($range2 === ' - ' ? vars('no_data') : $range2) . '</td></tr>';
                }
            }
            echo '<tr><td rowspan="5" colspan="2" style="text-align: center;font-size: large;height: 11rem;"><p class="day-date holiday-color p-2"><span class="glyphicon glyphicon-calendar"></span> ' . $holiday . '</p></td></tr>';
        } elseif ($leaveStatus !== '' && $leaveStatus !== '0') {
            echo '<tr><td rowspan="5" colspan="2" style="text-align: center;font-size: large;height: 11rem">' . $leaveStatus . '</td></tr>';
        } elseif ($time) {
            foreach ($time as $t) {
                $range = $t['start_time'] . ' - ' . $t['end_time'];
                $range2 = $t['break_start_time'] . ' - ' . $t['break_end_time'];
                echo '<tr style="height: 3rem"><td>' . $range . '</td><td>' . ($range2 === ' - ' ? vars('no_data') : $range2) . '</td></tr>';
            }
        } else {
            echo '<tr><td rowspan="5" colspan="2" style="text-align: center;font-size: large;height: 11rem">' . vars("no_data") . '</td></tr>';
        }

        echo '</tbody></table></div>';

        $add_hours_on_holiday = empty($holiday) ? true : $workingOnPublicHolidays;
        $add_hours_on_weekend = isWeekend($currentDate) ? $workingOnWeekend : true;
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        // Edit Hours button (disabled if no time data, or if holiday/leave conditions apply)
        echo '<div class="col-sm-2" style="border-left:1px solid #ddd; display: flex; flex-direction: column; align-items: center; justify-content: center;">
   <form action="' . $url_lang . 'Zeiterfassung/Anwesenheiten/edit" method="post" style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            <input type="hidden" name="editHours" value="true" />
            <input type="hidden" id="today" name="today" value="' . $currentDate . '" >
     <button type="submit" class="btn btn-primary" style="margin-top: 20px;"';
        if (!$time || !$add_hours_on_holiday || !$add_hours_on_weekend || $currentDate >= $tomorrow || !isDateAfterFlexiblePeriod($flexiblePeriodDays, $currentDate)) {
            echo 'disabled';
        }
        echo '>' . vars("edit_hours") . '</a></button></form>';

        // Add Hours button (disabled if it's a holiday, weekend, leave applied/approved, future date, or contract hasn't started)
        echo '<form action="' . $url_lang . 'Zeiterfassung/Anwesenheiten/" method="post" style="width: 100%; display: flex; flex-direction: column; align-items: center; margin-top: 10px;">
            <input type="hidden" id="date" name="date" value="' . $currentDate . '" >
     <button type="submit" id="openPopup" class="btn btn-primary" ';
        if (!$add_hours_on_holiday || !$add_hours_on_weekend || $disable_add_hours || $currentDate >= $tomorrow || $currentDate < $contract_start_date || !isDateAfterFlexiblePeriod($flexiblePeriodDays, $currentDate)) {
            echo 'disabled';
        }
        echo ' style="margin-top: 10%">' . vars("add_hours") . '</a></button></form>';
        echo '</div></div>
</div>
</body>
<br />';

        echo "</div>";
    }

}
