<?php

global $url_lang, $file_url;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

readonly class ModuleExportController
{
    private ModuleExportModel $model;
    private ModuleExportView $view;

    public function __construct(mysqli_ext $db, private string $url_lang)
    {
        $this->model = new ModuleExportModel($db);
        $this->view = new ModuleExportView();
    }

    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $userdata
     */
    public function handleRequest($request, $userdata): void
    {
        $fields = ['module_name_en' => vars('module_name_en'), 'module_name_de' => vars('module_name_de'), 'status' => vars('status'), 'prop_round' => vars('prop_round'),'studiengang_details' => vars('studiengang_details'),  'date_abgabe' => vars('date_abgabe'), 'in_charge' => vars('in_charge'), 'dauer' => vars('dauer'), 'sprache' => vars('sprache'), 'credits' => vars('credits'), 'gesamtstunden' => vars('total_hours'), 'praesenzstunden' => vars('contact_hours'), 'eigenstudiumsstunden' => vars('self_study_hours'), 'exam_details' => vars('exam_details'), 'tel' => vars('tel'), 'email' => vars('email'), 'zielgruppe' => vars('target_audience'), 'voraussetzung' => vars('prerequisites'), 'bewerbungsprozess' => vars('application_process'), 'inhalt' => vars('course_info'), 'lehr_lern_methode' => vars('teaching_learning_methods'), 'wissenskompetenz' => vars('knowledge_skills'), 'zeitplan' => vars('preliminary_schedule'), 'medien' => vars('media'), 'literatur' => vars('reading_material'), 'nachhaltigkeit' => vars('sustainability')];
        if (isset($request['post']['export'])) {
            $error = 0;
            $error_msg = '';

            if ($request['post']['round_select'] == 0) {
                $error++;
                $error_msg = vars('fill_correctly').' '.vars('round_select');
            }
            if ($request['post']['lehrstuhl'] == 0) {
                $error++;
                $error_msg = vars('fill_correctly').' '.vars('lehrstuhl');
            }
            if (!isset($request['post']['export_columns']) || $request['post']['export_columns'] == '' || empty($request['post']['export_columns'])) {
                $error++;
                $error_msg = vars('fill_correctly');
            }

            if ($error > 0) {
                $_SESSION['error'] = $error_msg;
                redirect($this->url_lang.'Module-Management/study_modul_admin/export');
                return;
            }

            $modules = $this->model->getModulesByRound($request['post']['round_select'], $request['post']['lehrstuhl'], $request['post']['export_columns']);
            if (!$modules) {
                $_SESSION['error'] = vars('data_404');
                redirect($this->url_lang.'Module-Management/study_modul_admin/export');
            } else {
                if (count($modules) >= 1000) {
                    export_csv(filename: 'modules_registered', columns: array_intersect_key($fields, array_flip($request['post']['export_columns'])), data: $modules);
                }
                $this->generateExcel($modules, $request['post']['export_columns']);
            }

        } else {
            $round_forms = $this->model->getActiveRounds();
            $chair_forms = $this->model->getActiveChairs();
            $this->view->render($chair_forms, $round_forms, $fields);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $data
     * @param array<int, string> $export_columns
     */
    private function generateExcel($data, $export_columns): void
    {
        global $config, $fields;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $spreadsheet->getProperties()
            ->setCreator($config['title'])
            ->setLastModifiedBy($config['title'])
            ->setTitle("Module Data")
            ->setSubject("Module Data")
            ->setDescription("Export von Module von " . $config['title'])
            ->setKeywords("module")
            ->setCategory("Module");
        $spreadsheet->setActiveSheetIndex(0);

        $column = 'A';
        $spreadsheet->getActiveSheet()->setCellValue('A1', '#');

        // Set headers for all selected columns
        foreach ($export_columns as $field) {
            if ($field === 'exam_details' || $field === 'studiengang_details') {
                continue; // Skip these as they're processed differently
            }
            $label = $fields[$field] ?? vars($field);
            $spreadsheet->getActiveSheet()->setCellValue(++$column . '1', $label);
        }

        // Add dynamic exam and studiengang detail columns
        foreach ($data as $moduleData) {
            foreach ($moduleData as $key => $value) {
                if ((str_starts_with((string) $key, 'exam_details') || str_starts_with((string) $key, 'studiengang_details'))
                    && !in_array($key, $export_columns)) {
                    $export_columns[] = $key;
                    $spreadsheet->getActiveSheet()->setCellValue(++$column . '1', vars($key));
                }
            }
        }

        // Style headers
        $spreadsheet->getActiveSheet()->getStyle('A1:' . $column . '1')->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['argb' => 'EDEDED'],
            ],
            'borders' => [
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM]
            ],
        ]);
        $spreadsheet->getActiveSheet()->getStyle('A1:' . $column . '1')->getFont()->setBold(true);

        // Fill data
        $i = 2;
        foreach ($data as $key => $row) {
            $spreadsheet->getActiveSheet()->setCellValue('A' . $i, $key);
            $column = 'A';
            foreach ($export_columns as $field) {
                if ($field === 'exam_details' || $field === 'studiengang_details') {
                    continue;
                }
                $value = isset($row[$field]) ? htmlspecialchars_decode((string) $row[$field]) : '';
                $spreadsheet->getActiveSheet()->setCellValue(++$column . $i, $value);
            }
            $i++;
        }

        // Auto-size columns
        foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
            $spreadsheet->setActiveSheetIndex($spreadsheet->getIndex($worksheet));
            $sheet = $spreadsheet->getActiveSheet();
            $cellIterator = $sheet->getRowIterator()->current()->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(true);
            foreach ($cellIterator as $cell) {
                $sheet->getColumnDimension($cell->getColumn())->setAutoSize(true);
            }
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="modules_registered.xlsx"');
        header('Cache-Control: max-age=0');
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit();
    }

}
