<?php

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class PraktikumExportController
{
    public function __construct(
        private readonly PraktikumExportModel $model,
        private readonly PraktikumExportView  $view
    ) {
    }

    public function index(array $request): void
    {
        if (isset($request['post']['export'])) {
            $this->handleExport($request);
        } else {
            $this->renderExportView();
        }
    }

    private function handleExport(array $request): void
    {
        global $url_lang;
        $statusOption = $request['post']['internship_status'] ?? null;
        $selectedColumns = explode(',', $request['post']['export_fields'] ?? '');
        $statusCondition = ($statusOption == 1) ? "= 5" : "!= 5";

        $columns = [
            'matrikelnummer' => 'Matrikelnummer',
            'vorname' => 'Vorname',
            'name' => 'Name',
            'studiengang_name' => 'Studiengang',
            'semester_name' => 'Semester',
            'tum_email' => 'Tum-Email',
            'startdatum' => 'Start of Internship',
            'woche' => '20 Praktikumswochen absolviert',
            'status' => 'Status',
            'praktikumseminar' => 'Praktikumseminar',
            'name_stelle' => 'Praktikumsstellen',
            'anschrift' => 'Anschrift',
            'website' => 'Website',
            'betreuername' => 'Betreuername',
            'betreuer_email' => 'Betreuer Email',
            'bereich' => 'Bereiche',
            'arbeitszeit' => 'Arbeitszeit',
            'enddatum' => 'End of Internship',
            'taetigkeiten' => 'Taetigkeiten',
            'begruendung' => 'Begruendung'
        ];


        //only use selected columns
        $filteredColumns = array_intersect_key($columns, array_flip($selectedColumns));

        // no column selected, stop the process
        if (empty($filteredColumns)) {
            $_SESSION['error'] = "No columns selected for export.";
            redirect($url_lang . 'Praktikum/Export');
            exit();
        }



        // fetching data only for selected columns
        $data = $this->model->getInternshipData($statusCondition);

        $status = [
            -1 => vars('all_states'),
            0  => vars('submitted'),
            1  => vars('confirmed_ii'),
            2  => vars('approved_fsb'),
            3  => vars('wait_conf'),
            4  => vars('wait_recog'),
            5  => vars('completed_fsb'),
            6  => vars('rejected_r')
        ];

        $praktikumseminar = [
            1 => vars('begleitend'),
            2 => vars('kompakt')
        ];
        if ($data->num_rows >= 1000) {
            export_csv(
                filename: 'praktikum_daten',
                columns: $filteredColumns,
                data: $data,
                mapper: fn ($praktikum_db) => $this->transform_praktikum($praktikum_db, $status, $praktikumseminar)
            );
        } else {
            $rowCount = 2;
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            //header row based on selected columns
            $columnIndex = 'A';
            foreach ($filteredColumns as $columnKey => $columnTitle) {
                $sheet->setCellValue($columnIndex . '1', $columnTitle);
                $columnIndex++;
            }
            while ($row = $data->fetch_assoc()) {
                $columnIndex = 'A';
                foreach ($filteredColumns as $columnKey => $columnTitle) {
                    $value = $row[$columnKey] ?? '';

                    if ($columnKey === 'status' && isset($status[$value])) {
                        $value = $status[$value];
                    }

                    if ($columnKey === 'praktikumseminar' && isset($praktikumseminar[$value])) {
                        $value = $praktikumseminar[$value];
                    }

                    $sheet->setCellValue($columnIndex . $rowCount, $value);
                    $columnIndex++;
                }
                $rowCount++;
            }

            $this->outputSpreadsheet($spreadsheet, 'praktikum_daten.xls');
        }
    }
    public function transform_praktikum($praktikum_db, $status, $praktikumseminar): array
    {
        return [
            ...$praktikum_db,
            'status' => $status[$praktikum_db['status']],
            'praktikumseminar' => $praktikumseminar[$praktikum_db['praktikumseminar']]
        ];
    }
    private function outputSpreadsheet(Spreadsheet $spreadsheet, string $filename): void
    {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xls');
        $writer->save('php://output');
    }

    private function renderExportView(): void
    {
        global $url_ftp, $internship_status, $url_lang;
        $this->view->renderExportView($url_ftp, $internship_status, $url_lang, $this->getJS());
    }
    private function getJS(): string
    {
        return '
    <script>
        function updateHiddenInput() {
            let selectedValues = $("input[name=\'fields[]\']:checked").map(function() {
                return this.value;
            }).get();
            $("input[name=\'export_fields\']").val(selectedValues.join(","));
            changeCheckIcon(selectedValues.length);
        }

        function changeCheckIcon(anyChecked) {
            var $span = $("#check-icon");
            if (anyChecked > 0) {
                $span.removeClass("glyphicon-unchecked").addClass("glyphicon-check");
            } else {
                $span.removeClass("glyphicon-check").addClass("glyphicon-unchecked");
            }
        }

        $(document).ready(function() {
            //Ensure each individual checkbox updates the hidden input
            $("#fields-container input[name=\'fields[]\']").change(function() {
                updateHiddenInput();
                let groupname = $(this).data("group");
                let allInGroup = $("#fields-container input[data-group=\'" + groupname + "\']");
                let allChecked = allInGroup.length === allInGroup.filter(":checked").length;

                // Only update group switch if ALL checkboxes in the group are checked
                $("#fields-container input[name=\'group_switch\'][data-group=\'" + groupname + "\']").prop("checked", allChecked);
            });

            // group toggle works without overriding individual checkboxes
            $("input[name=\'group_switch\']").change(function() {
                let groupname = $(this).data("group");
                let checkboxes = $("#fields-container input[name=\'fields[]\'][data-group=\'" + groupname + "\']");
                checkboxes.prop("checked", $(this).prop("checked"));
                updateHiddenInput();
            });

            //"Toggle All" functionality without overriding individual selections
            $("#toggle-fields").click(function(e) {
                e.preventDefault();
                let checkboxes = $("#fields-container input[type=checkbox][name=\'fields[]\']");
                let allChecked = checkboxes.length === checkboxes.filter(":checked").length;
                checkboxes.prop("checked", !allChecked);
                updateHiddenInput();
            });

            updateHiddenInput();
        });
    </script>';
    }
}
