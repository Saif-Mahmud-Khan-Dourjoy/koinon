<?php

namespace koinon\time_tracking\views;

use Exception;
use Form;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\enums\BreakDuration;
use PolyForm;
use Time;

class TimeTrackingAttendanceView
{
    /**
     * Renders the attendance form for adding working hours.
     *
     * @param string $url_lang The base URL for language-specific links.
     * @param string $file_url The URL for the file submission.
     * @param string $presence_url The URL for the presence overview.
     * @param string $date The date for which the working hours are being added.
     * @param list<TimeTrackingContractDTO> $contracts List of contracts to display in the dropdown.
     *
     * @return PolyForm The form object for rendering.
     * @throws Exception
     */
    public function render(string $url_lang, string $file_url, string $presence_url, string $date, array $contracts): PolyForm
    {
        $configurations = getContractConfigurations($_SESSION['contract_id']);
        $configuration = getConfigurationByDate($date, $configurations);
        $working_at_night = $configuration['working_at_night'];
        $extra_hours_allowed = $configuration['extra_hours_allowed'];
        $working_hour_per_week = $configuration['working_hours'];
        $working_on_weekend = $configuration['working_on_weekend'];
        //        $working_on_public_holidays = $configuration['working_on_public_holidays'];
        $working_hour = new PolyForm();
        $this->renderContracts($contracts, $url_lang, $file_url);


        echo '<div class="d-flex flex-row-reverse"><button type="button" class="btn btn-secondary mb-1" onclick="window.location.href=\'' . $presence_url . '\'"><span class="glyphicon glyphicon-calendar"></span> ' . vars('my_presence') . '</button></div>';

        echo '<h1>' . vars("add_hours") . '</h1><p>'.vars("add_working_hour_info").'</p><br><br><h2 class="text-center">';
        echo generate_date_text($date) . ' ' . vars('today_time');
        echo '</h2><br><br>';
        $working_hour->initialize($url_lang . $file_url, 'presence');
        $working_hour->input_hidden('date', date('Y-m-d', strtotime($date)));
        echo '<div class="workingHourContainer">';
        $working_hour->add((new Time('start_beginn'))->setHelpText('HH:MM')->setSize('col-lg-5 col-md-6')->setValidation(function ($value) {
            if ($value == 0) {
                return vars('enter_valid_time');
            }
            return 0;
        })->setRequired());

        $validEnd = function ($value) use ($date, $working_at_night, $extra_hours_allowed, $working_hour_per_week) {
            global $request;

            $start_beginn = $request['post']['start_beginn'];
            $end = $value;
            $start_break = $request['post']['start_break'];
            $end_break = $request['post']['end_break'];
            if (empty($start_beginn) || empty($end)) {
                return vars('enter_valid_time');
            }
            if (!validateTime($start_beginn) || !validateTime($end)) {
                return vars('enter_valid_time');
            }
            if (strtotime((string) $start_beginn) >= strtotime((string) $end)) {
                return vars('end_time_must_be_greater_than_start_time');
            }

            if (!$working_at_night && isPartiallyInNightHours($start_beginn, $end)) {
                return vars('night_hours_error');
            }
            $date = isset($request['post']['date']) ? date('Y-m-d', strtotime((string) $request['post']['date'])) : date('Y-m-d');
            // check if extra hours not allowed
            if (!$extra_hours_allowed) {
                $worked_hours_this_week = calculateWeeklyHours($date);
                $start_beginn_ts = strtotime((string) $start_beginn);
                $end_ts = strtotime((string) $end);
                $diff = $end_ts - $start_beginn_ts;
                $hours = $diff / 3600;
                if (($worked_hours_this_week + $hours) > $working_hour_per_week) {
                    return vars('extra_hours_not_allowed');
                }
            }

            // Format working and break hours
            $working_hours = "$start_beginn-$end";
            $break_hours = (validateTime($start_break) && validateTime($end_break)) ? "$start_break-$end_break" : null;
            $new_working_hours = "$working_hours,$break_hours,";
            $existing_and_new_working_hours = $new_working_hours;

            $result = fetchWorkingHours($_SESSION['contract_id'], $date);

            if ($result->num_rows > 0) {
                // Update existing entry
                $existing_data = $result->fetch_assoc();
                $existing_working_hours = $existing_data['working_hour'];

                $existing_and_new_working_hours = $existing_working_hours.$new_working_hours;

                // Check for time conflicts
                $time_ranges = parseTimingString($existing_working_hours);
                $resultArray = extractTimeRanges($time_ranges);
                foreach ($resultArray as $entry) {
                    if (checkTimeConflict($entry, $new_working_hours)) {
                        return vars('time_update_conflict');
                    }
                }
            }

            // NEW: Break validation based on working hours
            $total_working_hours = calculateTotalWorkingHours(parseTimingString($existing_and_new_working_hours));
            $maximum_continuous_break = calculateMaxContinuousBreakTime(parseTimingString($existing_and_new_working_hours));

            // Convert minutes to hours for comparison
            $required_break_minutes = 0;
            if ($total_working_hours >= 6 && $total_working_hours <= 9) {
                $required_break_minutes = BreakDuration::SHORT->value; // 30 minutes break required
            } elseif ($total_working_hours > 9 && $total_working_hours <= 10) {
                $required_break_minutes = BreakDuration::LONG->value; // 45 minutes break required
            } elseif ($total_working_hours > 10) {
                return vars('maximum_working_hours_per_day_exceeded');
            }

            $required_break_hours = $required_break_minutes / 60;

            // Check if sufficient break time is provided
            if ($required_break_minutes > 0 && $maximum_continuous_break < $required_break_hours) {
                if ($total_working_hours >= 6 && $total_working_hours <= 9) {
                    return vars('minimum_30_minutes_break_required'); // "A minimum of 30 minutes break is required for 6-9 hours of work"
                } elseif ($total_working_hours > 9 && $total_working_hours <= 10) {
                    return vars('minimum_45_minutes_break_required'); // "A minimum of 45 minutes break is required for more than 9 hours of work"
                } elseif ($total_working_hours > 10) {
                    return vars('maximum_working_hours_per_day_exceeded');
                }
            }
            return 0;
        };
        $working_hour->add((new Time('end'))->setValidation($validEnd)->setSize('col-lg-5 col-md-6')->setHelpText('HH:MM'));
        echo '</div>';
        echo '<div class="workingHourContainer ptLabel">';
        $breakValidation = function ($value) {
            global $request;
            $start_beginn = $request['post']['start_beginn'];
            $end = $request['post']['end'];
            $start_break = $request['post']['start_break'];
            $end_break = $request['post']['end_break'];
            $start_beginn_ts = strtotime((string) $start_beginn);
            $end_ts = strtotime((string) $end);
            $start_break_ts = $start_break ? strtotime((string) $start_break) : null;
            $end_break_ts = $end_break ? strtotime((string) $end_break) : null;
            $overlay = false;
            if (empty($start_break) || empty($end_break)) {
                return 0;
            }
            if (!validateTime($start_break) || !validateTime($end_break)) {
                return vars('enter_valid_time');
            }
            // Check for time overlaps or invalid ranges
            if (($start_break_ts && $end_break_ts &&
                    ($start_break_ts >= $end_break_ts || $end_ts < $end_break_ts) || ($start_break_ts && $start_beginn_ts > $start_break_ts || $end_ts < $start_break_ts)) && ($start_break_ts != 0 && $end_break_ts != 0)) {
                $overlay = true;
            }
            if ($overlay) {
                return vars('enter_valid_break_time');
            }
            return 0;
        };
        $working_hour->add((new Time('start_break'))->setValidation($breakValidation)->setHelpText('HH:MM')->setSize('col-lg-5 col-md-6')->setRequired(false));
        $working_hour->add((new Time('end_break'))->setValidation($breakValidation)->setHelpText('HH:MM')->setSize('col-lg-5 col-md-6')->setRequired(false));

        echo '</div><div class="btn-width" style=" min-height: 30vh;';
        $add_hours_on_weekend = isWeekend($date) ? $working_on_weekend : true;
        if (!$add_hours_on_weekend) {
            echo ' pointer-events: none; opacity: 0.5';
        }
        echo '">';
        $working_hour->transact(vars('save_entry'));
        echo '</div>';

        return $working_hour;
    }

    /**
     * Renders the contracts dropdown for the attendance view.
     *
     * @param list<TimeTrackingContractDTO> $contracts List of contracts to display.
     * @param string $url_lang Language URL prefix.
     * @param string $file_url File URL for form submission.
     */
    public function renderContracts(array $contracts, string $url_lang, string $file_url): void
    {
        if ($contracts === []) {
            $_SESSION['error'] = vars('contract_not_found');
            redirect($url_lang . 'Zeiterfassung/Anwesenheiten');
        }
        if (count($contracts) > 1) {
            echo '<div class="contract d-flex justify-content-end">';
            $form = new Form();
            $form->initialize($url_lang . $file_url, 'contract', 'post');
            $options = [];
            foreach ($contracts as $contract) {
                $options[$contract->id] = date("d M Y", strtotime((string) $contract->contractStartDate)) . ' to ' . date("d M Y", strtotime((string) $contract->contractEndDate)) . ' | ' . createComprehensibleTime($contract->workingHours) . ' / ' . vars("week");
            }
            $form->select('select_contract', $options, $_SESSION['contract_id']);
            $form->transact(vars('select'));
            echo '</div>';
        }
    }

    /**
     * Renders the attendance form for editing existing working hours.
     *
     * @param string $url_lang The base URL for language-specific links.
     * @param string $file_url The URL for the file submission.
     * @param array<int, array{start_time: string, end_time: string, break_start_time: string, break_end_time: string}> $time List of time entries to edit.
     * @param string $currentDate The current date for which the working hours are being edited.
     * @param array<string,string> $global_delete_confirmation Global delete confirmation settings.
     * @param string $presence_url The URL for the presence overview.
     *
     * @return PolyForm The form object for rendering.
     */
    public function renderEdit(string $url_lang, string $file_url, array $time, string $currentDate, array $global_delete_confirmation, string $presence_url): PolyForm
    {
        global $request;

        $working_hour = new PolyForm();
        echo '<div class="d-flex flex-row-reverse"><button type="button" class="btn btn-secondary mb-1" onclick="window.location.href=\'' . $presence_url . '\'"><span class="glyphicon glyphicon-calendar"></span> ' . vars('my_presence') . '</button></div>';

        echo $global_delete_confirmation['html'];
        //        echo '<div class="edit" style="display: block">';
        echo '<h1>' . vars("edit_hours") . '</h1><p>'.vars("edit_working_hour_info").'</p><br><br><h2 class="text-center">';
        echo generate_date_text($currentDate) . ' ' . vars('today_time');
        echo '</h2><br><br>';

        $working_hour->initialize($url_lang.$file_url.'/edit', 'edit');
        $working_hour->input_hidden('date', $currentDate);
        $count = count($time);
        for ($i = 0; $i < $count; $i++) {
            $t = $time[$i];

            echo '<div class="hours-container has-feedback';
            if ($count != 1 && $i != ($count - 1)) {
                echo ' b-bt';
            }
            echo '">';

            echo '<div class="workingHourContainer">';

            // Start Begin Time Input
            $working_hour->add(
                (new Time('start_beginn[' . $i . ']'))
                    ->setHelpText('HH:MM')
                    ->setValidation(function ($value) {
                        if ($value == 0) {
                            return vars('enter_valid_time');
                        }
                        return 0;
                    })
                    ->setRequired()
                    ->setDefaultValue(
                        $request['post']['start_beginn'][$i] ?? $t['start_time']
                    )
                    ->setSize('col-lg-5 col-md-6')
                    ->setTitle(vars('start_beginn'))
            );

            // End Time Validation
            $validEnd = function ($value) use ($i, $currentDate) {
                global $request;
                $configurations = getContractConfigurations($_SESSION['contract_id']);
                $configuration = getConfigurationByDate($currentDate, $configurations);
                $working_at_night = $configuration['working_at_night'];
                $extra_hours_allowed = $configuration['extra_hours_allowed'];
                $working_hour_per_week = $configuration['working_hours'];
                $start_beginn = $request['post']['start_beginn'][$i];
                $end = $request['post']['end'][$i];
                if (empty($start_beginn) || empty($end)) {
                    return vars('enter_valid_time');
                }
                if (!validateTime($start_beginn) || !validateTime($end)) {
                    return vars('enter_valid_time');
                }
                if (strtotime((string) $start_beginn) >= strtotime((string) $end)) {
                    return vars('end_time_must_be_greater_than_start_time');
                }

                if (!$working_at_night && isPartiallyInNightHours($start_beginn, $end)) {
                    return vars('night_hours_error');
                }
                $newTime = [];
                foreach ($request['db']['start_beginn'] as $i => $t) {
                    $newTimeSub['start_time'] = $request['post']['start_beginn'][$i];
                    $newTimeSub['end_time'] = $request['post']['end'][$i];
                    $newTimeSub['break_start_time'] = $request['post']['start_break'][$i] ?: null;
                    $newTimeSub['break_end_time'] = $request['post']['end_break'][$i] ?: null;
                    $newTime[] = $newTimeSub;
                }
                // check if extra hours not allowed
                if (!$extra_hours_allowed) {
                    $worked_hours_this_week = calculateWeeklyHours($currentDate, true);
                    $total_hours = calculateTotalWorkingHours($newTime);

                    // Check if adding the new hours exceeds the weekly limit
                    if (($worked_hours_this_week + $total_hours) > $working_hour_per_week) {
                        return vars('extra_hours_not_allowed');
                    }
                }

                // NEW: Break validation based on working hours
                $total_working_hours = calculateTotalWorkingHours($newTime);
                $maximum_continuous_break = calculateMaxContinuousBreakTime($newTime);

                // Convert minutes to hours for comparison
                $required_break_minutes = 0;
                if ($total_working_hours >= 6 && $total_working_hours <= 9) {
                    $required_break_minutes = BreakDuration::SHORT->value; // 30 minutes break required
                } elseif ($total_working_hours > 9) {
                    $required_break_minutes = BreakDuration::LONG->value; // 45 minutes break required
                }

                $required_break_hours = $required_break_minutes / 60;

                // Check if sufficient break time is provided
                if ($required_break_minutes > 0 && $maximum_continuous_break < $required_break_hours) {
                    if ($total_working_hours >= 6 && $total_working_hours <= 9) {
                        return vars('minimum_30_minutes_break_required'); // "A minimum of 30 minutes break is required for 6-9 hours of work"
                    } elseif ($total_working_hours > 9) {
                        return vars('minimum_45_minutes_break_required'); // "A minimum of 45 minutes break is required for more than 9 hours of work"
                    }
                }

                $new_time_ranges = extractTimeRanges($newTime);

                foreach ($new_time_ranges as $i => $entry) {
                    $nextEntry = count($new_time_ranges) == ($i + 1) ? $new_time_ranges[0] : $new_time_ranges[$i + 1 ];
                    if (count($new_time_ranges) > 1 && checkTimeConflict($entry, $nextEntry)) {
                        return vars('time_update_conflict');
                    }
                }
                return 0;
            };

            // End Time Input
            $working_hour->add(
                (new Time('end[' . $i . ']'))
                    ->setValidation($validEnd)
                    ->setDefaultValue(
                        $request['post']['end'][$i] ?? $t['end_time']
                    )
                    ->setSize('col-lg-5 col-md-6')
                    ->setTitle(vars('end'))
            );

            echo '</div>';

            echo '<div class="workingHourContainer ptLabel">';
            // Break Start Validation
            $validBreak = function ($value) use ($i) {
                global $request;
                $start_beginn = $request['post']['start_beginn'][$i] ;
                $end = $request['post']['end'][$i] ;
                $start_break = $request['post']['start_break'][$i] ;
                $end_break = $request['post']['end_break'][$i] ;
                $start_beginn_ts = strtotime((string) $start_beginn);
                $end_ts = strtotime((string) $end);
                $start_break_ts = $start_break ? strtotime((string) $start_break) : null;
                $end_break_ts = $end_break ? strtotime((string) $end_break) : null;
                $overlay = false;
                if (empty($start_break) || empty($end_break)) {
                    return 0;
                }
                if (!validateTime($start_break) || !validateTime($end_break)) {
                    return vars('enter_valid_time');
                }
                // Check for time overlaps or invalid ranges
                if (($start_break_ts && $end_break_ts &&
                        ($start_break_ts >= $end_break_ts || $end_ts < $end_break_ts) || ($start_break_ts && $start_beginn_ts > $start_break_ts || $end_ts < $start_break_ts)) && ($start_break_ts != 0 && $end_break_ts != 0)) {
                    $overlay = true;
                }
                if ($overlay) {
                    return vars('enter_valid_break_time');
                }
                return 0;
            };

            // Break Start Input
            $working_hour->add(
                (new Time('start_break[' . $i . ']'))
                    ->setValidation($validBreak)
                    ->setHelpText('HH:MM')
                    ->setDefaultValue(
                        $request['post']['start_break'][$i] ?? $t['break_start_time']
                    )
                    ->setTitle(vars('start_break'))
                    ->setSize('col-lg-5 col-md-6')
                    ->setRequired(false)
            );

            // Break End Input
            $working_hour->add(
                (new Time('end_break[' . $i . ']'))
                    ->setValidation($validBreak)
                    ->setDefaultValue(
                        $request['post']['end_break'][$i] ?? $t['break_end_time']
                    )
                    ->setTitle(vars('end_break'))
                    ->setSize('col-lg-5 col-md-6')
                    ->setRequired(false)
            );

            echo '</div>';
            // Delete Button
            echo '<div class="workingHourContainer ptLabel">
                <a href="#" id="deleteButton" class="btn btn-danger delete-btn deleteButton" role="button" 
                   data-href="' . $url_lang . 'Zeiterfassung/Anwesenheiten/?index=' . $i . '&date=' . $currentDate . '&delete=true">
                   <span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '
                </a>
             </div></div>';
        }

        // Save Button
        echo '<div class="btn-width">';
        $working_hour->transact(vars('save_entry'));
        echo '</div>';

        echo '</div>';

        return $working_hour;
    }
}
