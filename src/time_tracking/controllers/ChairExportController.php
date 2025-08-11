<?php

namespace koinon\time_tracking\controllers;

use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\ChairExportView;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use ZipArchive;
use Exception;

class ChairExportController
{
    public function __construct(protected ChairExportView $view, protected TimeTrackingContractModel $model)
    {
    }

    public function handleRequest(): void
    {
        global $url_ftp, $url_lang, $file_url,$request, $db;
        if (isset($_GET['export'])) {
            $contract_id = $_GET['export'];
            $this->export($contract_id);
        }

        if (isset($request['post']['common_export']) && $request['post']['common_export'] === 'true') {
            $this->commonExport();
        }

        if (isset($request['post']['export'])) {
            $this->multipleExport();
        }

        $student = $_SESSION['export_student'] ?? 0;
        $student_list = $this->model->getStudentListForDropdown();

        if (
            isset($request['post']['filtered']) &&
            $request['post']['filtered']
        ) {
            $startTimestamp = strtotime((string) $request['post']['export_timeframe_start']);
            $endTimestamp = strtotime((string) $request['post']['export_timeframe_end']);
            $_SESSION['export_student'] = $student = $request['post']['export_student'];

            if ($startTimestamp) {
                $_SESSION['export_contract_start_date'] = date('Y-m-d', $startTimestamp);
            } else {
                unset($_SESSION['export_contract_start_date']);
            }

            if ($endTimestamp) {
                $_SESSION['export_contract_end_date'] = date('Y-m-d', $endTimestamp);
            } else {
                unset($_SESSION['export_contract_end_date']);
            }
        }

        $filterParams['username'] = $student;

        if (isset($_SESSION['export_contract_start_date'])) {
            $filterParams['contract_start_date'] = $_SESSION['export_contract_start_date'];
        }
        if (isset($_SESSION['export_contract_end_date'])) {
            $filterParams['contract_end_date'] = $_SESSION['export_contract_end_date'];
        }

        $rows = [];
        $usernames = [];
        $filtered_contracts = $this->model->getContractsList($filterParams);
        require_once $url_ftp.'templates/top.php';
        $this->view->render($url_lang, $file_url, $student, $student_list, $filtered_contracts);
        require_once $url_ftp.'templates/bottom.php';
    }

    public function multipleExport(): void
    {
        global $request;
        $export_ids = $request['post']['contract_ids'] ?? [];

        if (!is_array($export_ids) || $export_ids === []) {
            return;
        }

        // Create a ZIP archive
        $zip = new ZipArchive();
        $timestamp = date("YmdHis");
        $zipFilename = '/tmp/contracts_timesheet_' . $timestamp . '.zip';

        if ($zip->open($zipFilename, ZipArchive::CREATE | ZipArchive::CHECKCONS) !== true) {
            // Handle failure to create ZIP
            return;
        }

        foreach ($export_ids as $contract_id) {
            $objPHPExcel = createExcelFile($contract_id);

            if (!($objPHPExcel instanceof Spreadsheet)) {
                continue;
            }

            $stream = fopen('php://temp', 'w+b');

            if ($stream === false) {
                continue; // Skip if stream can't be opened
            }

            try {
                $objWriter = IOFactory::createWriter($objPHPExcel, 'Xls');
                $objWriter->save($stream);
                rewind($stream);

                $excelContents = stream_get_contents($stream);
                if ($excelContents === false) {
                    fclose($stream);
                    continue;
                }

                $name = $this->model->getFullNameByContractId($contract_id);
                if (!is_string($name)) {
                    $name = 'Contract_' . $contract_id;
                }

                $xlsFileName = 'Timesheet_' . $name . '_' . date("YmdHis") . '.xls';
                $zip->addFromString($xlsFileName, $excelContents);
            } finally {
                fclose($stream);
                unset($objPHPExcel);
            }
        }

        $zip->close();

        if (!file_exists($zipFilename)) {
            // File wasn't created, abort safely
            return;
        }

        // Output headers for ZIP download
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($zipFilename) . '"');
        header('Content-Length: ' . filesize($zipFilename));
        header('Cache-Control: max-age=0');

        readfile($zipFilename);
        unlink($zipFilename);

        exit();
    }

    public function export(int $contract_id): void
    {
        global $url_lang, $file_url, $request;
        try {
            $objPHPExcel = createExcelFile($contract_id);
            if (!($objPHPExcel instanceof Spreadsheet)) {
                throw new Exception(vars('user_not_found'));
            }

            $name = $this->model->getFullNameByContractId($contract_id);
            $filename = 'Timesheet_'.$name."_".date("YmdHis").'.xls';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="'.$filename.'"');
            header('Cache-Control: max-age=0');

            $objWriter = IOFactory::createWriter($objPHPExcel, 'Xls');
            $objWriter->save('php://output');

            redirect($url_lang . $file_url);
            exit();
        } catch (Exception $e) {
            $request['sess']['error'] = $e->getMessage();
            redirect($url_lang . $file_url);
        }
    }

    private function commonExport(): void
    {
        global $request;

        if (isset($request['post']['export_month']) && is_numeric($request['post']['export_month']) && $request['post']['export_month'] > 0 && $request['post']['export_month'] <= 12) {
            $month = (int)$request['post']['export_month'];
        }
        if (isset($request['post']['export_year']) && is_numeric($request['post']['export_year']) && $request['post']['export_year'] > 2000) {
            $year = (int)$request['post']['export_year'];
        }

        if (!isset($month) || !isset($year) || $month < 1 || $month > 12 || $year < 2000) {
            return;
        } else {
            $columns = [
                'Start Date',
                'End Date',
                'Chair',
                'Preferred Name',
                'Legal First Name',
                'Legal Last Name',
                'Attendance Date',
                'Recorded Attendance Hours',
                'Recorded Breaks',
                'Start Time',
                'End Time',
                'Attendance Project',
            ];
            $filename = 'Timesheet_'.$year.'_'.$month.'.xls';
            $date_time = strtotime("$year-$month-01");

            if ($date_time === false) {
                $request['sess']['error'] = vars('invalid_date');
                return; // Invalid date
            }
            $first_date_of_the_month = date('01.m.Y', $date_time);
            $last_date_of_the_month = date('t.m.Y', $date_time);
            $times = $this->model->getWorkingHoursByMonthAndYear($month, $year);

            if (empty($times)) {
                $request['sess']['error'] = vars('no_export_data_found');
                return;
            }

            $rows = [];
            foreach ($times as $time) {
                $username = $time['firstname'] . ' ' . $time['lastname'];
                $blocks = buildTimeLineWithBreaks(parseTimingString($time['working_hour']));
                $timestamp = strtotime($time['date']);

                if ($timestamp === false) {
                    continue;
                }

                foreach ($blocks as $block) {
                    $rows[] = [
                        'Start Date' => $first_date_of_the_month,
                        'End Date' => $last_date_of_the_month,
                        'Chair' => getChairsList()[$time['chair']] ?? 'Unknown Chair',
                        'Preferred Name' => getFullNameByUsername($time['username']),
                        'Legal First Name' => $time['firstname'],
                        'Legal Last Name' => $time['lastname'],
                        'Attendance Date' => date('d.m.Y', $timestamp),
                        'Recorded Attendance Hours' => $block['type'] == 'worked_hour' ? $block['duration'] : 0.00,
                        'Recorded Breaks' => $block['type'] == 'break' ? $block['duration'] : 0.00,
                        'Start Time' => $block['start'],
                        'End Time' => $block['end'],
                        'Attendance Project' => $time['associated_project'],
                    ];
                }
            }

            if (empty($rows)) {
                $request['sess']['error'] = vars('no_export_data_found');
                return;
            }

            $callable_function = (fn ($entry) => [
                $entry['Start Date'],
                $entry['End Date'],
                $entry['Chair'],
                $entry['Preferred Name'],
                $entry['Legal First Name'],
                $entry['Legal Last Name'],
                $entry['Attendance Date'],
                $entry['Recorded Attendance Hours'],
                $entry['Recorded Breaks'],
                $entry['Start Time'],
                $entry['End Time'],
                $entry['Attendance Project'],
            ]);

            export(
                $filename,
                $columns,
                $rows,
                $callable_function
            );

        }

    }
}
