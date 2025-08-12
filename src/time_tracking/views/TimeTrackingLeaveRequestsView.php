<?php

namespace koinon\time_tracking\views;

use DateTime;
use Exception;
use Form;
use koinon\time_tracking\dtos\TimeTrackingContractDTO;
use koinon\time_tracking\dtos\TimeTrackingLeaveRequestDTO;
use koinon\time_tracking\enums\LeaveReasonEnum;
use PolyForm;
use Select;
use DateInput;

class TimeTrackingLeaveRequestsView
{
    /**
     * Renders the contracts for a student.
     *
     * @param list<TimeTrackingContractDTO> $contracts List of contracts to display.
     * @param string $url_lang
     * @param string $file_url
     */
    public function renderContracts(array $contracts, string $url_lang, string $file_url): void
    {
        echo '<div class="contract d-flex justify-content-end">';
        $form = new Form();
        $form->initialize($url_lang . $file_url, 'contract', 'post');
        $options = [];
        foreach ($contracts as $contract) {
            $options[$contract->id] = date("d M Y", strtotime((string) $contract->contractStartDate)) . ' to ' . date("d M Y", strtotime((string) $contract->contractEndDate)) . ' | ' . createComprehensibleTime($contract->workingHours) . ' / ' . vars("week");
        }
        $form->select('select_contract', $options, $_SESSION['contract_id']);
        $form->transact(vars('select'));
        echo '</div>';
    }

    /**
     * Renders the dashboard with leave request statistics.
     *
     * @param array<string,float|int> $dashboardData Data for the dashboard counters.
     * @param list<TimeTrackingLeaveRequestDTO> $leaveRequests List of leave requests to display.
     */
    public function renderDashboard(array $dashboardData, array $leaveRequests): void
    {
        global $config;
        echo content(403);

        echo '<div class="row">
                <div class="col-md-3">
                    <div class="counter-box muted">
                        <span class="glyphicon glyphicon-adjust"></span>
                        <span class="counter">' . $dashboardData['days_available'] . '</span>
                        <p>' . vars("available_vacation_days") . '</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="counter-box warning">
                        <span class="glyphicon glyphicon-hourglass"></span>
                        <span class="counter">' . $dashboardData['pending_days'] . '</span>
                        <p>' . vars("pending_vacation_requests") . '</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="counter-box success">
                        <span class="glyphicon glyphicon-ok-sign"></span>
                        <span class="counter">' . $dashboardData['approved_days'] . '</span>
                        <p>' . vars("approved_vacation_days") . '</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="counter-box info">
                        <span class="glyphicon glyphicon-calendar"></span>
                        <span class="counter">' . $dashboardData['total_leave_days'] . '</span>
                        <p>' . vars("total_vacation_days") . '</p>
                    </div>
                </div>
            </div>';
        echo '<div class="min-vh-55 mt-4"';
        global $url_lang, $file_url;
        echo'><p><a href="'.$url_lang.$file_url.'add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('create_leave_request').'</a>';
        $this->renderLeaveRequestsTable($leaveRequests);
        echo '</div>';
        $global_delete_confirmation = getConfirmationPopup(vars("del_rec"), vars("delete"), vars("cancel"));

        $config['js'] .= $global_delete_confirmation['js'];
        echo $global_delete_confirmation['html'];
    }

    /**
     * Renders the leave requests table.
     *
     * @param list<TimeTrackingLeaveRequestDTO> $leaveRequests List of leave requests to display.
     */
    private function renderLeaveRequestsTable(array $leaveRequests): void
    {
        global $url_lang, $file_url;
        echo '<table class="table table-striped">
		<thead>
		<tr>
			<th>'. vars('request_created_on') .'</th>
			<th>'. vars('leave_start_date').'</th>
			<th>'. vars('leave_end_date') .'</th>
			<th>'. vars('reason') .'</th>
			<th>'.vars('request_status') .'</th>
			<th colspan="2">'.vars('action') .'</th>
		</tr>
		</thead>
		<tbody>';

        if (empty($leaveRequests)) {
            echo '<tr><td class="text-center" colspan="7">'.vars('no_leave_requests_found').'</td></tr>';
        } else {
            foreach ($leaveRequests as $request) {
                echo '<tr>';
                echo '<td>' . date('d.m.y', strtotime($request->createdAt)) . '</td>';
                echo '<td>' . date('d.m.y', strtotime($request->leaveStartDate)) . '</td>';
                echo '<td>' . date('d.m.y', strtotime($request->leaveEndDate)) . '</td>';
                echo '<td>' . $request->reason->getLabel() . '</td>';
                echo '<td>' . $request->leaveStatus->getLabel() . '</td>';
                if ($request->leaveStatus->canBeModified()) {
                    echo '<td><a href="' . $url_lang . $file_url . 'edit/' . $request->id . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit_data') . '</a></td>';
                    echo '<td><a href="#" class="btn btn-danger delete-btn" role="button" data-href="'.$url_lang.$file_url.'/del/'.$request->id.'"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
                } else {
                    echo '<td></td><td></td>';
                }
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
    }

    /**
     * @throws Exception
     */
    public function render(string $url_lang, string $file_url): PolyForm
    {
        global $request;
        $lastDatePreviousMonth = (new DateTime('first day of this month'))->modify('-1 day');
        $leave_request_add = new PolyForm();
        echo '<h2 class="mb-5">'.vars('create_leave_request').'</h2>';
        $leave_request_add->initialize($url_lang.$file_url.'add/', 'added');
        $leave_request_add->add((new DateInput('leave_start'))->setDefaultValue($request['post']['leave_start'] ?? '')->setRequired()->setSize('col-sm-4'));
        $validEnd =    function ($value) {
            global $request;
            $start_b = $request['post']['leave_start'];
            $lastDatePreviousMonth = (new DateTime('first day of this month'))->modify('-1 day');
            if ($value == 0) {
                return 1;
            }
            if ($start_b > $value) {
                return  vars('enter_valid_time');
            }
            if (!isset($request['post']['confirm_action']) && new DateTime($start_b) < $lastDatePreviousMonth) {
                return vars('leave_before_last_month');
                // Add this to language vars for messaging
            } elseif (!isLeaveRequestWithinContract($_SESSION['contract_id'], $start_b, $value)) {
                return  vars('outside_contract_periods');
            } else {
                return 0;
            }
        };
        $leave_request_add->add((new DateInput('leave_end'))->setDefaultValue($request['post']['leave_end'] ?? '')->setValidation($validEnd)->setSize('col-sm-4'));
        $leave_request_add->add((new Select('reason', LeaveReasonEnum::selections(), true))->setDefaultValue($request['post']['reason'] ?? '')->setRequired()->setSize('col-sm-4'));

        if (isset($request['post']['leave_end']) && new DateTime($request['post']['leave_end']) < $lastDatePreviousMonth && new DateTime($request['post']['leave_end']) >= new DateTime($request['post']['leave_start'])) {
            $leave_request_add->checkbox('confirm_action', [1 => vars('warning_for_past_leave_request')]);
        }
        $leave_request_add->transact(vars('create_leave_request'), $url_lang.$file_url);

        return $leave_request_add;

    }

    public function renderEdit(string $url_lang, string $file_url, ?TimeTrackingLeaveRequestDTO $leave_request): PolyForm
    {
        if ($leave_request === null) {
            redirect($url_lang.$file_url);
        }
        $leave_start_date =  date('d.m.Y', strtotime($leave_request->leaveStartDate));
        $leave_end_date =  date('d.m.Y', strtotime($leave_request->leaveEndDate));
        $leave_request_edit = new PolyForm();
        echo '<h2 class="mb-5">'.vars('update_leave_request').'</h2><div class="min-vh-55">';
        $leave_request_edit->initialize($url_lang.$file_url.'edit/'.$leave_request->id, 'edited');

        $leave_request_edit->input_fixed(
            'leave_start',
            $leave_start_date
        );

        $leave_request_edit->input_fixed(
            'leave_end',
            $leave_end_date
        );

        $leave_request_edit->add((new Select('reason', LeaveReasonEnum::selections(), true))->setDefaultValue($leave_request->reason->value)->setRequired('true')->setSize('col-sm-4'));

        $leave_request_edit->transact(vars('update_leave_request'), $url_lang.$file_url);

        return $leave_request_edit;
    }

}
