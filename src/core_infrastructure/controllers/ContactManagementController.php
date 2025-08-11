<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\ContactManagementModel;
use koinon\core_infrastructure\views\ContactManagementView;

class ContactManagementController
{
    /**
     * @var array<int, string>|null
     */
    public ?array $schools;
    /**
     * @var array<int, string>
     */
    public array $positions;
    /** @var array<string, mixed> */
    public array $userdata;
    public readonly int $user_type;

    public string $url_lang;

    public string $file_url;


    public function __construct(private readonly ContactManagementModel $model, private readonly ContactManagementView $view)
    {
        global $user_type, $userdata, $url_lang, $file_url;
        $this->user_type = $user_type;
        $this->userdata = $userdata;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->schools = $this->fetchSchools();
        $this->positions = $this->model->getPositions();
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function index(array $request): void
    {
        global $url_ftp, $request, $url_lang, $file_url;
        /**
         * @var array<int, string> $positions
         */
        $positions = $this->model->getPositions();

        if (!$this->schools) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang.$file_url);
        }

        $this->model->initiateFilterVariable((array)$this->schools);

        $selected_school_id = (isset($request['sess']['view_school']) && $request['sess']['view_school'] != 0) ? $request['sess']['view_school'] : array_key_first((array)$this->schools);
        $selected_school = 'WHERE c.school_id=' . $selected_school_id;


        require_once($url_ftp . 'templates/top.php');

        $this->view->renderTitle();
        $this->view->renderFilterBar((array)$this->schools);


        $school_contact_req = $this->model->getContacts($selected_school);
        $school_contacts = ($school_contact_req ?: []);

        $this->view->renderTable((array)$this->schools, $positions, $selected_school_id, $school_contacts);

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string, array<string,string|int>> $request
     * @return void
     */
    public function addAndEdit(array $request): void
    {
        global $request;

        $edit_mode = isset($request['get']['edit']);
        $action = $edit_mode ? 'edit' : 'add';
        $position_id = $request['db'][$action];
        $school_id = $request['db']['school_id'];

        $email = '';
        if ($action == 'edit') {
            $get_email = $this->model->getContactEmail($position_id, $school_id);
            if (!$get_email) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
            }
            $email =  $get_email['email'] ?? null ;
        }

        $form = $this->view->renderForm($action, $edit_mode, (string)$email, $position_id, $school_id, $this->positions, (array)$this->schools);
        if ($form->isFilled()) {
            $success = true;
            if ($edit_mode) {
                $success = $this->model->editContact($request['post']['email'], $position_id, $school_id);
                $success_message = vars('contact_edited');
            } else {
                $success = $this->model->addContact($position_id, $school_id, $request['post']['email']);
                $success_message = vars('contact_mail_added');
            }
            if ($success) {
                $_SESSION['success'] = $success_message;
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    /**
     * @return array<int, string>|null
    */
    private function fetchSchools(): ?array
    {
        if ($this->user_type == 5) {
            $result = $this->model->getSchoolHasRight($this->userdata['id']);
        } else {
            $result = $this->model->getAllSchool();
        }

        return ($result) ?: null;
    }
}
