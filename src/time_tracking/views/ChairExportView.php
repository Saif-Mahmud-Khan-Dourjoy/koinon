<?php

namespace koinon\time_tracking\views;

use Form;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;

class ChairExportView
{
    /**
     * Renders the export view for chair management.
     * @param array<int|string, string> $student_list List of students for dropdown selection.
     * @param list<TimeTrackingContractDTO> $students List of students to display in the table.
     */
    public function render(string $url_lang, string $file_url, int|string $student, array $student_list, array $students): void
    {

        global $url, $config;
        echo content(409);

        $currentYear = date('Y');
        $years = [$currentYear, $currentYear - 1, $currentYear - 2];
        $months = [
            1 => vars('Jan'),
            2 => vars('Feb'),
            3 => vars('Mar'),
            4 => vars('Apr'),
            5 => vars('May'),
            6 => vars('Jun'),
            7 => vars('Jul'),
            8 => vars('Aug'),
            9 => vars('Sep'),
            10 => vars('Oct'),
            11 => vars('Nov'),
            12 => vars('Dec'),
        ];

        $start_date = isset($_SESSION['export_contract_start_date']) ? date('d.m.Y', strtotime((string) $_SESSION['export_contract_start_date'])) : "";
        $end_date = isset($_SESSION['export_contract_end_date']) ? date('d.m.Y', strtotime((string) $_SESSION['export_contract_end_date'])) : "";

        echo '
  <div class="card mb-2">
    <div class="card-header">
      '.vars('export_by_contracts').'
      <i class="glyphicon glyphicon-question-sign ms-2"
     data-bs-toggle="tooltip"
     data-bs-placement="right"
     title="'.vars('export_by_contracts_help').'">
  </i>
    </div>
    <div class="card-body">';
        echo '<p>'.vars('export_by_contracts_desc').'</p>';
        $export_form = new Form();
        $export_form->initialize($url_lang . $file_url, 'filtered', 'post');

        $export_form->input_date('export_timeframe_start', $start_date, myhelptext: vars('start_date_filter_help'));
        $export_form->input_date('export_timeframe_end', $end_date, myhelptext: vars('end_date_filter_help'));
        $export_form->select('export_student', $student_list, $student);
        $export_form->transact(vars('show'));

        if (!empty($students) && count($students) > 1) {
            echo '<form action="" method="post" class="d-flex justify-content-end">
                <input type="hidden" name="export" value="true" />';
            foreach ($students as $student) {
                echo '<input type="hidden" name="contract_ids[]" value="' . $student->id . '" />';
            }
            echo '<button type="submit" id="exportAll" class="btn btn-primary" style="margin-bottom: 1%;margin-left: 25.8%"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars("export_all") . '</button>
                    </form>';
        }


        echo '<table class="table table-striped" id="sortableTable">';


        //sorting functionality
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
                                        5: { sorter: "text" } 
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
                            </script>';

        echo '<thead><tr><th class="sortable">' . vars("begin") . '</th><th class="sortable">' . vars("end") . '</th><th class="sortable">' . vars("working_hours") . '</th><th class="sortable">' . vars("student") . '</th><th class="sortable">' . vars("betreuer") . '</th><th>' . vars('actions') . '</th></tr></thead>';
        echo '<tbody>';
        if ($students) {
            foreach ($students as $student) {
                $second_supervisor = '';
                if ($student->responsiblePersonUserId2 != 0) {
                    $second_supervisor = '<br>'.getFullNameByUserId($student->responsiblePersonUserId2);
                }
                echo '<tr>';
                echo '<td>' . date("d.m.Y", strtotime((string) $student->contractStartDate)) . '</td>';
                echo '<td>' . date("d.m.Y", strtotime((string) $student->contractEndDate)) . '</td>';
                echo '<td>' . createComprehensibleTime($student->workingHours) . ' / ' . vars("week") .'</td>';
                echo '<td>' . $student->lastname . ', ' . $student->firstname . '</td>';
                echo '<td>' . getFullNameByUserId($student->responsiblePersonUserId).$second_supervisor . '</td>';
                echo '<td><a href="' . $url_lang . $file_url . '?export=' . $student->id . '" class="btn btn-primary"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> '.vars('export').'</a></td>';
            }
        } else {
            echo '<tr><td colspan="6" class="text-center">'.vars('no_data').'</td>';
            echo '</tr>';

        }
        echo '</tbody>';
        echo '</table>';

        echo '</div>
  </div>';

        echo '
  <div class="card">
    <div class="card-header">
      '.vars('export_by_month_and_year').'
      <i class="glyphicon glyphicon-question-sign ms-2"
     data-bs-toggle="tooltip"
     data-bs-placement="right"
     title="'.vars('export_by_month_and_year_help').'">
  </i>
    </div>
    <div class="card-body">';
        echo '<p>'.vars('export_by_month_and_year_desc').'</p>
      <form method="post" action="" class="row g-3 align-items-end">
      <input type="hidden" name="common_export" value="true" />
        <div class="col-md-4">
          <label for="monthSelect" class="form-label">'.vars('month').'</label>
          <select id="monthSelect" class="form-select" name="export_month">';
        foreach ($months as $num => $name) {
            $selected = ($num == date('n')) ? 'selected' : '';
            echo '<option value="' . $num . '" ' . $selected . '>' . $name . '</option>';
        }
        echo '</select>
        </div>
        <div class="col-md-4">
          <label for="yearSelect" class="form-label">'.vars('year').'</label>
          <select id="yearSelect" class="form-select" name="export_year">';
        foreach ($years as $year) {
            $selected = ($year == $currentYear) ? 'selected' : '';
            echo '<option value="' . $year . '" ' . $selected . '>' . $year . '</option>';
        }

        echo '
          </select>
        </div>
        <div class="col-md-4">
          <button type="submit" class="btn btn-primary"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> '.vars('export').'</button>
        </div>
      </form>
    </div>
  </div>';
    }
}
