<?php

namespace koinon\time_tracking\controllers;

use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\dtos\TimeTrackingLeaveRequestDTO;
use koinon\time_tracking\enums\LeaveReasonEnum;
use koinon\time_tracking\enums\LeaveStatusEnum;
use koinon\time_tracking\mails\SickLeaveStudentMail;
use koinon\time_tracking\mails\SickLeaveSupervisorMail;
use koinon\time_tracking\models\TimeTrackingContractLeaveRequestsModel;
use koinon\time_tracking\views\TimeTrackingLeaveRequestsView;
use DateTime;
use Exception;

class TimeTrackingLeaveRequestsController
{
    public function __construct(protected TimeTrackingLeaveRequestsView $view, protected TimeTrackingContractLeaveRequestsModel $model)
    {
    }

    /**
     * @throws Exception
     */
    public function handleRequest(): void
    {
        global $userdata, $file_url, $url_lang, $request;
        $contract_username = getTimeTrackingContractUsername();
        if (!$contract_username) {
            $_SESSION['error'] = vars('contract_not_found');
            redirect($url_lang . 'Zeiterfassung/Anwesenheiten');
        }

        // If user is not current or past student assistants then we'll redirect them to the attendance page
        if (isset($request['post']['contract'])) {
            $this->switchContract();
        }

        // Add Leave Request
        if (isset($request['get']['add'])) {
            $leave_request_add = $this->view->render($url_lang, $file_url);
            if ($leave_request_add->isFilled()) {
                global $request;
                $leave_start_date = safe_format_date($request['post']['leave_start']);
                $leave_end_date = safe_format_date($request['post']['leave_end']);
                $reason = $request['post']['reason'];

                $contract_username = getTimeTrackingContractUsername();
                if (!$contract_username) {
                    $_SESSION['error'] = vars('contract_not_found');
                    redirect($url_lang . 'Zeiterfassung/Abwesenheiten/');
                }

                // Validate requested leave days
                $requestedDays = [];
                $currentDate = strtotime((string) $leave_start_date);
                $endDate = strtotime((string) $leave_end_date);
                $workDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

                while ($currentDate <= $endDate) {
                    $configurations = getContractConfigurations($_SESSION['contract_id']);
                    $configuration = getConfigurationByDate(date('Y-m-d', $currentDate), $configurations);

                    $workingDays = $configuration['working_day_per_week'];

                    // Default workdays based on working_day_per_week
                    $workDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
                    switch ($workingDays) {
                        case 4:
                            $workDays = ['Mon', 'Tue', 'Wed', 'Thu'];
                            break;
                        case 3:
                            $workDays = ['Mon', 'Tue', 'Wed'];
                            break;
                        case 2:
                            $workDays = ['Mon', 'Tue'];
                            break;
                        case 1:
                            $workDays = ['Mon'];
                            break;
                    }

                    if (!empty($configuration['working_days'])) {
                        $workDays = explode(',', (string)$configuration['working_days']);
                    }

                    $dayName = date('D', $currentDate); // Get day name (Mon, Tue, etc.)
                    if (in_array($dayName, $workDays)) {
                        $requestedDays[] = date('Y-m-d', $currentDate);
                    }
                    $currentDate = strtotime('+1 day', $currentDate);
                }

                if ($requestedDays === []) {
                    $_SESSION['error'] = sprintf(vars('leave_not_on_working_days'), implode(', ', $workDays));
                    redirect($url_lang . 'Zeiterfassung/Abwesenheiten/');
                }

                foreach ($requestedDays as $leaveDate) {
                    // Check for duplicate leave request
                    if ($this->model->hasDuplicateLeaveRequest($_SESSION['contract_id'], $leaveDate)) {
                        $_SESSION['error'] = vars('duplicate_leave_request');
                        redirect($url_lang . 'Zeiterfassung/Abwesenheiten/');
                    }
                }

                // Insert leave requests for valid days
                foreach ($requestedDays as $leaveDate) {
                    $this->model->insertLeaveRequest($contract_username, $_SESSION['contract_id'], $leaveDate, $leaveDate, $reason);
                }

                $link = $url_lang . 'Zeiterfassung/Lehrstuhlüberblick/Abwesenheiten/';

                if ($reason == LeaveReasonEnum::SickLeave->value) {
                    (new SickLeaveStudentMail([getEmailByTUMuserId($userdata['username'])], reset($requestedDays), end($requestedDays)))->send();
                    (new SickLeaveSupervisorMail(getSupervisorAsARecipient(), getFullNameByUsername($userdata['username']), $link, reset($requestedDays), end($requestedDays)))->send();
                } elseif ($reason == LeaveReasonEnum::Vacation->value) {
                    $reason = vars('vacation');
                    sendmailToSupervisor(
                        "Leave Request",
                        "Dear Supervisor,<br><br>" .
                        "A new leave request has been created by " . getFullNameByUsername($userdata['username']) . ". Please review and approve it at your earliest convenience.<br><br>" .
                        "You can review the request by clicking on the following link: <a href='" . $link . "'>" . $link . "</a><br><br>"
                    );
                } else {
                    $reason = vars('other_leave');
                    sendmailToSupervisor(
                        "Leave Request",
                        "Dear Supervisor,<br><br>" .
                        "A new leave request has been created by " . getFullNameByUsername($userdata['username']) . ". Please review and approve it at your earliest convenience.<br><br>" .
                        "You can review the request by clicking on the following link: <a href='" . $link . "'>" . $link . "</a><br><br>"
                    );
                }

                $_SESSION['success'] = vars('leave_request_added');
                redirect($url_lang . $file_url);
            }
        }

        // Edit Leave Request
        if (isset($request['get']['edit'])) {
            $request_data = $this->model->getLeaveRequest($request['get']['edit']);
            if (!$request_data) {
                $request['sess']['error'] = vars('no_leave_requests_found');
                redirect($url_lang . $file_url);
            }

            $leave_request_edit = $this->view->renderEdit($url_lang, $file_url, $request_data);

            if ($leave_request_edit->isFilled()) {
                $this->model->updateLeaveRequest();
            }
        }

        // Delete Leave Request
        if (isset($request['get']['del'])) {
            if ($this->model->deactivateLeaveRequest($request['get']['del'])) {
                $_SESSION['success'] = vars('leave_request_deleted');
            } else {
                $_SESSION['error'] = vars('no_leave_requests_found');
            }
            redirect($url_lang . $file_url);
        }

        // Show Leave Requests
        if (!isset($request['get']['edit']) && !isset($request['get']['del']) && !isset($request['get']['add'])) {
            try {
                $this->showContractDashboard($_SESSION['contract_id']);
            } catch (Exception $e) {
                $_SESSION['error'] = sprintf(vars('time_tracking_module_error_message'), $e->getMessage());
                redirect($url_lang . $file_url);
            }
        }

    }

    public function switchContract(): void
    {
        global $url_lang, $file_url, $request;
        $contract = $request['post']['select_contract'];
        $_SESSION['contract_id'] = $contract;
        setContractStartDate($contract);
        unset($request['post']['contract']);
        redirect($url_lang . $file_url);
    }

    public function showContracts(string $username): void
    {
        global $url_lang, $file_url;
        $contracts = $this->model->getAllCurrentContracts($username);
        if ($contracts === []) {
            $_SESSION['error'] = vars('contract_not_found');
            redirect($url_lang . 'Zeiterfassung/Anwesenheiten');
        }
        if (count($contracts) > 1) {
            $this->view->renderContracts($contracts, $url_lang, $file_url);
        }
    }

    /**
     * @throws Exception
     */
    public function showContractDashboard(int $contract_id): void
    {

        global $userdata, $url_lang;
        $contractDetails = $this->model->getTimeTrackingContractDetails($contract_id);
        $leaveRequests = $this->model->getLeaveRequests($contract_id);

        if ($contractDetails) {
            global $url_ftp;
            require_once($url_ftp . 'templates/top.php');
            $this->showContracts($userdata['username']);
            $dashboardData = $this->calculateLeaveDays($contractDetails, $leaveRequests);
            $this->view->renderDashboard($dashboardData, $leaveRequests);
            require_once($url_ftp . 'templates/bottom.php');
        } else {
            $_SESSION['error'] = vars('contract_not_found');
            redirect($url_lang . 'Zeiterfassung/Anwesenheiten');
        }
    }

    /**
     * Calculate the leave days based on contract details and leave requests
     *
     * @param list<TimeTrackingLeaveRequestDTO> $leaveRequests
     * @return array<string, float|int>
     * @throws Exception
     */
    private function calculateLeaveDays(TimeTrackingContractDTO $contractDetails, array $leaveRequests): array
    {
        $pendingDays = 0;
        $approvedDays = 0;
        $sickDays = 0;

        $configurations = getContractConfigurations($contractDetails->id);
        $totalLeaveDays = 0;
        $counter = count($configurations);
        for ($i = 0; $i < $counter; $i++) {
            $start = new DateTime($configurations[$i]['start_date']);
            $end = new DateTime($configurations[$i]['end_date']);
            $months = calculateFullMonths($start->format('Y-m-d'), $end->format('Y-m-d'));

            $workingDays = $configurations[$i]['working_day_per_week'];
            $annualLeaveDays = (20 * $workingDays) / 5;

            $totalLeaveDays += (($months / 12) * $annualLeaveDays);
        }

        $carry_over_days = $contractDetails->carryoverHours / ($contractDetails->workingHours / $contractDetails->workingDayPerWeek);
        $totalLeaveDays += $carry_over_days;


        foreach ($leaveRequests as $request) {
            $leaveStartDate = new DateTime($request->leaveStartDate);
            $leaveEndDate = new DateTime($request->leaveEndDate);
            $days = $leaveStartDate->diff($leaveEndDate)->days + 1;

            if ($request->leaveStatus == LeaveStatusEnum::Pending) {
                $pendingDays += $days;
            } elseif ($request->leaveStatus == LeaveStatusEnum::Approved) {
                if ($request->reason == LeaveReasonEnum::SickLeave) {
                    $sickDays++;
                }
                $approvedDays += $days;
            }
        }

        $daysAvailable = ceil($totalLeaveDays) - $approvedDays + $sickDays;

        return [
            'days_available' => $daysAvailable,
            'pending_days' => $pendingDays,
            'approved_days' => $approvedDays,
            'total_leave_days' => ceil($totalLeaveDays),
        ];
    }
}
