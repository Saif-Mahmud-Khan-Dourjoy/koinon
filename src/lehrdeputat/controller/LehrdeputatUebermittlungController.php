<?php

namespace koinon\lehrdeputat\controller;

use InvalidArgumentException;
use koinon\lehrdeputat\model\LehrdeputatUebermittlungModel;
use koinon\lehrdeputat\view\LehrdeputatUebermittlungView;
use MyMailer;
use mysqli_result;
use PHPMailer\PHPMailer\Exception;
use RuntimeException;
use koinon\lehrdeputat\mails\LehrdeputatConfirmationEmail;

class LehrdeputatUebermittlungController
{
    public string $url_lang;
    public string $url_ftp;
    public string $file_url;
    /** @var array<string, mixed> */
    public array $userdata;

    /** @var array<string, mixed> */
    public array $config;

    public int $time;

    /** @var array<int, array{id: int, name: string, sorted_name: string, timelimit: int}> */
    public array $prop_round = [];

    /** @var array{value: int, id: int} */
    public array $round_max = ['value' => 0, 'id' => 0];

    public int $get_round = 0;

    /** @var array<int, array{id: int, art: string, short: string, faktor: float}> */
    public array $lv_category = [];

    /** @var array<int, array{id: int, art: string, faktor: float}> */
    public array $ab_cat = [];

    /** @var array<int, string> */
    public array $round = [];

    /** @var array<int, array{sorted_name: string}> */
    public array $deputat_varound = [];

    /** @var array<int, string> */
    public array $yesno = [];

    public function __construct(
        private readonly LehrdeputatUebermittlungModel $model,
        private readonly LehrdeputatUebermittlungView $view
    ) {
        global $url_lang, $url_ftp, $file_url, $userdata, $time, $request, $config;
        $this->url_lang = $url_lang;
        $this->url_ftp = $url_ftp;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
        $this->time = $time;
        $this->config = $config;
        $this->config['box_right'] = content(65);

        $this->loadData($request);

    }

    /**
     * Loads data required for view and interaction
     *
     * @param array<string, array<string, mixed>> $request
     * @return void
     */
    public function loadData(array $request): void
    {
        /* PREPARE DATA */

        # PROP-Rounds
        $prop_round_result	= $this->model->getActiveRoundsByTime($this->time);
        if ($prop_round_result instanceof mysqli_result) {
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

        if ($round_req instanceof mysqli_result) {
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
        if (isset($this->round[(int) $request['get']['r']])) {
            $this->get_round  = (int) $request['db']['r'];
            $_SESSION['deputat_roundselect'] = $this->get_round;
        } elseif (isset($request['sess']['deputat_roundselect'])) {
            $this->get_round = $request['sess']['deputat_roundselect'];
        } else {
            $this->get_round  = $this->round_max['id'];
        }

        # Lehrveranstaltungen
        $req_lv_cat	= $this->model->getActiveLvCategories();
        if ($req_lv_cat instanceof mysqli_result) {
            while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
                $this->lv_category[(int) $lv_cat_tmp['id']]['id']		= (int) $lv_cat_tmp['id'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['art']	= (string) $lv_cat_tmp['art'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['short']	= (string) $lv_cat_tmp['short'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['faktor']	= (float) $lv_cat_tmp['faktor'];
            }
        }



        $req_ab_cat	= $this->model->getActiveSaCategories();
        if ($req_ab_cat instanceof mysqli_result) {
            while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
                $this->ab_cat[(int) $ab_cat_tmp['id']]['id']	  = (int) $ab_cat_tmp['id'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['art']	  = (string) $ab_cat_tmp['art'];
                $this->ab_cat[(int) $ab_cat_tmp['id']]['faktor']  = (float) $ab_cat_tmp['faktor'];
            }
        }

        $this->yesno = ['nein', 'ja'];
    }

    /**
     * Handles the incoming request by routing to submit or overview logic.
     *
     * @param array<string, array<string, mixed>> $request
     * @return void
     * @throws \Exception If an error occurs during submit or overview processing.
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['submit'])) {
            $this->submitOverview();
        }
        if (!isset($request['get']['submit'])) {
            $this->overview($request);
        }
    }


    /**
     * Processes the Lehrdeputat overview submission, updates user data, and sends notifications.
     *
     * @return void
     * @throws InvalidArgumentException If request data is invalid or incomplete.
     * @throws Exception For any other errors such as mail sending or database failures.*@throws Exception
     *
     * @throws RuntimeException If submission processing fails.
     */
    public function submitOverview(): void
    {
        global $request, $config, $url;
        $round = $this->round;
        $roundId = $request['db']['round_id'];
        $req_usr = $this->model->getActiveUsersByLehrstuhlAndRound($this->userdata['org'], $roundId);

        if (isset($request['post']['submitted']) and $request['post']['submitted'] == 'true') {
            if (isset($request['post']['agb']) and $request['post']['agb'] == 'accept') {
                $errorqueue = '';
                if ($req_usr instanceof mysqli_result) {
                    while ($usr = $req_usr->fetch_assoc()) {
                        $req_lv	= $this->model->getActiveUserLehrveranstaltungen((int) $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);
                        $sum_lv = 0;
                        if ($req_lv instanceof mysqli_result) {
                            while ($deputat_va	= $req_lv->fetch_assoc()) {
                                $calc_sws = $this->lv_category[(float) $deputat_va['type']]['faktor'] * (float) $deputat_va['percentage'] * (float) $deputat_va['sws'];
                                $sum_lv = $sum_lv + $calc_sws;
                            }
                        }

                        $calc_ab_anrechenbar = 0.0;
                        $calc_ab_tot = 0.0;

                        $calc_ab_result = $this->model->getAnrechenbarSum(
                            (int) $usr['round_id'],
                            (int) $usr['user_id'],
                            $this->userdata['org']
                        );

                        $calc_ab = $calc_ab_result instanceof \mysqli_result ? $calc_ab_result->fetch_assoc() : null;

                        if (is_array($calc_ab)) {
                            $calc_ab_anrechenbar = (float) ($calc_ab['anrechenbar'] ?? 0.0);
                            $calc_ab_tot = $calc_ab_anrechenbar;

                            // max. 2 SWS auf Abschlussarbeiten anrechenbar
                            if ($calc_ab_anrechenbar > 2.0) {
                                $calc_ab_anrechenbar = 2.0;
                            }
                        }

                        $this->model->updateUserSubmission(
                            (int) $usr['user_id'],
                            $roundId,
                            $this->userdata['org'],
                            $request['db']['submit_comment_' . $usr['user_id']] ?? '',
                            $this->userdata['id'],
                            $sum_lv,
                            $calc_ab_anrechenbar,
                            $calc_ab_tot
                        );

                        # send infomail to depuser
                        $confirmationUrl = $this->url_lang . 'Lehrdeputate/Freigabe/Bestaetigung?r=' . $usr['round_id'];
                        $roundName = $this->round[$usr['round_id']] ?? 'Unknown Semester'; // Add fallback
                        $systemTitle = $config['title'] ?? 'TUMonline';

                        $email = new LehrdeputatConfirmationEmail(
                            [
                                'username' => (string) $usr['username'],
                                'firstname' => (string) $usr['firstname'],
                                'lastname' => (string) $usr['lastname']
                            ],
                            $roundName,
                            $confirmationUrl,
                            $systemTitle
                        );
                        $email->send();
                    }

                }
                # double check for multiple "send" clicks
                $check_send = $this->model->checkLehrstuhlSubmissionExists($this->userdata['org'], $roundId);
                if ($check_send == 0) {
                    $this->model->createLehrstuhlSubmission($this->userdata['org'], $roundId, $this->userdata['id'], $this->time);
                }

                $_SESSION['success'] = ''.vars('TeachingLoadTransferred').'<br />'.vars('vDank').'<br />'.vars('colleaguesInformed');
                redirect($this->url_lang.$this->file_url.$request['db']['round_id'].'/');
            } else {
                unset($request['post']['submitted']);
                $request['sess']['error'] = vars('er_confirmTransfer');

            }
        }

        if (!isset($request['post']['submitted'])) {
            $roundId = $request['db']['round_id'];
            $check_req = $this->model->getSubmissionDetails($roundId, $this->userdata['org']);
            $check_submit = 0;
            if ($check_req instanceof mysqli_result) {
                $check_submit = (int) $check_req->num_rows;
            }

            if ($req_usr instanceof mysqli_result && $req_usr->num_rows != 0) {

                $this->view->renderLehrdeputatHeader($round[$roundId], $check_submit);

                while ($usr = $req_usr->fetch_assoc()) {
                    $req_lv = $this->model->getActiveUserLehrveranstaltungenSecure((int) $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);
                    $req_ab = $this->model->getActiveUserArbeiten((int) $this->userdata['org'], (int) $usr['round_id'], (int) $usr['user_id']);
                    $calc_ab = [];
                    $result = $this->model->calculateAnrechenbarSum((int) $usr['round_id'], (int) $usr['user_id'], (int) $this->userdata['org']);
                    if ($result instanceof \mysqli_result) {
                        $calc_ab = $result->fetch_assoc();
                    }
                    $calc_ab_anrechenbar = $calc_ab['anrechenbar'] ?? 0;
                    # max. 2 SWS auf Abschlussarbeiten anrechenbar
                    if ($calc_ab_anrechenbar > 2) {
                        $calc_ab_anrechenbar = 2;
                    }
                    /**
                     * @var array{firstname: string,lastname: string,bezeichnung: string,lehrverpflichtung: float} $usr
                     */
                    $this->view->renderLehrveranstaltungTableHeader($usr, $round, $roundId);
                    $sum_lv = 0;

                    if ($req_lv instanceof mysqli_result) {
                        while ($deputat_va = $req_lv->fetch_assoc()) {
                            $lv_depusr = $this->model->getActiveLvUsers((int) $deputat_va['id']);
                            /**
                             * @var array{title: string, type: int, interdisciplinary: int, sto_vorgesehen: int, comments?: string, sws: float, block: int, teilnehmer: int, percentage: float} $deputat_va
                             * @var mysqli_result $lv_depusr
                             *
                             */
                            $calc_sws =  $this->view->renderLehrveranstaltungRow($deputat_va, $lv_depusr, $this->lv_category, $this->yesno);

                            $sum_lv = $sum_lv + $calc_sws;
                        }
                    }

                    /**
                     * @var mysqli_result $req_ab
                     * @var array{firstname: string, lastname: string, user_id: int, lehrverpflichtung: float, submit_comment: string} $usr
                     *
                     */
                    $this->view->renderTeachingLoadSummary($req_ab, $sum_lv, (float) $calc_ab_anrechenbar, $usr, $check_submit, $this->ab_cat);

                }
                /**
                 * @var mysqli_result $check_req
                 */
                $this->view->renderTeachingLoadConfirmationForm($round, $roundId, $check_submit, $url, $check_req);

            } else {
                $_SESSION['error'] = ''.vars('er_noDataStored');
                redirect($this->url_lang.$this->file_url);
            }
        }
    }

    /**
     * Renders the overview page with user and teaching load data.
     *
     * @param array<string, array<string, mixed>> $request
     * @return void
     */
    public function overview(array &$request): void
    {
        $req_usr	= $this->model->getActiveRoundUsers($this->get_round, $this->userdata['org']);

        $check_submit = $this->model->countLehrstuhlSubmissions($this->get_round, $this->userdata['org']);

        $submit_error_lv = 0;

        $available_lv = $this->model->getActiveVeranstaltungen($this->get_round, $this->userdata['org']);

        if ($available_lv instanceof mysqli_result) {
            while ($lvs = $available_lv->fetch_assoc()) {
                $lv_id = isset($lvs['id']) ? (int) $lvs['id'] : null;

                if ($lv_id !== null) {
                    $percentage_result = $this->model->getLvPercentageSum($lv_id);

                    if ($percentage_result instanceof mysqli_result) {
                        $check_lv = $percentage_result->fetch_assoc();

                        if (is_array($check_lv) && ($check_lv['checksum'] ?? null) != 1) {
                            $submit_error_lv = 1;
                        }
                    }
                }
            }
        }



        if ($submit_error_lv == 1) {
            $request['sess']['warning'] = ''.vars('war_teachingServiceNotAssignedYet');
        }

        $this->view->renderTeachingLoadHeaderAndTabs($this->get_round, $this->round, $check_submit);

        $error_flag = false;
        $calc_sws = [];
        if ($req_usr instanceof mysqli_result) {
            while ($deputat_usr = $req_usr->fetch_assoc()) {
                $req_lv = $this->model->getUserLehrveranstaltungen((int) $this->userdata['org'], $this->get_round, (int) $deputat_usr['id']);

                $sum_lv = 0;
                if ($req_lv instanceof mysqli_result) {
                    while ($deputat_array = $req_lv->fetch_assoc()) {
                        if (is_null($deputat_array['interdisciplinary']) or is_null($deputat_array['sto_vorgesehen']) or is_null($deputat_array['block'])) {
                            $error_flag = true;
                        }
                        $calc_sws[(int) $deputat_array['id']] = $this->lv_category[(float) $deputat_array['type']]['faktor'] * (float) $deputat_array['percentage'] * (float) $deputat_array['sws'];
                        $sum_lv =  $sum_lv + $calc_sws[$deputat_array['id']];
                    }


                }
                $req_ab = $this->model->getActiveUserArbeiten((int) $this->userdata['org'], $this->get_round, (int) $deputat_usr['id']);

                $calc_ab = null;
                $anr_sum_result = $this->model->getAnrechenbarSum($this->get_round, (int) $deputat_usr['id'], (int) $this->userdata['org']);

                if ($anr_sum_result instanceof \mysqli_result) {
                    $calc_ab = $anr_sum_result->fetch_assoc();
                }

                # max. 2 SWS auf Abschlussarbeiten anrechenbar
                $calc_ab_anrechenbar = $calc_ab['anrechenbar'] ?? 0;
                if ($calc_ab_anrechenbar > 2) {
                    $calc_ab_anrechenbar = 2;
                }

                if (!$error_flag) {
                    /**
                     * @var array{id: int, firstname: string, lastname: string} $deputat_usr
                     */
                    $this->view->renderTeachingLoadAccordion($deputat_usr, $sum_lv);

                    $req_lv = $this->model->getUserLehrveranstaltungenSecure($this->userdata['org'], $this->get_round, $deputat_usr['id']);

                    if ($req_lv instanceof mysqli_result) {
                        while ($deputat_va = $req_lv->fetch_assoc()) {
                            $lv_depusr = $this->model->getActiveLvUsers((int) $deputat_va['id']);
                            /**
                             * @var array{title: string, id: int, type: int, interdisciplinary: int, sto_vorgesehen: int,
                             *   comments?: string, sws: float, block: int, teilnehmer: int, percentage: float} $deputat_va
                             * @var mysqli_result $lv_depusr
                             *
                             */
                            $this->view->renderTeachingLoadTableRow($deputat_va, $lv_depusr, $calc_sws, $this->yesno, $this->lv_category);
                        }
                    }

                    /**
                     * @var array{id: int, firstname: string, lastname: string, lehrverpflichtung: float} $deputat_usr
                     * @var mysqli_result $req_ab
                     *
                     */
                    $this->view->renderTeachingLoadThesisSection($deputat_usr, $sum_lv, (float) $calc_ab_anrechenbar, $req_ab, $this->ab_cat);
                }
            }

        }

        $this->view->renderSubmissionActions($error_flag, $check_submit, $this->get_round);

    }
}
