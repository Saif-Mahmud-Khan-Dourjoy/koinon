<?php

namespace koinon\lehrdeputat\controller;

use koinon\lehrdeputat\model\LehrdeputatArbeitenModel;
use koinon\lehrdeputat\view\LehrdeputatArbeitenView;
use mysqli_result;
use LDAP\Connection as LdapConnection;
use SelectDouble;

class LehrdeputatArbeitenController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public int $time;
    /**
     * @var array<int, array{id: int, name: string, sorted_name: string, timelimit: int}>
     */
    public array $prop_round = [];

    /** @var array<string, int> */
    public array $round_max = [];

    /** @var array<int, string> */
    public array $round;

    /**
     * @var array<int, array{sorted_name: string}>
     */
    public array $deputat_varound = [];

    public int $get_round;
    /**
     * @var array<int, string>
     */
    public array $ab_cat_options = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $ab_cat = [];
    /**
     * @var array<string, mixed>
     */
    public array $userdata = [];
    /**
     * @var array<string, mixed>
     */
    public array $config = [];
    public mysqli_result|false $prop_round_result;


    /**
     * @param LehrdeputatArbeitenModel $model The model for database operations.
     * @param LehrdeputatArbeitenView $view The view for rendering output.
     * @param array<string, array<string, mixed>> $request An associative array containing request data
     */
    public function __construct(private readonly LehrdeputatArbeitenModel $model, private readonly LehrdeputatArbeitenView $view, private array $request)
    {
        global $url_lang, $file_url,$url_ftp,$time,$userdata,$config;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->time = (int)$time;
        $this->userdata = (array)$userdata;
        $this->config = $config;
        $this->loadData($this->request);
    }

    /**
     * Loads initial data required by the controller, including round properties and categories.
     *
     * @param array<string, array<string, mixed>> $request A reference to the request array
     * @return void
     */
    public function loadData(array &$request): void
    {

        $this->prop_round_result = $this->model->getPropRounds($this->time);
        if ($this->prop_round_result instanceof mysqli_result) {
            while ($prop_round_tmp = $this->prop_round_result->fetch_assoc()) {
                $this->prop_round[(int) $prop_round_tmp['id']]['id'] = (int) $prop_round_tmp['id'];
                $this->prop_round[(int) $prop_round_tmp['id']]['name'] = (string) $prop_round_tmp['name'];
                $this->prop_round[(int) $prop_round_tmp['id']]['sorted_name'] = (string) $prop_round_tmp['sorted_name'];
                $this->prop_round[(int) $prop_round_tmp['id']]['timelimit'] = (int) $prop_round_tmp['timelimit'];
            }
        }


        /* SELECT ROUND */
        $round_req  = $this->model->getLatestRounds();
        $this->round_max['value'] = 0;
        $this->round_max['id']    = 0;
        $this->round_max['semesterid'] = 0;

        if ($round_req instanceof mysqli_result) {
            while ($round_tmp = $round_req->fetch_assoc()) {
                $this->round[(int) $round_tmp['id']] = (string) $round_tmp['name'];
                $this->deputat_varound[(int) $round_tmp['id']]['sorted_name'] = (string) $round_tmp['sorted_name'];
                if ($this->round_max['value'] < (int) $round_tmp['timelimit']) {
                    $this->round_max['value'] = (int) $round_tmp['timelimit'];
                    $this->round_max['id'] = (int) $round_tmp['id'];
                    $this->round_max['semesterid'] = (int) $round_tmp['semesterid'];
                }
            }
        }

        $request['get']['r']	= isset($request['get']['r']) ? (int)$request['get']['r'] : '';
        if (isset($this->round[(int)$request['get']['r']])) {
            $this->get_round  = (int)$request['get']['r'];
            $_SESSION['deputat_roundselect'] = $this->get_round;
        } elseif (isset($request['sess']['deputat_roundselect'])) {
            $this->get_round = $request['sess']['deputat_roundselect'];
        } else {
            $this->get_round  = $this->round_max['id'];
        }

        $req_ab_cat	= $this->model->getActiveSaCategories();
        $this->ab_cat_options[-1] = vars('preselect_option');

        if ($req_ab_cat instanceof mysqli_result) {
            while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
                // Safely extract and cast values from the fetched row.
                // Use null coalescing operator (??) to provide default values if keys are missing.
                $id = (int)($ab_cat_tmp['id'] ?? 0);
                $art = (string)($ab_cat_tmp['art'] ?? '');
                $faktor = (float)($ab_cat_tmp['faktor'] ?? 0.0); // Ensure faktor is a float
                $is_unique = (int)($ab_cat_tmp['is_unique'] ?? 0);

                $this->ab_cat[$id] = [
                    'id' => $id,
                    'art' => $art,
                    'faktor' => $faktor,
                    'is_unique' => $is_unique,
                ];

                // This line remains largely the same, using the safely cast variables
                $this->ab_cat_options[$id] = $art . ' (' . $faktor . ' SWS)';
            }
        }
    }

    /**
     *
     * @param array<string, array<string, mixed>> $request An associative array containing request data
     * @return void
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['del'])) {
            $this->del();
        }
        if (isset($request['get']['edit'])) {
            $this->edit();
        }
        if (isset($request['get']['add'])) {
            $this->add();
        }
        if (isset($request['get']['import'])) {
            $this->import();
        }
        if (!isset($request['get']['add']) and !isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['import'])) {
            $this->overview();
        }
    }

    /**
     * Handles the deletion of an 'Arbeit' (work/thesis entry).
     *
     * @return void
     */
    private function del(): void
    {
        global $request;

        $deputat_va = $this->model->getArbeitenWithCategoryById(
            $request['db']['del'],
            $this->userdata['org']
        );

        if ($deputat_va === null) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        /** @var array{firstname: string, lastname: string, art: string} $deputat_va */
        $del_ab = $this->view->del($deputat_va, $request);

        if ($del_ab->isFilled()) {
            $this->model->deactivateArbeitenById(
                $request['db']['del'],
                $this->userdata['org']
            );

            $_SESSION['success'] = vars('search_complete');
            redirect($this->url_lang . $this->file_url);
        }
    }


    /**
     * Handles the editing of an 'Arbeit' (work/thesis entry).
     *
     * @return void
     */
    private function edit(): void
    {
        global $request;
        /* PREPARE FIELDS */
        $fields	= ['type', 'lehrverpflichteter'];
        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
        }

        $deputat_ab_req = $this->model->getArbeitenForEditById($request['db']['edit'], $this->userdata['org']);

        if (!($deputat_ab_req instanceof mysqli_result)) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        if ($deputat_ab_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url);
            return;
        }

        $deputat_ab = $deputat_ab_req->fetch_assoc();

        /** @var array{round_id: int} $deputat_ab */
        $check_user_req = $this->model->getActiveUsersByRound((int) $deputat_ab['round_id'], (int) $this->userdata['org']);
        if (!($check_user_req instanceof mysqli_result) || $check_user_req->num_rows < 1) {
            $_SESSION['error'] = vars('lehrdeputat_no_obligors');
            redirect($this->url_lang.'Lehrdeputate/Verpflichtete');
        }
        $lv_user = [];
        if ($check_user_req instanceof \mysqli_result) {
            while ($lv_user_tmp = $check_user_req->fetch_assoc()) {
                $lv_user[(int) $lv_user_tmp['id']] = $lv_user_tmp['firstname'] . ' ' . $lv_user_tmp['lastname'];
            }
        }

        /**
         * @var array{round_id: int, sa_category: string|null, user_id: int} $deputat_ab
         */
        $request['db']['type'] ??= $deputat_ab['sa_category'];
        $request['db']['lehrverpflichteter'] ??= $lv_user[$deputat_ab['user_id']];

        $type_validation = function ($value) use ($request) {
            if (empty($value)) {
                return vars('correct_entries');
            }
            if ($value == -1) {
                return vars('field_required');
            }

            if ($this->ab_cat[$value]['is_unique'] == 1) {

                $check_qry = $this->model->findDuplicateArbeitenByMatrikelAndCategory($request['db']['edit'], $request['db']['type']);
                if ($check_qry instanceof mysqli_result) {
                    if ($check_qry->num_rows > 0) {
                        return vars('thesisAlreadyRecorded');
                    }
                }
            }
            return 0;
        };

        $edit_ab = $this->view->edit($request, $deputat_ab, $lv_user, $this->ab_cat_options, $type_validation);

        $this->config['js'] .= '<script>
            var selectElement = document.getElementById("type");
            var initialValue = selectElement.value;

            var warningSign = document.getElementById("sa_category-help");
            warningSign.style.display = (initialValue.trim() < 1) ? "inline" : "none";

            // Add an event listener for the "change" event
            selectElement.addEventListener("change", function() {
                var currentValue = selectElement.value;
                warningSign.style.display = (currentValue.trim() < 1) ? "inline" : "none";
            });
            </script>';


        if ($edit_ab->isFilled()) {

            $this->model->updateArbeitenMetadata(
                $request['db']['edit'],
                $request['db']['type'],
                $this->userdata['id'],
                $this->time,
                $this->userdata['org']
            );
            $_SESSION['success']	=	vars('search_complete');
            redirect($this->url_lang.$this->file_url);
        }

    }

    private function add(): void
    {
        global $request;
        if (!($this->prop_round_result instanceof mysqli_result) || $this->prop_round_result->num_rows == 0) {
            require_once($this->url_ftp.'templates/top.php');
            $this->view->printNoDeputatRound();
            require_once($this->url_ftp.'templates/bottom.php');
        } else {

            $this->get_round = isset($request['get']['r']) ? (int)$request['get']['r'] : 0;

            if ($this->get_round > 0) {
                if (!isset($this->prop_round[$this->get_round])) {
                    unset($request['get']['r']);
                    $this->get_round = 0;
                } else {
                    $check_user_req = $this->model->getActiveUsersByRoundOrdered($this->get_round, $this->userdata['org']);
                    if (!($check_user_req instanceof mysqli_result) || $check_user_req->num_rows < 1) {
                        $_SESSION['error'] = vars('lehrdeputat_no_obligors');
                        redirect($this->url_lang.'Lehrdeputate/Erfassung/Verpflichtete');
                    }
                    $lv_user[-1] = vars('preselect_option');
                    if ($check_user_req instanceof mysqli_result) {
                        while ($lv_user_tmp = $check_user_req->fetch_assoc()) {
                            $lv_user[$lv_user_tmp['id']] = $lv_user_tmp['firstname'].' '.$lv_user_tmp['lastname'];
                        }
                    }

                    /* PREPARE FIELDS */
                    $fields	= ['matrikel', 'sa_category', 'lehrverpflichteter'];
                    foreach ($fields as $tmp_arr) {
                        $request['post'][$tmp_arr] ??= '';
                    }

                    //polyform 1

                    $add_ab = $this->view->add($this->get_round, $request);
                    if ($add_ab->isFilled()) {

                        $matrikel = explode(PHP_EOL, (string) $request['post']['matrikel']);

                        $ldaprdn = LDAPRDN;
                        $ldappass = LDAPPASS;
                        $ds = ldap_connect(LDAPDS)
                        or die("Keine Verbindung zum LDAP server möglich.");
                        $studentlist = [];
                        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
                        $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
                        if ($ldapbind) {
                            $ignorelist = [];
                            $lrz_kennung = '';
                            foreach ($matrikel as $mat) {
                                $mat = trim($mat);
                                $matInt = (int)$mat;
                                if (strlen((string)$matInt) != 7 || $matInt == 0 || $mat === '') {
                                    $ignorelist[] = $mat;
                                } else {
                                    $result = ldap_search($ds, "dc=tum,dc=de", "immatrikelnr=0" . (int)$mat) or die("Error in search query");
                                    $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
                                    if (ldap_count_entries($ds, $result) == 1) {
                                        $lrz_kennung = $info[0]['uid'][0];
                                        $this->model->getUserByUsername($lrz_kennung);
                                        $username    = $lrz_kennung;
                                        $firstname   = $info[0]['imvorname'][0];
                                        $lastname    = $info[0]['sn'][0];
                                        $matrikel    = $info[0]['immatrikelnr'][0];
                                        $contactMail = $info[0]['imemailadressen'][0];

                                        $this->model->upsertUser(
                                            $username,
                                            $firstname,
                                            $lastname,
                                            $matrikel,
                                            $contactMail
                                        );

                                    }
                                    $new_usr_query = $this->model->getUserByUsername($lrz_kennung);
                                    if ($new_usr_query !== false) {
                                        $new_usr = $new_usr_query->fetch_assoc();
                                    }
                                    if (isset($new_usr['id'])) {
                                        $studentlist[$new_usr['id']]['matrikel'] = $new_usr['matrikel'];
                                        $studentlist[$new_usr['id']]['firstname'] = $new_usr['firstname'];
                                        $studentlist[$new_usr['id']]['lastname'] = $new_usr['lastname'];
                                    } else {
                                        $ignorelist[] = $mat;
                                    }
                                }
                            }
                        }
                        ldap_close($ds);

                        $this->config['box_right'] = false;
                        $add_ab2 = $this->view->add2($this->get_round, $request);


                        foreach ($studentlist as $key => $newstudent) {
                            $studenttitle = $newstudent['lastname'] . ', ' . $newstudent['firstname'] . ' (' . $newstudent['matrikel'] . ')';
                            $request['post']['type_' . $key] ??= '';
                            $request['post']['lehrverpflichteter_' . $key] ??= '';

                            $validateThesisType = function ($value) use ($newstudent, $request) {

                                $error = 0;
                                $error_unique_work = 0;
                                $unique_wrong_mat = [];

                                if (empty($value)) {
                                    return vars('correct_entries');
                                }
                                if ($value == -1) {
                                    return vars('field_required');
                                }

                                $usr_check_req1 = $this->model->getUserByMatrikel((int) $newstudent['matrikel']);
                                if (($usr_check_req1 instanceof mysqli_result) && $usr_check_req1->num_rows == 1) {
                                    $check_usr = $usr_check_req1->fetch_assoc();
                                    if (is_array($check_usr) && (!isset($request['post']['type_' . $check_usr['id']]) or $request['post']['type_' . $check_usr['id']] < 1 or !isset($request['post']['lehrverpflichteter_' . $check_usr['id']]) or $request['post']['lehrverpflichteter_' . $check_usr['id']] < 1)) {
                                        $error++;
                                    } elseif (is_array($check_usr) && $this->ab_cat[$request['post']['type_' . $check_usr['id']]]['is_unique'] == 1) {
                                        $check_qry = $this->model->getArbeitenByMatrikelAndCategory((int) $check_usr['matrikel'], $request['post']['type_' . $check_usr['id']]);
                                        if ($check_qry instanceof mysqli_result) {
                                            $unique_check = $check_qry->num_rows;
                                            if ($unique_check > 0) {
                                                $error_unique_work++;
                                                $unique_wrong_mat[] = $check_usr['matrikel'] . ', ' . $check_usr['lastname'] . ': ' . $this->ab_cat[$request['post']['type_' . $check_usr['id']]]['art'];
                                            }
                                        }
                                    }
                                }

                                if ($error > 0) {
                                    $_SESSION['error'] = vars('correct_entries');
                                }

                                if ($error_unique_work > 0) {
                                    $_SESSION['error'] = vars('er_studentsInSystem') . '<br />';
                                    foreach ($unique_wrong_mat as $errortext) {
                                        $_SESSION['error'] .= '- ' . $errortext . '<br />';
                                    }
                                }

                                return 0;
                            };

                            // Validation function for supervisor
                            $validateSupervisor = function ($value) {
                                if (empty($value) || $value < 1) {
                                    return vars('correct_entries');
                                }
                                return 0;
                            };


                            $add_ab2->add(
                                (new SelectDouble(
                                    'type_' . $key,
                                    'lehrverpflichteter_' . $key,
                                    $this->ab_cat_options,
                                    $lv_user,
                                    $request['post']['type_' . $key],
                                    $request['post']['lehrverpflichteter_' . $key]
                                ))
                                    ->setSizes('col-sm-6', 'col-sm-3')
                                    ->setTitle($studenttitle)
                                    ->setValidation1($validateThesisType)
                                    ->setValidation2($validateSupervisor)
                            );

                        }

                        $add_ab2->transact(vars('submit'), $this->url_lang . $this->file_url);

                        if ($add_ab2->isFilled()) {
                            $insert_counter = 0;
                            $rows = [];
                            $matrikel = explode(PHP_EOL, (string)$request['post']['matrikel']);
                            foreach ($matrikel as $mat) {

                                $usr_check_req1 = $this->model->getUserByMatrikel((int)$mat);
                                if ($usr_check_req1 instanceof mysqli_result && $usr_check_req1->num_rows == 1) {
                                    $check_usr = $usr_check_req1->fetch_assoc();
                                    if (is_array($check_usr)) {
                                        $check_qry = $this->model->getArbeitenByMatrikelAndCategory((int)$check_usr['matrikel'], $request['db']['type_' . $check_usr['id']]);
                                        if ($check_qry instanceof mysqli_result) {
                                            $unique_check = $check_qry->num_rows;
                                            if ($unique_check == 0) {
                                                $rows[] = [
                                                    'org' => (string)$this->userdata['org'],
                                                    'round' => (int)$this->get_round,
                                                    'user' => (int)$request['db']['lehrverpflichteter_' . $check_usr['id']],
                                                    'category' => (int)$request['db']['type_' . $check_usr['id']],
                                                    'firstname' => (string)($check_usr['firstname'] ?? ''),
                                                    'lastname' => (string)($check_usr['lastname'] ?? ''),
                                                    'matrikel' => (string)($check_usr['matrikel'] ?? ''),
                                                    'editor' => (int)$this->userdata['id'],
                                                    'timestamp' => (int)$this->time,
                                                ];
                                                $insert_counter++;
                                            }
                                        }

                                    }
                                }

                            }
                            if ($insert_counter > 0) {
                                $this->model->insertArbeitenBatch($rows);

                                $_SESSION['success'] = vars('lehrdeputat_theses_entered');
                            }
                            redirect($this->url_lang . $this->file_url . '?r=' . $this->get_round);
                        }
                    }
                }
            } # END ROUND EXISTS
        } # END ROUND

        if ($this->get_round == 0) {
            require_once($this->url_ftp . 'templates/top.php');
            $this->view->printAbschlussarbeitenSubmissionHeader();
            $all_submitted = true;

            foreach ($this->prop_round as $prop) {
                $check_submit_query = $this->model->getSubmissionsByRoundAndOrg($prop['id'], $this->userdata['org']);
                if ($check_submit_query instanceof mysqli_result) {
                    $check_submit = $check_submit_query->num_rows;
                    $all_submitted = $this->view->printUnsubmittedDeputatRound((int) $check_submit, $all_submitted, $prop);

                }

            }
            $this->view->printNoUnsubmittedRounds($all_submitted);
        }
    }

    private function overview(): void
    {

        $req_ab = $this->model->getArbeitenWithUsersByOrgAndRound($this->userdata['org'], $this->get_round);
        $check_submit_query = $this->model->getSubmissionsByRoundAndOrg($this->get_round, $this->userdata['org']);
        if (($check_submit_query instanceof mysqli_result) && ($req_ab instanceof mysqli_result)) {
            $check_submit = $check_submit_query->num_rows;
            $this->view->overview($this->round, $this->get_round, (int) $check_submit, $this->ab_cat, $req_ab);

        }

    }

    private function import(): void
    {
        global $request;

        if (($this->prop_round_result instanceof mysqli_result) && $this->prop_round_result->num_rows == 0) {
            require_once($this->url_ftp.'templates/top.php');
            $this->view->printNoDeputatRound();
            require_once($this->url_ftp.'templates/bottom.php');
        } else {

            $this->get_round	= isset($request['get']['r']) ? (int)$request['get']['r'] : 0;

            if ($this->get_round > 0) {
                if (!isset($this->prop_round[$this->get_round])) {
                    unset($request['get']['r']);
                    $this->get_round = 0;
                } else {
                    $check_user_req = $this->model->getActiveUsersByRoundOrdered($this->get_round, $this->userdata['org']);
                    if (($check_user_req instanceof mysqli_result) && $check_user_req->num_rows < 1) {
                        $_SESSION['error'] = vars('lehrdeputat_no_obligors');
                        redirect($this->url_lang.$this->file_url);
                    }
                    $lv_user[-1] = vars('preselect_option');
                    $lv_user_id_array = [];
                    if ($check_user_req instanceof mysqli_result) {
                        while ($lv_user_tmp = $check_user_req->fetch_assoc()) {
                            $lv_user_id_array[] = $lv_user_tmp['id'];
                            $lv_user[$lv_user_tmp['id']] = $lv_user_tmp['firstname'].' '.$lv_user_tmp['lastname'];
                        }
                    }

                    /* PREPARE FIELDS */
                    $fields	= ['matrikel', 'sa_category', 'lehrverpflichteter'];
                    foreach ($fields as $tmp_arr) {
                        global $repair;
                        $request['post'][$tmp_arr] ??= '';
                        $repair[$tmp_arr] = false;
                    }
                    // find the respective semester

                    $respective_semester_query = $this->model->getRespectiveSemesterByRound($this->get_round);
                    if (!($respective_semester_query instanceof mysqli_result)) {
                        return;
                    }
                    if ($respective_semester_query->num_rows != 1) {
                        $_SESSION['error'] = vars('prev_semester_not_found');
                        redirect($this->url_lang . $this->file_url);
                    } else {
                        $respective_semester = $respective_semester_query->fetch_assoc();
                        if (!is_array($respective_semester)) {
                            return;
                        }
                        $semester_start_date = $respective_semester['startdate'];
                        $semester_end_date = $respective_semester['enddate'];


                        // get thesis and exclude already imported these in lehrdeputat__arbeiten

                        $betreuer_of_student_query = $this->model->getUnlinkedTheses($this->userdata['org'], (string) $semester_start_date, (string) $semester_end_date);
                        if (($betreuer_of_student_query instanceof mysqli_result) && $betreuer_of_student_query->num_rows == 0) {
                            $_SESSION['error'] = vars('lehrdeputat_no_theses');
                            redirect($this->url_lang . $this->file_url);
                        } else {
                            $thesis_list = [];
                            $thesis_supervisors = [];
                            $thesis_supervisor_ids = [];
                            if ($betreuer_of_student_query instanceof mysqli_result) {
                                while ($thesis_data = $betreuer_of_student_query->fetch_assoc()) {
                                    $thesis_list[$thesis_data['thesis_id']] = $thesis_data;
                                    // populate supervisor array
                                    $thesis_supervisors[$thesis_data['thesis_id']][] = $thesis_data['betreuer_uid'];
                                    $thesis_supervisor_ids[] = $thesis_data['betreuer_uid'];
                                    if (!empty($thesis_data['betreuer_2'])) {
                                        $thesis_supervisors[$thesis_data['thesis_id']][] = $thesis_data['betreuer2_uid'];
                                        $thesis_supervisor_ids[] = $thesis_data['betreuer2_uid'];
                                    }
                                }
                            }

                            $thesis_supervisor_ids = array_unique($thesis_supervisor_ids);

                            // check if any supervisor (out of 2 possibilities) from the thesis module is listed in teaching obligors
                            if (empty(array_intersect($thesis_supervisor_ids, $lv_user_id_array))) {
                                // supervisor is not listed in teaching obligors
                                $_SESSION['error'] = vars('betreuer_not_in_obligors');
                                redirect($this->url_lang . $this->file_url);
                            } else {

                                /**
                                 * @var array<int, array<string, mixed>> $thesis_list
                                 * @var array<int, array<int>> $thesis_supervisors
                                 */
                                $add_ab_import = $this->view->importForm($this->get_round, $thesis_list, $lv_user, $thesis_supervisors, $this->ab_cat);

                                if ($add_ab_import->isFilled()) {
                                    $rows = [];
                                    foreach ($thesis_list as $key => $thesis_data) {
                                        if (isset($request['post']['import_checkbox' . $key])) {
                                            $rows[] = [
                                                'org'        => $this->userdata['org'],
                                                'round'      => (int)$this->get_round,
                                                'user'       => (int)$request['db']['lehrverpflichteter_' . $key],
                                                'thesis_id'  => (int)$key,
                                                'category'   => (int)$thesis_data['type_deputat'],
                                                'firstname'  => $thesis_data['firstname'],
                                                'lastname'   => $thesis_data['lastname'],
                                                'matrikel'   => $thesis_data['matrikel'],
                                                'editor'     => (int)$this->userdata['id'],
                                                'timestamp'  => $this->time,
                                            ];
                                        }
                                    }

                                    if (empty($rows)) {
                                        $_SESSION['error'] = vars('correct_entries');
                                        redirect($this->url_lang . $this->file_url);
                                    } else {
                                        $this->model->importThesesBatch($rows);
                                        $_SESSION['success'] = 'Abschlussarbeit(en) eingetragen';
                                        redirect($this->url_lang . $this->file_url . '?r=' . $this->get_round);
                                    }
                                }
                            }
                        }
                    }
                } # END ROUND EXISTS
            } # END ROUND

            // select round
            if ($this->get_round == 0) {
                // get the semester round automatically (the 1 round that is closest and opened)
                // add time starting and active condition

                $previous_round_query = $this->model->getPropRounds($this->time);
                // succeed to fetch the round
                if (($previous_round_query instanceof mysqli_result) && $previous_round_query->num_rows == 1) {
                    $round_data = $previous_round_query->fetch_assoc();
                    if (!(empty($round_data))) {
                        $this->get_round = (int) ($request['get']['r'] = $round_data['id']);
                        redirect($this->url_lang . $this->file_url . 'import/' . $this->get_round);
                    }
                } else {
                    // failed to fetch the round -> let user select the round manually
                    $this->view->selectRoundImport();

                    foreach ($this->prop_round as $prop) {
                        $check_submit_query = $this->model->getSubmissionsByRoundAndOrg($prop['id'], $this->userdata['org']);
                        if ($check_submit_query instanceof mysqli_result) {
                            $check_submit = $check_submit_query->num_rows;
                            if ($check_submit == 0) {
                                $this->view->printImportRoundLink($prop);
                            }
                        }

                    }
                    $this->view->closeContainerAndIncludeBottom();
                }
            }	# ENDIF STEP == 0
        } # END ELSE ROUND AVAILABLE

    }


}
