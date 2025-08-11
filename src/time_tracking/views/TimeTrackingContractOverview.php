<?php

namespace koinon\time_tracking\views;

use Exception;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\dtos\TimeTrackingWorkingHourDTO;

class TimeTrackingContractOverview
{
    /**
     * Renders the contract Management page with a list of student contracts.
     *
     * @param list<TimeTrackingContractDTO> $student_contracts Data for student contracts to display.
     */
    public function render(string $url_lang, string $file_url, int $view, array $student_contracts): void
    {
        $contract_array = [2 => vars('active_contract'), 4 => vars('old_contract')];

        echo content(405);

        echo '<ul class="nav nav-tabs" role="tablist">';
        foreach ($contract_array as $id => $contract_status) {
            echo '<li class="nav-item"><a class="nav-link';
            if ($view == $id) {
                echo ' active';
            }
            echo '" href="' . $url_lang . $file_url . $id . '">' . $contract_status . '</a></li>';
        }
        echo '</ul>';

        echo '<div class="mt-1">';

        if (count($student_contracts) > 0) {
            foreach ($student_contracts as $student_contract) {

                $initials = strtoupper(substr((string) $student_contract->firstname, 0, 1)) . strtoupper(substr((string) $student_contract->lastname, 0, 1));

                $lst = getChairsList();
                // Combined General Information and Contract Details Card
                echo '<div class="card mb-4 mb-1">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-4 text-center">
                            <div class="initial-circle">
                                '. $initials .'
                            </div>
                            <br>
                            <h3>'. $student_contract->firstname . ' ' . $student_contract->lastname . '</h3>
                            <p>'. $student_contract->email .'</p>
                            <p><strong>'. vars('chair') .':</strong> '. $lst[$student_contract->chair] .'</p>
                            <p><strong>'. vars('supervisor') .':</strong> '. getFullNameByUserId($student_contract->responsiblePersonUserId) .'</p>';
                if ($student_contract->responsiblePersonUserId2 !== 0 && $student_contract->responsiblePersonUserId2 !== null) {
                    echo '<p><strong>'. vars('supervisor_2') .':</strong> '. getFullNameByUserId($student_contract->responsiblePersonUserId2) .'</p>';
                }
                echo '</div>
                        <div class="col-md-8 border-start">';
                echo '<a href="' . $url_lang . $file_url . '?details=' . $student_contract->id . '" class="btn btn-primary btn-block float-end">';
                echo '<span class="glyphicon glyphicon-eye-open"></span> ' . vars('details') . '</a>';
                echo '<h4>'. vars('contract_details') .'</h4>   
                      <table class="table table-striped mt-3">
                        <tbody>
                            <tr>
                                <th>'. vars('start_contract') .'</th>
                                <td>'. date('d.m.Y', strtotime((string) $student_contract->contractStartDate)) .'</td>
                            </tr>
                            <tr>
                                <th>'. vars('end_contract') .'</th>
                                <td>'. date('d.m.Y', strtotime((string) $student_contract->contractEndDate)) .'</td>
                            </tr>
                            <tr>
                                <th>' . vars("bundesland") . '</th>
                                <td>' . getGermanStates()[$student_contract->state ?? "BY"] . '</td>
                            </tr>
                            <tr>
                                <th>'. vars('working_hours') .'</th>
                                <td>'. createComprehensibleTime($student_contract->workingHours) . ' / ' . vars("week") .'</td>
                            </tr>
                            <tr>
                                <th>'. vars('working_day_per_week') .'</th>
                                <td>'. $student_contract->workingDayPerWeek . ' ' . vars('days') .'</td>
                            </tr>
                            <tr>
                                <th>' . vars("working_days") . '</th>
                                <td>' . getWorkingDaysString($student_contract->workingDays) . '</td>
                            </tr>
                            <tr>
                                <th>' . vars("working_on_weekend") . '</th>
                                <td>' . ($student_contract->canWorkOnWeekend == 1 ? vars("yes") : vars("no")) . '</td>
                            </tr>
                            <tr>
                                <th>' . vars("working_on_public_holidays") . '</th>
                                <td>' . ($student_contract->canWorkOnPublicHolidays == 1 ? vars("yes") : vars("no")) . '</td>
                            </tr>
                            <tr>
                                <th>' . vars("working_at_night") . '</th>
                                <td>' . ($student_contract->canWorkAtNight == 1 ? vars("yes") : vars("no")) . '</td>
                            </tr>
                            <tr>
                                <th>' . vars("extra_hours_allowed") . '</th>
                                <td>' . ($student_contract->areExtraHoursAllowed == 1 ? vars("yes") : vars("no")) . '</td>
                            </tr>
                            <tr>
                                <th>' . vars("flexible_edit_period_days") . '</th>
                                <td>' . $student_contract->flexibleEditPeriodDays. " " . vars("days") . '</td>
                            </tr>
                            <tr>
                                <th>'. vars('eu_project') .'</th>
                                <td>'. ($student_contract->isEuProject == 1 ? vars('yes') : vars('no')) .'</td>
                            </tr>
                            <tr>
                                <th>'. vars('associated_project') .'</th>
                                <td>'. $student_contract->associatedProject .'</td>
                            </tr>
                        </tbody>
                    </table>
                  </div>
                </div>
            </div>
           </div>';
            }
        } else {
            echo '<div class="col-md-12"><div class="card"><div class="card-body">'.vars('no_data').'</div></div></div>';
        }

        echo '</div>'; // Close container
    }

    /**
     * Renders the details of a contract, including working hours and export options.
     *
     * @param list<TimeTrackingWorkingHourDTO> $working_hours The working hours data for the Contract.
     * @throws Exception
     */
    public function renderContractDetails(string $url_lang, string $file_url, TimeTrackingContractDTO $student_contract, array $working_hours): void
    {

        global $url_ftp, $request;
        if (!isset($request['db']['post'])) {
            require_once($url_ftp . 'templates/top.php');

            echo '<p><a href="' . $url_lang . $file_url . '" class="btn btn-primary mb-3" role="button"><span class="glyphicon glyphicon-arrow-left"></span> ' . vars('back_to_overview') . '</a></p>';
            echo '<div class="d-flex justify-content-end sticky-div"><div class="card color-legend shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">'.vars("contract_work_status").'</h5>
                        <div class="legend-item">
                            <div class="legend-color-box bg-danger"></div>
                            <span>'.vars("no_work").'</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box bg-warning"></div>
                            <span>'.vars("less_work").'</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box bg-success"></div>
                            <span>'.vars("full_work").'</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color-box bg-primary"></div>
                            <span>'.vars("more_work").'</span>
                        </div>
                    </div>
                </div></div>';
            echo '<h1>' . $student_contract->lastname . ', ' . $student_contract->firstname . '</h1>';
            echo createComprehensibleTime($student_contract->workingHours) . ' / ' . vars("week");
            echo ' | ' . vars('betreuer') . ': ' . getFullNameByUserId($student_contract->responsiblePersonUserId);
            echo ' | ' . date('d.m.Y', strtotime((string) $student_contract->contractStartDate));
            echo ' - ' . date('d.m.Y', strtotime((string) $student_contract->contractEndDate));
            echo '<br/><br/>';
            echo '<form action="" method="post" class="d-flex justify-content-end mb-2"><input type="hidden" name="export" value="true" />';
            echo '<input type="hidden" id="contract_id" name="export_contract_id" value="' . $request['db']['details'] . '" >';
            echo '<button type="submit"  id="openPopup" class="btn btn-primary"';
            if (empty($working_hours)) {
                echo 'disabled';
            }
            echo '  ><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars("export") . '</a></button></form>';
            if (empty($working_hours)) {
                echo '<h2>' . vars('no_data') . '</h2>';
            } else {
                echo '<table class="table table-striped">';
                foreach (getWorkingWeeks($student_contract->contractStartDate, $student_contract->contractEndDate) as $week_details) {
                    $week = $week_details['week'];
                    $start = $week_details['start'];
                    $end = $week_details['end'];

                    // Collect data from the first array based on date range
                    $work_entry = [];
                    $work_entries = [];
                    foreach ($working_hours as $working_hour) {
                        $date = $working_hour->date;
                        if ($date >= $start && $date <= $end) {
                            $workingHour = $working_hour->workingHour;
                            if (!empty($workingHour)) {
                                $work_entry['date'] = $date;
                                $work_entry['break_hour'] = extractBreakTime(parseTimingString($workingHour));
                                $work_entry['working_hour'] = extractTimeRanges(parseTimingString(($workingHour)));
                            }
                            $work_entries[] = $work_entry;
                        }
                    }
                    // Display in table format if the data isn't empty
                    echo '<tr>';
                    echo '<td><table> <tr><td class="badge ' . applyClassBasedOnTotalHours($work_entries, $student_contract->workingHours) . '">KW' . $week . ' </td></tr><tr><td>' . date('d.m.Y', strtotime((string) $start)) . ' to ' . date('d.m.Y', strtotime((string) $end)) . '</td></tr></table></td>';
                    echo '<td><table>';
                    foreach ($work_entries as $work) {
                        $totalHours = calculateTotalHours($work['working_hour']);
                        if (!empty($work['break_hour'])) {
                            $breakHour = calculateTotalHours($work['break_hour']);
                            $totalHours -= $breakHour;
                            echo '<tr><td>' . generateStringFromSubArray($work) . ', Break Hours: ' . createComprehensibleTime($breakHour) . ' (' . createComprehensibleTime($totalHours) . ') </td></tr>';
                        } else {
                            echo '<tr><td>' . generateStringFromSubArray($work) . ' (' . createComprehensibleTime($totalHours) . ') </td></tr>';
                        }
                    }

                    echo '</table></td>';
                    echo '</tr>';
                }
                echo '</table>';
            }
        }
        require_once($url_ftp . 'templates/bottom.php');
    }
}
