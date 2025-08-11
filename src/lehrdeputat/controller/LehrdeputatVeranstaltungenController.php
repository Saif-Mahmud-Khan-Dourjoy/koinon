<?php

namespace koinon\lehrdeputat\controller;

use koinon\lehrdeputat\model\LehrdeputatVeranstaltungenModel;
use koinon\lehrdeputat\view\LehrdeputatVeranstaltungenView;
use mysqli_result;

class LehrdeputatVeranstaltungenController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;

    /** @var array<string, mixed> */
    public array $userdata;

    /** @var mixed */
    public mixed $url;

    public int $time;
    public float $blockcourse_calc;

    /** @var array<int, float> */
    public array $select_block_duration = [];

    /** @var array<int, float> */
    public array $block_duration_options = [];

    /** @var array<int, string> */
    public array $lv_cat_plain = [];

    /** @var array<int, string> */
    public array $yesno = [];

    public int $get_round;

    /** @var array<string, int> */
    public array $round_max = [];

    /** @var array<int, array<string, mixed>> */
    public array $lv_category = [];

    public string $url_TO_import;

    /** @var array<int, array<string, mixed>> */
    public array $prop_round = [];

    /** @var array<int, string> */
    public array $round = [];

    /** @var mysqli_result|false */
    public mysqli_result|false $prop_round_result;


    /**
     * @param LehrdeputatVeranstaltungenModel $model
     * @param LehrdeputatVeranstaltungenView $view
     * @param array<string, mixed> $request
     */
    public function __construct(
        private readonly LehrdeputatVeranstaltungenModel $model,
        private readonly LehrdeputatVeranstaltungenView $view,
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
     * @param array<string, mixed> $request
     */
    public function loadData(array $request): void
    {

        /* PREPARE DATA */

        $this->blockcourse_calc = 8 / 14.5 * 60 / 45;
        $this->url_TO_import = "https://campus.tum.de/tumonlinej/ws/webservice_v1.0/cdm/organization/courses/xml?token=".TUMONLINE_WEBSERVICE_TOKEN."&orgUnitID=";
        //.TUMONLINE_COURSE_ID."&teachingTerm=";

        # PROP-Rounds
        $this->prop_round_result = $this->model->getActiveRoundsByTime($this->time);

        $this->prop_round = [];
        if ($this->prop_round_result instanceof mysqli_result) {
            while ($prop_round_tmp = $this->prop_round_result->fetch_assoc()) {
                $this->prop_round[(int) $prop_round_tmp['id']]['id']	= (int) $prop_round_tmp['id'];
                $this->prop_round[(int) $prop_round_tmp['id']]['name']	= (string) $prop_round_tmp['name'];
                $this->prop_round[(int) $prop_round_tmp['id']]['sorted_name']	= (string) $prop_round_tmp['sorted_name'];
                $this->prop_round[(int) $prop_round_tmp['id']]['timelimit']	= (int) $prop_round_tmp['timelimit'];
            }
        }





        # Lehrveranstaltungen
        $req_lv_cat = $this->model->getActiveLvCategory();
        $this->lv_cat_plain[0] = vars('preselect_option');
        $this->lv_category = [];
        if ($req_lv_cat instanceof mysqli_result) {
            while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
                $this->lv_category[(int) $lv_cat_tmp['id']]['id'] = (int) $lv_cat_tmp['id'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['art'] = (string) $lv_cat_tmp['art'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['faktor'] = (float) $lv_cat_tmp['faktor'];
                $this->lv_category[(int) $lv_cat_tmp['id']]['dauer_type'] = (int) $lv_cat_tmp['dauer_type'];
                $this->lv_cat_plain[(int) $lv_cat_tmp['id']] = (string) $lv_cat_tmp['art'];
                $to_cats = explode(',', (string) $lv_cat_tmp['tumonline_short']);
                foreach ($to_cats as $tocat) {
                    $lv_cat_to[$tocat] = $lv_cat_tmp['id'];
                }
            }
        }


        $this->yesno = [-1 => vars('preselect_option'), 1 => 'Ja', 2 => 'Nein'];

        $this->select_block_duration[-1] = vars('preselect_option');
        for ($i = 1;$i <= 20;$i++) {
            $this->select_block_duration[] = $i / 2;
            $this->block_duration_options[] = $i / 2;
        }

        /* SELECT ROUND */
        $round_req = $this->model->getActiveRounds();
        $this->round_max['value'] = 0;
        $this->round_max['id']    = 0;

        $this->round = [];
        if ($round_req instanceof mysqli_result) {
            while ($round_tmp  = $round_req->fetch_assoc()) {
                $this->round[(int) $round_tmp['id']]  = (string) $round_tmp['name'];
                $deputat_varound[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
                if ($this->round_max['value'] < $round_tmp['timelimit']) {
                    $this->round_max['value']  = (int) $round_tmp['timelimit'];
                    $this->round_max['id']     = (int) $round_tmp['id'];
                }
            }
        }


        $request['get']['r'] = isset($request['get']['r']) ? (int)$request['get']['r'] : '';
        if (isset($this->round[(int)$request['get']['r']])) {
            $this->get_round  = (int)$request['db']['r'];
            $_SESSION['deputat_roundselect'] = $this->get_round;
        } elseif (isset($request['sess']['deputat_roundselect'])) {
            $this->get_round = $request['sess']['deputat_roundselect'];
        } else {
            $this->get_round  = $this->round_max['id'];
        }
    }

    /**
     * @param array<string, mixed> $request
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['del'])) {
            $this->lehrdeputatVeranstaltungenDelete();
        }
        if (isset($request['get']['edit'])) {
            $this->lehrdeputatVeranstaltungenEdit($request);
        }
        if (isset($request['get']['copy'])) {
            $this->lehrdeputatVeranstaltungenCopy($request);
        }
        if (isset($request['get']['add'])) {
            $this->lehrdeputatVeranstaltungenAdd($request);
        }
        if (isset($request['get']['change_mark_status'])) {
            $this->lehrdeputatVeranstaltungenChangeMarkStatus();
        }
        if (isset($request['get']['add_deputatlv_block'])) {
            $this->lehrdeputatVeranstaltungenAddDeputatlvBlock();
        }
        if (isset($request['get']['add_deputatlv_type'])) {
            $this->lehrdeputatVeranstaltungenAddDeputatlvType();
        }
        if (isset($request['get']['adddeputat_post'])) {
            $this->lehrdeputatVeranstaltungenAddDeputatPost();
        }
        if (isset($request['get']['adddeputat'])) {
            $this->lehrdeputatVeranstaltungenAddDeputat();
        }
        if (isset($request['get']['editdeputat'])) {
            $this->lehrdeputatVeranstaltungenEditDeputat();
        }
        if (isset($request['get']['editdeputat_post'])) {
            $this->lehrdeputatVeranstaltungenEditDeputatPost();
        }
        if (isset($request['get']['del_lv_user'])) {
            $this->lehrdeputatVeranstaltungenDeleteLvUser();
        }
        if (!isset($request['get']['add']) and !isset($request['get']['import'])
            and !isset($request['get']['copy']) and !isset($request['get']['adddeputat'])
            and !isset($request['get']['del_lv_user']) and !isset($request['get']['adddeputat_post'])
            and !isset($request['get']['add_deputatlv_block']) and !isset($request['get']['add_deputatlv_type'])
            and !isset($request['get']['editdeputat']) and !isset($request['get']['editdeputat_post'])
            and !isset($request['get']['change_mark_status']) and !isset($request['get']['del'])
            and !isset($request['get']['edit'])) {
            $this->lehrdeputatVeranstaltungenOverview();
        }
    }


    private function lehrdeputatVeranstaltungenDelete(): void
    {
        global $request;
        $deputat_va_req = $this->model->checkVeranstaltungRequirements($request['db']['del'], $this->userdata['org']);

        if ($deputat_va_req instanceof mysqli_result && $deputat_va_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang.$this->file_url);
        } else {
            $check_lvusr = $this->model->getLvUserRequirements($request['db']['del']);
            if ($check_lvusr instanceof mysqli_result && $check_lvusr->num_rows) {
                $_SESSION['error'] = vars('er_del_person');
                redirect($this->url_lang.$this->file_url);
            } else {
                /**
                 * @var mysqli_result $deputat_va_req
                 */
                $del_lv =  $this->view->renderDeleteEventConfirmation($deputat_va_req);
                if ($del_lv->isFilled()) {
                    $this->model->deactivateVeranstaltungAndLvUser($request['db']['del'], $this->userdata['org']);
                    $_SESSION['success'] = ''.vars('suc_event_deleted');
                    redirect($this->url_lang.$this->file_url);
                }
            }
        }
    }


    /**
     *
     * @param array<string, array<string, mixed>> $request
     * @return void
     */
    private function lehrdeputatVeranstaltungenAdd(array $request): void
    {
        global $config;

        if ($this->prop_round_result instanceof mysqli_result && $this->prop_round_result->num_rows == 0) {
            $this->view->renderNoAplicationRound();
        } else {
            $round = isset($request['get']['r']) ? (int)$request['get']['r'] : 0;
            if ($round > 0) {
                if (!isset($this->prop_round[$round])) {
                    unset($request['get']['r']);
                    $round = 0;
                } else {
                    $check_user_req = $this->model->getUserCheckList($this->userdata['org'], $round);

                    if ($check_user_req instanceof mysqli_result && $check_user_req->num_rows < 1) {
                        $_SESSION['error'] = vars('lehrdeputat_no_obligors');
                        redirect($this->url_lang.'Lehrdeputate/Erfassung/Verpflichtete');
                    }

                    /* PREPARE FIELDS */
                    $fields	= ['lv_category', 'lv_number', 'lehrveranstaltung_teilnehmer', 'lehrveranstaltung', 'interdisziplinaer', 'sto_vorgesehen', 'blockveranstaltung', 'lv_dauer', 'veranstaltungsstunden', 'anrechenbar_luvf', 'comments'];
                    foreach ($fields as $tmp_arr) {
                        $request['post'][$tmp_arr] ??= '';
                    }

                    $config['js'] .= '<script>function selectcategory(str) {
                        if (str.length===0) {
                            return;
                        }
                        if (window.XMLHttpRequest) {
                            // code for IE7+, Firefox, Chrome, Opera, Safari
                            xmlhttp=new XMLHttpRequest();
                        } else { // code for IE6, IE5
                            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                        }
                        xmlhttp.onreadystatechange=function() {
                            if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                                document.getElementById("lv_dauer_type").innerHTML=xmlhttp.responseText;
                            }
                        };
                        xmlhttp.open("GET","' .$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?add_deputatlv_type="+str,true);
                        xmlhttp.send();
                    }
                    function blockcheck(str) {
                        if (str.length===0) {
                            return;
                        }
                        if (window.XMLHttpRequest) {
                            // code for IE7+, Firefox, Chrome, Opera, Safari
                            xmlhttp=new XMLHttpRequest();
                        } else { // code for IE6, IE5
                            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                        }
                        xmlhttp.onreadystatechange=function() {
                            if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                                document.getElementById("lv_dauer_type").innerHTML=xmlhttp.responseText;
                            }
                        };
                        xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?add_deputatlv_block="+str,true);
                        xmlhttp.send();
                    }
                    function triangle_mark(str) {
                        if (str.length===0) {
                            return;
                        }
                        if (window.XMLHttpRequest) {
                            // code for IE7+, Firefox, Chrome, Opera, Safari
                            xmlhttp=new XMLHttpRequest();
                        } else { // code for IE6, IE5
                            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                        }
                        xmlhttp.onreadystatechange=function() {
                            if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                                // retrieve the id, which is interdisziplinaer or sto_vorgesehen or lehrveranstaltung_teilnehmer
                                id_str = str.replace(/[0-9]/g, "");
                                document.getElementById(id_str).innerHTML=xmlhttp.responseText;
                            }
                        };
                        xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?change_mark_status="+str,true);
                        xmlhttp.send();
                    }
                    </script>';


                    $empty_validation = function ($value) {
                        if (empty($value)) {
                            return vars('enter_valid_data');
                        }
                        return 0;
                    };


                    $lv_number_validation = function ($value) {
                        $value = trim((string) $value);
                        if ($value === '') {
                            return vars('enter_valid_data');
                        }
                        if (strlen($value) > 20) {
                            return vars('exceed_range_20');
                        }
                        if (!preg_match('/^[a-zA-Z0-9]+$/', $value)) {
                            return vars('enter_valid_data');
                        }
                        return 0;
                    };


                    $boolean_validation = function ($value) {
                        if (empty($value) ||  $value == -1) {
                            return vars('enter_valid_data');
                        }
                        return 0;
                    };

                    $lv_dauer_validation = function ($value) use ($request) {
                        if ((empty($value) and $request['post']['lv_dauer_type'] != 2) or ($value == -1 and $request['post']['lv_dauer_type'] == 2)) {
                            return vars('enter_valid_data');
                        }
                        return 0;
                    };

                    $sws_validation = function ($value) {
                        if (empty(trim((string) $value))) {
                            return vars('enter_valid_data');
                        }
                        $cleanedInput = trim(str_replace(',', '', $value));
                        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $cleanedInput)) {
                            return vars('invalid_data');
                        }
                        return 0;
                    };

                    $participant_validation = function ($value) {
                        $value = trim((string) $value);
                        if ($value === '') {
                            return vars('enter_valid_data');
                        }
                        if (strlen($value) > 10) {
                            return vars('exceed_range_10');
                        }
                        if (!preg_match('/^\d+$/', $value)) {
                            return vars('enter_valid_data');
                        }
                        return 0;
                    };

                    $add_lv = $this->view->renderLehrveranstaltungForm($round, $request, $empty_validation, $lv_number_validation, $boolean_validation, $this->lv_cat_plain, $this->yesno, $this->select_block_duration, $lv_dauer_validation, $sws_validation, $participant_validation);

                    if ($add_lv->isFilled()) {
                        $categoryId = (int)($request['db']['lv_category'] ?? 0);

                        // Check for Exkursion (DB dauer_type=2) as this gets calculated as 60min
                        $res_excursion = $this->model->getExcursionType($categoryId);

                        if ($request['post']['lv_dauer_type'] == "2" && isset($res_excursion['dauer_type']) && $res_excursion['dauer_type'] == 1) {
                            $request['db']['lv_dauer'] = $this->select_block_duration[$request['db']['lv_dauer']] * $this->blockcourse_calc;
                        } elseif ($request['post']['lv_dauer_type'] == "2" && isset($res_excursion['dauer_type']) && $res_excursion['dauer_type'] == 2) {
                            $request['db']['lv_dauer'] = $this->select_block_duration[$request['db']['lv_dauer']] * 8 / 14.5;
                        }

                        # convert from $yesno to 0/1
                        $request['db']['interdisziplinaer'] = $request['db']['interdisziplinaer'] == 2 ? 0 : 1;
                        $request['db']['sto_vorgesehen'] = $request['db']['sto_vorgesehen'] == 2 ? 0 : 1;
                        $request['db']['blockveranstaltung'] = $request['db']['blockveranstaltung'] == 2 ? 0 : 1;
                        $request['db']['lv_dauer'] = str_replace(',', '.', $request['db']['lv_dauer']);

                        $this->model->insertNewVeranstaltung($this->userdata, $round, $this->time, $request);

                        $_SESSION['success'] = 'Veranstaltung eingetragen';
                        redirect($this->url_lang.$this->file_url.'?r='.$round);
                    }
                }
            }


            if ($round == 0) {

                $this->view->renderDeputatTop();
                $all_submitted = true;

                foreach ($this->prop_round as $prop) {
                    $check_submit = $this->model->countSubmittedByRoundAndLehrstuhl($prop['id'], $this->userdata['org']);

                    $this->view->renderUnsubmittedDeputatRound($check_submit, $all_submitted, $prop);
                }

                $this->view->renderDeputatFooter($all_submitted);

            }	# ENDIF STEP == 0
        } # END ELSE ROUND AVAILABLE

    }

    /**
     *
     * @param array<string, array<string, mixed>> $request
     * @return void
     */
    private function lehrdeputatVeranstaltungenEdit(array $request): void
    {
        global $config, $request;

        $deputat_va_req = $this->model->getVeranstaltungForEdit($request['db']['edit'], $this->userdata['org']);
        if (!$deputat_va_req instanceof mysqli_result) {
            return;
        }
        if ($deputat_va_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            $deputat_va = $deputat_va_req->fetch_assoc();
            if (is_array($deputat_va)) {
                if (is_null($deputat_va['interdisciplinary'])) {
                    $deputat_va['interdisciplinary'] = -1;
                } else {
                    $deputat_va['interdisciplinary'] = $deputat_va['interdisciplinary'] == 1 ? 1 : 2;
                }
                if (is_null($deputat_va['sto_vorgesehen'])) {
                    $deputat_va['sto_vorgesehen'] = -1;
                } else {
                    $deputat_va['sto_vorgesehen'] = $deputat_va['sto_vorgesehen'] == 1 ? 1 : 2;
                }
                if (is_null($deputat_va['block'])) {
                    $deputat_va['block'] = -1;
                } else {
                    $deputat_va['block'] = $deputat_va['block'] == 1 ? 1 : 2;
                }
            }


            $closest_key = null;
            if (is_array($deputat_va)) {
                $request['post']['blockveranstaltung'] ??= $deputat_va['block'];
            }

            if (($request['post']['blockveranstaltung'] ?? null) == 1) {
                // Ensure deputat_va is array and 'type' exists
                if (is_array($deputat_va) && isset($deputat_va['type'], $deputat_va['sws'])) {
                    $res_excursion_query = $this->model->getExcursionDauerType((int)$deputat_va['type']);
                    if ($res_excursion_query instanceof \mysqli_result) {
                        $res_excursion = $res_excursion_query->fetch_assoc();

                        if (is_array($res_excursion) && isset($res_excursion['dauer_type'])) {
                            if ((int)$res_excursion['dauer_type'] === 2) {
                                $swstoblock = (float) $deputat_va['sws'] / 8 * 14.5;
                            } else {
                                $swstoblock = (float) $deputat_va['sws'] / $this->blockcourse_calc;
                            }

                            $closest = null;
                            foreach ($this->block_duration_options as $key => $item) {
                                if ($closest === null || abs($swstoblock - $closest) > abs($item - $swstoblock)) {
                                    $closest = $item;
                                    $closest_key = $key;
                                }
                            }
                        }
                    }
                }
            }


            $config['js'] .=  '<script>function selectcategory(str) {
                if (str.length===0) {
                    return;
                }
                if (window.XMLHttpRequest) {
                    // code for IE7+, Firefox, Chrome, Opera, Safari
                    xmlhttp=new XMLHttpRequest();
                } else { // code for IE6, IE5
                    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                }
                xmlhttp.onreadystatechange=function() {
                    if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                        document.getElementById("lv_dauer_type").innerHTML=xmlhttp.responseText;
                    }
                };
                xmlhttp.open("GET","' .$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?add_deputatlv_type="+str,true);
                xmlhttp.send();
            }
            function blockcheck(str) {
                if (str.length===0) {
                    return;
                }
                if (window.XMLHttpRequest) {
                    // code for IE7+, Firefox, Chrome, Opera, Safari
                    xmlhttp=new XMLHttpRequest();
                } else { // code for IE6, IE5
                    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                }
                xmlhttp.onreadystatechange=function() {
                    if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                        document.getElementById("lv_dauer_type").innerHTML=xmlhttp.responseText;
                    }
                };
                xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?add_deputatlv_block="+str,true);
                xmlhttp.send();
            }
            function triangle_mark(str) {
                if (str.length===0) {
                    return;
                }
                if (window.XMLHttpRequest) {
                    // code for IE7+, Firefox, Chrome, Opera, Safari
                    xmlhttp=new XMLHttpRequest();
                } else { // code for IE6, IE5
                    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                }
                xmlhttp.onreadystatechange=function() {
                    if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                        // retrieve the id, which is interdisziplinaer or sto_vorgesehen or lehrveranstaltung_teilnehmer
                        id_str = str.replace(/[0-9]/g, "");
                        document.getElementById(id_str).innerHTML=xmlhttp.responseText;
                    }
                };
                xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?change_mark_status="+str,true);
                xmlhttp.send();
            }
            </script>';

            $empty_validation = function ($value) {
                if (empty($value)) {
                    return vars('enter_valid_data');
                }
                return 0;
            };

            $lv_number_validation = function ($value) {
                $value = trim((string) $value);
                if ($value === '') {
                    return vars('enter_valid_data');
                }
                if (strlen($value) > 20) {
                    return vars('exceed_range_20');
                }
                if (!preg_match('/^[a-zA-Z0-9]+$/', $value)) {
                    return vars('enter_valid_data');
                }
                return 0;
            };

            $boolean_validation = function ($value) {
                if (empty($value) ||  $value == -1) {
                    return vars('enter_valid_data');
                }
                return 0;
            };

            $lv_dauer_validation = function ($value) use ($request) {
                if ((empty($value) and $request['post']['lv_dauer_type'] != 2) or ($value == -1 and $request['post']['lv_dauer_type'] == 2)) {
                    return vars('enter_valid_data');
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

            $participant_validation = function ($value) {
                $value = trim((string) $value);
                if ($value === '') {
                    return vars('enter_valid_data');
                }
                if (strlen($value) > 10) {
                    return vars('exceed_range_10');
                }
                if (!preg_match('/^\d+$/', $value)) {
                    return vars('enter_valid_data');
                }
                return 0;
            };

            /**
             *@var array<string, mixed> $deputat_va
             *
             */
            $add_lv =  $this->view->renderEditForm($request, $this->lv_cat_plain, $empty_validation, $deputat_va, $lv_number_validation, $boolean_validation, $this->yesno, $this->select_block_duration, $closest_key, $lv_dauer_validation, $sws_validation, $participant_validation);

            if ($add_lv->isFilled()) {
                $res_excursion_query = $this->model->getExcursionDauerTypeByCategory($request['db']['lv_category']);
                $res_excursion = null;

                if ($res_excursion_query instanceof mysqli_result) {
                    $res_excursion = $res_excursion_query->fetch_assoc();
                }

                if ($request['post']['lv_dauer_type'] == "2" && is_array($res_excursion) && isset($res_excursion['dauer_type'])) {
                    if ($res_excursion['dauer_type'] == 1) {
                        $request['db']['lv_dauer'] = $this->select_block_duration[$request['db']['lv_dauer']] * $this->blockcourse_calc;
                    } elseif ($res_excursion['dauer_type'] == 2) {
                        $request['db']['lv_dauer'] = $this->select_block_duration[$request['db']['lv_dauer']] * 8 / 14.5;
                    }
                }


                // Process input values
                $request['db']['interdisziplinaer'] = $request['db']['interdisziplinaer'] == 2 ? 0 : 1;
                $request['db']['sto_vorgesehen'] = $request['db']['sto_vorgesehen'] == 2 ? 0 : 1;
                $request['db']['blockveranstaltung'] = $request['db']['blockveranstaltung'] == 2 ? 0 : 1;
                $request['db']['lv_dauer'] = str_replace(',', '.', $request['db']['lv_dauer']);

                $this->model->updateLehrveranstaltungData($this->userdata, $this->time, $request);

                $_SESSION['success'] = vars('suc_event_proc');
                redirect($this->url_lang.$this->file_url);
            }
        }
    }


    /**
     *
     * @param array<string, array<string, mixed>> $request
     * @return void
     */
    private function lehrdeputatVeranstaltungenCopy(array $request): void
    {
        $all_rounds = [];
        $rounds_not_submitted = [];
        $copy_verpflichtete = [];

        if ($this->prop_round_result instanceof mysqli_result && $this->prop_round_result->num_rows == 0) {
            $this->view->renderNoAplicationRound();
        } else {
            $all_round_req = $this->model->getAllActiveRounds();
            if ($all_round_req instanceof mysqli_result) {
                while ($all_round_sql = $all_round_req->fetch_assoc()) {
                    $all_rounds[$all_round_sql['id']] = $all_round_sql['name'];
                }
            }

            foreach ($this->prop_round as $prop) {
                $check_submit = $this->model->getSubmissionCountByRoundAndLehrstuhl((int)$prop['id'], (int)$this->userdata['org']);
                if ($check_submit == 0) {
                    $rounds_not_submitted[$prop['id']] = $prop['name'];
                }
            }

            $copy_from_validation = function ($value) {
                $check_user_req = $this->model->getUserDetails($value, $this->userdata['org']);
                if ($check_user_req instanceof mysqli_result && $check_user_req->num_rows < 1) {
                    return vars('er_comp_stp1');
                }
                $source_req = $this->model->getEventDetails($value, $this->userdata['org']);
                if ($source_req instanceof mysqli_result && $source_req->num_rows < 1) {
                    return vars('no_event_semester');
                }
                return 0;
            };

            /**
             * @var array<int, string> $all_rounds
             * @var array<int, string> $rounds_not_submitted
             */

            $verpfl_copy = $this->view->renderCopyCoursesForm($all_rounds, $rounds_not_submitted, $copy_from_validation);

            if ($verpfl_copy->isFilled()) {
                $source_req = $this->model->getEventDetailsByCopyFrom($request['db']['copy_from'], $this->userdata['org']);
                if ($source_req instanceof mysqli_result && $source_req->num_rows > 0) {
                    while ($source = $source_req->fetch_assoc()) {
                        $copy_verpflichtete[$source['id']] = $source['title'].' ('.$source['sws'].' SWS - '.$source['art'].')';
                    }

                    $empty_validation = function ($value) {
                        if (empty($value)) {
                            return  vars('er_sel_one_crs');
                        }
                        return 0;
                    };

                    /**
                     * @var array<int, string> $copy_verpflichtete
                     */
                    $verpfl_copy2 = $this->view->renderCopyCoursesStepTwoForm($all_rounds, $request, $copy_verpflichtete, $empty_validation);

                    if ($verpfl_copy2->isFilled()) {
                        foreach ($request['post']['copy_id'] as $copyid) {
                            $roundId = (int)($request['db']['copy_from'] ?? 0);
                            $copy_lv_req = $this->model->getCopyLvDetails($copyid, $roundId, $this->userdata['org']);
                            if ($copy_lv_req instanceof mysqli_result && $copy_lv_req->num_rows == 1) {
                                $copy_lvs = $copy_lv_req->fetch_assoc();
                                # recalc sws for old block calculation
                                if (is_array($copy_lvs) && $copy_lvs['old_block_calc'] == 1 && $copy_lvs['block'] == 1) {
                                    $copy_lvs['sws'] = (float) $copy_lvs['sws'] * 60 / 45;
                                }

                                $roundId = (int)($request['db']['copy_to'] ?? 0);

                                // insert a new event into the "lehrdeputat__veranstaltungen" table
                                /**
                                 * @var array{lehrstuhl_id: int, lvnr: string, type: int, title: string, interdisciplinary: int, sto_vorgesehen: int, sws: float, block: int, teilnehmer: int, comments: string} $copy_lvs
                                */
                                $this->model->insertEventFromCopy($copy_lvs, $copyid, $roundId, $this->userdata['id'], $this->time);
                            }
                        }
                        $_SESSION['success'] = vars('lehrdeputat_copied');
                        redirect($this->url_lang.$this->file_url);
                    }
                }
            }
        }
    }


    private function lehrdeputatVeranstaltungenChangeMarkStatus(): void
    {
        $this->view->renderChangeMarkStatusForm($this->yesno);
    }

    private function lehrdeputatVeranstaltungenAddDeputatlvBlock(): void
    {
        global $request;
        $block_sel = isset($request['get']['add_deputatlv_block']) && $request['get']['add_deputatlv_block'] == 1 ? 1 : 2;
        $this->view->renderBlockveranstaltungFields($this->yesno, $this->select_block_duration, $block_sel, $request);
    }

    private function lehrdeputatVeranstaltungenAddDeputatlvType(): void
    {
        global $request;
        $res_query = $this->model->getDauerTypeByCategory($request['db']['add_deputatlv_type']);
        $res = null;
        if ($res_query instanceof mysqli_result) {
            $res = $res_query->fetch_assoc();
        }
        if (!is_array($res) || !isset($res['dauer_type'])) {
            $res = ['dauer_type' => 0]; // or whatever default value makes sense in your context
        }

        $this->view->renderDauerForm($res, $this->yesno, $this->select_block_duration);
    }

    private function lehrdeputatVeranstaltungenAddDeputatPost(): void
    {

        global $request;

        if (!empty($request['db']['lehrverpflichteter']) and !empty($request['db']['percentage']) and !empty($request['db']['lvid'])) {
            $checksum_query = $this->model->getSumOfPercentageByLvId($request['db']['lvid']);
            $checksum = null;
            if ($checksum_query instanceof mysqli_result) {
                $checksum = $checksum_query->fetch_assoc();
            }

            $sum = 0.0;
            if (is_array($checksum) && isset($checksum['sum'])) {
                $sum = (float) $checksum['sum'];
            }

            $perc = $request['db']['percentage'] / 100;
            $total = $perc + $sum;

            if ($total > 1) {
                $this->view->renderNotExceed100Alert();
            } else {
                $this->model->insertLvUser($request['db']['lehrverpflichteter'], $request['db']['lvid'], $perc, $this->userdata['id']);
            }
        } else {
            $this->view->renderFillCorrectlyAlert();
        }
        $check_submit_query = $this->model->checkSubmitStatus($this->userdata['org'], $this->get_round);

        $check_submit = 0;
        if ($check_submit_query instanceof mysqli_result) {
            $check_submit = $check_submit_query->num_rows;
        }
        $deputat_va = $this->model->getDeputatVaData($this->get_round, $this->userdata['org'], $request['db']['lvid']);
        $lv_usrs = $this->model->getLvUserData($request['db']['lvid']);

        /**
         * @var array<int, array{id: int, firstname: string, lastname: string, percentage: float}> $lv_usrs
         * @var array{id: int, title: string, type: string, sws: float} $deputat_va
         */
        $this->view->renderDeputatUserInfo($lv_usrs, $deputat_va, $this->lv_category, (int) $check_submit);

        $total_percentage = $this->model->getTotalPercentage((int)$request['db']['lvid']);
        $is_full = false;
        if (is_array($total_percentage) && array_key_exists('total', $total_percentage)) {
            $is_full = ($total_percentage['total'] !== null && $total_percentage['total'] >= 1);
        }

        if ($check_submit == 0 && !$is_full) {
            $this->view->renderAddDeputatButton($request['db']['lvid']);
        }
    }

    private function lehrdeputatVeranstaltungenAddDeputat(): void
    {
        global $request;
        $check_user_req = $this->model->getActiveDeputatUsers((int) $request['db']['deputatround'], $this->userdata['org']);
        $checksum_query = $this->model->getLvUserChecksum((int) $request['db']['lvid']);

        $checksum = null;
        if ($checksum_query instanceof mysqli_result) {
            $checksum = $checksum_query->fetch_assoc();
        }

        $sum = isset($checksum['sum']) && is_numeric($checksum['sum']) ? (float) $checksum['sum'] : 0.0;

        $rem_perc = round((1 - $sum) * 100);

        if ($rem_perc == 0) {
            $this->view->renderExceedLimitAlert();
        } else {

            $this->view->renderAddDeputatForm($this->url);
            if ($check_user_req instanceof mysqli_result) {
                while ($lv_user = $check_user_req->fetch_assoc()) {
                    $check_lv_user_query = $this->model->getLvUserByUserId((int) $lv_user['id'], (int) $request['db']['lvid']);
                    $check_lv_user = 0;
                    if ($check_lv_user_query instanceof mysqli_result) {
                        $check_lv_user = $check_lv_user_query->num_rows;
                    }
                    if ($check_lv_user == 0) {
                        $this->view->renderLehrverpflichteterOption($lv_user);
                    }
                }
            }

            $this->view->renderAddDeputatFormEnd($rem_perc);
        }
    }

    private function lehrdeputatVeranstaltungenEditDeputat(): void
    {
        global $request;

        ob_start();
        $check_user_req = $this->model->getLvUserDetails((int) $request['db']['ldid']);
        $lv_user = null;
        if ($check_user_req instanceof mysqli_result) {
            $lv_user = $check_user_req->fetch_assoc();
        }
        $checksum_query = $this->model->getChecksumForLvUser((int) $request['db']['lvid'], (int) $request['db']['ldid']);
        $checksum = null;
        if ($checksum_query instanceof mysqli_result) {
            $checksum = $checksum_query->fetch_assoc();
        }
        if (isset($checksum['sum'])) {
            $max_perc = round((1 - (float)$checksum['sum']) * 100);
        } else {
            $max_perc = 0;
        }
        /**
         * @var array<string, string> $lv_user
         */
        $this->view->renderEditDeputatForm($request, $lv_user, $max_perc);
        ob_end_flush();
        exit();

    }

    private function lehrdeputatVeranstaltungenEditDeputatPost(): void
    {
        global $request;

        ob_start();
        if (!empty($request['db']['percentage']) and !empty($request['db']['lvid']) and !empty($request['db']['ldid'])) {
            $checksum_query = $this->model->getChecksumForLvUser((int) $request['db']['lvid'], (int) $request['db']['ldid']);
            $checksum = null;
            if ($checksum_query instanceof mysqli_result) {
                $checksum = $checksum_query->fetch_assoc();
            }

            $perc = $request['db']['percentage'] / 100;
            $sum = isset($checksum['sum']) ? (float)$checksum['sum'] : 0;
            $total = $perc + $sum;

            if ($total > 1) {
                $this->view->renderNotExceed100Alert();
            } else {
                $this->model->updateLvUserPercentage($request['db']['ldid'], $perc, $this->userdata['id']);
            }
        } else {
            $this->view->renderFillCorrectlyAlert();
        }

        $check_submit = $this->model->checkSubmission((int) $this->userdata['org'], (int) $this->get_round);
        $deputat_va = $this->model->getDeputatVa((int) $this->userdata['org'], (int) $this->get_round, (int) $request['db']['lvid']);
        $lv_usrs = $this->model->getLvUserData($request['db']['lvid']);

        /**
         * @var array<array{id: int, firstname: string, lastname: string, percentage: float}> $lv_usrs
         * @var array<string, mixed> $deputat_va
         */
        $this->view->renderLehrverpflichteterLine(
            $lv_usrs,
            $deputat_va,
            $check_submit,
            $request['db']['lvid'],
            $this->lv_category
        );

    }

    private function lehrdeputatVeranstaltungenDeleteLvUser(): void
    {
        global $request;
        $check = $this->model->checkDeputatRecord($this->userdata['org'], $request['db']['dep_id']);
        if ($check == 1) {
            $this->model->deactivateLvUser((int) $request['db']['dep_id']);
            $this->view->renderDepCommDelMessage();
            $check_submit = $this->model->checkSubmission((int) $this->userdata['org'], (int) $this->get_round);
            $deputat_va = $this->model->getDeputatVa((int) $this->userdata['org'], (int) $this->get_round, (int) $request['db']['lvid']);
            $lv_usrs = $this->model->getLvUserData($request['db']['lvid']);

            /**
             * @var array<int, array{id: int, firstname: string, lastname: string, percentage: float}> $lv_usrs
             * @var array{id: int, title: string, type: string, sws: float} $deputat_va
             *
             */
            $this->view->renderDeputatUserList($lv_usrs, $deputat_va, $check_submit, $request, $this->lv_category);
        } else {
            $request['sess']['error'] = vars('er_proc_cancel');
        }
    }

    private function lehrdeputatVeranstaltungenOverview(): void
    {
        global $config, $request;
        // Filter lv categories
        $filter_cat = '';
        if (isset($request['get']['filter']) and isset($this->lv_category[$request['get']['filter']])) {
            $filter_cat = "AND v.type='".$request['db']['filter']."'";
        }

        //checkbox for missing_info
        $display_missing_info = isset($request['sess']['display_missing_info']) && $request['sess']['display_missing_info'];
        if (isset($request['get']['display_missing_info'])) {
            if ($request['get']['display_missing_info'] == 'true') {
                $display_missing_info = true;
                $_SESSION['display_missing_info'] = true;
            } else {
                $display_missing_info = false;
                $_SESSION['display_missing_info'] = false;
            }
        }

        $filter_missing_info = '';
        if ($display_missing_info) {
            $filter_missing_info = "AND (v.interdisciplinary IS NULL OR v.sto_vorgesehen IS NULL OR v.block IS NULL OR v.teilnehmer IS NULL)";
        }


        $req_va = $this->model->getFilteredVeranstaltungen($this->userdata['org'], $this->get_round, $filter_cat, $filter_missing_info);
        $check_submit = $this->model->getSubmitEntriesByRound($this->get_round, $this->userdata['org']);

        $config['js'] .= '<script type="text/javascript">
        function adddeputat(lvid)
        {
        if (lvid.length===0)
            {
            document.getElementById("add_deputat_"+lvid).innerHTML="";
            return;
            }
        if (window.XMLHttpRequest)
            {// code for IE7+, Firefox, Chrome, Opera, Safari
            xmlhttp=new XMLHttpRequest();
            }
        else
            {// code for IE6, IE5
            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
            }
        xmlhttp.onreadystatechange=function()
            {
            if (xmlhttp.readyState===4 && xmlhttp.status===200)
                {
                document.getElementById("add_deputat_"+lvid).innerHTML=xmlhttp.responseText;
                }
            }
            xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?adddeputat&lvid="+lvid+"&deputatround='.$this->get_round.'",true);
            xmlhttp.send();
        }

        function editdeputat(lvid, ldid, currentPercentage)
        {
             if (lvid.length===0) {
                document.getElementById("edit_deputat_"+lvid+"_"+ldid).innerHTML="";
                return;
            }
            if (window.XMLHttpRequest) {
                xmlhttp=new XMLHttpRequest();
            }
            else {
                xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
            }
            xmlhttp.onreadystatechange=function() {
                if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                    document.getElementById("deputat_users_"+lvid).innerHTML=xmlhttp.responseText;
                }
            }
            xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?editdeputat&lvid="+lvid+"&ldid="+ldid+"&current="+currentPercentage+"&deputatround='.$this->get_round.'",true);
            xmlhttp.send();
        }

        function editdeputatsubmitform(lvid, ldid) {
            if (lvid.length===0) {
                document.getElementById("deputat_users_"+lvid).innerHTML="";
                return;
            }
            amount=document.getElementById(lvid+"_"+ldid+"_number").value;
            if (window.XMLHttpRequest) {
                xmlhttp=new XMLHttpRequest();
            }
            else {
                xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
            }
            xmlhttp.onreadystatechange=function() {
                if (xmlhttp.readyState===4 && xmlhttp.status===200) {
                    document.getElementById("deputat_users_"+lvid).innerHTML=xmlhttp.responseText;
                }
            }
            xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?editdeputat_post&lvid="+lvid+"&ldid="+ldid+"&percentage="+amount+"&deputatround='.$this->get_round.'",true);
            xmlhttp.send();
        }

        function deldeputat(lvid, ldid)
        {
        if (lvid.length===0)
            {
            document.getElementById("deputat_users_"+lvid).innerHTML="";
            return;
            }
        if (window.XMLHttpRequest)
            {// code for IE7+, Firefox, Chrome, Opera, Safari
            xmlhttp=new XMLHttpRequest();
            }
        else
            {// code for IE6, IE5
            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
            }
        xmlhttp.onreadystatechange=function()
            {
            if (xmlhttp.readyState===4 && xmlhttp.status===200)
                {
                document.getElementById("deputat_users_"+lvid).innerHTML=xmlhttp.responseText;
                }
            }
            xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?del_lv_user&lvid="+lvid+"&dep_id="+ldid+"&deputatround='.$this->get_round.'",true);
            xmlhttp.send();
        }


        function adddeputatsubmitform(lvid, depid, amount)
        {
        if (lvid.length===0)
            {
            document.getElementById("deputat_users_"+lvid).innerHTML="";
            return;
            }
        if (window.XMLHttpRequest)
            {// code for IE7+, Firefox, Chrome, Opera, Safari
            xmlhttp=new XMLHttpRequest();
            }
        else
            {// code for IE6, IE5
            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
            }
        xmlhttp.onreadystatechange=function()
            {
            if (xmlhttp.readyState===4 && xmlhttp.status===200)
                {
                document.getElementById("deputat_users_"+lvid).innerHTML=xmlhttp.responseText;
                }
            }
            xmlhttp.open("GET","'.$this->url.'src/lehrdeputat/lehrdeputat_veranstaltungen.php?adddeputat_post&lvid="+lvid+"&lehrverpflichteter="+depid+"&percentage="+amount+"&deputatround='.$this->get_round.'",true);
            xmlhttp.send();
        }
        
        </script>';


        require_once($this->url_ftp.'templates/top.php');
        $this->view->renderLehrdeputatHeaderSection($this->round, $this->get_round, $check_submit, $display_missing_info, $request, $this->lv_category);

        if ($req_va instanceof mysqli_result) {
            while ($deputat_va	= $req_va->fetch_assoc()) {
                $lv_usr_req = $this->model->getLvUserByVa((int) $deputat_va['id']);

                /**
                 * @var mysqli_result $lv_usr_req
                 */
                $this->view->renderLehrveranstaltungCard($deputat_va, $this->lv_category, $check_submit, $lv_usr_req);
            }
        }

        require_once($this->url_ftp.'templates/bottom.php');
    }
}
