<?php

namespace koinon\project_study_offer\controller;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use koinon\project_study_offer\model\ProjectOfferExportModel;
use koinon\project_study_offer\view\ProjectOfferExportView;

class ProjectOfferExportController
{
    public function __construct(protected ProjectOfferExportModel $model, protected ProjectOfferExportView $view, protected string $url_lang, protected string $file_url)
    {
    }

    public function handleRequest($request): void
    {
        if (isset($request['post']['export'])) {
            $this->exportProjectsOffers($request);
        } else {
            $this->showExportForm($request);
        }
    }

    private function exportProjectsOffers($request): void
    {
        $semester = $request['post']['semester'];

        $fileNamePrefix = "project_offer_for_";

        if (isset($request['post']['report_type']) && $request['post']['report_type'] == 1) {
            $fileNamePrefix = "project_offer_closed_for_"; // Correct prefix for closed offers
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Alex Braun')
            ->setLastModifiedBy('Alex Braun')
            ->setTitle('Project Offer Export for ' . $semester)
            ->setSubject('Project Offer Export for ' . $semester)
            ->setDescription('Project Offer Export for ' . $semester);

        $spreadsheet->setActiveSheetIndex(0);
        $spreadsheet->getActiveSheet()->setTitle('Project Offer Data for ' . $semester);
        $spreadsheet->getActiveSheet()
            ->setCellValue('A1', 'Semester')
            ->setCellValue('A2', $semester)
            ->setCellValue('B1', 'Project Offer Title');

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

    private function exportPastSemesterOffers($spreadsheet, $semester): int
    {
        $file_empty_flag = 1;
        $semesterData = $this->model->getSemesterDetails($semester);

        $spreadsheet->getActiveSheet()
            ->setCellValue('C1', 'Number of Applications')
            ->setCellValue('D1', 'Number of Selected Students');

        $offers = $this->model->getPastSemesterProjectsOffers($semesterData);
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

    private function exportCurrentSemesterOffers($spreadsheet): int
    {
        $file_empty_flag = 1;
        $languageColumn = ($request['db']['language'] ?? 'en') === 'de' ? 'sdg_de' : 'sdg_en';

        $spreadsheet->getActiveSheet()
            ->setCellValue('C1', 'Start date')
            ->setCellValue('D1', 'End date')
            ->setCellValue('E1', 'Supervisor')
            ->setCellValue('F1', 'Number of applications')
            ->setCellValue('G1', 'SDG Names');

        $offers = $this->model->getCurrentSemesterProjectsOffers($languageColumn);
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

    private function exportClosedOffers($spreadsheet): int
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

    private function showExportForm($request): void
    {
        // Fetch available semesters from the model
        $semesters = $this->model->getAvailableSemesters();

        // Determine selected semester
        $selectedSemester = isset($request['sess']['s']) && array_key_exists($request['sess']['s'], $semesters)
            ? $request['sess']['s']
            : max(array_keys($semesters));

        if (isset($request['get']['s']) && array_key_exists($request['get']['s'], $semesters)) {
            $selectedSemester = $request['get']['s'];
            $_SESSION['s'] = $request['get']['s'];
        }

        // Check for error message
        $errorMessage = '';
        if (isset($request['sess']['error'])) {
            $errorMessage = $request['sess']['error'];
            unset($request['sess']['error']); // Clear the error message after displaying it
        }

        // Render the form using the view
        $this->view->renderExportForm($semesters, $selectedSemester);
    }
}
