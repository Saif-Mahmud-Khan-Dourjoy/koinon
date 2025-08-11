<?php

namespace koinon\rights_mgmt\controller;

use DateMalformedStringException;
use koinon\rights_mgmt\model\RightsOverviewModel;
use koinon\rights_mgmt\view\RightsOverviewView;
use PHPMailer\PHPMailer\Exception;

class RightsOverviewController
{
    public string $to_base_url;
    /**
     * @var array<int, string>
     */
    private array $right_select;
    /**
     * @var array<int, string>
     */
    private array $categories;
    /**
     * @var array<int, string>
     */
    private array $right_status;

    /**
     * @param RightsOverviewView $view
     * @param RightsOverviewModel $model
     * @param array<string, array<string,string|int>> $request
     * @param string $url_lang
     * @param string $file_url
     * @param string $url_ftp
     * @param array<int|string, int|string|null> $userdata
     */
    public function __construct(
        private readonly RightsOverviewView  $view,
        private readonly RightsOverviewModel $model,
        private readonly array                    $request,
        public string                                    $url_lang,
        public string                                    $file_url,
        public string                                    $url_ftp,
        private readonly array                                     $userdata
    ) {
        $this->loaddata($this->request);
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    private function loaddata(array $request): void
    {
        $this->to_base_url = 'https://campus.tum.de/tumonline/pl/ui/$ctx/wbfunktionen.listefunkpers?pOrgNr=';
        addConfigfiles();
        $this->categories[0] = vars('all_categories');
        $this->right_select[0] = vars('all_roles');


        $this->right_status = [0 => vars('submitted'), 1 => vars('rec'), 2 => vars('completed')];
        $cats = $this->model->getAllRightCategory();
        foreach ($cats as $category) {
            $this->categories[$category->id] = $category->title;
        }

        if (isset($request['get']['cat']) and array_key_exists($request['get']['cat'], $this->categories)) {
            $_SESSION['view_cat'] = $request['sess']['view_cat'] = $request['db']['cat'];
        }

        $roles = $this->model->getAllRightRoles();
        foreach ($roles as $role) {
            if ((isset($request['sess']['view_cat']) and $request['sess']['view_cat'] != 0 and $role->category == $request['sess']['view_cat']) or !isset($request['sess']['view_cat']) or $request['sess']['view_cat'] == 0) {
                $this->right_select[$role->id] = $role->title;
            }
        }

    }


    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function handleRequest(array $request): void
    {
        try {
            if (isset($request['db']['add'])) {
                $this->add($request);
            }
            if (!isset($request['db']['add'])) {
                $this->overview($request);
            }
        } catch (DateMalformedStringException|Exception $e) {
            $_SESSION['error'] = vars('exception').' '.$e->getMessage();
        }


    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     * @throws DateMalformedStringException|Exception
     */
    private function add(array $request): void
    {
        $right = $this->model->getChairApprovalRequests(by_id:$request['db']['rightid']);
        if ($right == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url);
        }


        $approval_type = $request['db']['add'] == '1' ? 'a' : 'r';
        $approval_text = ['a' => vars('registered'), 'r' => vars('rejected')];

        $add_role_form = $this->view->renderApprovalForm(
            $right[0],
            $this->url_lang,
            $this->file_url,
            $approval_text,
            $approval_type,
            $request
        );



        // Check if the form is filled
        if ($add_role_form->isFilled()) {

            $comment = $request['db']['comment'] ?? '';

            $result = $this->model->processApproval(
                $right[0],
                $approval_type,
                $approval_text,
                $comment,
                $this->userdata,
                $request['db']['rightid']
            );

            if ($result['success']) {
                $_SESSION['success'] = vars('edited');
                redirect($this->url_lang . $this->file_url);
            } else {
                echo $result['message'];
            }


        }

    }
    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     * @throws DateMalformedStringException
     */
    private function overview(array $request): void
    {

        if (isset($request['get']['r']) && array_key_exists($request['get']['r'], $this->right_select)) {
            $_SESSION['view_r'] = $request['sess']['view_r'] = $request['db']['r'];
        } elseif (!isset($request['sess']['view_r']) || !array_key_exists($request['sess']['view_r'], $this->right_select)) {
            $_SESSION['view_r'] = $request['sess']['view_r'] = 0;
        }

        // Handle category selection
        if (isset($request['get']['cat']) && array_key_exists($request['get']['cat'], $this->categories)) {
            $_SESSION['view_cat'] = $request['sess']['view_cat'] = $request['db']['cat'];
        } elseif (!isset($request['sess']['view_cat']) || !array_key_exists($request['sess']['view_cat'], $this->categories)) {
            $_SESSION['view_cat'] = $request['sess']['view_cat'] = 0;
        }

        // Handle status selection
        if (isset($request['get']['status']) && array_key_exists($request['get']['status'], $this->right_status)) {

            $_SESSION['view_status'] = $request['sess']['view_status'] = $request['get']['status'];

        } elseif (!isset($request['sess']['view_status']) || !array_key_exists($request['sess']['view_status'], $this->right_status)) {
            $_SESSION['view_status'] = $request['sess']['view_status'] = 1;
        }


        $role_rights = $this->model->getChairApprovalRequests(
            status: (int)$request['sess']['view_status'],
            categoryId: $request['sess']['view_cat'] ? (int)$request['sess']['view_cat'] : null,
            rightId: $request['sess']['view_r'] ? (int)$request['sess']['view_r'] : null
        );


        $rights = [];
        $right_list = [];
        foreach ($role_rights as $role_right) {
            $rights[$role_right->right_id]['title'] = $role_right->title;
            $rights[$role_right->right_id]['internal_note'] = $role_right->internal_note;

            $right_list[$role_right->right_id][$role_right->id] = [
                'lastname' => $role_right->lastname,
                'firstname' => $role_right->firstname,
                'username' => $role_right->username,
                'tumonline_orgid' => $role_right->orgid,
                'lehrstuhl' => $role_right->shortname,
                'lrz' => $role_right->orgnummer,
                'requested_limit' => $role_right->requested_limit->format('Y-m-d'),
                'request_initiated' => $role_right->request_initiated->format('Y-m-d'),
                'status' => $role_right->status,
                'approved' => $role_right->approved
            ];
        }

        $this->view->renderOverview(
            $this->right_status,
            $this->categories,
            $this->right_select,
            $request['sess']['view_status'],
            $request['sess']['view_cat'],
            $request['sess']['view_r'],
            $rights,
            $right_list,
            $this->url_ftp,
            $this->to_base_url,
            $this->url_lang,
            $this->file_url
        );

    }
}
