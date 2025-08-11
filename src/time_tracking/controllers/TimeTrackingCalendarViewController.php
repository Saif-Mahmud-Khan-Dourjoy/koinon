<?php

namespace koinon\time_tracking\controllers;

use Exception;
use koinon\time_tracking\models\TimeTrackingCalendarModel;
use koinon\time_tracking\views\TimeTrackingCalendarView;
use DateTime;

class TimeTrackingCalendarViewController
{
    public function __construct(protected TimeTrackingCalendarView $view, protected TimeTrackingCalendarModel $model)
    {
    }

    /**
     * @throws Exception
     */
    public function handleRequest(): void
    {
        // If Student Assistant is not found, redirect to attendance page
        global $url_ftp, $url_lang, $request;
        $contract_username = getTimeTrackingContractUsername();
        if (!$contract_username) {
            $_SESSION['error'] = vars('user_not_found');
            redirect($url_lang . 'Zeiterfassung/Anwesenheiten/');
        }

        // Set session variables for week view, day, month, and year
        $this->setSessionVariables();

        // Switch Contract
        if (isset($request['post']['contract'])) {
            $contract = $request['post']['select_contract'];
            $_SESSION['contract_id'] = $contract;
            setContractStartDate($contract);
            unset($request['post']['contract']);
            redirect(generateHistoryPageUrlWithWeekViewAndDate());
        }

        if (!isset($request['post']['presence'])) {
            require_once $url_ftp . 'templates/top.php';
            $this->calendarView($contract_username);
            require_once $url_ftp . 'templates/bottom.php';
        }
    }

    public function setSessionVariables(): void
    {
        if (isset($_GET['week_view'])) {
            $_SESSION['week_view'] = $_GET['week_view'];
        }

        if (isset($_GET['day'])) {
            $_SESSION['day'] = $_GET['day'];
        }

        if (isset($_GET['month'])) {
            $_SESSION['month'] = $_GET['month'];
        }

        if (isset($_GET['year'])) {
            $_SESSION['year'] = $_GET['year'];
        }
    }


    /**
     * @throws Exception
     */
    public function calendarView(string $contract_username): void
    {
        global $url_lang;
        $week_view = $_SESSION['week_view'];
        $day = $_SESSION['day'];
        $month = $_SESSION['month'];
        $year = $_SESSION['year'];

        $currentDate = new DateTime("$year-$month-$day");
        $currentDate =  $currentDate->format('Y-m-d');

        $active_contracts = $this->model->getAllCurrentContracts($contract_username);
        $calendar_data = $this->model->prepareCalendarViewData($week_view);

        $this->view->render($url_lang, $active_contracts, $currentDate, $week_view, $calendar_data);
    }
}
