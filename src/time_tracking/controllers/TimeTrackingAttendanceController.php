<?php

namespace koinon\time_tracking\controllers;

use Exception;
use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\TimeTrackingAttendanceView;
use DateTime;

class TimeTrackingAttendanceController
{
    public function __construct(protected TimeTrackingAttendanceView $view, protected TimeTrackingContractModel $model)
    {
    }

    public function checkIsAllowedToLogHours(): void
    {
        global $url_lang;
        $contract_username = getTimeTrackingContractUsername();
        if (!$contract_username) {
            $_SESSION['error'] = vars('contract_not_found');
            redirect($url_lang . 'Zeiterfassung/Anwesenheiten');
        }
    }

    /**
     * @throws Exception
     */
    public function handleRequest(): void
    {
        global $url_ftp, $config, $url_lang, $file_url, $request;
        $global_delete_confirmation = getConfirmationPopup(vars("del_rec"), vars("delete"), vars("cancel"));
        $config['js'] .= $global_delete_confirmation['js'];
        $contract_username = getTimeTrackingContractUsername();
        if (!$contract_username) {
            require_once $url_ftp.'templates/top.php';
            require_once $url_ftp.'templates/bottom.php';
        }

        if (isset($request['post']['contract'])) {
            $contract = $request['post']['select_contract'];
            $_SESSION['contract_id'] = $contract;
            setContractStartDate($contract);
            unset($request['post']['contract']);
            redirect($url_lang .$file_url);
        }

        if (isset($request['get']['copy'])) {
            $this->model->copyPreviousWeek();
        }

        if (isset($request['get']['delete'])) {

            $this->checkIsAllowedTologHours();

            $update = $this->model->deleteWorkingHours($contract_username);

            $dateTime = new DateTime($request['get']['date']); // Your DateTime object

            $date = $dateTime->format('Y-m-d');
            $historyPageUrl = generateHistoryPageUrlWithWeekViewAndDate(date: $date);

            if ($update) {
                $_SESSION['success'] = vars('delete_time_success');
            } else {
                $_SESSION['error']	= vars('database_error');
            }
            unset($request['post']['delete']);
            redirect($historyPageUrl);
        }

        if (isset($request['get']['edit']) || isset($request['post']['edit'])) {
            $contract_username = getTimeTrackingContractUsername();
            $day = $_SESSION['day'];
            $month = $_SESSION['month'];
            $year = $_SESSION['year'];

            $currentDate = new DateTime("$year-$month-$day");
            $currentDate =  $currentDate->format('Y-m-d');

            $result = $this->model->getWorkingHours($contract_username, $_SESSION['contract_id'], safe_format_date($currentDate));

            if (isset($request['post']['date'])) {
                $currentDate = safe_format_date($request['post']['date']);
            }

            $week_view = $_SESSION['week_view'] ?? 1;
            $day = $_SESSION['day'] ?? safe_format_date($currentDate, 'd');
            $month = $_SESSION['month'] ?? safe_format_date($currentDate, 'm');
            $year = $_SESSION['year'] ?? safe_format_date($currentDate, 'Y');
            $presence_url = $url_lang . $file_url . 'history/' . $week_view . '/' . $year . '/' . $month . '/' . $day;
            $working_hours_to_be_edited = $result->fetch_assoc();
            $time = [];
            if ($working_hours_to_be_edited) {
                $time = parseTimingString($working_hours_to_be_edited['working_hour']);
            }
            if ($time) {
                $working_hour = $this->view->renderEdit($url_lang, $file_url, $time, $currentDate, $global_delete_confirmation, $presence_url);

                if ($working_hour->isFilled()) {
                    $newTime = [];
                    foreach ($request['db']['start_beginn'] as $i => $t) {
                        $newTimeSub['start_time'] = $request['post']['start_beginn'][$i];
                        $newTimeSub['end_time'] = $request['post']['end'][$i];
                        $newTimeSub['break_start_time'] = $request['post']['start_break'][$i] ?: null;
                        $newTimeSub['break_end_time'] = $request['post']['end_break'][$i] ?: null;
                        $newTime[] = $newTimeSub;
                    }

                    $new_time_ranges_full = extractTimeRanges($newTime, true);
                    $working = implode('', $new_time_ranges_full);

                    $update = $this->model->updateWorkingHours($contract_username, $_SESSION['contract_id'], safe_format_date($request['post']['date']), $working);

                    if ($update) {
                        // Insertion successful
                        $_SESSION['success'] = vars('update_time_success');
                    } else {
                        // Insertion failed
                        $_SESSION['error']	= vars('database_error');
                    }

                    redirect(generateHistoryPageUrlWithWeekViewAndDate(date : $request['post']['date']));

                }
            }
        }

        if (!isset($request['post']['presense']) && !isset($request['get']['edit']) && $contract_username) {

            $date = date('Y-m-d');
            if (isset($request['post']['date'])) {
                $date = safe_format_date($request['post']['date']);
            }

            $week_view = $_SESSION['week_view'] ?? 1;
            $day = $_SESSION['day'] ?? safe_format_date($date, 'd');
            $month = $_SESSION['month'] ?? safe_format_date($date, 'm');
            $year = $_SESSION['year'] ?? safe_format_date($date, 'Y');
            $presence_url = $url_lang . $file_url . 'history/' . $week_view . '/' . $year . '/' . $month . '/' . $day;

            $contracts = $this->model->getAllCurrentContracts($contract_username);

            $working_hour = $this->view->render($url_lang, $file_url, $presence_url, $date, $contracts);

            if ($working_hour->isFilled()) {
                $this->model->addWorkingHour();
            }
        }

    }
}
