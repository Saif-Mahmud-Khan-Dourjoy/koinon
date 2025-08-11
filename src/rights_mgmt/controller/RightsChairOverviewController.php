<?php

namespace koinon\rights_mgmt\controller;

use DateMalformedStringException;
use Exception;
use koinon\models\common\user\Chair;
use koinon\rights_mgmt\model\DTOs\ChairApprovalRequests;
use koinon\rights_mgmt\model\DTOs\RightRequestWithOverview;
use koinon\rights_mgmt\model\RightsChairOverviewModel;
use koinon\rights_mgmt\view\RightsChairOverviewView;
use MyMailer;
use DateTime;
use PolyForm;

class RightsChairOverviewController
{
    /**
     * @var string
     */
    private string $cur_view;
    /**
     * @var array<int, string>
     */
    private array $yesno;
    /**
     * @var array<int, string>
     */
    private array $categories;
    /**
     * @var bool
     */
    private bool $ls_admin;
    private ?Chair $ls_info;

    /**
     * @param RightsChairOverviewView $view
     * @param RightsChairOverviewModel $model
     * @param array<string, array<string,string|int>> $request
     * @param string $url_lang
     * @param string $file_url
     * @param string $url_ftp
     * @param array<int|string, int|string|null> $userdata
     */
    public function __construct(
        private readonly RightsChairOverviewView  $view,
        private readonly RightsChairOverviewModel $model,
        private readonly array                    $request,
        public string                                    $url_lang,
        public string                                    $file_url,
        public string                                    $url_ftp,
        private array                                     $userdata
    ) {
        $this->loaddata($this->request);
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function loaddata(array $request): void
    {
        $tabviews = ["request", "approval"];
        $this->cur_view = (isset($request['get']['v']) && in_array($request['get']['v'], $tabviews, true)) ? $request['get']['v'] : 'request';

        $this->ls_info = $this->model->getChairInfo($this->userdata['org']);
        $this->ls_admin = ($this->userdata['id'] === $this->ls_info?->leitung_id || $this->userdata['id'] === $this->ls_info?->manager);
        $cat_req = $this->model->getAllRightCategory();
        foreach ($cat_req as $cat_tmp) {
            $this->categories[$cat_tmp->id] = $cat_tmp->title ?? '';
        }
        $this->yesno = [1 => vars('yes'), 0 => vars('no')];
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function handleRequest(array $request): void
    {
        try {
            if (isset($request['get']['approve']) && $this->ls_admin) {
                $this->approve($request);
            }
            if (isset($request['get']['del'])) {
                $this->delete($request);
            }
            if (isset($request['get']['request'])) {
                $this->handleUserRequest($request);
            }
            if (!isset($request['db']['request']) and !isset($request['db']['del']) and !isset($request['db']['approve'])) {
                $this->overviewChair();
            }
        } catch (DateMalformedStringException $e) {
            $_SESSION['error'] = vars('exception').' '.$e->getMessage();
        }
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     * @throws DateMalformedStringException
     */
    private function approve(array $request): void
    {
        $right_req = $this->model->getRequestForApproval($this->userdata['id'], (int)$request['db']['approve']);
        if ($right_req == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url);
        }
        $role = $right_req;

        $approval_type = $request['db']['type'] == 'a' ? 'a' : 'r';
        $approval_text = ['a' => 'genehmigt', 'r' => 'abgelehnt'];
        $approve_reject_form = new PolyForm();
        $approve_reject_form = $this->view->approveRejectForm($approve_reject_form, $this->url_ftp, $this->url_lang, $this->file_url, $approval_type, $request, $approval_text, $role);
        if ($approve_reject_form->isFilled()) {
            // TODO: add below things for global
            //            $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
            //            $db->query("SET SESSION MAX_EXECUTION_TIME=5000");
            //            set_time_limit(10);  // total script time limit
            try {

                $success = $this->model->approveRequest(
                    (int)$request['db']['approve'],
                    $this->userdata['id'],
                    $this->userdata['firstname'],
                    $this->userdata['lastname'],
                    $approval_type,
                    $approval_text
                );

                if (!$success) {
                    $_SESSION['error'] = vars('database_error') . ' [No matching record or no change]';
                    redirect($this->url_lang . $this->file_url);
                    exit;
                }


                # send mail
                if ($this->ls_admin and $role->user_id != $this->userdata['id']) {
                    $msg = '<h1 style="margin-top: 50px;">'.vars('rights_req').' '.$approval_text[$approval_type].'</h1>';
                    $msg .= '<p>'.vars('your_rights').' '.$role->title.' '.vars('at_org').' '.$role->chair_name.' '.vars('created_by').' '.$this->userdata['firstname'].' '.$this->userdata['lastname'].' '.vars('am').' '.date("d.m.Y").' '.$approval_text[$approval_type].'.</p>';

                    $msgtitle = vars('rights_req') .' '.$approval_text[$approval_type];
                    $msg_recipient = $role->username.'@mytum.de';
                    $mailSuccess = MyMailer::simpleSendMail($msg, $msgtitle, $msg_recipient);

                    if (!$mailSuccess) {
                        unset($request['post']['approved']);
                        $_SESSION['error'] = vars('mail_failed') . ' [mail sending error]';
                        redirect($this->url_lang . $this->file_url);
                        exit;
                    } else {
                        if ($approval_type == 'a') {
                            $_SESSION['success']	=	vars('approved_requests');
                        } else {
                            $_SESSION['success']	=	vars('rejected_requests');
                        }
                        redirect($this->url_lang.$this->file_url.'?v=approval');
                    }
                }
            } catch (Exception $e) {
                $_SESSION['error'] = vars('database_error') . ' [' . $e->getMessage() . ']';
                redirect($this->url_lang . $this->file_url);
                exit;
            }

        }


    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function delete(array $request): void
    {

        $role = $this->model->getSpecificRightRequest($this->userdata['org'], $this->userdata['id'], $request['db']['del']);
        if ($role === null) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url);
        }

        $delete_form = $this->view->deleteForm($this->url_ftp, $this->url_lang, $this->file_url, $request, $role);
        if ($delete_form->isFilled()) {
            $success = $this->model->deactivateRightRequest($this->userdata['org'], $this->userdata['id'], $request['db']['del']);
            if ($success) {
                $_SESSION['success']	=	vars('deleted');
            } else {
                $_SESSION['error'] = vars('not_found');
            }
            redirect($this->url_lang.$this->file_url);

        }

    }

    /**
     * @param array<string, array<string,string|int>>  $request
     * @return void
     */
    private function handleUserRequest(array $request): void
    {


        if ($this->ls_info->central_teaching == 0) {
            $rights_req = $this->model->categorieswithOutCentralTeaching();
        } else {
            $rights_req = $this->model->getAllRightsOverview();
        }

        $roles = [];
        $role_detail = [];
        foreach ($rights_req as $roles_tmp) {
            $roles[$roles_tmp->category][$roles_tmp->id]['title'] = $roles_tmp->title;
            $roles[$roles_tmp->category][$roles_tmp->id]['description'] = $roles_tmp->description;
            $roles[$roles_tmp->category][$roles_tmp->id]['max_duration'] = $roles_tmp->max_duration;
            $roles[$roles_tmp->category][$roles_tmp->id]['contact_mail'] = $roles_tmp->contact_mail;
            $role_detail[$roles_tmp->id]['title'] = $roles_tmp->title;
            $role_detail[$roles_tmp->id]['description'] = $roles_tmp->description;
            $role_detail[$roles_tmp->id]['max_duration'] = $roles_tmp->max_duration;
            $role_detail[$roles_tmp->id]['comment_required'] = $roles_tmp->comment_required;
        }

        if (!isset($request['db']['submit'])) {

            if (isset($request['db']['requested_right']) and array_key_exists($request['db']['requested_right'], $role_detail)) {

                $chair_data = $this->model->getChairHead($this->userdata['org']);

                if ($chair_data == null) {
                    $_SESSION['error'] = vars('error_no_leitung');
                    unset($request['get']['requested_right']);
                    redirect($this->url_lang . $this->file_url . '?request');
                } else {

                    $proposed_date = new DateTime('+ 1 year');
                    $request['db']['requested_limit'] = empty($request['db']['requested_limit'])
                        ? $proposed_date->format('d.m.Y')
                        : $request['db']['requested_limit'];

                    // Initialize PolyForm
                    $edit_conf =  $this->view->requestForm($this->url_lang, $this->file_url, $request, $chair_data, $role_detail);


                    // Check if the form is filled and valid
                    if ($edit_conf->isFilled()) {
                        $requested_limit = valid_date($request['db']['requested_limit']);
                        // Insert query if no errors
                        $approved = $this->ls_admin ? 1 : 0;
                        $approved_by = $this->ls_admin ? $this->userdata['id'] : 0;
                        $approved_note = $this->ls_admin
                            ? "approved by " . $this->userdata['lastname'] . ", " . $this->userdata['firstname'] . " (" . $this->userdata['id'] . ") at " . date('d.m.Y')
                            : '';



                        $request = $this->model->createRightsRequest(
                            userdata: $this->userdata,
                            request: $request,
                            requested_limit: $requested_limit,
                            approved: $approved,
                            approved_by: $approved_by,
                            approved_note: $approved_note
                        );

                        if ($request) {
                            $_SESSION['success'] = vars('success_entriesupd');
                            redirect($this->url_lang . $this->file_url);
                        }


                    }

                }
            } else {

                $this->view->overviewRequests(
                    $this->categories,
                    $roles,
                    $this->url_lang,
                    $this->file_url,
                    $this->url_ftp
                );
            }
        }
    }

    /**
     * @return void
     * @throws DateMalformedStringException
     */
    private function overviewChair(): void
    {
        /**
         * @var array<int, array<int,RightRequestWithOverview>>|array<int, array<int,ChairApprovalRequests>> $rightrequests
         */
        $rightrequests = [];
        if ($this->cur_view == 'request') {
            $req_rights = $this->model->getUserRightsRequests($this->userdata['id'], $this->userdata['org']);

            foreach ($req_rights as $right) {
                $requested_limit = new DateTime($right->requested_limit);
                $now = new DateTime();
                $newStatus = ($right->status === 2 && $requested_limit < $now) ? 3 : $right->status;

                $rightrequests[$newStatus][$right->id] = new RightRequestWithOverview(
                    status: $newStatus,
                    id: $right->id,
                    right_id: $right->right_id,
                    requested_limit: $requested_limit->format('d.m.Y'),
                    request_initiated: $right->request_initiated,
                    approved: $right->approved,
                    title: $right->title,
                    description: $right->description
                );
            }


        }
        if ($this->cur_view == 'approval') {

            $req_rights = $this->model->getChairRightsRequests($this->userdata['id']);


            foreach ($req_rights as $right) {
                $rightrequests[$right->approved][$right->id] = new ChairApprovalRequests(
                    status: $right->status,
                    id: $right->id,
                    right_id: $right->right_id,
                    requested_limit: $right->requested_limit,
                    request_initiated: $right->request_initiated,
                    approved: $right->approved,
                    title: $right->title,
                    description: $right->description,
                    lastname: $right->lastname,
                    firstname: $right->firstname,
                    shortname: $right->shortname
                );
            }




        }
        $this->view->overviewRightsPage($this->url_ftp, $this->url_lang, $this->file_url, $this->ls_admin, $this->cur_view, $this->yesno, $rightrequests);







    }


}
