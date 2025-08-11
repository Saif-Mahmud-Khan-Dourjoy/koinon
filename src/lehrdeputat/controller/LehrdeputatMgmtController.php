<?php

namespace koinon\lehrdeputat\controller;

use Exception;
use koinon\lehrdeputat\model\LehrdeputatMgmtModel;
use koinon\lehrdeputat\view\LehrdeputatMgmtView;
use mysqli_result;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use koinon\lehrdeputat\mails\LehrdeputatTeachingObligorDeficitEmail;
use koinon\lehrdeputat\mails\LehrdeputatDeanDeficitOverviewEmail;
use PolyForm;
use MyMailer;
use Select;
use stdClass;

class LehrdeputatMgmtController
{
    /** @var string */
    public string $url_lang;

    /** @var string */
    public string $file_url;

    /** @var string */
    public string $url_ftp;

    /** @var string */
    public string $url;

    /** @var array<string, mixed> */
    public array $userdata;

    /** @var mixed */
    public mixed $time;

    /** @var array<string, mixed> */
    public array $config;

    /** @var array{id: int, value: int} */
    public array $round_max;

    /** @var array<int, string> */
    public array $round;

    /** @var array<int, string> */
    public array $future_round;

    /** @var array<int, string> */
    public array $yesno;

    /** @var array<int, string> */
    public array $round_forms;

    /** @var mixed */
    public mixed $prop_round_result;

    /** @var array<int, array{name: string, sorted_name: string}> */
    public array $round_semester;

    /** @var int */
    public int $get_semester_round_end;

    /** @var int */
    public int $get_semester_round_begin;

    /** @var array<int, array{id: int, art: string, short: string, faktor: float}> */
    public array $lv_category;

    /** @var array<int, array{id: int, art: string, faktor: float}> */
    public array $ab_cat;

    /** @var array<int, string> */
    public array $ab_cat_options;

    /** @var int */
    public int $get_round;

    /**
     * Constructor.
     *
     * @param LehrdeputatMgmtModel $model
     * @param LehrdeputatMgmtView $view
     * @param array<string, array<string, mixed>> $request
     */
    public function __construct(
        private readonly LehrdeputatMgmtModel $model,
        private readonly LehrdeputatMgmtView  $view,
        private array                         $request
    ) {
        global $url_lang, $url, $config, $userdata, $file_url, $url_ftp, $time;
        $this->url_lang = $url_lang;
        $this->url = $url;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->userdata = $userdata;
        $this->config = $config;
        $this->time = $time;
        //using & to pass by reference to affect request array which is passed to constructor
        $this->loadData($this->request);
    }

    /**
     * Format a number with up to 2 decimal places.
     *
     * @param float|int $value
     * @return string
     */
    private function formatNumber(float|int $value): string
    {
        if (is_int($value) || $value == floor($value)) {
            return (string)$value;
        }

        $rounded = round($value, 2);
        $decimalString = number_format($rounded, 2, '.', '');
        return rtrim(rtrim($decimalString, '0'), '.'); // Clean trailing .0 or .00
    }

    /**
     * Return a string with optional red/orange colored text and tooltip.
     *
     * @param bool $color_condition
     * @param string $uncolored_text
     * @param string|null $hover_text
     * @return string
     */
    public function color_text(bool $color_condition, string $uncolored_text, ?string $hover_text = null): string
    {
        if ($color_condition) {
            if ($hover_text == "newly added") {
                // orange text
                return '<span style="color:#FF7F50;text-align:center;">' . $uncolored_text . '</span>';
            } elseif ($hover_text) {
                // red text with hover text
                return '<a href="#" data-toggle="tooltip" title="' . $hover_text . '"><span style="color:#FF0000;text-align:center;">' . $uncolored_text . '</span></a>';
            }
            // red text
            return '<span style="color:#FF0000;text-align:center;">' . $uncolored_text . '</span>';
        }
        // text unchanged
        return $uncolored_text;
    }

    /**
     * Load necessary data for controller operations.
     *
     * @param array<string, array<string, mixed>> $request
     */
    public function loadData(array &$request): void
    {
        $this->config['js'] .= '<script>
                $(document).ready(function(){
                  $("[data-toggle=tooltip]").tooltip();
                });
                </script>';

        $this->config['js'] .= '<link href="' . $this->url . '/css/select2.min.css" rel="stylesheet" />
                    <script src="' . $this->url . 'js/select2.min.js"></script>
                    <link href="' . $this->url . 'css/select2.css" rel="stylesheet">
                    <link href="' . $this->url . 'css/select2-bootstrap.css" rel="stylesheet">
                    <script> $(document).ready(function() {
                        $(".select_searchable").select2();
                        "bootstrap"
                    });
                   </script>';


        $this->yesno = ['nein', 'ja'];
        /* SELECT ROUND in teaching obligors */
        $round_req = $this->model->getActiveRounds();
        $this->round_max['value'] = 0;
        $this->round_max['id'] = 0;

        if ($round_req instanceof \mysqli_result) {
            while ($round_tmp = $round_req->fetch_assoc()) {
                $this->round[(int)$round_tmp['id']] = (string)$round_tmp['name'];
                if ($this->round_max['value'] < $round_tmp['timelimit']) {
                    $this->round_max['value'] = (int)$round_tmp['timelimit'];
                    $this->round_max['id'] = (int)$round_tmp['id'];
                }
            }
        }



        $request['get']['r'] = isset($request['get']['r']) ? (int)$request['get']['r'] : '';
        if (isset($this->round[(int)$request['get']['r']])) {
            $this->get_round = (int)$request['db']['r'];
            $_SESSION['deputat_roundselect'] = $this->get_round;
        } elseif (isset($request['sess']['deputat_roundselect'])) {
            $this->get_round = $request['sess']['deputat_roundselect'];
        } else {
            $this->get_round = $this->round_max['id'];
        }



        /* SELECT SEMESTERS in deficit check */
        $round_semester_req = $this->model->getSubmittedRounds();
        $this->round_max['value'] = 0;
        $this->round_max['id'] = 0;
        $this->round_semester = [];
        $this->round_forms = [];

        if ($round_semester_req instanceof \mysqli_result) {
            while ($round_tmp = $round_semester_req->fetch_assoc()) {
                $this->round_semester[(int)$round_tmp['id']]['name'] = (string)$round_tmp['name'];
                $this->round_semester[(int)$round_tmp['id']]['sorted_name'] = (string)$round_tmp['sorted_name'];
                $this->round_forms[(int)$round_tmp['id']] = (string)$round_tmp['name'];
            }
        }


        // deficit semester begin
        $request['get']['begin'] = isset($request['get']['begin']) ? strval($request['get']['begin']) : '';
        if (!empty($request['get']['begin'])) {
            $this->get_semester_round_begin = (int)($request['db']['begin'] ?? '');
            $_SESSION['deputat_semesters_selected_begin'] = $this->get_semester_round_begin;
        } elseif (isset($request['sess']['deputat_semesters_selected_begin'])) {
            $this->get_semester_round_begin = $request['sess']['deputat_semesters_selected_begin'];
        } else {
            $this->get_semester_round_begin = $this->round_max['id'];
        }

        // deficit semester end
        $request['get']['end'] = isset($request['get']['end']) ? strval($request['get']['end']) : '';
        if (!empty($request['get']['end'])) {
            $this->get_semester_round_end = (int)($request['db']['end'] ?? '');
            $_SESSION['deputat_semesters_selected_end'] = $this->get_semester_round_end;
        } elseif (isset($request['sess']['deputat_semesters_selected_end'])) {
            $this->get_semester_round_end = $request['sess']['deputat_semesters_selected_end'];
        } else {
            $this->get_semester_round_end = $this->round_max['id'];
        }


        # Lehrveranstaltungen
        $req_lv_cat = $this->model->getLVCat();
        if ($req_lv_cat instanceof \mysqli_result) {
            while ($lv_cat_tmp = $req_lv_cat->fetch_assoc()) {
                $this->lv_category[(int)$lv_cat_tmp['id']]['id'] = (int)$lv_cat_tmp['id'];
                $this->lv_category[(int)$lv_cat_tmp['id']]['art'] = (string)$lv_cat_tmp['art'];
                $this->lv_category[(int)$lv_cat_tmp['id']]['short'] = (string)$lv_cat_tmp['short'];
                $this->lv_category[(int)$lv_cat_tmp['id']]['faktor'] = (float)$lv_cat_tmp['faktor'];
            }
        }

        $req_ab_cat = $this->model->getABCategory();
        if ($req_ab_cat instanceof \mysqli_result) {
            while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
                $this->ab_cat[(int)$ab_cat_tmp['id']]['id'] = (int)$ab_cat_tmp['id'];
                $this->ab_cat[(int)$ab_cat_tmp['id']]['art'] = (string)$ab_cat_tmp['art'];
                $this->ab_cat[(int)$ab_cat_tmp['id']]['faktor'] = (float)$ab_cat_tmp['faktor'];

                $this->ab_cat_options[(int)$ab_cat_tmp['id']] = $ab_cat_tmp['art'] . ' (' . (float)$ab_cat_tmp['faktor'] . ' SWS)';
            }
        }

        $prop_round_result = $this->model->getActivePropRounds($this->time);

        if ($prop_round_result instanceof \mysqli_result) {
            while ($round_tmp  = $prop_round_result->fetch_assoc()) {
                $this->future_round[(int) $round_tmp['id']]  = (string) $round_tmp['name'];
            }
        }
    }

    /**
     * Handle incoming request by routing to appropriate method.
     *
     * @param array<string, array<string, mixed>> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['user'])) {
            $this->user($request);
        }
        if (isset($request['get']['userDataByRound'])) {
            $this->userDataByRound();
        }
        if (isset($request['get']['deficit'])) {
            $this->deficit();
        }
        if (isset($request['get']['exportDeficit'])) {
            $this->deficitExport($request);
        }
        if (isset($request['get']['cross_check_courses'])) {
            $this->crossCheckCourses($request);
        }
        if (isset($request['get']['cross_check_theses'])) {
            $this->crossCheckTheses($request);
        }
        if (isset($request['get']['lehrstuhl'])) {
            $this->lehrstuhl($request);
        }
        if (isset($request['get']['manual_entry'])) {
            $this->manualEntry();
        }
        //        if (isset($request['get']['import_excel'])) {
        //            $this->importExcel();
        //        }
        if (!isset($request['get']['lehrstuhl']) and !isset($request['get']['user']) and !isset($request['get']['manual_entry']) and !isset($request['get']['deficit']) and !isset($request['get']['cross_check_courses']) and !isset($request['get']['cross_check_theses']) and !isset($request['get']['exportDeficit']) and !isset($request['get']['import_excel'])) {
            $this->overview();
        }
    }


    private function userDataByRound(): void
    {
        global $filename, $request;
        $filename = 'deputat_mgmt_deficit';
        $user_id = $this->model->getUserIdByID($request['db']['id']);
        $user_round_ids = $this->model->getRoundIdsByUserId((int)$user_id);

        $submitted_rounds = [];
        foreach ($user_round_ids as $round_row) {
            if (empty($round_row['round_id'])) {
                continue;
            }
            $roundId = $round_row['round_id'];
            $roundName = $this->model->getSubmittedRoundNameForUser((int)$roundId, (int)$user_id);
            if ($roundName !== null) {
                $submitted_rounds[$roundId] = $roundName;
            }
        }
        krsort($submitted_rounds);
        $this->get_round = $request['get']['r'] ?? array_key_first($submitted_rounds);
        $req_usr = $this->model->getUserLehrdeputatForRound((int)$this->get_round, (int)$user_id);
        if ($req_usr instanceof \mysqli_result) {
            while ($usr = $req_usr->fetch_assoc()) {
                $req_lv = $this->model->getLV((int)$usr['round_id'], (int)$usr['user_id'], (int)$usr['lehrstuhl_id']);
                $req_ab = $this->model->getAB((int)$usr['round_id'], (int)$usr['user_id'], (int)$usr['lehrstuhl_id']);
                $calc_ab_query = $this->model->getSumAnrechenbar((int)$usr['round_id'], (int)$usr['user_id']);

                $calc_ab = [];
                if ($calc_ab_query instanceof \mysqli_result) {
                    $calc_ab_row = $calc_ab_query->fetch_assoc();
                    if (is_array($calc_ab_row)) {
                        $calc_ab = $calc_ab_row;
                        $calc_ab['anrechenbar'] ??= 0;

                        // max. 2 SWS auf Abschlussarbeiten anrechenbar
                        if ($calc_ab['anrechenbar'] > 2) {
                            $calc_ab['anrechenbar'] = 2;
                        }
                    } else {
                        // ensure it's an array with default value even if fetch_assoc failed
                        $calc_ab = ['anrechenbar' => 0];
                    }
                } else {
                    $calc_ab = ['anrechenbar' => 0];
                }

                //var_dump($usr['change_history']);
                // parse the change_history fields of obligors to get changes of columns
                if (is_null($usr['change_history'])) {
                    $parsed_users_change_history = [];
                } else {
                    parse_str((string)$usr['change_history'], $parsed_users_change_history);
                }


                $amtsbezeichnungData = null;
                if (!empty($parsed_users_change_history['amtsbezeichnung_id'])) {
                    $result = $this->model->getAmtsbezeichnungById((int)$parsed_users_change_history['amtsbezeichnung_id']);
                    if ($result instanceof \mysqli_result) {
                        $fetched = $result->fetch_assoc();
                        if (is_array($fetched)) {
                            $amtsbezeichnungData = $fetched;
                        }
                    }
                }



                // Pre-fetch LV user data for each LV
                $lvUsersData = [];
                if ($req_lv instanceof \mysqli_result) {
                    $req_lv_data = $req_lv->fetch_all(MYSQLI_ASSOC);
                    foreach ($req_lv_data as $deputat_va) {
                        $result = $this->model->getLvUserByLvId((int)$deputat_va['id']);
                        if ($result instanceof \mysqli_result) {
                            $lvUsersData[$deputat_va['id']] = $result->fetch_all(MYSQLI_ASSOC);
                        } else {
                            $lvUsersData[$deputat_va['id']] = [];
                        }
                    }
                    // Reset pointer for the view to iterate again
                    $req_lv->data_seek(0);
                }

                $colorTextFunction = $this->color_text(...);

                $this->view->displayLehrstuhlSection($usr);

                $round_select = new PolyForm();
                $round_select->switch_round($submitted_rounds, $this->get_round, vars('select_semester'));
                /**
                 * @var array<string, string> $parsed_users_change_history
                 * @var mysqli_result $req_ab
                 * @var mysqli_result $req_lv
                 * @var array<string, mixed> $calc_ab
                 * @var null|array{bezeichnung: string} $amtsbezeichnungData
                 */

                $this->view->renderUserViewWithID(
                    $usr,
                    $this->round,
                    $this->config,
                    $amtsbezeichnungData,
                    $parsed_users_change_history,
                    $req_lv,
                    $this->lv_category,
                    $this->yesno,
                    $req_ab,
                    $this->ab_cat,
                    $calc_ab,
                    $colorTextFunction,
                    $lvUsersData  // Pass the pre-fetched LV user data
                );
            }
        }

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * Handles incoming request.
     *
     * @param array<string, mixed> $request
     */
    private function user(array $request): void
    {
        global $filename;
        $filename = 'deputat_mgmt_user';
        isset($request['get']['from_deficit']) ? $filename = 'deputat_mgmt_deficit' : $filename = 'deputat_mgmt_user';
        if (isset($request['get']['id'])) {
            $req_usr = $this->model->getLehrdeputatUserById($request['db']['id']);

            if ($req_usr instanceof \mysqli_result) {
                while ($usr = $req_usr->fetch_assoc()) {

                    $req_lv = $this->model->getLV((int)$usr['round_id'], (int)$usr['user_id'], (int)$usr['lehrstuhl_id']);
                    $req_ab = $this->model->getAB((int)$usr['round_id'], (int)$usr['user_id'], (int)$usr['lehrstuhl_id']);
                    $calc_ab_query = $this->model->getSumAnrechenbar((int)$usr['round_id'], (int)$usr['user_id']);

                    $calc_ab = [];
                    if ($calc_ab_query instanceof \mysqli_result) {
                        $calc_ab_row = $calc_ab_query->fetch_assoc();
                        if (is_array($calc_ab_row)) {
                            $calc_ab = $calc_ab_row;
                            $calc_ab['anrechenbar'] ??= 0;

                            // max. 2 SWS auf Abschlussarbeiten anrechenbar
                            if ($calc_ab['anrechenbar'] > 2) {
                                $calc_ab['anrechenbar'] = 2;
                            }
                        } else {
                            // ensure it's an array with default value even if fetch_assoc failed
                            $calc_ab = ['anrechenbar' => 0];
                        }
                    } else {
                        $calc_ab = ['anrechenbar' => 0];
                    }

                    //var_dump($usr['change_history']);
                    // parse the change_history fields of obligors to get changes of columns
                    if (is_null($usr['change_history'])) {
                        $parsed_users_change_history = [];
                    } else {
                        parse_str((string)$usr['change_history'], $parsed_users_change_history);
                    }


                    $amtsbezeichnungData = null;
                    if (!empty($parsed_users_change_history['amtsbezeichnung_id'])) {
                        $result = $this->model->getAmtsbezeichnungById((int)$parsed_users_change_history['amtsbezeichnung_id']);
                        if ($result instanceof \mysqli_result) {
                            $fetched = $result->fetch_assoc();
                            if (is_array($fetched)) {
                                $amtsbezeichnungData = $fetched;
                            }
                        }
                    }


                    // Pre-fetch LV user data for each LV
                    $lvUsersData = [];
                    if ($req_lv instanceof \mysqli_result) {
                        $req_lv_data = $req_lv->fetch_all(MYSQLI_ASSOC);
                        foreach ($req_lv_data as $deputat_va) {
                            $result = $this->model->getLvUserByLvId((int)$deputat_va['id']);
                            if ($result instanceof \mysqli_result) {
                                $lvUsersData[$deputat_va['id']] = $result->fetch_all(MYSQLI_ASSOC);
                            } else {
                                $lvUsersData[$deputat_va['id']] = [];
                            }
                        }
                        // Reset pointer for the view to iterate again
                        $req_lv->data_seek(0);
                    }


                    $colorTextFunction = $this->color_text(...);

                    $this->view->displayLehrstuhlSection($usr);

                    /**
                     * @var array<string, string> $parsed_users_change_history
                     * @var mysqli_result $req_ab
                     * @var mysqli_result $req_lv
                     * @var array<string, mixed> $calc_ab
                     * @var null|array{bezeichnung: string} $amtsbezeichnungData
                     */
                    $this->view->renderUserViewWithID(
                        $usr,
                        $this->round,
                        $this->config,
                        $amtsbezeichnungData,
                        $parsed_users_change_history,
                        $req_lv,
                        $this->lv_category,
                        $this->yesno,
                        $req_ab,
                        $this->ab_cat,
                        $calc_ab,
                        $colorTextFunction,
                        $lvUsersData  // Pass the pre-fetched LV user data
                    );
                }
            }

            require_once($this->url_ftp . 'templates/bottom.php');
        }

        if (!isset($request['get']['id'])) {

            if (!$this->get_round) {
                $_SESSION['error'] = vars('no_semester');
                $_SESSION['info'] = vars('create_application_round_info');
                redirect($this->url_lang.'Lehrdeputate/Antragsrunden');
            }

            $deputat_req = $this->model->getSubmittedDeputatByRound($this->get_round);
            $deputate = [];

            $events_editable_9_fields_array = ["title", "lvnr", "type", "interdisciplinary", "sto_vorgesehen", "comments", "sws", "block", "teilnehmer"];

            if ($deputat_req instanceof \mysqli_result) {
                while ($deputat_tmp = $deputat_req->fetch_assoc()) {
                    $erbracht = (float)$deputat_tmp['submit_lv'] + (float)$deputat_tmp['submit_ab'];
                    $deputate[$deputat_tmp['id']]['erbracht'] = round($erbracht, 2);
                    $diff = $deputate[(float)$deputat_tmp['id']]['erbracht'] - (float)$deputat_tmp['lehrverpflichtung'];
                    $deputate[$deputat_tmp['id']]['diff'] = round($diff, 2);
                    $deputate[$deputat_tmp['id']]['lehrverpflichtung'] = $deputat_tmp['lehrverpflichtung'];
                    $deputate[$deputat_tmp['id']]['change_history'] = $deputat_tmp['change_history'];
                    $deputate[$deputat_tmp['id']]['name'] = $deputat_tmp['lastname'] . ', ' . $deputat_tmp['firstname'];
                    $deputate[$deputat_tmp['id']]['approved'] = $deputat_tmp['approved'];
                    $deputate[$deputat_tmp['id']]['chair'] = $deputat_tmp['shortname'];
                    $deputate[$deputat_tmp['id']]['timestamp'] = $deputat_tmp['timestamp'];
                    $deputate[$deputat_tmp['id']]['id'] = $deputat_tmp['id'];
                    $deputate[$deputat_tmp['id']]['uid'] = $deputat_tmp['uid'];
                    $deputate[$deputat_tmp['id']]['lid'] = $deputat_tmp['lid'];
                }

            }
            $sortables = ['name', 'chair', 'lehrverpflichtung', 'approved', 'erbracht', 'diff'];
            if (isset($request['get']['sort']) and in_array($request['get']['sort'], $sortables)) {
                foreach ($deputate as $mydep) {
                    $mysortable[] = $mydep[$request['get']['sort']];
                }
                if (!empty($mysortable)) {
                    array_multisort($mysortable, SORT_ASC, $deputate);
                }
            }
            $colorTextFunction = $this->color_text(...);
            $this->view->renderUserView($this->round, $this->get_round, $request);

            // teaching obligor's list
            foreach ($deputate as $deputat) {
                $course_unchanged = true;

                $req_lv = $this->model->getLehrveranstaltungenByDeputat($this->get_round, (int)$deputat['uid'], (int)$deputat['lid']);
                // Check if every course unchanged
                if ($req_lv instanceof \mysqli_result) {
                    while ($lv = $req_lv->fetch_assoc()) {
                        if (!(is_null($lv['change_history']) || $lv['change_history'] === '' || str_starts_with((string)$lv['change_history'], 'Copy from'))) {
                            $parsed_event_change_history = [];
                            parse_str((string)$lv['change_history'], $parsed_event_change_history);

                            foreach ($events_editable_9_fields_array as $field) {
                                if (isset($parsed_event_change_history[$field]) && $parsed_event_change_history[$field] !== $lv[$field] && $parsed_event_change_history[$field] != "newly added") {
                                    $course_unchanged = false;
                                }
                            }
                        }
                    }

                }

                $this->view->renderDeputatRow($deputat, $course_unchanged, $colorTextFunction);
            }

            $this->view->renderDeputatTableFooter();
        }
    }

    private function overview(): void
    {
        global $filename;
        $filename = 'deputat_mgmt_overview';
        $this->view->renderOverview();
    }


    /**
     * Limit the semester array starting from the pivot to max 3 elements.
     *
     * @param array<int, string> $arr
     * @param int|null $pivot
     * @return array<int, string>
     */
    private function modify_semesters_array(array $arr, ?int $pivot): array
    {
        $sub_arr = [];
        if (!empty($pivot)) {
            // Find the position of the pivot in the array keys
            $keys = array_keys($arr);
            $pivot_index = array_search($pivot, $keys);

            if ($pivot_index !== false) {
                // Get maximum 3 rounds (selected round + next 2)
                $limited_keys = array_slice($keys, $pivot_index, 3);

                foreach ($limited_keys as $key) {
                    $sub_arr[$key] = $arr[$key];
                }
            }
            return $sub_arr;
        }
        return $arr;
    }

    private function deficit(): void
    {
        global $filename, $request, $config;
        $filename = 'deputat_mgmt_deficit';

        // send emails if click on Send Deficit Email button
        if (isset($request['get']['send'])) {
            // check the nearest closed semester
            $nearest_3_closed_round_req = $this->model->getNearest3ClosedSemesters();

            $nearest_3_closed_round = [];
            if ($nearest_3_closed_round_req instanceof \mysqli_result) {
                while ($row = $nearest_3_closed_round_req->fetch_assoc()) {
                    $nearest_3_closed_round[] = (int)$row['id'];
                }
            }

            $email_differences_by_3_semesters_req = $this->model->getEmailDifferencesBy3Semesters($nearest_3_closed_round);
            $deficit_emails = [];
            if ($email_differences_by_3_semesters_req instanceof \mysqli_result) {
                while ($email_differences_by_3_semesters_tmp = $email_differences_by_3_semesters_req->fetch_assoc()) {
                    $email_erbracht = (float)$email_differences_by_3_semesters_tmp['submit_lv'] + (float)$email_differences_by_3_semesters_tmp['submit_ab'];
                    $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['erbracht'][] = ['round_id' => $email_differences_by_3_semesters_tmp['round_id'], 'erbracht' => round($email_erbracht, 2)];
                    $email_diff = round($email_erbracht, 2) - (float)$email_differences_by_3_semesters_tmp['lehrverpflichtung'];
                    $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['diff'][] = ['round_id' => $email_differences_by_3_semesters_tmp['round_id'], 'diff' => round($email_diff, 2)];
                    $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['firstname'] = $email_differences_by_3_semesters_tmp['firstname'];
                    $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['lastname']  = $email_differences_by_3_semesters_tmp['lastname'];
                    $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['name'] = $email_differences_by_3_semesters_tmp['lastname'] . ', ' . $email_differences_by_3_semesters_tmp['firstname'];
                    $deficit_emails[$email_differences_by_3_semesters_tmp['user_id']]['username'] = $email_differences_by_3_semesters_tmp['username'];
                }
            }

            // Get dean email
            $dean_username = '';
            $dean_email_req = $this->model->getDeanEmail();
            $lehrdeputat_email_req = $this->model->getLehrdeputatEmail();
            if ($dean_email_req) {
                $dean_username = $dean_email_req['email'];
            } elseif ($lehrdeputat_email_req) {
                $dean_username = $lehrdeputat_email_req['email'];
            } else {
                $dean_username = null;
            }


            // Prepare semester range string
            $semesterRange = $this->round[$nearest_3_closed_round[count($nearest_3_closed_round) - 1]] . ' to ' . $this->round[$nearest_3_closed_round[0]];

            // send to each teaching obligor
            $is_all_sent = true;
            $deficits_to_send_to_dean = [];


            foreach ($deficit_emails as $deficit_email) {
                // send an email only if overall diff of 3 semester is negative
                $deficit_3_semester_sum = round(array_sum(array_column($deficit_email['diff'], 'diff')), 2);

                if ($deficit_3_semester_sum >= 0) {
                    continue;
                }

                try {

                    // Prepare deficit data
                    $deficitData = [
                        'username'  => (string) $deficit_email['username'],
                        'firstname' => (string)$deficit_email['firstname'],
                        'lastname'  => (string)$deficit_email['lastname'],
                        'name'      => $deficit_email['name'],
                        'diff'      => array_map(fn ($entry) => [
                            'round_id' => (int) $entry['round_id'],
                            'diff'     => (float) $entry['diff'],
                        ], $deficit_email['diff']),
                    ];

                    // Create and send email to teaching obligor
                    $teachingObligorEmail = new LehrdeputatTeachingObligorDeficitEmail(
                        $deficitData,
                        $this->round_forms,
                        $this->config['school_name'],
                        $deficit_3_semester_sum,
                        $semesterRange
                    );
                    $teachingObligorEmail->send();

                    // Add to dean's overview
                    $deficits_to_send_to_dean[] = $deficitData;

                } catch (Exception $e) {
                    $is_all_sent = false;
                    error_log("Error sending deficit email to {$deficit_email['username']}: " . $e->getMessage());
                }
            }

            // send an overview of deficit to dean
            if ($dean_username) {

                $deanOverviewEmail = new LehrdeputatDeanDeficitOverviewEmail(
                    $deficits_to_send_to_dean,       // $allDeficits
                    $this->round_forms,              // $roundForms
                    $this->config['school_name'],    // $schoolName
                    $semesterRange,                  // $semesterRange
                    $dean_username                   // $deanEmail
                );

                $deanOverviewEmail->send();

            } else {
                $is_all_sent = false;
            }

            // Set success/error messages
            if ($is_all_sent) {
                $_SESSION['success'] = vars('deficit_emails_sent');
            } else {
                if ($dean_username) {
                    $_SESSION['error'] = vars('deficit_emails_failed');
                } else {
                    $_SESSION['error'] = vars('deficit_emails_failed') . "; " . vars('contact_mail_not_exist') . "'Dean', 'Lehrdeputat'";
                }
            }

            redirect($this->url_lang . $this->file_url . 'Deficit/?begin=' . $request['get']['begin'] . '&end=' . $request['get']['end']);
        }


        $this->view->renderDeficitHeaderAndCheck($this->round_forms);

        ksort($this->round_forms);
        $round_forms_begin = $round_forms_end = $this->round_forms;
        $begin = isset($request['get']['begin']) ? ((int)$request['get']['begin']) : 0;
        $end = isset($request['get']['end']) ? ((int)$request['get']['end']) : 0;
        $sort = $request['get']['sort'] ?? 'name';

        $deficit_search_form = new PolyForm();
        $deficit_search_form->initialize('', 'search', 'get');
        $deficit_search_form->add(
            (new Select(
                'begin',
                $round_forms_begin,
            ))
                ->setDefaultValue($this->get_semester_round_begin)
        );
        $deficit_search_form->add(
            (new Select(
                'end',
                $this->modify_semesters_array($round_forms_end, $begin),
            ))
                ->setDefaultValue($this->get_semester_round_end)
        );
        $config['js'] .= '<script>
        
            document.addEventListener("DOMContentLoaded", function() {
                const beginSelect = document.getElementById("begin");
                const endSelect = document.getElementById("end");
                
                // Store all semester options in order
                const semesterOptions = Array.from(beginSelect.options).map(opt => parseInt(opt.value));
                
                // On page load: if URL has no ?begin=...&end=..., but dropdowns are preselected, trigger it
                const urlParams = new URLSearchParams(window.location.search);
                    if (!urlParams.has("begin") || !urlParams.has("end")) {
                        const begin = parseInt(beginSelect.value);
                        const end = parseInt(endSelect.value);
                        updateURL(begin, end);
                    }

                beginSelect.addEventListener("change", function() {
                    const newBegin = parseInt(this.value);
                    const beginIndex = semesterOptions.indexOf(newBegin);
                    
                    // Calculate maximum allowed end (begin + 2)
                    const maxEndIndex = Math.min(beginIndex + 2, semesterOptions.length - 1);
                    const maxEnd = semesterOptions[maxEndIndex];
                    
                    // If current end is beyond max allowed, adjust it
                    const currentEnd = parseInt(endSelect.value);
                    if (currentEnd > maxEnd) {
                        endSelect.value = maxEnd;
                    }
                    
                    // Always update URL with current values
                    updateURL(newBegin, parseInt(endSelect.value));
                });
                
                endSelect.addEventListener("change", function() {
                    const currentBegin = parseInt(beginSelect.value);
                    const newEnd = parseInt(this.value);
                    
                    // Find the index of the selected begin semester
                    const beginIndex = semesterOptions.indexOf(currentBegin);
                    
                    // Calculate maximum allowed end (begin + 2)
                    const maxEndIndex = Math.min(beginIndex + 2, semesterOptions.length - 1);
                    const maxEnd = semesterOptions[maxEndIndex];
                    
                    // If new end is beyond max allowed, adjust it
                    if (newEnd > maxEnd) {
                        this.value = maxEnd;
                    }
                    
                    updateURL(currentBegin, parseInt(this.value));
                });
                
                function updateURL(begin, end) {
                    window.location.href = "?begin=" + begin + "&end=" + end;
                }
            });
            </script>';


        $this->view->renderLineBreak();


        if (isset($request['get']['begin']) && isset($request['get']['end'])) {

            // Get all round IDs in order
            $round_ids = array_keys($this->round_forms);

            // Find positions of begin and end in the array
            $begin_pos = array_search($begin, $round_ids);
            $end_pos = array_search($end, $round_ids);

            // If positions are found and end is after begin
            if ($begin_pos !== false && $end_pos !== false && $end_pos >= $begin_pos) {
                // Calculate how many semesters are selected
                $semester_count = $end_pos - $begin_pos + 1;

                // If more than 3 semesters, adjust to show only begin + next 2
                if ($semester_count > 3) {
                    $end_pos = $begin_pos + 2;
                    $end = $round_ids[$end_pos];

                    // Update the request parameters to reflect the correction
                    $request['get']['end'] = $end;
                    $this->get_semester_round_end = $end;
                }

                // Get selected rounds (only up to 3 sequential semesters)
                $selected_rounds = array_slice($round_ids, $begin_pos, $end_pos - $begin_pos + 1);
            } else {
                // Invalid range, default to single semester
                $selected_rounds = [$begin];
                $end = $begin;
                $request['get']['end'] = $begin;
                $this->get_semester_round_end = $begin;
            }

            $this->view->renderDeficitTableHeader($begin, $end, $sort, $selected_rounds, $this->round_forms);


            $deputat_req = $this->model->getDeficitSummaryBySemesterRange($this->get_semester_round_begin, $this->get_semester_round_end, $sort);
            $deputate = [];

            if ($deputat_req instanceof mysqli_result) {
                while ($deputat_tmp = $deputat_req->fetch_assoc()) {
                    $user_id = $deputat_tmp['user_id'];
                    $round_id = $deputat_tmp['round_id'];

                    if (!isset($deputate[$user_id])) {
                        $deputate[$user_id] = [
                            'name' => $deputat_tmp['lastname'] . ', ' . $deputat_tmp['firstname'],
                            'chair' => $deputat_tmp['shortname'],
                            'approved' => $deputat_tmp['approved'],
                            'timestamp' => $deputat_tmp['timestamp'],
                            'id' => $deputat_tmp['id'],
                            'semesters' => [],
                            'total' => ['lehrverpflichtung' => 0, 'erbracht' => 0, 'diff' => 0]
                        ];
                    }

                    $erbracht = (float)$deputat_tmp['submit_lv'] + (float)$deputat_tmp['submit_ab'];
                    $diff = $erbracht - (float)$deputat_tmp['lehrverpflichtung'];

                    $deputate[(int)$user_id]['semesters'][$round_id] = [
                        'lehrverpflichtung' => $deputat_tmp['lehrverpflichtung'],
                        'erbracht' => $erbracht,
                        'diff' => $diff
                    ];

                    $deputate[(int)$user_id]['total']['lehrverpflichtung'] += $deputat_tmp['lehrverpflichtung'];
                    $deputate[(int)$user_id]['total']['erbracht'] += $erbracht;
                    $deputate[(int)$user_id]['total']['diff'] += $diff;
                }

            }

            /**
             * @var array<int, array<string, mixed>> $deputate
             */
            $this->view->renderDeficitTableBody($deputate, $selected_rounds);

        }

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string, mixed> $request
     */
    private function deficitExport(array $request): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Get and sort round IDs
        $round_ids = array_keys($this->round_forms);
        $selected_rounds = array_filter($round_ids, fn ($id) => $id >= $this->get_semester_round_begin && $id <= $this->get_semester_round_end);
        sort($selected_rounds);
        $semester_count = count($selected_rounds);

        $sheet->setCellValue('A1', 'Deficit Check');
        $sheet->mergeCells('A1:' . chr(65 + 2 + ($semester_count * 2) + 2) . '1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);

        $headers = ['Name', 'Chair'];
        foreach ($selected_rounds as $index => $round_id) {
            $headers[] = $this->round_forms[$round_id];
            $headers[] = '';
            $merge_range = chr(67 + ($index * 2)) . '2:' . chr(68 + ($index * 2)) . '2';
            $sheet->mergeCells($merge_range);
            $sheet->getStyle($merge_range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $headers[] = 'Total';
        $headers[] = '';
        $headers[] = '';
        $sheet->fromArray($headers, null, 'A2');

        $total_merge_range = chr(67 + ($semester_count * 2)) . '2:' . chr(69 + ($semester_count * 2)) . '2';
        $sheet->mergeCells($total_merge_range);
        $sheet->getStyle($total_merge_range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $second_headers = ['', ''];
        foreach ($selected_rounds as $round_id) {
            $second_headers[] = 'Commitment';
            $second_headers[] = 'Provided';
        }
        $second_headers[] = 'Commitment';
        $second_headers[] = 'Provided';
        $second_headers[] = 'Difference';
        $sheet->fromArray($second_headers, null, 'A3');

        $sheet->mergeCells('A2:A3');
        $sheet->mergeCells('B2:B3');
        $sheet->getStyle('A2:B3')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_BOTTOM);

        $header_style = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDDDDD']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
        $sheet->getStyle('A2:' . chr(65 + 2 + ($semester_count * 2) + 2) . '3')->applyFromArray($header_style);

        $deputate = [];
        $deputat_req = $this->model->getDeficitSummaryBySemesterRange($this->get_semester_round_begin, $this->get_semester_round_end, $request['get']['sort'] ?? 'name');

        if ($deputat_req instanceof mysqli_result) {
            while ($deputat_tmp = $deputat_req->fetch_assoc()) {
                $user_id = $deputat_tmp['user_id'];
                if (!isset($deputate[$user_id])) {
                    $deputate[$user_id] = [
                        'name' => $deputat_tmp['lastname'] . ', ' . $deputat_tmp['firstname'],
                        'chair' => $deputat_tmp['shortname'],
                        'semesters' => [],
                        'total' => ['lehrverpflichtung' => 0, 'erbracht' => 0, 'diff' => 0]
                    ];
                }

                $erbracht = (float)$deputat_tmp['submit_lv'] + (float)$deputat_tmp['submit_ab'];
                $diff = $erbracht - (float)$deputat_tmp['lehrverpflichtung'];

                $deputate[$user_id]['semesters'][$deputat_tmp['round_id']] = [
                    'lehrverpflichtung' => $deputat_tmp['lehrverpflichtung'],
                    'erbracht' => $erbracht,
                    'diff' => $diff
                ];

                $deputate[$user_id]['total']['lehrverpflichtung'] += $deputat_tmp['lehrverpflichtung'];
                $deputate[$user_id]['total']['erbracht'] += $erbracht;
                $deputate[$user_id]['total']['diff'] += $diff;
            }

        }

        $row = 4;
        foreach ($deputate as $user_id => $deputat) {
            if ($deputat['total']['diff'] < 0) {
                $row_data = [
                    $deputat['name'],
                    htmlspecialchars_decode((string)$deputat['chair'])
                ];

                // Semester data
                foreach ($selected_rounds as $round_id) {
                    if (isset($deputat['semesters'][$round_id])) {
                        $sem = $deputat['semesters'][$round_id];
                        $row_data[] = $this->formatNumber((float)$sem['lehrverpflichtung']);
                        $row_data[] = $this->formatNumber($sem['erbracht']);
                    } else {
                        $row_data[] = '-';
                        $row_data[] = '-';
                    }
                }

                // Total data
                $row_data[] = $this->formatNumber($deputat['total']['lehrverpflichtung']);
                $row_data[] = $this->formatNumber($deputat['total']['erbracht']);
                $row_data[] = $this->formatNumber(round($deputat['total']['diff'], 2)) . ' SWS';

                $sheet->fromArray($row_data, null, 'A' . $row);

                $diff_col = chr(65 + 2 + ($semester_count * 2) + 2);
                $sheet->getStyle($diff_col . $row)
                    ->getFont()
                    ->getColor()
                    ->setARGB($deputat['total']['diff'] < 0 ? 'FF0000' : '008000');

                $row++;
            }
        }

        $last_data_col = chr(65 + 2 + ($semester_count * 2) + 1);
        $sheet->getStyle('C4:' . $last_data_col . ($row - 1))
            ->getNumberFormat()
            ->setFormatCode('@');

        foreach (range('A', chr(65 + 2 + ($semester_count * 2) + 2)) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getStyle('A2:' . chr(65 + 2 + ($semester_count * 2) + 2) . ($row - 1))
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="deficit_export.xlsx"');
        header('Cache-Control: max-age=0');
        (new Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * @param array<string, mixed> $request
     */
    private function crossCheckCourses(array $request): void
    {
        global $filename;
        $filename = 'deputat_mgmt_cross_check';

        require_once($this->url_ftp . 'templates/top.php');
        $this->view->renderTeachingLoadCrossCheckTitle();
        /* SWITCH ANTRAGSRUNDE */
        $round_select = new PolyForm();
        $round_select->switch_round($this->round, $this->get_round);
        $this->view->renderCrossCheckTop($this->get_round);

        // Prepare value options for filters: chair and people
        $chair_options[0] = vars('chair');
        $people_options[0] = 'Person';
        $lvnr_options[0] = vars('lv_number');

        $options_req = $this->model->getLvUserOptions();
        $lv_option_req = $this->model->getDistinctLvnrByRound($this->get_round);
        if ($options_req instanceof mysqli_result) {
            while ($options_tmp = $options_req->fetch_assoc()) {
                $chair_options[$options_tmp['sid']] = $options_tmp['shortname'];
                $people_options[$options_tmp['id']] = $options_tmp['lastname'] . ', ' . $options_tmp['firstname'];
            }

        }
        if ($lv_option_req instanceof mysqli_result) {
            while ($tmp = $lv_option_req->fetch_assoc()) {
                $lvnr_options[$tmp['lvnr']] = $tmp['lvnr'];
            }
        }

        $people_options = array_unique($people_options);

        // Map multiple selections to view status
        $view_sess_array = [
            "view_c",
            // chair
            "view_p",
            "view_lvnr",
        ];
        foreach ($view_sess_array as $item) {
            $request['sess'][$item] ??= 0;
        }

        // Store view status in session
        $filter_col_array = ["c" => $chair_options, "p" => $people_options, "lvnr" => $lvnr_options];
        foreach ($filter_col_array as $filter_key => $filter_val) {
            if (isset($request['get'][$filter_key]) and array_key_exists($request['get'][$filter_key], $filter_val)) {
                $_SESSION['view_' . $filter_key] = $request['sess']['view_' . $filter_key] = $request['db'][$filter_key];
            }
        }

        // Add query if filter is selected
        $selected_chair = (isset($request['sess']['view_c']) and $request['sess']['view_c'] != 0) ? 'AND s.id="' . $request['sess']['view_c'] . '"' : '';
        $selected_person = (isset($request['sess']['view_p']) and $request['sess']['view_p'] != 0) ? 'AND l.id="' . $request['sess']['view_p'] . '"' : '';
        $selected_lvnr = (isset($request['sess']['view_lvnr']) and $request['sess']['view_lvnr'] != 0) ? 'AND lvnr="' . $request['sess']['view_lvnr'] . '"' : '';


        $this->view->renderFilterPanel($chair_options, $people_options, $lvnr_options);

        $req_va = $this->model->getGroupedVeranstaltungenByRound($this->get_round);
        $check_submit_query = $this->model->getSubmittedByRound($this->get_round);
        $check_submit = 0;
        if ($check_submit_query instanceof \mysqli_result) {
            $check_submit = $check_submit_query->num_rows;
        }
        // get a list of id of lvnr that occurring more than once
        $req_va_check = $this->model->getDuplicateLvnrVeranstaltungen($this->get_round, $selected_lvnr);
        $req_va_check_rows = 0;
        if ($req_va_check instanceof \mysqli_result) {
            $req_va_check_rows = $req_va_check->num_rows;
        }
        $va_check_arr = [];
        if ($req_va_check instanceof \mysqli_result) {
            while ($req_va_check_tmp = $req_va_check->fetch_assoc()) {
                $va_check_arr[$req_va_check_tmp['lvnr']]['id'][] = $req_va_check_tmp['id'];
                $va_check_arr[$req_va_check_tmp['lvnr']]['title'] = $req_va_check_tmp['title'];
                $va_check_arr[$req_va_check_tmp['lvnr']]['type'] = $req_va_check_tmp['type'];
                $va_check_arr[$req_va_check_tmp['lvnr']]['sws'] = $req_va_check_tmp['sws'];
                $va_check_arr[$req_va_check_tmp['lvnr']]['lvnr'] = $req_va_check_tmp['lvnr'];
            }
        }

        // only show courses if round is submitted
        //$this->view->renderVaCheck($req_va_check_rows, $va_check_arr, $selected_person, $selected_chair, $this->lv_category, $this->model, $this->url_ftp);

        if ($req_va_check_rows === 0) {
            $this->view->renderNoDataAlert();
        } else {
            foreach ($va_check_arr as $va_key => $va_value) {
                /**
                 * @var array{title:string, lvnr:string, type:string, sws:float, id: int[]} $va_value
                 */

                $this->view->renderVaCardHeader($va_value, $this->lv_category);
                foreach ($va_value['id'] as $va_id) {
                    $this->view->openDeputatUsersDiv($va_id);
                    $sum_percentage = 0;

                    $lv_usr_req = $this->model->getLvUsersByVaId($va_id, $selected_person, $selected_chair);

                    /**
                     * @var mysqli_result $lv_usr_req
                     */
                    $this->view->renderVaUsersExact($lv_usr_req, $va_value, $this->lv_category);
                }

                $this->view->closeTwoDivs();
            }
        }
        require_once($this->url_ftp . 'templates/bottom.php');

    }


    /**
     * @param array<string, mixed> $request
     */
    private function crossCheckTheses(array $request): void
    {
        global $filename;
        $filename = 'deputat_mgmt_cross_check';
        // $this->view->renderCrossCheckTheses($request, $this->round, $this->get_round, $this->model);

        require_once($this->url_ftp . 'templates/top.php');
        echo '<h1>' . vars('lehrdeputat_teaching_load_cross_check') . '</h1>';

        $chair_options[0] = vars('all_chairs');
        $sa_category_options[0] = vars('category');
        $people_options[0] = vars('all_betreuers');

        /* SWITCH ANTRAGSRUNDE */
        $round_select = new PolyForm();
        $round_select->switch_round($this->round, $this->get_round);
        $this->view->renderCrossCheckTabs($this->get_round);

        $req_va = $this->model->getVeranstaltungenGroupedByRound($this->get_round);
        $check_submit_query = $this->model->getSubmittedByRound($this->get_round);

        $check_submit = 0;
        if ($check_submit_query instanceof \mysqli_result) {
            $check_submit = $check_submit_query->num_rows;
        }

        $lehrstuhl_options_req = $this->model->getLehrstuhlOptionsByRound($this->get_round);
        if ($lehrstuhl_options_req instanceof \mysqli_result) {
            while ($lehrstuhl_options_tmp = $lehrstuhl_options_req->fetch_assoc()) {
                $lehrstuhl[$lehrstuhl_options_tmp['id']] = htmlspecialchars_decode((string)$lehrstuhl_options_tmp['shortname']);
                $chair_options[$lehrstuhl_options_tmp['id']] = htmlspecialchars_decode((string)$lehrstuhl_options_tmp['name']);
            }
        }

        $sa_category_options_req = $this->model->getSaCategoryOptionsByRound($this->get_round);
        if ($sa_category_options_req instanceof \mysqli_result) {
            while ($sa_category_options_tmp = $sa_category_options_req->fetch_assoc()) {
                $sa_category_options[$sa_category_options_tmp['id']] = $sa_category_options_tmp['art'];
            }
        }

        $supervisor_options_req = $this->model->getSupervisorOptionsByRound($this->get_round);
        if ($supervisor_options_req instanceof \mysqli_result) {
            while ($supervisor_options_temp = $supervisor_options_req->fetch_assoc()) {
                $people_options[$supervisor_options_temp['id']] = $supervisor_options_temp['firstname'] . ',' . $supervisor_options_temp['lastname'];
            }
        }


        // Map multiple selections to view status
        $view_sess_array = [
            "view_c",
            // chair
            "view_p",
            // people
            "view_cat",
        ];

        foreach ($view_sess_array as $item) {
            $request['sess'][$item] ??= 0;
        }

        $filter_col_array = ['c' => $chair_options, 'p' => $people_options, 'cat' => $sa_category_options];

        foreach ($filter_col_array as $filter_key => $filter_val) {
            if (isset($request['get'][$filter_key]) and array_key_exists($request['get'][$filter_key], $filter_val)) {
                $_SESSION['view_' . $filter_key] = $request['sess']['view_' . $filter_key] = $request['db'][$filter_key];
            }
        }

        $selected_chair = (isset($request['sess']['view_c']) and $request['sess']['view_c'] != 0) ? ' AND lehrstuhl_id="' . $request['sess']['view_c'] . '"' : '';
        $selected_person = (isset($request['sess']['view_p']) and $request['sess']['view_p'] != 0) ? ' AND user_id="' . $request['sess']['view_p'] . '"' : '';
        $selected_category = (isset($request['sess']['view_cat']) and $request['sess']['view_cat'] != 0) ? ' AND sa_category="' . $request['sess']['view_cat'] . '"' : '';

        $this->view->renderFilterPanelThesis($chair_options, $people_options, $sa_category_options);
        $matrikel_query = $this->model->getDistinctMatrikelByRound($this->get_round, $selected_chair, $selected_category, $selected_person);

        $check_filtered_result = 0;
        if ($matrikel_query instanceof \mysqli_result) {
            $check_filtered_result = $matrikel_query->num_rows;
        }

        if ($check_filtered_result == 0) {
            echo '<div class="alert alert-warning" role="alert">' . vars('no_data') . '</div>';
        } else {
            $matching_matrikels = [];

            if ($matrikel_query instanceof \mysqli_result) {
                while ($matrikel_row = $matrikel_query->fetch_assoc()) {
                    $matching_matrikels[] = (int)$matrikel_row['matrikel'];
                }
            }

            $req_thesis_same_student = $this->model->getThesesWithSameMatrikelInRound($this->get_round, $matching_matrikels);
            $check_multiple_thesis = 0;
            if ($req_thesis_same_student instanceof \mysqli_result) {
                $check_multiple_thesis = $req_thesis_same_student->num_rows;
            }
            if ($check_multiple_thesis == 0) {
                $this->view->renderNoDataAlert();
            }


            $groupedThesis = [];

            if ($req_thesis_same_student instanceof \mysqli_result) {
                while ($row = $req_thesis_same_student->fetch_assoc()) {
                    $key = vars('matrikel') . ": " . $row['matrikel'];


                    if (!array_key_exists($key, $groupedThesis)) {
                        $groupedThesis[$key] = [];
                    }

                    $groupedThesis[$key][] = ['lehrstuhl_id' => $row['lehrstuhl_id'], 'sa_category' => $row['sa_category'], 'user_id' => $row['user_id']];
                }
            }


            foreach ($groupedThesis as $student => $rows) {
                $this->view->renderStudentCardHeader($student);

                foreach ($rows as $row) {
                    $req_sa_category = null;
                    $sa_category_result = $this->model->getSaCategoryArtById((int)$row['sa_category']);

                    if ($sa_category_result instanceof \mysqli_result) {
                        $req_sa_category = $sa_category_result->fetch_assoc();
                    }

                    $req_supvervisior = null;
                    $user_result = $this->model->getUserNameById((int)$row['user_id']);
                    if ($user_result instanceof \mysqli_result) {
                        $req_supvervisior = $user_result->fetch_assoc();
                    }

                    $req_chair = null;
                    $chair_result = $this->model->getChairNameById((int)$row['lehrstuhl_id']);
                    if ($chair_result instanceof \mysqli_result) {
                        $req_chair = $chair_result->fetch_assoc();
                    }


                    $saCategory = $req_sa_category ? $req_sa_category['art'] : "";
                    $chair = $req_chair ? $req_chair["name"] : "";
                    $supvervisior = $req_supvervisior ? $req_supvervisior['firstname'] . ' ' . $req_supvervisior['lastname'] : "";

                    $this->view->renderStudentCardRow((string)$chair, (string)$saCategory, $supvervisior);
                }

                $this->view->closeTable();

                $this->view->closeTwoDivs();
            }
        }

        require_once($this->url_ftp . 'templates/bottom.php');

    }

    /**
     * @param array<string, mixed> $request
     */
    private function lehrstuhl(array $request): void
    {
        global $filename;
        $filename = 'deputat_mgmt_lehrstuhl';
        if (isset($request['db']['sid'])) {

            $deplst_req = $this->model->getSubmittedChairAndRoundById($request['db']['sid']);
            if ($deplst_req instanceof mysqli_result && $deplst_req->num_rows == 1) {
                $deplst = $deplst_req->fetch_assoc();

                if (isset($request['post']['reset'])) {
                    if (isset($request['post']['do_reset'])) {
                        // reset general chair-approval
                        $this->model->deleteSubmittedById($request['db']['sid']);
                        // reset all dep-users approvals
                        if (is_array($deplst)) {
                            $this->model->updateUserApprovalAndSubmission((int)$deplst['lehrstuhl_id'], (int)$deplst['round_id']);
                        }
                        if (is_array($deplst)) {
                            $_SESSION['success'] = vars('lehrdeputat_reset_submit') . $deplst['round'] . ' | ' . $deplst['lst'];
                        }
                        redirect($this->url_lang . $this->file_url . 'Lehrstuhl/');
                    } else {
                        unset($request['post']['reset']);
                        $request['sess']['error'] = vars('lehrdeputat_error_checkbox');
                    }
                }
                if (!isset($request['post']['reset'])) {
                    $deputate = [];
                    if (is_array($deplst)) {
                        $deputat_req = $this->model->getDeputatByChairAndRound((int)$deplst['lehrstuhl_id'], (int)$deplst['round_id']);

                        if ($deputat_req instanceof \mysqli_result) {
                            while ($deputat_tmp = $deputat_req->fetch_assoc()) {
                                $erbracht = (float)$deputat_tmp['submit_lv'] + (float)$deputat_tmp['submit_ab'];
                                $deputate[$deputat_tmp['id']]['erbracht'] = round($erbracht, 2);
                                $diff = $deputate[(float)$deputat_tmp['id']]['erbracht'] - (float)$deputat_tmp['lehrverpflichtung'];
                                $deputate[$deputat_tmp['id']]['diff'] = round($diff, 2);
                                $deputate[$deputat_tmp['id']]['lehrverpflichtung'] = $deputat_tmp['lehrverpflichtung'];
                                $deputate[$deputat_tmp['id']]['name'] = $deputat_tmp['lastname'] . ', ' . $deputat_tmp['firstname'];
                                $deputate[$deputat_tmp['id']]['approved'] = $deputat_tmp['approved'];
                                $deputate[$deputat_tmp['id']]['timestamp'] = $deputat_tmp['timestamp'];
                                $deputate[$deputat_tmp['id']]['id'] = $deputat_tmp['id'];
                            }
                        }
                    }
                    $sortables = ['name', 'lehrverpflichtung', 'approved', 'erbracht', 'diff'];
                    $mysortable = [];
                    if (isset($request['get']['sort']) and in_array($request['get']['sort'], $sortables)) {
                        foreach ($deputate as $mydep) {
                            $mysortable[] = $mydep[$request['get']['sort']];
                        }
                        array_multisort($mysortable, SORT_ASC, $deputate);
                    }

                    /**
                     * @var array<string, mixed> $deplst
                     * @var array<int, array<string, int|float|string>> $deputate
                     *
                     */
                    $this->view->renderLehrstualReset($deplst, $request, $deputate);
                }
            } else {
                unset($request['db']['sid']);
            }
        }


        if (!isset($request['db']['sid'])) {

            if (!$this->get_round) {
                $_SESSION['error'] = vars('no_semester');
                $_SESSION['info'] = vars('create_application_round_info');
                redirect($this->url_lang.'Lehrdeputate/Antragsrunden');
            }

            $count_result = $this->model->countActiveChairsWithDeputatRequirement();
            $lst_count = 0;
            if ($count_result instanceof \mysqli_result) {
                $row = $count_result->fetch_row();
                $lst_count = isset($row[0]) ? (int)$row[0] : 0;
            }
            $lst_req = $this->model->getChairSubmissionStatusByRound($this->get_round);
            $lst = [];
            if ($lst_req instanceof \mysqli_result) {
                while ($lst_db = $lst_req->fetch_assoc()) {
                    if ($lst_db['active'] == 1 and $lst_db['deputat_req'] == 1) {
                        $lst[$lst_db['id']]['lrz'] = $lst_db['lrz'];
                        $lst[$lst_db['id']]['name'] = empty($lst_db['shortname']) ? $lst_db['name'] : $lst_db['shortname'];
                        $lst[$lst_db['id']]['submitted'] = $lst_db['timestamp'] > 0 ? 'Ja' : 'Nein';
                        $lst[$lst_db['id']]['sum'] = $lst_db['sum'];
                        $lst[$lst_db['id']]['sum_approved'] = $lst_db['sum_approved'];
                        $lst[$lst_db['id']]['submit_id'] = $lst_db['sid'];
                    }
                }

            }

            $sortables = ['name', 'submitted', 'sum', 'sum_approved'];
            $mysortable = [];
            if (isset($request['get']['sort']) and in_array($request['get']['sort'], $sortables)) {
                foreach ($lst as $mylst) {
                    $mysortable[] = $mylst[$request['get']['sort']];
                }
                array_multisort($mysortable, SORT_ASC, $lst);
            }
            /**
             * @var array<int, array<string, mixed>> $lst
             */
            $this->view->renderLehrstuhl($lst, $this->round, $this->get_round, $request);
        }
    }


    private function manualEntry(): void
    {
        global $filename, $request;
        $filename = 'deputat_mgmt';

        $mylsdep = $this->model->getActiveChairsWithDeputatRequirement();
        $allls = [];
        if ($mylsdep instanceof \mysqli_result) {
            while ($allls_tmp = $mylsdep->fetch_assoc()) {
                $allls[$allls_tmp['id']] = $allls_tmp['name'];
            }
        }

        $myrounds_req = $this->model->getActiveRoundsOrderedByTimelimit();
        $myrounds = [];
        if ($myrounds_req instanceof \mysqli_result) {
            while ($rnd_tmp = $myrounds_req->fetch_assoc()) {
                $myrounds[$rnd_tmp['id']] = $rnd_tmp['name'];
            }
        }

        $empty_validation = function ($value) {
            if (empty($value)) {
                return vars('fill_fields');
            }
            return 0;
        };

        $matrikel = $request['post']['matrikel'] ?? '';
        $matrikel_validation = fn ($value) => strlen(trim((string)$matrikel)) !== 7 ? vars('correct_entries') : 0;

        /**
         * @var array<int, string> $myrounds
         * @var array<int, string> $allls
         *
         */
        $erf = $this->view->renderManualEntry($myrounds, $allls, $matrikel_validation);

        if ($erf->isFilled()) {
            $student_found = get_data_by_matriculation((int)$request['db']['matrikel']);
            if (!$student_found) {
                $session_error_vars = sprintf(vars('student_not_found'), $request['db']['matrikel']);
                $_SESSION['error'] = $session_error_vars;
                redirect($this->url_lang . $this->file_url . 'Manuelle-Erfassung');
            } else {
                $check_user_req = $this->model->checkUserExistsForRoundAndChair($request['db']['round'], $request['db']['chair']);
                if ($check_user_req instanceof \mysqli_result && $check_user_req->num_rows < 1) {
                    $_SESSION['error'] = vars("lehrdeputat_no_staff");
                    redirect($this->url_lang . $this->file_url . 'Manuelle-Erfassung');
                }
                $lv_user = [];
                if ($check_user_req instanceof \mysqli_result) {
                    while ($lv_user_tmp = $check_user_req->fetch_assoc()) {
                        $lv_user[$lv_user_tmp['id']] = $lv_user_tmp['firstname'] . ' ' . $lv_user_tmp['lastname'];
                    }
                }

                /**
                 * @var array{db: array<string, string|int>} $request
                 */
                $erf2 = $this->view->renderManualEntrySubmit($request, $lv_user, $this->ab_cat_options, $empty_validation, $student_found);

                if ($erf2->isFilled()) {
                    $request['db']['lastname'] = $student_found['lastname'];
                    $request['db']['firstname'] = $student_found['firstname'];

                    $this->model->insertThesisRecord($this->userdata['id'], $this->time);
                    $_SESSION['success'] = '' . vars('thesis_entered') . '<br />' . $myrounds[$request['db']['round']] . ': ' . $allls[$request['db']['chair']] . '<br />' . $request['db']['lastname'] . ',' . $request['db']['firstname'] . '(' . $this->ab_cat[$request['db']['type']]['art'] . ')';
                    redirect($this->url_lang . $this->file_url);
                }
            }
        }
    }
}
