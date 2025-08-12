<?php

namespace koinon\core_infrastructure\controllers;

use DateMalformedStringException;
use DateTime;
use koinon\core_infrastructure\models\SystemStatusModel;
use koinon\core_infrastructure\views\SystemStatusView;

class SystemStatusController
{
    private int|false $dbuser;
    private float $success_rate = 0;
    private int $average_response_time = 0;
    /**
     * @var array<string|int, int|null>
     */
    private array $error_counts = [];
    /**
     * @var array<string|int, int|null>
     */
    private array $program_counts = [];
    /**
     * @var list<array<string, float|int|string|null>>
     */
    private array $recent_failures = [];
    /**
     * @var list<array<string, float|int|string|null>>
     */
    private array $data = [];
    public function __construct(protected SystemStatusView $view, protected SystemStatusModel $model)
    {
        $this->loaddata();
    }
    private function loaddata(): void
    {
        $this->dbuser = $this->model->getDbUser();



        // Initialize variables to store data
        $api_log = $this->model->getAPILogs();
        if ($api_log) {
            $this->success_rate = (float)$api_log["success_rate"];
            $this->average_response_time = (int)$api_log["average_response_time"];
            $this->error_counts = (array)$api_log["error_counts"];
            $this->program_counts = (array)$api_log["program_counts"];
            $this->recent_failures = (array)$api_log["recent_failures"];
            $this->data = (array)$api_log["data"];

        }

    }

    /**
     * @throws DateMalformedStringException
     */
    public function handleRequest(): void
    {
        if (isset($_GET['export'])) {
            $this->export();
        }
        if (isset($_GET['download_log'])) {
            $this->logDownload();
        }
        $this->overview();
    }

    /**
     * @return void
     */
    private function export(): void
    {
        // Create a new Spreadsheet object
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->getProperties()->setCreator("TUM")
            ->setLastModifiedBy("TUM")
            ->setSubject("API Performance Report");

        // Create "Errors" worksheet
        $errorSheet = $spreadsheet->getActiveSheet();
        $errorSheet->setTitle('Errors');

        // Set headers for error sheet
        $errorHeaders = ['ID', 'Module', 'Study Program', 'HTTP Code', 'Error Message', 'Date Time'];
        $errorSheet->fromArray([$errorHeaders], null, 'A1');

        // Create "Success Statistics" worksheet
        $successSheet = $spreadsheet->createSheet();
        $successSheet->setTitle('Success Statistics');

        // Set headers for success sheet
        $successHeaders = ['Study Program', 'Total Requests', 'Successful Requests', 'Success Rate'];
        $successSheet->fromArray([$successHeaders], null, 'A1');

        // Initialize variables for statistics
        $statistics = [
            'Master' => ['total' => 0, 'success' => 0],
            'Bachelor' => ['total' => 0, 'success' => 0]
        ];

        $errorRow = 2;
        foreach ($this->data as $row) {
            $studyProgram = $row['study_program'];
            $isError = $row['is_error'];

            // Update statistics
            if (!isset($statistics[$studyProgram])) {
                $statistics[$studyProgram] = ['total' => 0, 'success' => 0];
            }
            $statistics[$studyProgram]['total']++;
            if ($isError == '0') {
                $statistics[$studyProgram]['success']++;
            }

            // Add error entries to the error sheet
            if ($isError == '1') {
                $errorSheet->fromArray([
                    [$row['id'], $row['module'], $studyProgram, $row['http_code'], $row['error_message'], date('d.m.Y H:i:s', (int)strtotime((string)$row['date_time']))]
                ], null, 'A' . $errorRow);
                $errorRow++;
            }
        }

        // Add success statistics to the success sheet
        $successRow = 2;
        foreach ($statistics as $program => $stats) {
            $successRate = ($stats['total'] > 0) ? ($stats['success'] / $stats['total']) * 100 : 0;
            $successSheet->fromArray([
                [$program, $stats['total'], $stats['success'], number_format($successRate, 2) . '%']
            ], null, 'A' . $successRow);
            $successRow++;
        }

        // Auto-size columns for both sheets
        foreach ([$errorSheet, $successSheet] as $sheet) {
            foreach (range('A', 'F') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $filename = 'api_performance_' . date('dmYHis') . '.xls';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$filename.'"');
        header('Cache-Control: max-age=0');
        $objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xls');
        $objWriter->save('php://output');
        unset($_GET['export']);
        exit();
    }

    /**
     * @return void
     */
    private function logDownload(): void
    {
        global $url_lang,$file_url;
        $jobName = $_GET['download_log'] ?? '';
        $cronStatus = $this->model->getCronStatus($jobName);
        if (!$cronStatus) {
            redirect($url_lang . $file_url);
            return;
        }
        $output = $cronStatus['output'];
        try {
            $date = (new DateTime($cronStatus['last_update']))->format('ymdHis');
        } catch (DateMalformedStringException) {
            $date = "???";
        }
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header("Content-Disposition: attachment; filename=".$date."_".$_GET['download_log'].'_log.txt');
        header("Content-Type: application/txt");
        echo $output;
        return;
    }

    /**
     * @throws DateMalformedStringException
     */
    private function overview(): void
    {
        /* @var list<array<string, int|string>>|false $cron_status*/
        $cron_status = $this->model->getAllCronLog();
        $this->view->overview(
            $this->success_rate,
            $this->average_response_time,
            $this->error_counts,
            $this->program_counts,
            $this->recent_failures,
            $cron_status,
            (int)$this->dbuser
        );

    }
}
