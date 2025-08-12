<?php

namespace koinon\time_tracking\controllers;

use koinon\time_tracking\enums\LeaveStatusEnum;
use koinon\time_tracking\models\TimeTrackingContractLeaveRequestsModel;
use koinon\time_tracking\views\ChairLeaveRequestView;
use Exception;

class ChairLeaveRequestController
{
    /**
     * @param ChairLeaveRequestView $view, TimeTrackingContractLeaveRequestsModel $model, $url_lang, $file_url
     * @return void
     */
    public function __construct(protected ChairLeaveRequestView $view, protected TimeTrackingContractLeaveRequestsModel $model)
    {
    }

    /**
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    public function handleRequest(): void
    {
        global $url_lang, $file_url, $request;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($request['post']['bulk_action'], $request['post']['selected_requests'])) {
            try {
                $action = $request['post']['bulk_action'];
                $selectedIds = $request['post']['selected_requests'];

                foreach ($selectedIds as $id) {
                    switch ($action) {
                        case 'approve':
                            $this->model->updateLeaveStatus($id, LeaveStatusEnum::Approved->value);
                            break;
                        case 'reject':
                            $this->model->updateLeaveStatus($id, LeaveStatusEnum::Rejected->value);
                            break;
                        case 'delete':
                            $this->model->deleteLeaveRequest($id);
                            break;
                    }
                }
                if ($action == 'approve') {
                    $_SESSION['success'] = vars('selected_leave_request_approved');
                } elseif ($action == 'reject') {
                    $_SESSION['success'] = vars('selected_leave_request_rejected');
                } elseif ($action == 'delete') {
                    $_SESSION['success'] = vars('selected_leave_request_deleted');
                }
            } catch (Exception $e) {
                $_SESSION['error'] = vars('error_occurred') . ': ' . $e->getMessage();
            }

            redirect($url_lang . $file_url);
        }

        if (isset($request['post']['updateStatus'])) {
            $leave_status = $request['db']['leave_status'];
            $leave_id = $request['db']['leave_id'];

            $status = $this->model->updateLeaveStatus($leave_id, $leave_status);
            if ($status) {
                if ($leave_status == LeaveStatusEnum::Approved->value) {
                    $_SESSION['success'] = vars('leave_request_approved');
                } elseif ($leave_status == LeaveStatusEnum::Rejected->value) {
                    $_SESSION['success'] = vars('leave_request_rejected');
                }
            } else {
                $_SESSION['error'] = vars('no_leave_requests_found');
            }
            redirect($url_lang . $file_url);
        }

        if (isset($request['get']['del'])) {
            $leave_id = $request['get']['del'];

            $status = $this->model->deleteLeaveRequest($leave_id);
            if ($status) {
                $_SESSION['success'] = vars('leave_request_deleted');
            } else {
                $_SESSION['error'] = vars('no_leave_requests_found');
            }

            // Redirect after processing
            redirect($url_lang . $file_url);
        }

        # STANDARD VIEW
        if (!isset($request['post']['updateStatus']) && !isset($request['get']['del']) && !isset($request['get']['add'])) {
            $this->chairLeaveRequestView();
        }
    }

    /**
     * @throws Exception
     */
    public function chairLeaveRequestView(): void
    {
        global $url_ftp, $config, $request, $url_lang, $file_url;
        $global_delete_confirmation = getConfirmationPopup(vars("del_rec"), vars("delete"), vars("cancel"));
        $config['js'] .= $global_delete_confirmation['js'];
        $show_options = ["pending", "approved", "rejected"];
        $show = (isset($request['sess']['show']) && in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'pending';

        if (isset($request['get']['show']) && in_array($request['get']['show'], $show_options)) {
            $show = $request['get']['show'];
            $_SESSION['show'] = $request['get']['show'];
        }

        $title = '';
        if ($show == 'pending') {
            $title = vars('pending_requests');
        } elseif ($show == 'approved') {
            $title = vars('approved_requests');
        } elseif ($show == 'rejected') {
            $title = vars('rejected_requests');
        }

        $leave_requests_data = $this->model->getLeaveRequestByStatus();
        if ($show == 'approved') {
            $leave_requests_data	=	$this->model->getLeaveRequestByStatus(1);
        } elseif ($show == 'rejected') {
            $leave_requests_data	=	$this->model->getLeaveRequestByStatus(2);
        }

        if ($leave_requests_data !== []) {
            $config['js'] .= '<script>
            const checkboxes = document.querySelectorAll(".request-checkbox");
            const selectAll = document.getElementById("select-all");
            const actionContainer = document.getElementById("bulk-action-container");
        
            function updateActionVisibility() {
                const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
                if (anyChecked) {
                    actionContainer.classList.remove("d-none");
                    actionContainer.classList.add("d-flex");
                } else {
                    actionContainer.classList.remove("d-flex");
                    actionContainer.classList.add("d-none");
                }
            }
        
            checkboxes.forEach(cb => cb.addEventListener("change", updateActionVisibility));
            selectAll.addEventListener("change", function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateActionVisibility();
            });
            
            document.addEventListener("DOMContentLoaded", function () {
                const form = document.getElementById("inline-action-form");
                const leaveIdInput = document.getElementById("inline-leave-id");
                const statusInput = document.getElementById("inline-leave-status");
        
                document.querySelectorAll(".btn-approve, .btn-reject").forEach(button => {
                    button.addEventListener("click", function () {
                        const leaveId = this.getAttribute("data-id");
                        const status = this.getAttribute("data-status");
        
                        leaveIdInput.value = leaveId;
                        statusInput.value = status;
        
                        form.submit();
                    });
                });
            });
        </script>';
        }

        require_once($url_ftp . 'templates/top.php');
        $this->view->render($url_lang, $file_url, $show, $title, $global_delete_confirmation, $leave_requests_data);
        require_once($url_ftp . 'templates/bottom.php');
    }
}
