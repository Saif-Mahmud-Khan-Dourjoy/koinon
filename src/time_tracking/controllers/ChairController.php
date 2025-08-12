<?php

namespace koinon\time_tracking\controllers;

use Exception;
use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\ChairOverview;
use DateTime;

class ChairController
{
    public function __construct(protected ChairOverview $view, protected TimeTrackingContractModel $model)
    {
    }

    /**
     * @throws Exception
     */
    public function handleRequest(): void
    {
        global $url_ftp, $url_lang, $request, $file_url;

        // Weekly view for the contract overview
        if (isset($request['get']['details'])) {
            require_once($url_ftp.'templates/top.php');
            $this->contractDetails();
            require_once($url_ftp.'templates/bottom.php');
        }

        if (!isset($request['get']['details'])) {
            $student_list = $this->model->getStudentListForDropdown();

            $student = $_SESSION['overview_contract_id'] ?? 0;
            if (isset($request['post']['submitted']) && $request['post']['submitted'] == 'true') {
                $startTimestamp = strtotime((string) $request['post']['timeframe_start']);
                $endTimestamp = strtotime((string) $request['post']['timeframe_end']);
                $_SESSION['overview_contract_id'] = $student = $request['post']['overview_contract_id'];

                if ($startTimestamp) {
                    $_SESSION['timeframe_start'] = date('Y-m-d', $startTimestamp);
                } else {
                    unset($_SESSION['timeframe_start']);
                }

                if ($endTimestamp) {
                    $_SESSION['timeframe_end'] = date('Y-m-d', $endTimestamp);
                } else {
                    unset($_SESSION['timeframe_end']);
                }
            }

            $filterParams['username'] = $student;

            if (isset($_SESSION['timeframe_start'])) {
                $filterParams['contract_start_date'] = $_SESSION['timeframe_start'];
            }
            if (isset($_SESSION['timeframe_end'])) {
                $filterParams['contract_end_date'] = $_SESSION['timeframe_end'];
            }

            $students =  $this->model->getContractsList($filterParams);

            require_once($url_ftp.'templates/top.php');
            $this->view->render($url_lang, $file_url, $student_list, $student, $students);
            require_once($url_ftp.'templates/bottom.php');
        }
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
        } else {
            $working_hours = $this->model->getContractWorkingHours(
                $student_contract->id,
                $student_contract->username,
                $student_contract->contractStartDate,
                $student_contract->contractEndDate
            );

            $this->view->renderContractDetails($url_lang, $file_url, $student_contract, $working_hours);
        }
    }
}
