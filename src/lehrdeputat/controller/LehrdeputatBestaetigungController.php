<?php

namespace koinon\lehrdeputat\controller;

use koinon\lehrdeputat\model\LehrdeputatBestaetigungModel;
use koinon\lehrdeputat\view\LehrdeputatBestaetigungView;
use mysqli_result;

class LehrdeputatBestaetigungController
{
    public string $url_lang;
    public string $url_ftp;
    public string $file_url;
    public int $time;

    /** @var array<string, mixed> */
    public array $userdata;

    /** @var array<string, mixed> */
    public array $config;

    /**
     * @var array<int, array{id: int, name: string, sorted_name: string, timelimit: int}>
     */
    public array $prop_round = [];

    /**
     * @var array<int, array{sorted_name: string}>
     */
    public array $deputat_varound = [];

    /** @var array<int, string> */
    public array $round = [];

    /** @var array<string, int> */
    public array $round_max = [];

    /**
     * @var array<int, array{
     *     id: int,
     *     art: string,
     *     faktor: float,
     *     short: string
     * }>
     */    public array $lv_category = [];

    /**
     * @var array<int, array{
     *     id: int,
     *     art: string,
     *     faktor: float,
     * }>
     */    public array $ab_cat = [];

    /** @var array<int, string> */
    public array $yesno = [];
    public int $get_round;

    public function __construct(
        private readonly LehrdeputatBestaetigungModel $model,
        private readonly LehrdeputatBestaetigungView $view,
    ) {
        global $url_lang, $url_ftp, $file_url, $request, $userdata, $time;
        $this->url_lang = $url_lang;
        $this->url_ftp = $url_ftp;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
        $this->time = $time;
        $this->config['box_right'] = content(65);
        $this->loadData($request);
    }

    /**
     * @param array<string, mixed> $request
     */
    public function loadData(array $request): void
    {

        # PROP-Rounds
        $prop_round_result	= $this->model->getCurrentRounds($this->time);
        if ($prop_round_result instanceof \mysqli_result) {
            while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
                $this->prop_round[(int) $prop_round_tmp['id']]['id']	= (int) $prop_round_tmp['id'];
                $this->prop_round[(int) $prop_round_tmp['id']]['name']	= (string) $prop_round_tmp['name'];
                $this->prop_round[(int) $prop_round_tmp['id']]['sorted_name']	= (string) $prop_round_tmp['sorted_name'];
                $this->prop_round[(int) $prop_round_tmp['id']]['timelimit']	= (int) $prop_round_tmp['timelimit'];
            }
        }


        /* SELECT ROUND */
        $round_req  = $this->model->getLatestActiveRounds();
        $this->round_max['value'] = 0;
        $this->round_max['id']    = 0;

        if ($round_req instanceof \mysqli_result) {
            while ($round_tmp  = $round_req->fetch_assoc()) {
                $this->round[(int) $round_tmp['id']]  = (string) $round_tmp['name'];
                $this->deputat_varound[(int) $round_tmp['id']]['sorted_name'] = (string) $round_tmp['sorted_name'];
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

        # Lehrveranstaltungen
        $req_lv_cat	= $this->model->getActiveLvCategoriesQuery();
        if ($req_lv_cat instanceof \mysqli_result) {
            while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
                $this->lv_category[(int) $lv_cat_tmp['id']]['id']		= (int) $lv_cat_tmp['id'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['art']	= (string) $lv_cat_tmp['art'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['short']	= (string) $lv_cat_tmp['short'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['faktor']	= (float) $lv_cat_tmp['faktor'];
            }
        }


        $req_ab_cat	= $this->model->getActiveSaCategoriesQuery();
        if ($req_ab_cat instanceof \mysqli_result) {
            while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
                $this->ab_cat[(int) $ab_cat_tmp['id']]['id']	= (int) $ab_cat_tmp['id'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['art']	= (string) $ab_cat_tmp['art'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['faktor']	= (float) $ab_cat_tmp['faktor'];
            }
        }
        $this->yesno = ['nein', 'ja'];
    }

    /**
     * @param array<string, mixed> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['submit'])) {
            $this->submitOverview();
        } else {
            $this->overview();
        }
    }

    public function submitOverview(): void
    {
        global $request;
        if (isset($request['post']['submitted']) and $request['post']['submitted'] == 'true') {
            if (isset($request['post']['agb']) and $request['post']['agb'] == 'accept') {
                $submitId = $request['db']['submit_id'];
                $req_usr	= $this->model->getUserRoundQuery($this->get_round, $this->userdata['id'], $submitId);
                if ($req_usr instanceof \mysqli_result) {
                    if ($req_usr->num_rows == 1) {
                        $usr = $req_usr->fetch_assoc();
                        if (is_array($usr)) {
                            $success = $this->model->approveUserSubmission(
                                $this->userdata['id'],
                                (int) $usr['round_id'],
                                $submitId,
                                $request['db']['submit_comment_'.$usr['user_id']],
                                $this->time
                            );
                            if ($success) {
                                $_SESSION['success'] = vars('teachingLoadConfirmed').'<br />'.vars('vDank');
                            }
                        }

                    } else {
                        $_SESSION['error'] = vars("lehrdeputat_error_confirmation");
                    }
                }

                redirect($this->url_lang.$this->file_url.'?r='.$this->get_round);
            } else {
                unset($request['post']['submitted']);
                $request['sess']['error'] = vars("lehrdeputat_error_transfer_confirmation_checkbox");
            }
        }
        if (!isset($request['post']['submitted'])) {
            $submitId = $request['db']['submit_id'];
            $req_usr = $this->model->getUserSubmissionDetails($this->get_round, $submitId, $this->userdata['id']);

            if ($req_usr instanceof \mysqli_result && $req_usr->num_rows == 1) {

                $usr = $req_usr->fetch_assoc();
                if (is_array($usr)) {
                    $check_submit_req = $this->model->getSubmittedByRoundAndLehrstuhl($this->get_round, (int)$usr['lehrstuhl_id']);

                    $this->view->renderTabsWithRoundSelector($this->get_round, $this->round);

                    if ($check_submit_req instanceof \mysqli_result && $check_submit_req->num_rows != 1) {
                        $this->view->renderDangerAlert();
                    } else {
                        if ($req_usr->num_rows != 1) {
                            $this->view->renderNoTLRecordedAlert();
                        } else {
                            $this->view->renderApprovalNotice((int) $usr['approved']);

                            $req_lv = $this->model->getActiveUserLehrveranstaltungen((int) $usr['lehrstuhl_id'], (int) $usr['round_id'], (int) $usr['user_id']);
                            $req_ab = $this->model->getActiveUserArbeiten((int) $usr['lehrstuhl_id'], (int) $usr['round_id'], (int) $usr['user_id']);

                            $calc_ab = $this->model->getAnrechenbarSum((int) $usr['round_id'], (int) $usr['user_id'], (int) $usr['lehrstuhl_id']);
                            $calc_ab_anrechenbar = 0.0;
                            if ($calc_ab instanceof \mysqli_result) {
                                $row = $calc_ab->fetch_assoc();
                                if (is_array($row)) {
                                    $calc_ab_anrechenbar = $row['anrechenbar'] ?? 0;
                                    # max. 2 SWS auf Abschlussarbeiten anrechenbar
                                    if ($calc_ab_anrechenbar > 2) {
                                        $calc_ab_anrechenbar = 2;
                                    }
                                }
                            }


                            $this->view->renderTransmissionTL($usr);

                            $sum_lv = 0;
                            if ($req_lv instanceof \mysqli_result) {
                                while ($deputat_va = $req_lv->fetch_assoc()) {
                                    $lv_depusr = $this->model->getActiveLvUsers((int) $deputat_va['id']);

                                    $calc_sws = $this->view->renderDeputatVaRow($deputat_va, $lv_depusr, $this->lv_category, $this->yesno);

                                    $sum_lv = $sum_lv + $calc_sws;
                                }
                            }
                            $this->view->renderAbschlussarbeitenSection($usr, $req_ab, $sum_lv, (float) $calc_ab_anrechenbar, $this->ab_cat);
                        }
                    }
                }
                $this->view->renderBackButtonAndFooter();
            } else {
                $_SESSION['error'] = vars("lehrdeputat_error_confirmation");
                redirect($this->url_lang . $this->file_url . '?r=' . $this->get_round);
            }
        }
    }

    public function overview(): void
    {
        $lds_req = $this->model->getUserLehrdeputatData($this->userdata['id']);
        $ls_req = $this->model->getLehrstuhlUserData($this->userdata['org'], $this->get_round);

        /**
         *
         * @var mysqli_result $lds_req
         * @var mysqli_result $ls_req
         */
        $this->view->renderOverview($this->get_round, $this->round, $lds_req, $this->userdata, $ls_req);

    }
}
