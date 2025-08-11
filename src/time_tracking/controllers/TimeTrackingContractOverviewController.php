<?php

namespace koinon\time_tracking\controllers;

use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\TimeTrackingContractOverview;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class TimeTrackingContractOverviewController
{
    public function __construct(protected TimeTrackingContractOverview $view, protected TimeTrackingContractModel $model)
    {
    }

    /**
     * @throws Exception
     */
    public function handleRequest(): void
    {
        global $url_ftp, $userdata, $request;

        // If user is not current or past student assistants then we'll redirect them to the attendance page
        $this->checkContractStatus($userdata);

        // Handling the export file for the working hours
        if (isset($request['post']['export'])) {
            $this->export();
        }

        // Weekly view for the contract overview
        if (isset($request['get']['details'])) {
            require_once($url_ftp.'templates/top.php');
            $this->contractDetails();
            require_once($url_ftp.'templates/bottom.php');
        }

        // Default view for the contract overview
        if (!isset($request['get']['details'])) {
            $contract_array = [2 => vars('active_contract'), 4 => vars('old_contract')];
            $view	= (isset($request['get']['v']) && array_key_exists((int)$request['get']['v'], $contract_array)) ? (int)$request['get']['v'] : 2;
            require_once($url_ftp.'templates/top.php');
            $this->contractOverview($userdata['username'], $view);
            require_once($url_ftp.'templates/bottom.php');
        }
    }

    /**
     * Check if the user is a current or past student assistant
     *
     * @param array<string, mixed> $userdata User data
     */
    public function checkContractStatus(array $userdata): void
    {
        global $url_lang;
        if (!$this->model->isActiveContract($userdata['username'])) {
            $_SESSION['error'] = vars('user_not_found');
            redirect($url_lang . "Zeiterfassung/Anwesenheiten");
        }
    }

    /**
     * Display the contract overview for the student assistants
     *
     * @param string $student_username The username of the student assistant
     * @param int $view The view type (active or old contract)
     */
    public function contractOverview(string $student_username, int $view): void
    {
        global $url_lang, $file_url;
        $student_contracts = $this->model->getContracts($view, $student_username);
        global $url_ftp;
        require_once($url_ftp.'templates/top.php');
        $this->view->render($url_lang, $file_url, $view, $student_contracts);
        require_once($url_ftp.'templates/bottom.php');
    }


    /**
     * @throws Exception
     */
    public function contractDetails(): void
    {
        global $url_lang, $file_url, $request;
        if (!isset($request['db']['details']) || (int)$request['db']['details'] <= 0) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }

        $student_contract = $this->model->getTimeTrackingContractDetails($request['db']['details']);
        if ($student_contract === null) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }

        $working_hours = $this->model->getContractWorkingHours(
            $student_contract->id,
            $student_contract->username,
            $student_contract->contractStartDate,
            $student_contract->contractEndDate
        );

        global $url_ftp;
        require_once($url_ftp.'templates/top.php');
        $this->view->renderContractDetails($url_lang, $file_url, $student_contract, $working_hours);
        require_once($url_ftp.'templates/bottom.php');
    }

    public function export(): void
    {
        global $request, $url_lang, $file_url;
        try {
            $objPHPExcel = createExcelFile($request['db']['export_contract_id']);
            if (!($objPHPExcel instanceof Spreadsheet)) {
                throw new Exception(vars('user_not_found'));
            }
            $name = $this->model->getFullNameByContractId($request['db']['export_contract_id']);
            $xlsFileName = 'Timesheet_'.$name.'.xls';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="'.$xlsFileName.'"');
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
}
