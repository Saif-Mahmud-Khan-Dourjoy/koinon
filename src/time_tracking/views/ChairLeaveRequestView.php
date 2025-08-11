<?php

namespace koinon\time_tracking\views;

use DateTime;
use Exception;

class ChairLeaveRequestView
{
    /**
     * Renders the leave request page with a table of leave requests.
     *
     * @param string $show The type of requests to show (pending, approved, rejected).
     * @param string $title The title of the page.
     * @param array<string, string> $global_delete_confirmation Confirmation message for deletion.
     * @param list<array<string, mixed>> $leave_requests_data Data for leave requests to display.
     * @throws Exception
     */
    public function render(string $url_lang, string $file_url, string $show, string $title, array $global_delete_confirmation, array $leave_requests_data): void
    {
        echo content(402);
        echo '<h1>'.$title.'</h1>';
        if ($show == 'pending') {
            echo '<div class="alert alert-warning" role="alert"><span class="glyphicon glyphicon-warning-sign"></span>  ';
            echo vars('warning_text_for_past_leave_date_requests');
            echo '</div>';
        }


        echo $global_delete_confirmation['html'];
        echo '<form method="post" id="bulk-action-form">';
        echo '<div id="bulk-action-container" class="mb-2 d-none float-end d-flex align-items-center gap-3"">
            <select name="bulk_action" class="form-select" style="width: 200px;" required>
                <option value="">'.vars('select_action').'</option>';
        if ($show == 'pending' || $show == 'rejected') {
            echo '<option value="approve">' . vars('approve_selected') . '</option>';
        }
        if ($show == 'pending' || $show == 'approved') {
            echo '<option value="reject">' . vars('reject_selected') . '</option>';
        }
        echo '<option value="delete">'.vars('delete_selected').'</option>
            </select>
            <button type="submit" class="btn btn-primary">'.vars('submit_action').'</button>
        </div>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item">';
        echo '<a class="nav-link';
        if ($show == 'pending') {
            echo ' active';
        }
        echo '" href="' . $url_lang . $file_url . '?show=pending">'.vars('pending_requests').'</a>';
        echo '</li>';

        echo '<li class="nav-item">';
        echo '<a class="nav-link';
        if ($show == 'approved') {
            echo ' active';
        }
        echo '" href="' . $url_lang . $file_url . '?show=approved">'.vars('approved_requests').'</a>';
        echo '</li>';

        echo '<li class="nav-item">';
        echo '<a class="nav-link';
        if ($show == 'rejected') {
            echo ' active';
        }
        echo '" href="' . $url_lang . $file_url . '?show=rejected">'.vars('rejected_requests').'</a>';
        echo '</li>';
        echo '</ul>';


        echo '<table class="table table-striped" id="leave-requests-table">
                <thead>
                    <tr>
                        <th>';
        if (count($leave_requests_data) > 0) {
            echo '<input type="checkbox" id="select-all" />';
        }
        echo '</th>
                        <th>'.vars('name').'</th>
                        <th>'.vars('request_created_on').'</th>
                        <th>'.vars('leave_start_date').'</th>
                        <th>'.vars('leave_end_date').'</th>
                        <th>'.vars('reason').'</th>
                        <th colspan="2">'.vars('action').'</th>
                    </tr>
                </thead>		
                <tbody>';



        if (count($leave_requests_data) === 0) {
            echo '<tr><td colspan="7">'.vars('no_leave_requests_found').'</td></tr>';
        } else {
            foreach ($leave_requests_data as $leave_requests) {
                $req_reason = $leave_requests['reason'] == 1 ? vars('holiday') : ($leave_requests['reason'] == 2 ? vars('extra') : ($leave_requests['reason'] == 3 ? vars('other') : vars('sickness')));

                // get last date of the past month
                $lastDatePreviousMonth = (new DateTime('first day of this month'))->modify('-1 day');

                // Format for date comparison
                $leaveStartDate = new DateTime($leave_requests['leave_start_date']);

                // Check if the leave dates are not from past month
                $isInPastMonth = $leaveStartDate < $lastDatePreviousMonth;

                // Add a warning class if the dates are from the past month
                $rowClass = (($show == 'pending') && $isInPastMonth) ? 'table-warning' : ''; // Use Bootstrap class for warning

                echo '<tr class="' . $rowClass . '">';
                echo '<td><input type="checkbox" class="request-checkbox" name="selected_requests[]" value="' . $leave_requests['id'] . '"></td>';
                echo '<td>'.$leave_requests['name'].'</td>';
                echo '<td>'.date("d.m.Y", strtotime((string) $leave_requests['created_at'])).'</td>';
                echo '<td>'.date("d.m.Y", strtotime((string) $leave_requests['leave_start_date'])).'</td>';
                echo '<td>'.date("d.m.Y", strtotime((string) $leave_requests['leave_end_date'])).'</td>';
                echo '<td>'.$req_reason.'</td>';
                echo '<td><a href="#" class="btn btn-danger delete-btn" role="button" data-href="'.$url_lang.$file_url.'/del/'.$leave_requests['id'].'"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
                echo '<td>' . $this->getLeaveRequestButtons($leave_requests['leave_status'], $leave_requests['id']) . '</td>';
                echo '</tr>';
            }
        }
        echo "</tbody></table>";
        echo '</form>';
        echo '<form id="inline-action-form" method="post" style="display: none;">
        <input type="hidden" name="updateStatus" value="true" />
        <input type="hidden" name="leave_id" id="inline-leave-id" />
        <input type="hidden" name="leave_status" id="inline-leave-status" />
      </form>';
    }

    public function getLeaveRequestButtons(int $leaveStatus, string $leaveId): string
    {
        $buttons = '';

        if ($leaveStatus == 0) {
            $buttons .= '<div class="d-flex gap-2">';
            $buttons .= '<button type="button" class="btn btn-primary btn-approve" data-id="'.$leaveId.'" data-status="1">
                        <span class="glyphicon glyphicon-ok-sign" aria-hidden="true"></span> '.vars('genehmigen').'
                     </button>';
            $buttons .= '<button type="button" class="btn btn-primary btn-reject" data-id="'.$leaveId.'" data-status="2">
                        <span class="glyphicon glyphicon-remove-sign" aria-hidden="true"></span> '.vars('reject').'
                     </button>';
            $buttons .= '</div>';
        } elseif ($leaveStatus == 1) {
            $buttons .= '<button type="button" class="btn btn-primary btn-reject" data-id="'.$leaveId.'" data-status="2">
                        <span class="glyphicon glyphicon-remove-sign" aria-hidden="true"></span> '.vars('reject').'
                     </button>';
        } else {
            $buttons .= '<button type="button" class="btn btn-primary btn-approve" data-id="'.$leaveId.'" data-status="1">
                        <span class="glyphicon glyphicon-ok-sign" aria-hidden="true"></span> '.vars('genehmigen').'
                     </button>';
        }

        return $buttons;
    }
}
