<?php

namespace koinon\lehrdeputat\controller;

use koinon\lehrdeputat\model\LehrdeputatPersonenModel;
use koinon\lehrdeputat\view\LehrdeputatPersonenView;
use mysqli_result;

class LehrdeputatPersonenController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    /** @var array<string, mixed> */
    public array $userdata;

    /** @var mixed */
    public mixed $url;
    public int $time;

    /** @var mixed */
    public mixed $prop_round_result;

    /** @var int */
    public mixed $get_round;

    /** @var array{value: int, id: int} */
    public array $round_max = ['value' => 0, 'id' => 0];

    /** @var array<int, string> */
    public array $amtsbezeichnung = [];

    /** @var array<int, array{id: int, name: string, sorted_name: string, timelimit: int}> */
    public array $prop_round = [];

    /** @var array<int, string> */
    public array $round = [];

    public string $sws_helptext;

    /**
     * @param array<string, array<string, mixed>> $request
     */
    public function __construct(
        private readonly LehrdeputatPersonenModel $model,
        private readonly LehrdeputatPersonenView $view,
        private readonly array $request
    ) {
        global $url_lang, $file_url, $url, $url_ftp, $userdata, $time;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->url = $url;
        $this->userdata = $userdata;
        $this->time = $time;
        $this->loadData($this->request);
    }

    /**
     * @param array<string, array<string, mixed>> $request
     */
    public function loadData(array $request): void
    {
        /* SELECT ROUND */
        $round_req = $this->model->getRecentActiveRounds();
        $this->round_max['value'] = 0;
        $this->round_max['id']    = 0;

        if ($round_req instanceof \mysqli_result) {
            while ($round_tmp  = $round_req->fetch_assoc()) {
                $this->round[(int) $round_tmp['id']]  = (string) $round_tmp['name'];
                if ($this->round_max['value'] < $round_tmp['timelimit']) {
                    $this->round_max['value']  = (int) $round_tmp['timelimit'];
                    $this->round_max['id']     = (int) $round_tmp['id'];
                }
            }
        }


        $request['get']['r']	= isset($request['get']['r']) ? (int)$request['get']['r'] : '';
        if (isset($this->round[(int)$request['get']['r']])) {
            $this->get_round  = (int)$request['db']['r'];
            $_SESSION['deputat_roundselect'] = $this->get_round;
        } elseif (isset($request['sess']['deputat_roundselect'])) {
            $this->get_round = $request['sess']['deputat_roundselect'];
        } else {
            $this->get_round  = $this->round_max['id'];
        }


        /* CHECK IF CHAIR IS REQUIRED TO SUBMIT LD */
        $ld_required = $this->model->checkLehrstuhlRequirements($this->userdata['org']);
        if (!$ld_required) {
            $_SESSION['error'] = vars('no_ld_required');
            redirect($this->url_lang.'Lehrdeputate');
        }

        $amtsbezeichnung_req = $this->model->getActiveAmtsbezeichnungen();
        $this->amtsbezeichnung = [0 => vars('preselect_option')];
        if ($amtsbezeichnung_req instanceof \mysqli_result) {
            while ($abz_temp = $amtsbezeichnung_req->fetch_assoc()) {
                $this->amtsbezeichnung[(int) $abz_temp['id']] = (string) $abz_temp['bezeichnung'];
            }
        }

        /* PREPARE DATA */
        $this->sws_helptext = '<a href="https://www.gesetze-bayern.de/Content/Document/BayLUFV-4" target="_blank">Details '.vars('here').'</a>';

        # PROP-Rounds
        $this->prop_round_result = $this->model->getActivePropRounds($this->time);

        $this->prop_round = [];
        if ($this->prop_round_result instanceof \mysqli_result) {
            while ($prop_round_tmp = $this->prop_round_result->fetch_assoc()) {
                $this->prop_round[(int) $prop_round_tmp['id']]['id']	= (int) $prop_round_tmp['id'];
                $this->prop_round[(int) $prop_round_tmp['id']]['name']	= (string) $prop_round_tmp['name'];
                $this->prop_round[(int) $prop_round_tmp['id']]['sorted_name']	= (string) $prop_round_tmp['sorted_name'];
                $this->prop_round[(int) $prop_round_tmp['id']]['timelimit']	= (int) $prop_round_tmp['timelimit'];
            }
        }

    }


    /**
     * @param array<string, array<string, mixed>> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['del'])) {
            $this->lehrdeputatPersonenDelete($request);
        }
        if (isset($request['get']['edit'])) {
            $this->lehrdeputatPersonenEdit($request);
        }
        if (isset($request['get']['add'])) {
            $this->lehrdeputatPersonenAdd($request);
        }
        if (isset($request['get']['copy'])) {
            $this->lehrdeputatPersonenCopy($request);
        }
        if (!isset($request['get']['add'])
            and !isset($request['get']['copy'])
            and !isset($request['get']['del'])
            and !isset($request['get']['edit'])) {
            $this->lehrdeputatOverview();
        }
    }


    /**
     * @param array<string, array<string, mixed>> $request
     */
    private function lehrdeputatPersonenDelete(array $request): void
    {
        $eva_req =	$this->model->deletequery($this->userdata['org']);
        if ($eva_req instanceof \mysqli_result && $eva_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            $_SESSION['error'] .= '<br />'.vars('data_wont_chg');
            redirect($this->url_lang.$this->file_url.'?r='.$this->get_round);
        } else {
            if ($eva_req instanceof \mysqli_result) {
                $lv = $eva_req->fetch_assoc();

                /* CHECK FOR AVAILABLE DATA */
                if (is_array($lv)) {
                    $check_for_va = $this->model->checkVeranstaltungenAvailable(
                        (int)$lv['round_id'],
                        (int)$lv['id'],
                        (int)$this->userdata['org']
                    );

                    $check_for_ar = $this->model->checkArbeitenAvailable(
                        (int)$lv['round_id'],
                        (int)$lv['id'],
                        (int)$this->userdata['org']
                    );

                    if ($check_for_ar != 0 or $check_for_va != 0) {
                        $_SESSION['error'] = vars('lehrdeputat_error_associated_obligor');
                        redirect($this->url_lang.$this->file_url.'?r='.$lv['round_id']);
                    } else {
                        $ld_del = $this->view->renderDeleteConfirmation($lv, $request);
                        if ($ld_del->isFilled()) {
                            $this->model->deactivateUser($this->userdata['org']);
                            $_SESSION['success'] = vars('suc_TO_deleted');
                            redirect($this->url_lang.$this->file_url);
                        }
                    }
                }
            }
        }
    }


    /**
     * @param array<string, array<string, mixed>> $request
     */
    private function lehrdeputatPersonenEdit(array $request): void
    {
        /* PREPARE FIELDS */
        $fields = ['dienstbezeichnung', 'lehrverpflichtung', 'submit_comment'];
        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
        }
        $edit_req = $this->model->getEditData($this->userdata['org']);

        if ($edit_req  instanceof \mysqli_result && $edit_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url.'?r='.$this->get_round);
        } else {
            $edit_ld_user = null;

            if ($edit_req instanceof \mysqli_result) {
                $edit_ld_user = $edit_req->fetch_assoc();
            }
            if (is_array($edit_ld_user)) {
                $request['db']['dienstbezeichnung'] ??= $edit_ld_user['amtsbezeichnung_id'];
                $request['db']['lehrverpflichtung'] ??= $edit_ld_user['lehrverpflichtung'];
                $request['db']['submit_comment'] ??= $edit_ld_user['submit_comment'];
                $check_submit = $this->model->checkSubmissionExists((int) $edit_ld_user['round_id'], (int) $edit_ld_user['lehrstuhl_id']);
                if ($check_submit != 0) {
                    $_SESSION['error'] = vars('lehrdeputat_error_submitted');
                    redirect($this->url_lang.$this->file_url.'?r='.$this->get_round);
                } else {

                    $field_validation = function ($value) {
                        if (empty($value) || !array_key_exists($value, $this->amtsbezeichnung)) {
                            return vars('employee_category');
                        }
                        return 0;
                    };

                    $sws_validation = function ($value) {
                        if (empty(trim((string) $value))) {
                            return vars('enter_valid_data');
                        }
                        $cleanedInput = trim(str_replace(',', '', $value));
                        // Validate with regex for DECIMAL(5,2) (positive only)
                        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $cleanedInput)) {
                            return vars('invalid_data');
                        }
                        return 0;
                    };
                    $ld_user = $this->view->renderEditForm($edit_ld_user, $request, $this->get_round, $field_validation, $sws_validation, $this->amtsbezeichnung, $this->sws_helptext);
                    if ($ld_user->isFilled()) {
                        $request['db']['lehrverpflichtung'] = str_replace(',', '.', $request['db']['lehrverpflichtung']);
                        // only keep the original data when actually anything is changed, further changes will not affect the original stored data
                        /** @var float|int $lehr */
                        $lehr = is_numeric($request['db']['lehrverpflichtung'])
                            ? (float) $request['db']['lehrverpflichtung']
                            : 0.0;


                        $this->model->updateLehrdeputatUser($request, $this->userdata, $lehr, $this->time);

                        $_SESSION['success']	=	vars('lehrdeputat_edited');
                        redirect($this->url_lang.$this->file_url.'?r='.$this->get_round);
                    }
                }
            }

        }
    }

    /**
     * @param array<string, array<string, mixed>> $request
     */
    private function lehrdeputatPersonenAdd(array $request): void
    {
        if ($this->prop_round_result->num_rows == 0) {
            $this->view->renderNoDeputatRoundPage();
        } else {
            $round	= isset($request['get']['r']) ? (int)$request['get']['r'] : 0;
            if ($round > 0) {
                if (!isset($this->prop_round[$round])) {
                    unset($request['get']['r']);
                    $round = 0;
                } else {
                    /* PREPARE FIELDS */
                    $fields	= ['dienstbezeichnung', 'lehrverpflichtung', 'email', 'submit_comment'];
                    foreach ($fields as $tmp_arr) {
                        $request['post'][$tmp_arr] ??= '';
                    }

                    $email_validation = function ($value) {
                        $depuserid = validate_ldap_user($value);
                        if (empty($value) || !valid_email($value) || !$depuserid) {
                            return vars('Enter_valid_email');
                        }
                        return 0;
                    };

                    $dienstbezeichnung_validation = function ($value) {
                        if (empty($value) || !array_key_exists($value, $this->amtsbezeichnung)) {
                            return  vars('employee_category');
                        }
                        return 0;
                    };

                    $sws_validation = function ($value) {
                        if (empty(trim((string) $value))) {
                            return vars('enter_valid_data');
                        }
                        $cleanedInput = trim(str_replace(',', '', $value));
                        // Validate with regex for DECIMAL(5,2) (positive only)
                        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $cleanedInput)) {
                            return vars('invalid_data');
                        }
                        return 0;
                    };

                    $ld_user =  $this->view->renderForm($round, $request, $this->amtsbezeichnung, $this->sws_helptext, $email_validation, $dienstbezeichnung_validation, $sws_validation);

                    if ($ld_user->isFilled()) {
                        $depuserid = validate_ldap_user($request['db']['email']);
                        $userExists = $this->model->checkUserExistence($depuserid, $round, $this->userdata['org']);
                        if ($userExists) {
                            $_SESSION['error'] = vars("lehrdeputat_user_already_exist");
                            redirect($this->url_lang.$this->file_url);
                        } else {
                            $request['db']['lehrverpflichtung'] = str_replace(',', '.', $request['db']['lehrverpflichtung']);
                            $this->model->insertLehrdeputatUser($round, $depuserid, $request, $this->userdata, $this->time);
                            $_SESSION['success'] = vars('lehrdep_angelegt');
                            redirect($this->url_lang.$this->file_url.'?r='.$round);
                        }
                    }
                }
            }
            if ($round == 0) {

                $this->view->renderTeachingLoadHeader();
                $all_submitted = true;

                foreach ($this->prop_round as $prop) {
                    $check_submit = $this->model->isRoundSubmitted($prop['id'], $this->userdata['org']);
                    if ($check_submit == 0) {
                        $all_submitted = $this->view->renderUnsubmittedRound($prop, $all_submitted);
                    }
                }
                $this->view->renderNoUnsubmittedRoundsFooter($all_submitted);
            }
        }
    }

    /**
     * @param array<string, array<string, mixed>> $request
     */
    private function lehrdeputatPersonenCopy(array $request): void
    {
        if ($this->prop_round_result->num_rows == 0) {
            $this->view->renderNoDeputatRoundPage();
        } else {
            $all_round_req = $this->model->getRecentSubmittedRounds($this->userdata['org']);

            $all_rounds = [];
            if ($all_round_req instanceof \mysqli_result) {
                while ($all_round_sql = $all_round_req->fetch_assoc()) {
                    $all_rounds[(int) $all_round_sql['id']] = (string) $all_round_sql['name'];
                }
            }

            $rounds_not_submitted = [];
            foreach ($this->prop_round as $prop) {
                $notSubmitted = $this->model->isRoundNotSubmitted($prop['id'], $this->userdata['org']);

                if ($notSubmitted) {
                    $rounds_not_submitted[$prop['id']] = $prop['name'];
                }
            }

            $copy_from_validation = function ($value) {
                $source_req = $this->model->getCopySourceUsers($this->userdata['org'], $value);
                if ($source_req instanceof \mysqli_result  && $source_req->num_rows < 1) {
                    return vars('no_teaching_load');
                }
                return 0;
            };


            $verpfl_copy = $this->view->renderCopyForm($all_rounds, $rounds_not_submitted, $copy_from_validation);
            if ($verpfl_copy->isFilled()) {
                $source_req = $this->model->getCopySourceUsers($this->userdata['org']);
                $copy_verpflichtete = [];
                if ($source_req instanceof \mysqli_result  && $source_req->num_rows > 0) {
                    while ($source = $source_req->fetch_assoc()) {
                        $copy_verpflichtete[$source['id']] = $source['firstname'].' '.$source['lastname'].' - '.$source['lehrverpflichtung'].' SWS';
                    }
                    $verpfl_copy2 = $this->view->renderCopyApprovalForm($all_rounds, $rounds_not_submitted, $copy_verpflichtete);
                    if ($verpfl_copy2->isFilled()) {
                        $temp_check_amtsbezeichnung = 0;
                        foreach ($request['post']['copy_id'] as $copyid) {
                            if ($this->model->copyUserIfNotExists($copyid, $this->userdata, $this->time)) {
                                $temp_check_amtsbezeichnung++;
                            }
                        }
                        $_SESSION['success'] = vars('suc_teach_copied');
                        if ($temp_check_amtsbezeichnung > 0) {
                            $_SESSION['warning'] = vars('war_sys_chg');
                        }
                        redirect($this->url_lang.$this->file_url);
                    }
                }
            }
        }
    }

    private function lehrdeputatOverview(): void
    {
        $check_submit = $this->model->getSubmissionCount($this->get_round, $this->userdata['org']);
        $req_pers = $this->model->getLehrdeputatUsers($this->userdata['org'], $this->get_round);

        /**
         * @var mysqli_result $req_pers
         */
        $this->view->renderLehrverpflichtungOverview($this->round, $this->get_round, (int) $check_submit, $req_pers);
    }
}
