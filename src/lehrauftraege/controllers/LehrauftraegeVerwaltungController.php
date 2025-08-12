<?php

namespace koinon\lehrauftraege\controllers;

use koinon\lehrauftraege\enums\LaSemester;
use koinon\lehrauftraege\enums\LaStatus;
use koinon\lehrauftraege\enums\LaVlTypes;
use koinon\controllers\shared\SavedSearchController;
use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\LehrauftraegeService;
use koinon\lehrauftraege\views\LehrauftraegeVerwaltungView;
use koinon\lehrauftraege\mails\HrDepartmentApprovedMail;
use MyMailer;
use PHPMailer\PHPMailer\Exception;
use PolyForm;

class LehrauftraegeVerwaltungController
{
    private readonly array $study_type;
    private readonly array $la_status_new;
    private readonly array $la_status_renewal;
    private readonly array $studiengang;
    private readonly array $round_options;
    private readonly array $confs;
    private readonly array $round;
    //declare here for consistency
    private readonly array $view_sess_array;
    private readonly SavedSearchController $savedSearchController;

    public function __construct(
        private readonly LehrauftraegeModel          $model,
        private readonly LehrauftraegeVerwaltungView $view,
        private readonly string                      $url_lang,
        private readonly string                      $file_url,
        private readonly string                      $url_ftp,
        private readonly array                       $config,
        private array                                &$request,
        private readonly array                       $userdata,
        private readonly string                      $ip,
    ) {
        $this->study_type = $this->model->getStudyTypes($this->userdata);
        $this->la_status_renewal = LaStatus::selections_renewal();
        $this->la_status_new = LaStatus::selections_new();
        $this->studiengang = [-1 => vars('preselect_option')] + $this->model->getActiveStudiengang();
        $this->round_options = [-1 => vars('preselect_option')] + $this->model->getLaRoundOptions();
        $this->confs = $this->model->getLaConfs();
        $this->round = $this->model->getRounds();
        $this->view_sess_array = ["view_c", "view_dp", "view_st", "view_status", "view_dz", "view_app", "view_rd", "view_status_new", "view_status_renewal"];
        $this->savedSearchController = new SavedSearchController($this->url_lang, $this->file_url, $this->request, $this->model->getDb(), LehrauftraegeModel::class);
    }


    /**
     * @throws Exception
     */
    public function handleRequest(string $action = 'default', int $id = -1): void
    {
        switch ($action) {
            case 'verwaltung':
                redirect($this->url_lang . $this->file_url); // redirect to Uebersicht
                break;
            case 'verwaltung_uebersicht':
                if ($id > 0) {
                    $this->uebersicht($id);
                } else {
                    $this->uebersicht_general();
                }
                break;
            case 'verwaltung_delete':
                $this->handleDelete();
                break;
            case 'verwaltung_delete_ext':
                $this->handleDeleteExtension();
                break;
            case 'verwaltung_switch':
                $this->handleSwitch();
                break;
            case 'verwaltung_details':
                $this->details($id);
                break;
            case 'verwaltung_details_vlg':
                $this->details_vlg($id);
                break;
            case 'verwaltung_edit':
                $this->edit($id, new LehrauftraegeService($this->model->getDb(), $this->config['lehrauftrag_dir']));
                break;
            case 'verwaltung_confirm':
            case 'verwaltung_confirm_extension':
                $this->confirmLa($action);
                break;
            case "save_search":
                $this->savedSearchController->saveSearch($this->view_sess_array, $this->userdata['id']);
                break;
            case "delete_search":
                $this->savedSearchController->deleteSearch();
                break;

            default:
                break;
        }
    }

    private function handleDelete(): void
    {
        $la = $this->model->getLa($this->request['db']['id']);
        $del_user_form = $this->view->renderDeleteLaForm($la, $this->request['db']['id']);
        if ($del_user_form->isFilled()) {
            $this->model->deleteLa($this->request['db']['id']);
            $la_id = $this->request['db']['id'];
            $username = $this->userdata['username'];
            $action = "deleted";
            $action_de = "gelöscht";
            $this->model->logAction($la_id, $action, $action_de, $username, $this->ip);
            $_SESSION['success'] = vars('account_deleted');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function handleDeleteExtension(): void
    {
        $vlg = $this->model->getLa($this->request['db']['id']);
        $del_gen = $this->view->renderDeleteExtensionForm($vlg, $this->request['db']['id']);
        if ($del_gen->isFilled()) {
            $this->model->deleteLa($this->request['db']['id'], 'lehrauftrag__verlaengerung');
            $_SESSION['success'] = vars('ta_ext_del');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function handleSwitch(): void
    {
        $la = $this->model->getLa($this->request['db']['id']);
        $value = 0;

        if ($la['extention_active'] == 0) {
            $value = 1;
        }
        $this->model->setLaExtension($this->request['db']['id'], $value);
        $_SESSION['success'] = vars('success_deactive');
        redirect($this->url_lang . $this->file_url);
    }

    private function uebersicht(int $id): void
    {
        if ($la = $this->model->getLa($id)) {
            $logs = $this->model->getLaLogs($id);
            $round = $this->model->getActiveRound();
            $school_short = $this->config['school'] . '-LA-' . $la['id'];
            $studiengang['name'] = '';
            if ($s = $this->model->getStudiengang($id)) {
                $studiengang = $s;
            }
            $all_files = $this->model->getFilesConfig();
            $this->view->verwaltung_uebersicht($la, $logs, $studiengang, $school_short, $round, $all_files);
        } else {
            $_SESSION['error'] = vars('err_entry404');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function uebersicht_general(): void
    {
        // 1. Pagination Setup
        $limit = 100;
        $page_new = isset($this->request['get']['page_new']) ? max(1, (int)$this->request['get']['page_new']) : 1;
        $offset_new = ($page_new - 1) * $limit;
        $page_renewal = isset($this->request['get']['page_renewal']) ? max(1, (int)$this->request['get']['page_renewal']) : 1;
        $offset_renewal = ($page_renewal - 1) * $limit;

        $view_sess_array = $this->view_sess_array;
        foreach ($view_sess_array as $item) {
            $this->request['sess'][$item] ??= 0;
        }
        $this->savedSearchController->savedSeachManagement();

        $department = $this->model->getActiveDepartments(false);
        if (isset($this->request['get']['dp']) and array_key_exists($this->request['get']['dp'], $department)) {
            $_SESSION['view_dp'] = $this->request['sess']['view_dp'] = $this->request['db']['dp'];
        } elseif (!isset($this->request['get']['view_dp']) or (isset($this->request['sess']['view_dp']) and !array_key_exists($this->request['sess']['view_dp'], $department))) {
            $_SESSION['view_dp'] = $this->request['sess']['view_dp'] = 0;
        }
        $selected_department = (isset($this->request['sess']['view_dp']) and $this->request['sess']['view_dp'] != 0) ? ' AND l.department =' . $this->request['sess']['view_dp'] : '';

        $chair = $this->model->getChairs2($this->request);
        if (isset($this->request['get']['c']) && array_key_exists($this->request['get']['c'], $chair)) {
            $_SESSION['view_c'] = $this->request['sess']['view_c'] = $this->request['db']['c'];
        }
        $selected_chair = (isset($this->request['sess']['view_c']) and $this->request['sess']['view_c'] != 0) ? ' AND la.org_id=' . $this->request['sess']['view_c'] : '';

        if (isset($this->request['get']['st']) and array_key_exists($this->request['get']['st'], $this->study_type)) {
            $_SESSION['view_st'] = $this->request['sess']['view_st'] = $this->request['db']['st'];
        }
        $selected_studytype = (isset($this->request['sess']['view_st']) and $this->request['sess']['view_st'] != 0) ? ' AND la.studiengang_id=' . $this->request['sess']['view_st'] : '';

        $dozent = $this->model->getAllDozenten();
        if (isset($this->request['get']['dz']) and array_key_exists($this->request['get']['dz'], $dozent)) {
            $_SESSION['view_dz'] = $this->request['sess']['view_dz'] = $this->request['get']['dz'];
        } elseif (!isset($this->request['sess']['view_dz']) || !array_key_exists($this->request['sess']['view_dz'], $dozent)) {
            $_SESSION['view_dz'] = $this->request['sess']['view_dz'] = 0;
        }
        $selected_dozent = ($this->request['sess']['view_dz'] != 0) ? ' AND d.id=' . $this->request['sess']['view_dz'] : '';

        $rounds_new = $this->model->getActiveRoundsLA();
        $rounds_renewal = $this->model->getActiveRoundsVLG();
        $round_new = $rounds_new['round'];
        $round_renewal = $rounds_renewal['round'];
        $max_round_id_n = $rounds_new['max_round_id'];
        $max_round_id_r = $rounds_renewal['max_round_id'];
        if (isset($this->request['get']['rd_new']) && array_key_exists($this->request['get']['rd_new'], $round_new)) {
            $_SESSION['view_rd_new'] = $this->request['sess']['view_rd_new'] = $this->request['get']['rd_new'];
        } else {
            $_SESSION['view_rd_new'] = $this->request['sess']['view_rd_new'] = $max_round_id_n;
        }
        if (isset($this->request['get']['rd_renewal']) && array_key_exists($this->request['get']['rd_renewal'], $round_renewal)) {
            $_SESSION['view_rd_renewal'] = $this->request['sess']['view_rd_renewal'] = $this->request['get']['rd_renewal'];
        } else {
            $_SESSION['view_rd_renewal'] = $this->request['sess']['view_rd_renewal'] = $max_round_id_r;
        }
        $selected_round = '';
        $selected_round_renewal = '';
        if (isset($this->request['sess']['view_rd_new'])) {
            if ($this->request['sess']['view_rd_new'] > 0 || $this->request['sess']['view_rd_new'] == -1) {
                $selected_round = ' AND la.round_id=' . $this->request['sess']['view_rd_new'];
            } elseif ($this->request['sess']['view_rd_new'] == -2) {
                $selected_round = ' AND la.round_id IS NULL';
            }
        }
        if (isset($this->request['sess']['view_rd_renewal'])) {
            if ($this->request['sess']['view_rd_renewal'] > 0 || $this->request['sess']['view_rd_renewal'] == -1) {
                $selected_round_renewal = ' AND e.round_id=' . $this->request['sess']['view_rd_renewal'];
            } elseif ($this->request['sess']['view_rd_renewal'] == -2) {
                $selected_round_renewal = ' AND e.round_id IS NULL';
            }
        }
        if (isset($this->request['get']['status_new']) && array_key_exists($this->request['get']['status_new'], $this->la_status_new)) {
            $_SESSION['view_status_new'] = $this->request['sess']['view_status_new'] = $this->request['db']['status_new'];
        }
        if (isset($this->request['get']['status_renewal']) && array_key_exists($this->request['get']['status_renewal'], $this->la_status_renewal)) {
            $_SESSION['view_status_renewal'] = $this->request['sess']['view_status_renewal'] = $this->request['db']['status_renewal'];
        }
        if (isset($this->request['get']['tab']) and in_array($this->request['get']['tab'], ['new', 'renewal'])) {
            $_SESSION['view_tab'] = $this->request['db']['tab'];
        }

        $applicant = $this->model->getApplicant();
        if (isset($this->request['get']['app']) and array_key_exists($this->request['get']['app'], $applicant)) {
            $_SESSION['view_app'] = $this->request['sess']['view_app'] = $this->request['get']['app'];
        } elseif (!array_key_exists($this->request['sess']['view_app'], $applicant)) {
            $_SESSION['view_app'] = $this->request['sess']['view_app'] = 0;
        }
        $selected_app = ($this->request['sess']['view_app'] != 0) ? ' AND la.applicant=' . $this->request['sess']['view_app'] : '';
        $savedSearches = $this->savedSearchController->getSavedSearches($this->userdata['id']);
        $this->view->overview_filterpanel($this->request, $round_new, $round_renewal, $this->la_status_new, $this->study_type, $department, $chair, $dozent, $applicant, $this->la_status_renewal, $savedSearches);

        if (isset($this->request['sess']['view_status_new'])) {
            $status_code = (int)$this->request['sess']['view_status_new'];
            $status_new = $status_code !== LaStatus::ALL->value ? " AND la.status = " . $status_code : "";
        } else {
            $status_new = " AND la.status = 0";
        }
        if (isset($this->request['sess']['view_status_renewal'])) {
            $status_code = (int)$this->request['sess']['view_status_renewal'];
            $status_renewal = $status_code !== LaStatus::ALL->value ? " AND e.status = " . $status_code : "";
        } else {
            $status_renewal = " AND la.status = 0";
        }
        $newLaViewMethod = match ((int)$this->request['sess']['view_status_new']) {
            LaStatus::IN_PROGRESS->value,
            LaStatus::FIRST_SUBMISSION->value,
            LaStatus::ACCOUNT_CREATION->value,
            LaStatus::LECTURER_SIGNING->value,
            LaStatus::FORMAL_CHECK->value,
            LaStatus::SCHOOL_OFFICE_DECISION->value,
            LaStatus::HR_DEPARTMENT->value => 'new_la_table_mgmt',

            LaStatus::REJECTED->value,
            LaStatus::CANCELED->value,
            LaStatus::ALL->value,
            LaStatus::APPROVED->value => 'new_la_table_finalized',

            default => null
        };
        $renewalLaViewMethod = match ((int)$this->request['sess']['view_status_renewal']) {
            LaStatus::IN_PROGRESS->value,
            LaStatus::FIRST_SUBMISSION->value,
            LaStatus::ACCOUNT_CREATION->value,
            LaStatus::LECTURER_SIGNING->value,
            LaStatus::FORMAL_CHECK->value,
            LaStatus::SCHOOL_OFFICE_DECISION->value,
            LaStatus::HR_DEPARTMENT->value => 'renewal_la_table_mgmt',

            LaStatus::REJECTED->value,
            LaStatus::ALL->value,
            LaStatus::CANCELED->value,
            LaStatus::APPROVED->value => 'renewal_la_table_finalized',

            default => null
        };
        // 2. Pagination logic for "Approved" and "All" statuses
        $is_paginated_status = in_array((int)$this->request['sess']['view_status_new'], [LaStatus::APPROVED->value, LaStatus::ALL->value]);
        if ($is_paginated_status) {
            $total_new = $this->model->getViewDataLA($status_new, $selected_studytype, $selected_chair, $selected_department, $selected_dozent, $selected_app, $selected_round, null, null, true);
            $info = $this->model->getViewDataLA($status_new, $selected_studytype, $selected_chair, $selected_department, $selected_dozent, $selected_app, $selected_round, $limit, $offset_new);
        } else {
            $total_new = null;
            $info = $this->model->getViewDataLA($status_new, $selected_studytype, $selected_chair, $selected_department, $selected_dozent, $selected_app, $selected_round);
        }
        $this->view->{$newLaViewMethod}($info, (int)$this->request['sess']['view_status_new'], $total_new, $page_new, $limit);

        $is_paginated_status_renewal = in_array((int)$this->request['sess']['view_status_renewal'], [LaStatus::APPROVED->value, LaStatus::ALL->value]);
        if ($is_paginated_status_renewal) {
            $total_renewal = $this->model->getViewDataLAVLGBothUsers($status_renewal, $selected_studytype, $selected_chair, $selected_department, $selected_dozent, $selected_app, $selected_round_renewal, null, null, true);
            $info_ext = $this->model->getViewDataLAVLGBothUsers($status_renewal, $selected_studytype, $selected_chair, $selected_department, $selected_dozent, $selected_app, $selected_round_renewal, $limit, $offset_renewal);
        } else {
            $total_renewal = null;
            $info_ext = $this->model->getViewDataLAVLGBothUsers($status_renewal, $selected_studytype, $selected_chair, $selected_department, $selected_dozent, $selected_app, $selected_round_renewal);
        }
        $this->view->{$renewalLaViewMethod}($info_ext, (int)$this->request['sess']['view_status_renewal'], $total_renewal, $page_renewal, $limit);

        $this->view->verwaltung_uebersicht_general_end();
    }

    /**
     * @throws Exception
     */
    private function sendEmailsDeleteCase(array $la_data, array &$emails): void
    {
        $displayId = $this->buildDisplayId($la_data);
        $msg_title = 'Lehrauftrag ' . $displayId . ' Abgelehnt';
        $id = '';
        if ($la_data) {
            $new_id = str_pad((string)$la_data['id'], 3, '0', STR_PAD_LEFT);
            $id = $this->config['school'] . '-LA-' . $new_id;
        } else {
            unset($this->request['post']['apply']);
            redirect($this->url_lang . $this->file_url);
        }
        $msg = require __DIR__ . '/../../content/lehrauftrag_rejection.php';
        $msg_recipient = $la_data['username'] . '@mytum.de';
        $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
        if (!$mailSuccess) {
            $emails['errors']++;
        } else {
            $emails['success']++;
        }
    }

    /**
     * @throws Exception
     */
    private function sendEmailsResetScCase(array $la_data, array &$emails): void
    {
        $msg = require __DIR__ . '/../../content/lehrauftrag_studycouncil_reset.php';
        $displayId = $this->buildDisplayId($la_data);
        $msg_title = 'Lehrauftrag ' . $displayId . ' School Council genehmigt';
        $msg_recipient = $la_data['username'] . '@mytum.de';
        $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
        if (!$mailSuccess) {
            $emails['errors']++;
        } else {
            $emails['success']++;
        }
    }

    /**
     * @throws Exception
     */
    private function sendDeansEmails(array $la_data, array &$emails, string $table = 'lehrauftrag__dozenten'): void
    {
        $send_dean_mail = false;
        if ($this->model->getLaConfs()['deans_mail_required'] == 1) {
            $send_dean_mail = true;
        }
        $confs = $this->model->getConfigContact($this->userdata['id']);
        $deanemail = false;
        if (!isset($confs['Dean'])) {
            error_log('Dean not found in config__school_staff_role_contact');
        } else {
            $deanemail = $confs['Dean'];
        }
        if ($send_dean_mail and $deanemail) {
            $remuneration_type = [1 => "vergütet/payed", 2 => "Keine/no"];
            $second_msg_title = "Dekansschreiben/Dean's Letter";
            $second_msg_template = require __DIR__ . '/../../content/lehrauftrag_dean_email.php';
            $second_msg = content(58) . "\n<br><br>" . sprintf(
                $second_msg_template,
                $la_data['dozent_titel'] . ' ' . $la_data['dozent_personal_name'] . ' ' . $la_data['dozent_family_name'], // lecturer
                $la_data['lastname'] . ' ' . $la_data['firstname'], // applicant
                LaVlTypes::from($la_data['type'])->name, // course type
                $la_data['application_round_title'], // application round
                LaVlTypes::from($la_data['type'])->name, // course type
                $la_data['dauer_h'], //duration
                LaVlTypes::from($la_data['type'])->name, // course type
                $la_data['dauer_h'], // duration
                $la_data['dauer_h'], //duration
                $la_data['dauer_h'], //duration
                $remuneration_type[$la_data['besoldet']] // paid/unpaid
            );

            $second_msg .= "\n<br><br>" . content(59);

            $secondMail = new MyMailer($second_msg, $second_msg_title, $la_data['dozent_mail']);
            $secondMail->AddAddress($la_data['username'] . '@mytum.de');//applicant username
            $secondMail->addCC($deanemail);
            if (!$secondMail->sendMyMail()) {
                $emails['errors']++;
            } else {
                $emails['success']++;
            }
        }
    }

    /**
     * @throws Exception
     */
    private function confirmLa(string $action): void
    {
        //complex method, handles all cases of 'accepting' and rejecting of LA.
        //1. Selects methods and table based on action applied to new LA or renewal LA.
        //2.Then declaring $mode array map that contains all metadata what method will do:(model method, email file name, vars)
        //3. for loop applying actions, plus some edge cases in emails sending

        $isNewLaAction = $action == 'verwaltung_confirm';
        $formaction = $isNewLaAction ? 'confirm' : 'confirm_extension';
        $modelMethodGetLa = $isNewLaAction ? "getNewLasByIds" : "getRenewalLasByIds";
        $logger = $isNewLaAction ? 'logLAStatusChange' : 'logVLGStatusChange'; // why not one method
        $laTable = $isNewLaAction ? "lehrauftraege__new" : "lehrauftraege__extension__new";
        $la_array = $this->request['get']['id'] == -1 ?
            $this->model->$modelMethodGetLa($this->request['db']['la_ids'])
            : $this->model->$modelMethodGetLa($this->request['db']['id']);
        if (!$la_array) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
        $laids = $this->request['db']['la_ids'] ?? '';
        $confirm_form = $this->view->renderConfirmLaForm($this->request['db']['mode'], $this->request['db']['id'], $la_array, $formaction, $laids);
        if (!$confirm_form->isFilled()) {
            return;
        }
        // Prepare list of LA IDs for batch processing (to be used below)
        $la_ids = [];
        if ($this->request['get']['id'] == -1) {//action is applied for several LA
            $la_ids = explode(',', (string)$this->request['post']['la_ids']);
        } else {
            $la_ids[] = $this->request['db']['id'];
        }
        $emails = [
            'errors' => 0,
            'success' => 0
        ];
        $modes = [
            'tum_account' => [
                'status' => LaStatus::ACCOUNT_CREATION,
                'mail' => 'lehrauftrag_tum_account_created.php',
                'title_sufix' => ' TUM account created',
                'vars' => vars('la_tum_account_created_success'),
                'log_action' => $isNewLaAction ? 'tum_account_created' : 'renewed_tum_account_created'
            ],
            'lecturer_signing' => [
                'status' => LaStatus::LECTURER_SIGNING,
                'mail' => 'lehrauftrag_lecturer_signing.php',
                'title_sufix' => 'lecturer signed',
                'vars' => vars('la_lecturer_signed_success'),
                'log_action' => $isNewLaAction ? 'lecturer_signed' : 'renewed_lecturer_signed'
            ],
            'formal_approve' => [
                'status' => LaStatus::FORMAL_CHECK,
                'mail' => 'lehrauftrag_formally_approved.php',
                'title_sufix' => 'formal geprüft',
                'vars' => vars('la_formally_approved_success'),
                'log_action' => $isNewLaAction ? 'formal_approve' : 'renewed_formal'
            ],
            'sc_approve' => [
                'status' => LaStatus::SCHOOL_OFFICE_DECISION,
                'mail' => 'lehrauftrag_studycouncil_approved.php',
                'title_sufix' => 'durch den School Council genehmigt',
                'vars' => vars('la_studycouncil_approved_success'),
                'log_action' => $isNewLaAction ? 'sc_approve' : 'renewed_sc'
            ],
            'hr_approve' => [
                'status' => LaStatus::HR_DEPARTMENT,
                'mail' => HrDepartmentApprovedMail::class,
                'vars' => vars('la_hr_department_approved_success'),
                'log_action' => $isNewLaAction ? 'hr_department_approved' : 'renewed_hr_department_approved'
            ],
            'approve' => [
                'status' => LaStatus::APPROVED,
                'mail' => 'lehrauftraege_dean_approved.php',
                'title_sufix' => 'genehmigt',
                'vars' => vars('la_formally_approved_success'),
                'log_action' => $isNewLaAction ? 'approve_2' : 'renewed_approved_2'
            ],
            'reset' => [
                'status' => LaStatus::IN_PROGRESS,
                'vars' => vars('la_reset_success'),
                'log_action' => $isNewLaAction ? 'handed_in' : 'renewed_handed_in'
            ],
            'reset_tum_account' => [
                'status' => LaStatus::FIRST_SUBMISSION,
                'vars' => vars('la_reset_success'),
                'log_action' => $isNewLaAction ? 'completed' : 'renewed_completed'
            ],
            'reset_lecturer_signing' => [
                'status' => LaStatus::ACCOUNT_CREATION,
                'vars' => vars('la_reset_success'),
                'log_action' => $isNewLaAction ? 'tum_account_created' : 'renewed_tum_account_created'
            ],
            'reset_formal' => [
                'status' => LaStatus::LECTURER_SIGNING,
                'vars' => vars('la_handed_in_success'),
                'log_action' => $isNewLaAction ? 'lecturer_signed' : 'renewed_lecturer_signed'
            ],
            'reset_sc' => [
                'status' => LaStatus::FORMAL_CHECK,
                'vars' => vars('la_success_reset'),
                'log_action' => $isNewLaAction ? 'formal_approve' : 'renewed_formal'
            ],
            'reset_hr' => [
                'status' => LaStatus::SCHOOL_OFFICE_DECISION,
                'vars' => vars('la_reset_success'),
                'log_action' => $isNewLaAction ? 'sc_approve' : 'renewed_sc'
            ],
            'reset_rejected' => [
                'status' => LaStatus::REJECTED,
                'vars' => vars('la_success_reset'),
                'log_action' => 'handed_in'
            ],
            'cancel' => [
                'status' => LaStatus::CANCELED,
                'vars' => vars('canceled'),
                'log_action' => $isNewLaAction ? 'canceled' : 'renewed_canceled'
            ],
            'delete' => [
                'status' => LaStatus::REJECTED,
                'mail' => 'lehrauftrag_rejection.php',
                'method' => 'confirmDelete',
                'vars' => vars('rejected'),
                'log_action' => $isNewLaAction ? 'rejected' : 'renewed_rejected'
            ],
        ];
        if (array_key_exists($this->request['get']['mode'], $modes)) {
            $mode = $modes[$this->request['db']['mode']] ?? null;
            if ($this->request['get']['mode'] === 'sc_approve' && isset($la_array[0]['tum_previously']) && $la_array[0]['tum_previously'] == '1') {
                // Override the mode to skip to HR department approval
                $this->request['get']['mode'] = 'hr_approve';
                $mode = $modes['hr_approve'];
            }
            foreach ($la_array as $la_data) {
                $update = $this->model->updateLaStatus($la_data['id'], $mode['status'], $laTable);
                if (!$update) {
                    unset($this->request['post']['apply']);
                    redirect($this->url_lang . $this->file_url);
                }
                //                $this->$logger($la_data, $mode['log_action'], $this->userdata['username']);
                if (isset($mode['mail'])) {
                    switch ($this->request['get']['mode']) {
                        case 'approve':
                            $this->sendRegularConfiramtionEmail($la_data, $emails, $mode);
                            $this->sendDeansEmails($la_data, $emails, $laTable);
                            break;
                        case 'reset_sc':
                            $this->sendEmailsResetScCase($la_data, $emails);
                            break;
                        case 'hr_approve':
                            $this->sendHrDepartmentApprovedEmail($la_data, $emails);
                            break;
                        case 'delete':
                            $this->sendEmailsDeleteCase($la_data, $emails);
                            break;
                        default:
                            $this->sendRegularConfiramtionEmail($la_data, $emails, $mode);
                            break;
                    }
                }
            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] = $mode['vars'] . ' ' . $emails['errors'] . ' ' . vars('sent_unsuccessfully_email') . ' ' . $emails['success'] . ' ' . vars('sent_successfully_email') :
                $_SESSION['success'] = $mode['vars'] . ' ' . $emails['success'] . ' ' . vars('sent_successfully_email') . ' ' . $emails['errors'] . ' ' . vars('sent_unsuccessfully_email');
            redirect($this->url_lang . $this->file_url);
        }
        $_SESSION['error'] = vars('invalid_mode');
        redirect($this->url_lang . $this->file_url);
    }

    /**
     * @throws Exception
     */
    private function sendRegularConfiramtionEmail(array $la_data, array &$emails, array $mode): void
    {
        $new_id = str_pad((string)$la_data['id'], 3, '0', STR_PAD_LEFT);
        $id = $this->config['school'] . '-LA-' . $new_id;

        if (!file_exists(__DIR__ . '/../../content/' . $mode['mail'])) { // todo: remove when files created
            error_log("LA message file not found: " . $mode['mail']);
            return;
        }
        $msg = require __DIR__ . '/../../content/' . $mode['mail'];
        $displayId = $this->buildDisplayId($la_data);
        $msg_title = 'Lehrauftrag ' . $displayId . ' ' . $mode['title_sufix'];
        if (!isset($la_data['username'])) {
            error_log("LA user dont have username in DB. Aborting sending message");
            $_SESSION['error'] = vars('no_username_for_email');
            return;
        }
        $msg_recipient = $la_data['username'] . '@mytum.de';
        $mail = new MyMailer($msg, $msg_title, $msg_recipient);
        if ($mode == "approve") {
            $cc_recipient = $la_data['dozent_mail'];
            $mail->addCC($cc_recipient);
        }

        if (!$mail->sendMyMail()) {
            $emails['errors']++;
        } else {
            $emails['success']++;
        }
    }

    private function edit(int $id, LehrauftraegeService $service): void
    {
        $fields = ['participants', 'exam_participants', 'application_round', 'module_number', 'lv_number', 'fachsemester', 'semester', 'studiengang', 'abschluss', 'lehrveranstaltung', 'lehrveranstaltung_teilnehmer',
            'lv_type', 'lv_art', 'dauer_h', 'lv_dauer', 'lv_besoldung', 'finanzierung', 'lehrstuhl', 'titel', 'anrede', 'nachname', 'vorname', 'email', 'block', 'credits', 'lehrerfahrung', 'tum_lehrerfahrung',
            'lehrdeputate_erf', 'weitere_la', 'email_applicant', 'file_general_justification', 'file_remuneration_justification', 'file_pflichtfach', 'file_cv', 'file_publication_list', 'file_certificate',
            'file_general_justification', 'file_module_description', 'v_round'];

        foreach ($fields as $tmp_arr) {
            $this->request['post'][$tmp_arr] ??= '';
        }

        $mode_var = isset($this->request['get']['mode']) && ($this->request['get']['mode'] == 'dozent');
        if ($mode_var) {
            $la = $this->model->getActiveLaById($id);
        } else {
            $la = $this->model->getActiveLaAndVlgById($id);
        }
        $all_ls = $this->model->getActiveLehrstuhle();

        if ($la) {
            $error_messages = [];
            $error_messages[] = vars('correct_entries');
            $la_id = $la['id'];
            if (strlen((string)$la['id']) == 1) {
                $la['id'] = '00' . $la['id'];
            }
            if (strlen((string)$la['id']) == 2) {
                $la['id'] = '0' . $la['id'];
            }
            $id_formatted = $this->config['school'] . '-LA-' . $la['id'];
            if (isset($la['vid'])) {
                #$la_vid = $la['vid'];
                if (strlen((string)$la['vid']) == 1) {
                    $la['vid'] = '00' . $la['vid'];
                }
                if (strlen((string)$la['vid']) == 2) {
                    $la['vid'] = '0' . $la['vid'];
                }
                #$vid = $this->config['school'] . '-VLG-' . $la['vid'];
            }
            // if switch between forms clear files from session
            if (empty($_POST) && isset($_SESSION['uploaded_files'])) {
                unset($_SESSION['uploaded_files']);
            }

            $applicant_data = $this->model->getUser((!empty($ab['user_extention'])) ? $la['user_extention'] : $la['applicant']);
            $dozent_data = get_tum_credentials($la['dozent_email']);
            $la['dozent_family_name'] = $dozent_data['lastname'];
            $la['dozent_personal_name'] = $dozent_data['firstname'];
            $la['dozent_email'] = $dozent_data['mail'];
            $la['dozent_titel'] = $dozent_data['title'];
            $form = $this->view->edit_form(new PolyForm(), $id_formatted, $id, $mode_var, $la, $all_ls, $this->studiengang, $this->round_options, $applicant_data, $this->confs, $this->request);

            if ($form->isFilled()) {
                if ($this->request['post']['fachsemester'] === '') {
                    $fachsemester = null;
                } elseif (filter_var($this->request['post']['fachsemester'], FILTER_VALIDATE_INT) !== false) {
                    $fachsemester = (int)$this->request['post']['fachsemester'];
                }
                if (empty($this->request['post']['weitere_la'])) {
                    $this->request['db']['weitere_la'] = 0;
                }

                $all_files = $this->model->getFilesConfig();
                $old_data = $this->model->getLA2($la_id);
                $old_data['edit'] = getEmailByTUMuserId($applicant_data['applicant_username']);
                if (!str_contains((string)$old_data['edit'], '@') && ($old_data['edit'] != '')) {
                    $old_data['edit'] = $old_data['edit'] . '@mytum.de';
                }
                if (!$mode_var) {
                    $old_data['teilnehmer'] = $la['teilnehmer'];
                    $old_data['prueffaelle'] = $la['prueffaelle'];
                }
                if (!$username = get_tum_id($this->request['post']['email_applicant'])) {
                    $_SESSION['error'] = vars('no_unique_user_found');
                    redirect($this->url_lang . $this->file_url);
                }
                #$new_applicant = $this->model->getUserByUsername($username) ?? ($username.'@mytum.de');

                if (isset($this->request['post']['tum_lehrerfahrung']) and $this->request['post']['tum_lehrerfahrung'] == '1') {
                    //fetch data if email is tum
                    $lecturerdata = get_tum_credentials($this->request['post']['email']);
                    if ($lecturerdata) {
                        $this->request['db']['titel'] = $lecturerdata['title'];
                        $this->request['db']['nachname'] = $lecturerdata['lastname'];
                        $this->request['db']['vorname'] = $lecturerdata['firstname'];
                        $this->request['db']['lehrerfahrung'] = 1;
                        $this->request['db']['tum_lehrerfahrung'] = 1;
                    }
                }

                $changes = [];
                $changes_de = [];
                $fields_updated = [];
                $fields_updated_de = [];
                $fields_to_compare = [
                    'application_round' => 'round_id',
                    'module_number' => 'modul_nr',
                    'lv_number' => 'tumonlinelv',
                    'fachsemester' => 'fachsemester',
                    'semester' => 'semester',
                    'studiengang' => 'studiengang_id',
                    'abschluss' => 'bsc_msc',
                    'lehrveranstaltung' => 'veranstaltung',
                    'lv_type' => 'type',
                    'lv_art' => 'art',
                    'lv_dauer' => 'dauer_h',
                    'lv_besoldung' => 'besoldet',
                    'block' => 'block',
                    'credits' => 'credits',
                    'lehrerfahrung' => 'lehrerfahrung',
                    'tum_lehrerfahrung' => 'tum_lehrerfahrung',
                    'lehrdeputate_erf' => 'lehrdeputate_erf',
                    'weitere_la' => 'weitere_la',
                    'anrede' => 'dozent_anrede',
                    'titel' => 'dozent_titel',
                    'nachname' => 'dozent_name',
                    'vorname' => 'dozent_vorname',
                    'email' => 'dozent_mail',
                    'lehrstuhl' => 'lehrstuhl_id',
                    'email_applicant' => 'edit',
                    'participants' => 'teilnehmer',
                    'exam_participants' => 'prueffaelle'
                ];

                foreach ($fields_to_compare as $post_field => $db_field) {
                    $old_value = !empty($old_data[$db_field]) ? $old_data[$db_field] : 'empty';
                    $new_value = !empty($this->request['db'][$post_field]) ? $this->request['db'][$post_field] : 'empty';
                    if ($old_value != $new_value) {
                        $fields_updated[] = vars($post_field, 'en') . " | " . vars('old', 'en') . " : " . $old_value . " | " . vars('new', 'en') . " : " . $new_value;
                        $fields_updated_de[] = vars($post_field, 'de') . " | " . vars('old', 'de') . " : " . $old_value . " | " . vars('new', 'de') . " : " . $new_value;
                    }
                }

                foreach ($_FILES as $file_name => $file) {
                    if ($file['name'] != '') {
                        $fields_updated[] = vars('file', 'en') . " " . vars($file_name, 'en') . " " . vars('updated', 'en');
                        $fields_updated_de[] = vars('file', 'de') . " " . vars($file_name, 'de') . " " . vars('updated', 'de');
                    }
                }

                if (count($fields_updated) > 0) {
                    $changes[] = vars("update_from", 'en') . ' ' . implode("; ", $fields_updated);
                    $changes_de[] = vars("update_from", 'de') . ' ' . implode("; ", $fields_updated_de);
                }

                if (count($changes) > 0) {
                    $action_log = implode("; ", $changes);
                    $action_log_de = implode("; ", $changes_de);
                    $username = $this->userdata['username'];

                    if ($mode_var) {
                        $this->model->logAction($id, $action_log, $action_log_de, $username, $this->ip);
                    } else {
                        $this->model->logActionVlg($id, $action_log, $action_log_de, $username, $this->ip); // also log to vlg if applies
                    }
                }
                $newfiles = [];
                foreach ($all_files as $individual_file) {
                    if (isset($_FILES[$individual_file['type']]) && !empty($_FILES[$individual_file['type']]["name"])) {
                        $sessionFilePath = $_SESSION['uploaded_files'][$individual_file['type']]['path'] ?? null;
                        if ($sessionFilePath && file_exists($sessionFilePath)) {
                            $result = $service->uploadFileToFolder(
                                $la['dozent_id'],
                                $la['round_id'],
                                $la['id'],
                                $individual_file,
                                $sessionFilePath
                            );
                            if ($result) {
                                $newfiles[] = $individual_file['id'];
                                unset($_SESSION['uploaded_files'][$individual_file['type']]);
                            } else {
                                $_SESSION['error'] .= vars('error_uploading_file') . ' ' . $individual_file['type'] . '</br>';
                            }
                        }
                    }
                }
                $service->updateFilesForLaDb($la['id'], array_values(explode(',', (string)$la['files'])), $newfiles);
                if (!empty($error_messages)) {
                    $this->request['sess']['error'] = implode('<br>', $error_messages);
                    unset($this->request['post']['submit']);
                }

                #$fachsemester_query = $fachsemester ?? "NULL";

                /*  if ($mode_var) {
                      $this->model->updateLaById($id, $this->request, $fachsemester_query, $this->time, $new_applicant);
                  } else {
                      $this->request['db']['v_round'] = $la['v_round'];
                      $this->model->updateLaAndVlgById($id, $this->request, $fachsemester_query, $this->time, $new_applicant);
                  }*/

                $_SESSION['success'] = vars('la_success_session');
                redirect($this->url_lang . $this->file_url);
            }
        } else {
            unset($this->request['get']['edit']);
            $_SESSION['error'] = vars('err_entry404');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function details(int $id): void
    {
        global $userrights;
        if (isset($this->request['post']['comment'])) {
            if (!isset($this->request['post']['csrf_token'], $this->request['sess']['csrf_token']) || $this->request['post']['csrf_token'] !== $this->request['sess']['csrf_token']) {
                $_SESSION['error'] = vars('invalid_token');
                redirect($this->url_lang . $this->file_url . '/details/' . $id);
                return;
            }
            $userType = $this->userdata['user_type'];
            if (($this->userdata['user_type'] == 4 && in_array(4, $userrights)) || $this->userdata['user_type'] > 4) { // Only school office can add comments
                $comment = trim((string)$this->request['post']['comment']);
                if (empty($comment)) {
                    $_SESSION['error'] = vars('comment_required');
                    redirect($this->url_lang . $this->file_url . '/details/' . $id);
                    return;
                }
                $username = $this->userdata['username'] ?? '';
                $this->model->addComment($id, $comment, $username, $this->ip);
                redirect($this->url_lang . $this->file_url . '/details/' . $id);
                return;
            }
        }

        if ($ab = $this->model->getDetailsLa($id)) {
            $logs = $this->model->getLaLogs($id);
            $og_applicant_mail = $this->model->getApplicantAndEmail($ab['applicant']);
            $new_applicant_mail = [];
            if (!empty($ab['user_extention'])) {
                $new_applicant_mail = $this->model->getApplicantAndEmail($ab['user_extention']);
            }
            $studiengang_options = $this->model->getFormattedStudiengangOptions();
            $semester_options = LaSemester::selections();
            $all_files = $this->model->getFilesConfig();
            $this->view->details($ab, $this->config['school'], $this->round, $og_applicant_mail, $new_applicant_mail, $logs ?: [], $this->request['db']['language'], $studiengang_options, $semester_options, $all_files);
        } else {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function details_vlg(int $id): void
    {
        if ($ab = $this->model->getDetailsVlg($id)) {
            $initial_log = $ab['change_history'];
            $logs = $this->model->getVlgLogs($id);
            $applicant_la = $this->model->getApplicantAndEmail($ab['applicant']);
            $applicant_vlg = $this->model->getApplicantAndEmail($ab['user_extension']);
            $studiengang_options = $this->model->getFormattedStudiengangOptions();
            $semester_options = LaSemester::selections();
            $this->view->details_vlg($this->request['db']['id'], $ab, $this->config['school'], $this->round, $applicant_la, $applicant_vlg, $initial_log, $logs ?: [], $this->request['db']['language'], $studiengang_options, $semester_options);
        } else {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
    }

    private function buildDisplayId(array $la): string
    {
        // New LA rows have official_id; VLG rows (extensions) don’t
        $isVlg = empty($la['official_id']);
        $number = $isVlg ? (int)($la['id'] ?? 0) : (int)$la['official_id'];
        $prefix = $isVlg ? 'VLG' : 'LA';
        return $prefix . '-' . $number;  // e.g. "LA-17" or "VLG-5"
    }

    private function sendHrDepartmentApprovedEmail(array $la_data, array &$emails): void
    {
        $displayId = $this->buildDisplayId($la_data);
        $formattedId = $this->config['school'] . '-' . $displayId;
        $dozent = \koinon\lehrauftraege\models\Dozent::byId($la_data['dozent_id']);
        $courseTitle = $la_data['la_title'] ?? '-';

        $hrMail = new \koinon\lehrauftraege\mails\HrDepartmentApprovedMail(
            $dozent,
            $la_data['id'],
            $formattedId,
            $courseTitle,
            $la_data['username'] . '@mytum.de'
        );

        if ($hrMail->send()) {
            $emails['errors']++;
        } else {
            $emails['success']++;
        }
    }
}
