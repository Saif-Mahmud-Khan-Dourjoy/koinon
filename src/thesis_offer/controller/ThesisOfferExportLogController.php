<?php

namespace koinon\thesis_offer\controller;

use koinon\thesis_offer\model\ThesisOfferExportLogModel;
use koinon\thesis_offer\view\ThesisOfferExportLogView;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * @phpstan-type RequestArray array<string, mixed>
 */
class ThesisOfferExportLogController
{
    public function __construct(protected ThesisOfferExportLogModel $model, protected ThesisOfferExportLogView $view, protected string $url_lang, protected string $file_url)
    {
    }
    /**
     * @param RequestArray $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['post']['export'])) {
            $this->exportOfferLogs($request);
        } else {
            $this->showExportForm($request);
        }
    }
    /**
     * @param RequestArray $request
     */
    private function exportOfferLogs(array $request): void
    {
        $selectedChairIds = $request['post']['select_chair'] ?? [];

        if (empty($selectedChairIds)) {
            $_SESSION['error'] = vars('valid_chair');
            redirect($this->url_lang . $this->file_url);
            return;
        }
        $logsData = $this->model->getLogsData($selectedChairIds);

        if (empty($logsData)) {
            $_SESSION['error'] = vars('file_empty');
            redirect($this->url_lang . $this->file_url); // Redirect immediately
            exit;
        }

        // Create Excel file
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Alex Braun')
            ->setLastModifiedBy('Alex Braun')
            ->setTitle('Theses Offer Export Logs')
            ->setSubject('Theses Offer Export Logs')
            ->setDescription('Export of theses offers logs data');

        $spreadsheet->setActiveSheetIndex(0);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Theses Offer Logs Data');

        // Headers
        $sheet->setCellValue('A1', 'Chair ID')
            ->setCellValue('B1', 'Title')
            ->setCellValue('C1', 'Created By')
            ->setCellValue('D1', 'Date Created')
            ->setCellValue('E1', 'Action');

        $rowCount = 2;
        foreach ($logsData as $row) {
            $sheet->setCellValue('A' . $rowCount, $row['chair_id'])
                ->setCellValue('B' . $rowCount, $row['title'])
                ->setCellValue('C' . $rowCount, getFullNameByUserId($row['created_by']))
                ->setCellValue('D' . $rowCount, $row['date_created'])
                ->setCellValue('E' . $rowCount, $row['action']);
            $rowCount++;
        }

        foreach (range('A', 'E') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
            $sheet->getStyle($columnID . '1')->getFont()->setBold(true);
        }

        // Download the file
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="theses_offer_change_logs_' . date('Y-m-d') . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }

    /**
    * @param RequestArray $request
    */
    private function showExportForm(array $request): void
    {
        global $user_type, $userdata;

        if ($user_type > 2) {
            $chairData = $this->model->getAllChairs();
        } else {
            $chairData = $this->model->getUserChair($userdata['org']);
        }

        $this->view->renderExportForm($chairData);
    }
}
