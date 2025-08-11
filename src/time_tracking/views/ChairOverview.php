<?php

namespace koinon\time_tracking\views;

use Exception;
use Form;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\dtos\TimeTrackingWorkingHourDTO;

class ChairOverview
{
    /**
     * Renders the student view for chair management.
     *
     * @param array<int|string, string> $student_list List of students for dropdown selection.
     * @param list<TimeTrackingContractDTO> $student_contracts List of students to display in the table.
     */
    public function render(string $url_lang, string $file_url, array $student_list, int|string $student, array $student_contracts): void
    {
        global $config, $url;

        echo content(401);

        $start_date = isset($_SESSION['timeframe_start']) ? date('d.m.Y', strtotime((string) $_SESSION['timeframe_start'])) : "";
        $end_date = isset($_SESSION['timeframe_end']) ? date('d.m.Y', strtotime((string) $_SESSION['timeframe_end'])) : "";

        # Filter Form
        $search_form = new Form();
        $search_form->initialize($url_lang . $file_url . '?report=', 'submitted', 'post');
        $search_form->input_date('timeframe_start', $start_date, myhelptext: vars('start_date_filter_help'));
        $search_form->input_date('timeframe_end', $end_date, myhelptext: vars('end_date_filter_help'));
        $search_form->select('overview_contract_id', $student_list, $student, myopttitle:vars('export_student'));
        $search_form->transact(vars('show'));

        // Sorting function
        $config['js'] = $config['js'] . '<script src="'.$url.'js/jquery.tablesorter.min.js"></script>
                        <script>
                        $(document).ready(function() {
                            $("#sortableTable").tablesorter({
                                theme: "blue",
                                headers: {
                                    0: { sorter: "dates" },
                                    1: { sorter: "dates" },
                                    2: { sorter: "text" },
                                    3: { sorter: "text" },
                                    4: { sorter: "text" },  
                                },
                                initialized: function(table) {
                                    updateHeaders(table);
                                }
                            }).bind("sortEnd", function() {
                                updateHeaders(this);
                            });

                            function updateHeaders(table) {
                                $(table).find("th").removeClass("sorted-asc sorted-desc");
                                $(table).find("th").each(function() {
                                    if ($(this).hasClass("tablesorter-headerAsc")) {
                                        $(this).addClass("sorted-asc");
                                    } else if ($(this).hasClass("tablesorter-headerDesc")) {
                                        $(this).addClass("sorted-desc");
                                    }
                                });
                            }
                        });
                        </script>
                        <link href="'.$url.'/css/select2.min.css" rel="stylesheet" />
                        <script src="'.$url.'js/select2.min.js"></script>
                        <link href="'.$url.'css/select2.css" rel="stylesheet">
                        <link href="'.$url. 'css/select2-bootstrap.css" rel="stylesheet">
                        <script> $(document).ready(function() {
                            $("#overview_contract_id").select2();
                        });
                        </script>';

        echo '<table class="table table-striped" id="sortableTable">';

        echo '<thead class="border-top"><tr><th class="sortable">' . vars("begin") . '</th><th class="sortable">' . vars("end") . '</th><th class="sortable">' . vars("working_hours") . '</th><th class="sortable">' . vars("student") . '</th><th class="sortable">' . vars("betreuer") . '</th><th>' . vars('actions') . '</th></tr></thead>';

        if ($student_contracts) {
            foreach ($student_contracts as $student_contract) {
                $second_supervisor = '';
                if ($student_contract->responsiblePersonUserId2 != 0) {
                    $second_supervisor = '<br>'.getFullNameByUserId($student_contract->responsiblePersonUserId2);
                }
                echo '<tr class="records">';
                echo '<td>' . date("d.m.Y", strtotime((string) $student_contract->contractStartDate)) . '</td>';
                echo '<td>' . date("d.m.Y", strtotime((string) $student_contract->contractEndDate)) . '</td>';
                echo '<td>' . createComprehensibleTime($student_contract->workingHours) . ' / ' . vars("week") .'</td>';
                echo '<td>' . $student_contract->lastname . ', ' . $student_contract->firstname . '</td>';
                echo '<td>' . getFullNameByUserId($student_contract->responsiblePersonUserId).$second_supervisor . '</td>';
                echo '<td><a href="' . $url_lang . $file_url . '?details=' . $student_contract->id . '" class="btn btn-info table-btn"><span class="glyphicon glyphicon-info-sign" aria-hidden="true"></span> '.vars('details').'</a></td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="6" class="text-center">'.vars('no_data').'</td>';
            echo '</tr>';
        }
        echo '</table>';
    }

    /**
     *
     * @param list<TimeTrackingWorkingHourDTO> $working_hours
     * @throws Exception
     */
    public function renderContractDetails(string $url_lang, string $file_url, TimeTrackingContractDTO $student_contract, array $working_hours): void
    {

        global $request;
        if (!isset($request['db']['post'])) {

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
            echo createComprehensibleTime($student_contract->workingHours ?? 1) . ' / ' . vars("week");
            echo ' | ' . vars('betreuer') . ': ' . getFullNameByUserId($student_contract->responsiblePersonUserId);
            echo ' | ' . date('d.m.Y', strtotime((string) $student_contract->contractStartDate));
            echo ' - ' . date('d.m.Y', strtotime((string) $student_contract->contractEndDate));
            echo '<br/><br/>';

            if (empty($working_hours)) {
                echo '<h2>' . vars('no_data') . '</h2>';
            } else {
                echo '<table class="table table-striped">';
                foreach (getWorkingWeeks($student_contract->contractStartDate, $student_contract->contractEndDate) as $row2) {
                    $week = $row2['week'];
                    $start = $row2['start'];
                    $end = $row2['end'];

                    $data = [];
                    $working_hours_data = [];
                    foreach ($working_hours as $row1) {
                        $date = $row1->date;
                        if ($date >= $start && $date <= $end) {
                            $workingHour = $row1->workingHour;
                            if (!empty($workingHour)) {
                                $data['date'] = $date;
                                $data['break_hour'] = extractBreakTime(parseTimingString($workingHour));
                                $data['working_hour'] = extractTimeRanges(parseTimingString(($workingHour)));
                            }
                            $working_hours_data[] = $data;
                        }
                    }
                    // Display in table format if the data isn't empty
                    echo '<tr>';
                    echo '<td><table> <tr><td class="badge ' . applyClassBasedOnTotalHours($working_hours_data, $student_contract->workingHours) . '">KW' . $week . ' </td></tr><tr><td>' . date('d.m.Y', strtotime((string) $start)) . ' to ' . date('d.m.Y', strtotime((string) $end)) . '</td></tr></table></td>';
                    echo '<td><table>';
                    foreach ($working_hours_data as $work) {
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
    }
}
