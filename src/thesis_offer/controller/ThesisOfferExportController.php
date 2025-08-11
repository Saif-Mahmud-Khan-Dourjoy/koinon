<?php

namespace koinon\thesis_offer\controller;

use koinon\thesis_offer\model\ThesisOfferExportModel;
use koinon\thesis_offer\view\ThesisOfferExportView;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ThesisOfferExportController
{
    public function __construct(protected ThesisOfferExportModel $model, protected ThesisOfferExportView $view, protected string $url_lang, protected string $file_url)
    {
    }
    /**
     * @param array<string, mixed> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['post']['export'])) {
            $this->exportThesisOffers($request);
        } else {
            $this->showExportForm($request);
        }
    }
    /**
     * @param array<string, mixed> $request
     */
    private function exportThesisOffers(array $request): void
    {
        $semester = $request['post']['semester'];

        $fileNamePrefix = "theses_offer_for_";

        if (isset($request['post']['report_type']) && $request['post']['report_type'] == 1) {
            $fileNamePrefix = "theses_offer_closed_for_"; // Correct prefix for closed offers
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Alex Braun')
            ->setLastModifiedBy('Alex Braun')
            ->setTitle('Theses Offer Export for ' . $semester)
            ->setSubject('Theses Offer Export for ' . $semester)
            ->setDescription('Theses Offer Export for ' . $semester);

        $spreadsheet->setActiveSheetIndex(0);
        $spreadsheet->getActiveSheet()->setTitle('Theses Offer Data for ' . $semester);
        $spreadsheet->getActiveSheet()
            ->setCellValue('A1', 'Semester')
            ->setCellValue('A2', $semester)
            ->setCellValue('B1', 'Theses Offer Title');

        $file_empty_flag = 1;

        if (!isset($request['post']['report_type'])) {
            $file_empty_flag = $this->exportPastSemesterOffers($spreadsheet, $semester);
        } elseif ($request['post']['report_type'] == 0) {
            $file_empty_flag = $this->exportCurrentSemesterOffers($spreadsheet);
        } else {
            $file_empty_flag = $this->exportClosedOffers($spreadsheet);
        }

        if ($file_empty_flag === 0) {

            foreach (range('A', 'G') as $columnID) {
                $spreadsheet->getActiveSheet()->getColumnDimension($columnID)->setAutoSize(true);
                $spreadsheet->getActiveSheet()->getStyle($columnID . '1')->getFont()->setBold(true);
            }

            $fileName = $fileNamePrefix . $semester . ".xls";
            //header('Content-Disposition: attachment;filename="theses_offer_for_' . $semester . '.xls"');
            header('Content-Disposition: attachment;filename="' . $fileName . '"');
            header('Content-Type: application/vnd.ms-excel');
            header('Pragma: public');
            header('Cache-Control: max-age=0');
            $writer = IOFactory::createWriter($spreadsheet, 'Xls');
            $writer->save('php://output');
        } else {
            $_SESSION['error'] = vars('file_empty');
            redirect($this->url_lang . $this->file_url);
            exit;
        }
    }

    /**
     * @param Spreadsheet $spreadsheet
     * @param string $semester
     * @return int
     */
    private function exportPastSemesterOffers(Spreadsheet $spreadsheet, string $semester): int
    {
        $file_empty_flag = 1;

        $semesterData = $this->model->getSemesterDetails($semester);
        if ($semesterData === null) {
            // No valid semester data, so no offers to export
            return $file_empty_flag;
        }

        $spreadsheet->getActiveSheet()
            ->setCellValue('C1', 'Number of Applications')
            ->setCellValue('D1', 'Number of Selected Students');

        $offers = $this->model->getPastSemesterThesisOffers($semesterData);
        $row_count = 2;

        if (!empty($offers)) {
            $file_empty_flag = 0;
            foreach ($offers as $offer) {
                $accepted = $this->model->getSelectedStudentsCount($offer['thesis_offer_id']);
                $spreadsheet->getActiveSheet()
                    ->setCellValue('B' . $row_count, $offer['title'])
                    ->setCellValue('C' . $row_count, $offer['aplic_count'])
                    ->setCellValue('D' . $row_count, $accepted);
                $row_count++;
            }
        }
        return $file_empty_flag;
    }

    private function exportCurrentSemesterOffers(Spreadsheet $spreadsheet): int
    {
        global $request;
        $file_empty_flag = 1;
        $languageColumn = ($request['db']['language'] ?? 'en') === 'de' ? 'sdg_de' : 'sdg_en';

        $spreadsheet->getActiveSheet()
            ->setCellValue('C1', 'Start date')
            ->setCellValue('D1', 'End date')
            ->setCellValue('E1', 'Supervisor')
            ->setCellValue('F1', 'Number of applications')
            ->setCellValue('G1', 'SDG Names');

        $offers = $this->model->getCurrentSemesterThesisOffers($languageColumn);
        $row_count = 2;

        if (!empty($offers)) {
            $file_empty_flag = 0;
            foreach ($offers as $offer) {
                $applications = $this->model->getApplicationCount($offer['id']);
                $spreadsheet->getActiveSheet()
                    ->setCellValue('B' . $row_count, $offer['title'])
                    ->setCellValue('C' . $row_count, $offer['start_date'])
                    ->setCellValue('D' . $row_count, $offer['end_date'])
                    ->setCellValue('E' . $row_count, $offer['supervisor'])
                    ->setCellValue('F' . $row_count, $applications)
                    ->setCellValue('G' . $row_count, $offer['sdg_names']);
                $row_count++;
            }
        }
        return $file_empty_flag;
    }

    private function exportClosedOffers(Spreadsheet  $spreadsheet): int
    {
        $file_empty_flag = 1;

        $spreadsheet->getActiveSheet()
            ->setCellValue('C1', 'Supervisor')
            ->setCellValue('D1', 'Selected Student First Name ')
            ->setCellValue('E1', 'Last Name ')
            ->setCellValue('F1', 'Matrikel');

        $closedOffers = $this->model->getClosedOffers();
        $row_count = 2;

        if (!empty($closedOffers)) {
            $file_empty_flag = 0;
            foreach ($closedOffers as $offer) {
                $spreadsheet->getActiveSheet()
                    ->setCellValue('B' . $row_count, $offer['title'])
                    ->setCellValue('C' . $row_count, $offer['supervisor'])
                    ->setCellValue('D' . $row_count, $offer['name'])
                    ->setCellValue('E' . $row_count, $offer['vorname'])
                    ->setCellValue('F' . $row_count, $offer['matrikel']);
                $row_count++;
            }
        }
        return $file_empty_flag;
    }


    /**
     * @param array<string, mixed> $request
     */
    private function showExportForm(array $request): void
    {
        // Fetch available semesters from the model
        $semesters = $this->model->getAvailableSemesters();

        // Determine selected semester
        $semesterKeys = array_keys($semesters);

        $selectedSemester = (isset($request['sess']['s']) && array_key_exists((int)$request['sess']['s'], $semesters))
            ? (int)$request['sess']['s']
            : (!empty($semesterKeys) ? max($semesterKeys) : null);

        if (isset($request['get']['s']) && array_key_exists($request['get']['s'], $semesters)) {
            $selectedSemester = $request['get']['s'];
            $_SESSION['s'] = $request['get']['s'];
        }

        // Render the form using the view
        $selectedSemester = $selectedSemester !== null ? (string)$selectedSemester : '';
        $this->view->renderExportForm($semesters, $selectedSemester);
    }
}
