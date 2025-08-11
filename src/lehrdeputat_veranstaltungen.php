<?php

//
//global $db, $time, $url, $url_lang, $userdata, $url_ftp, $request;
//
//const koinon_cms = true;
//
//$access	=	2;
//$rights = 0;
//require_once('includes/global.php');
//
//$filename	=	'lehrdeputat_veranstaltungen';
//$dir		=	'lst_deputat';
//$subdir		=	'ld_erfassung';
//$file_url	=	'Lehrdeputate/Erfassung/Veranstaltungen/';
//$config['box_right'] = content(65);
//
//use App\model\lehrdeputat\LehrdeputatVeranstaltungenModel;
//use App\view\lehrdeputat\LehrdeputatVeranstaltungenView;
//use App\controller\lehrdeputat\LehrdeputatVeranstaltungenController;
//
//require_once('lehrdeputat/model/LehrdeputatVeranstaltungenModel.php');
//require_once('lehrdeputat/view/LehrdeputatVeranstaltungenView.php');
//require_once('lehrdeputat/controller/LehrdeputatVeranstaltungenController.php');
//
//$model = new LehrdeputatVeranstaltungenModel($db);
//$view = new LehrdeputatVeranstaltungenView($model);
//$controller = new LehrdeputatVeranstaltungenController($model, $view, $request);
//
//$controller->handleRequest($request);

///* PREPARE DATA */
//$blockcourse_calc = 8 / 14.5 * 60 / 45;
//$url_TO_import = "https://campus.tum.de/tumonlinej/ws/webservice_v1.0/cdm/organization/courses/xml?token=".TUMONLINE_WEBSERVICE_TOKEN."&orgUnitID=";
////.TUMONLINE_COURSE_ID."&teachingTerm=";
//
//
//# PROP-Rounds
//$prop_round_result	= $db->query("SELECT * FROM lehrdeputat__round WHERE (timestarting IS NULL OR timestarting <= $time) AND timelimit > $time AND active ORDER BY timelimit ASC LIMIT 6");
//
//$prop_round = [];
//while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
//    $prop_round[$prop_round_tmp['id']]['id']	= $prop_round_tmp['id'];
//    $prop_round[$prop_round_tmp['id']]['name']	= $prop_round_tmp['name'];
//    $prop_round[$prop_round_tmp['id']]['sorted_name']	= $prop_round_tmp['sorted_name'];
//    $prop_round[$prop_round_tmp['id']]['timelimit']	= $prop_round_tmp['timelimit'];
//}
//
//
///* SELECT ROUND */
//$round_req  = $db->query("SELECT * FROM lehrdeputat__round WHERE active ORDER BY timelimit DESC, id DESC LIMIT 6");
//$round_max['value'] = 0;
//$round_max['id']    = 0;
//
//$round = [];
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]  = $round_tmp['name'];
//    $deputat_varound[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
//    if ($round_max['value'] < $round_tmp['timelimit']) {
//        $round_max['value']  = $round_tmp['timelimit'];
//        $round_max['id']     = $round_tmp['id'];
//    }
//}
//
//$request['get']['r']	= isset($request['get']['r']) ? (int)$request['get']['r'] : '';
//if (isset($round[(int)$request['get']['r']])) {
//    $get_round  = (int)$request['db']['r'];
//    $_SESSION['deputat_roundselect'] = $get_round;
//} elseif (isset($request['sess']['deputat_roundselect'])) {
//    $get_round = $request['sess']['deputat_roundselect'];
//} else {
//    $get_round  = $round_max['id'];
//}
//
//# Lehrveranstaltungen
//$req_lv_cat	= $db->query("SELECT * FROM lehrdeputat__lv_category WHERE active");
//$lv_cat_plain[0] = vars('preselect_option');
//$lv_category = [];
//while ($lv_cat_tmp	= $req_lv_cat->fetch_assoc()) {
//    $lv_category[$lv_cat_tmp['id']]['id']		= $lv_cat_tmp['id'];
//    $lv_category[$lv_cat_tmp['id']]['art']	= $lv_cat_tmp['art'];
//    $lv_category[$lv_cat_tmp['id']]['faktor']	= $lv_cat_tmp['faktor'];
//    $lv_category[$lv_cat_tmp['id']]['dauer_type']	= $lv_cat_tmp['dauer_type'];
//    $lv_cat_plain[$lv_cat_tmp['id']] = $lv_cat_tmp['art'];
//    $to_cats = explode(',', (string) $lv_cat_tmp['tumonline_short']);
//    foreach ($to_cats as $tocat) {
//        $lv_cat_to[$tocat] = $lv_cat_tmp['id'];
//    }
//}
//$yesno = [-1 => vars('preselect_option'), 1 => 'Ja', 2 => 'Nein'];
//$select_block_duration[-1] = vars('preselect_option');
//for ($i = 1;$i <= 20;$i++) {
//    $select_block_duration[] = $i / 2;
//    $block_duration_options[] = $i / 2;
//}
//
//$js_category_select = '<script>function selectcategory(str) {
//                if (str.length===0) {
//                    return;
//                }
//                if (window.XMLHttpRequest) {
//                    // code for IE7+, Firefox, Chrome, Opera, Safari
//                    xmlhttp=new XMLHttpRequest();
//                } else { // code for IE6, IE5
//                    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
//                }
//                xmlhttp.onreadystatechange=function() {
//                    if (xmlhttp.readyState===4 && xmlhttp.status===200) {
//                        document.getElementById("lv_dauer_type").innerHTML=xmlhttp.responseText;
//                    }
//                };
//                xmlhttp.open("GET","' .$url.'src/lehrdeputat_veranstaltungen.php?add_deputatlv_type="+str,true);
//                xmlhttp.send();
//            }
//            function blockcheck(str) {
//                if (str.length===0) {
//                    return;
//                }
//                if (window.XMLHttpRequest) {
//                    // code for IE7+, Firefox, Chrome, Opera, Safari
//                    xmlhttp=new XMLHttpRequest();
//                } else { // code for IE6, IE5
//                    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
//                }
//                xmlhttp.onreadystatechange=function() {
//                    if (xmlhttp.readyState===4 && xmlhttp.status===200) {
//                        document.getElementById("lv_dauer_type").innerHTML=xmlhttp.responseText;
//                    }
//                };
//                xmlhttp.open("GET","'.$url.'src/lehrdeputat_veranstaltungen.php?add_deputatlv_block="+str,true);
//                xmlhttp.send();
//            }
//            function triangle_mark(str) {
//                if (str.length===0) {
//                    return;
//                }
//                if (window.XMLHttpRequest) {
//                    // code for IE7+, Firefox, Chrome, Opera, Safari
//                    xmlhttp=new XMLHttpRequest();
//                } else { // code for IE6, IE5
//                    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
//                }
//                xmlhttp.onreadystatechange=function() {
//                    if (xmlhttp.readyState===4 && xmlhttp.status===200) {
//                        // retrieve the id, which is interdisziplinaer or sto_vorgesehen or lehrveranstaltung_teilnehmer
//                        id_str = str.replace(/[0-9]/g, "");
//                        document.getElementById(id_str).innerHTML=xmlhttp.responseText;
//                    }
//                };
//                xmlhttp.open("GET","'.$url.'src/lehrdeputat_veranstaltungen.php?change_mark_status="+str,true);
//                xmlhttp.send();
//            }
//            </script>';



//if (isset($request['get']['del'])) {
//    $deputat_va_req =	$db->query("SELECT v.title, v.sws FROM lehrdeputat__veranstaltungen as v WHERE v.id='".$request['db']['del']."' AND v.active AND v.lehrstuhl_id='".$userdata['org']."'");
//    if ($deputat_va_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang.$file_url);
//    } else {
//        $check_lvusr = $db->query("SELECT * FROM lehrdeputat__lv_user WHERE active AND lv_id='".$request['db']['del']."'");
//        if ($check_lvusr->num_rows) {
//            $_SESSION['error'] = vars('er_del_person');
//            redirect($url_lang.$file_url);
//        } else {
//            $del_lv = new PolyForm();
//            $deputat_va	= $deputat_va_req->fetch_assoc();
//            echo content(202);
//            echo '<h2>'.vars('del_event').'</h2>';
//            echo '<p>'.vars('should_event').' <strong>"'.$deputat_va['title'].' ('.$deputat_va['sws'].' SWS)"</strong> '.vars('confirm_delete').'</p>';
//
//            $del_lv->initialize($url_lang.$file_url.'LV_loeschen/'.$request['db']['del'], 'deleted');
//            $del_lv->transact(vars('delete'), $url_lang.$file_url);
//
//            if ($del_lv->isFilled()) {
//                $db->query("UPDATE lehrdeputat__veranstaltungen SET active=0 WHERE id='".$request['db']['del']."' AND lehrstuhl_id='".$userdata['org']."'");
//                $db->query("UPDATE lehrdeputat__lv_user SET active=0 WHERE lv_id='".$request['db']['del']."'");
//                $_SESSION['success']	=	''.vars('suc_event_deleted').'';
//                redirect($url_lang.$file_url);
//            }
//        }
//    }
//}
//
//
//if (isset($request['get']['edit'])) {
//
//    $deputat_va_req = $db->query("SELECT * FROM lehrdeputat__veranstaltungen as v WHERE v.id='" . $request['db']['edit'] . "' AND v.active AND v.lehrstuhl_id='" . $userdata['org'] . "'");
//    if ($deputat_va_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    } else {
//        $deputat_va = $deputat_va_req->fetch_assoc();
//        if (is_null($deputat_va['interdisciplinary'])) {
//            $deputat_va['interdisciplinary'] = -1;
//        } else {
//            $deputat_va['interdisciplinary'] = $deputat_va['interdisciplinary'] == 1 ? 1 : 2;
//        }
//        if (is_null($deputat_va['sto_vorgesehen'])) {
//            $deputat_va['sto_vorgesehen'] = -1;
//        } else {
//            $deputat_va['sto_vorgesehen'] = $deputat_va['sto_vorgesehen'] == 1 ? 1 : 2;
//        }
//        if (is_null($deputat_va['block'])) {
//            $deputat_va['block'] = -1;
//        } else {
//            $deputat_va['block'] = $deputat_va['block'] == 1 ? 1 : 2;
//        }
//
//        $request['post']['blockveranstaltung'] ??= $deputat_va['block'];
//        if ($request['post']['blockveranstaltung'] == 1) {
//            $res_excursion_query = $db->query("SELECT dauer_type FROM lehrdeputat__lv_category WHERE id='" . $deputat_va['type'] . "' AND active");
//            $res_excursion = $res_excursion_query->fetch_assoc();
//            if ($res_excursion['dauer_type'] == 2) {
//                $swstoblock = $deputat_va['sws'] / 8 * 14.5;
//            } else {
//                $swstoblock = $deputat_va['sws'] / $blockcourse_calc;
//            }
//            $closest = null;
//            $closest_key = null;
//            foreach ($block_duration_options as $key => $item) {
//                //var_dump($swstoblock, $closest, $item);
//                if ($closest === null or abs($swstoblock - $closest) > abs($item - $swstoblock)) {
//                    $closest = $item;
//                    $closest_key = $key;
//                }
//            }
//        }
//
//        //        $fields	= ['lv_category', 'lv_number', 'lehrveranstaltung_teilnehmer', 'lehrveranstaltung', 'interdisziplinaer', 'sto_vorgesehen', 'blockveranstaltung', 'lv_dauer', 'veranstaltungsstunden', 'anrechenbar_luvf', 'comments'];
//        //        foreach ($fields as $tmp_arr) {
//        //            $request['post'][$tmp_arr] ??= '';
//        //        }
//        //        $request['post']['lv_number'] ??= $deputat_va['lvnr'];
//
//
//        $config['js'] = $js_category_select;
//
//        $empty_validation = function ($value) {
//            if (empty($value)) {
//                return vars('enter_valid_data');
//            }
//            return 0;
//        };
//
//        $lv_number_validation = function ($value) {
//            $value = trim((string) $value);
//            if ($value === '') {
//                return vars('enter_valid_data');
//            }
//            if (strlen($value) > 20) {
//                return vars('exceed_range_20');
//            }
//            if (!preg_match('/^[a-zA-Z0-9]+$/', $value)) {
//                return vars('enter_valid_data');
//            }
//            return 0;
//        };
//
//        $boolean_validation = function ($value) {
//            if (empty($value) ||  $value == -1) {
//                return vars('enter_valid_data');
//            }
//            return 0;
//        };
//
//        $lv_dauer_validation = function ($value) use ($request) {
//            if ((empty($value) and $request['post']['lv_dauer_type'] != 2) or ($value == -1 and $request['post']['lv_dauer_type'] == 2)) {
//                return vars('enter_valid_data');
//            }
//            return 0;
//        };
//
//        $sws_validation = function ($value) {
//            if (empty(trim((string) $value))) {
//                return vars('enter_valid_data');
//            }
//            $cleanedInput = trim(str_replace(',', '', $value));
//            // Validate with regex for DECIMAL(5,2) (positive only)
//            if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $cleanedInput)) {
//                return vars('invalid_data');
//            }
//            return 0;
//        };
//
//        $participant_validation = function ($value) {
//            $value = trim((string) $value);
//            if ($value === '') {
//                return vars('enter_valid_data');
//            }
//            if (strlen($value) > 10) {
//                return vars('exceed_range_10');
//            }
//            if (!preg_match('/^\d+$/', $value)) {
//                return vars('enter_valid_data');
//            }
//            return 0;
//        };
//
//
//        $add_lv = new PolyForm();
//        echo content(202);
//        echo '<h2 class="mb-4">' . vars('edit_event') . '</h2>';
//        $add_lv->initialize($url_lang.$file_url.'LV_bearbeiten/'.$request['db']['edit'], 'edited');
//        $add_lv->add((new FormField('lehrveranstaltung'))->setDefaultValue($deputat_va['title'])->setValidation($empty_validation));
//        $add_lv->add((new FormField('lv_number'))->setDefaultValue($deputat_va['lvnr'] ?? '')->setValidation($lv_number_validation));
//        $add_lv->add((new Select('lv_category', $lv_cat_plain, false, false, 'selectcategory(this.value)'))->setDefaultValue($deputat_va['type'])->setValidation($boolean_validation));
//
//
//        //   echo '<div id="lv_dauer_type" class="row" style="margin: 0 -10px 0 -5px !important;">';
//        echo '<div id="lv_dauer_type">';
//
//        if ($request['post']['blockveranstaltung'] == 1) {
//            echo '<div class="row">';
//            $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($deputat_va['block'])->setValidation($boolean_validation)->setHelpText(vars('is_block_event')));
//            echo '</div>';
//            echo '<div class="row">';
//            $add_lv->input_hidden('lv_dauer_type', 2);
//            echo '</div>';
//            echo '<div class="row">';
//            $add_lv->add((new Select('lv_dauer', $select_block_duration))->setDefaultValue($closest_key)->setValidation($lv_dauer_validation)->setHelpText('Tage'));
//            echo '</div>';
//            echo '<div class="col-md-2">';
//            echo '</div>';
//        } elseif ($request['post']['blockveranstaltung'] == 2) {
//            echo '<div class="row">';
//            $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($deputat_va['block'])->setValidation($boolean_validation)->setHelpText(vars('is_block_event')));
//            echo '</div>';
//            echo '<div class="row">';
//            $add_lv->input_hidden('lv_dauer_type', 1);
//            echo '</div>';
//            echo '<div class="row">';
//            $add_lv->add((new FormField('lv_dauer'))->setDefaultValue($deputat_va['sws'])->setSize('col-md-6')->setInputAddon('SWS')->setValidation($sws_validation));
//            echo '</div>';
//        } elseif ($request['post']['blockveranstaltung'] == -1) {
//            echo '<div class="row">';
//            $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($deputat_va['block'])->setSize('col-sm-3')->setValidation($boolean_validation)->setHelpText('<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>'. '  '. vars('is_block_event')));
//            echo '</div>';
//            echo '<div class="row">';
//            $add_lv->input_hidden('lv_dauer_type', -1);
//            echo '</div>';
//            echo '<div class="row">';
//            $add_lv->add((new FormField('lv_dauer'))->setDefaultValue($deputat_va['sws'])->setSize('col-md-6')->setInputAddon('SWS')->setValidation($sws_validation));
//            echo '</div>';
//        }
//        echo '<div class="col-md-2">';
//        echo '</div>';
//        echo '</div>';
//
//
//        $add_lv->add((new Select('interdisziplinaer', $yesno, false, false, 'triangle_mark(\'interdisziplinaer\'+this.value)'))->setDefaultValue($deputat_va['interdisciplinary'])->setValidation($boolean_validation)->setHelpText($deputat_va['interdisciplinary'] == -1 ? '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>' : ''));
//        $add_lv->add((new Select('sto_vorgesehen', $yesno, false, false, 'triangle_mark(\'sto_vorgesehen\'+this.value)'))->setDefaultValue($deputat_va['sto_vorgesehen'])->setValidation($boolean_validation)->setHelpText($deputat_va['sto_vorgesehen'] == -1 ? '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>' : ''));
//        $add_lv->add((new FormField('lehrveranstaltung_teilnehmer'))->setDefaultValue($deputat_va['teilnehmer'])->setValidation($participant_validation)->setHelpText($deputat_va['teilnehmer'] == '' ? '<span id="helpBlock" class="form-text text-muted">'. '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>' .'</span>' : ''));
//        $add_lv->add((new TextArea('comments'))->setDefaultValue($deputat_va['comments'])->setHelpText('(optional)')->setRequired(false));
//        $add_lv->transact(vars('edit'), $url_lang.$file_url);
//
//        if ($add_lv->isFilled()) {
//            // Check for Exkursion (DB dauer_type=2) as this gets calculated as 60min
//            $res_excursion_query = $db->query("SELECT dauer_type FROM lehrdeputat__lv_category WHERE id='".$request['db']['lv_category']."' AND active");
//            $res_excursion = $res_excursion_query->fetch_assoc();
//            if ($request['post']['lv_dauer_type'] == "2" and $res_excursion['dauer_type'] == 1) {
//                $request['db']['lv_dauer'] = $select_block_duration[$request['db']['lv_dauer']] * $blockcourse_calc;
//            } elseif ($request['post']['lv_dauer_type'] == "2" and $res_excursion['dauer_type'] == 2) {
//                $request['db']['lv_dauer'] = $select_block_duration[$request['db']['lv_dauer']] * 8 / 14.5;
//            }
//            # convert from $yesno to 0/1
//            $request['db']['interdisziplinaer'] = $request['db']['interdisziplinaer'] == 2 ? 0 : 1;
//            $request['db']['sto_vorgesehen'] = $request['db']['sto_vorgesehen'] == 2 ? 0 : 1;
//            $request['db']['blockveranstaltung'] = $request['db']['blockveranstaltung'] == 2 ? 0 : 1;
//            $request['db']['lv_dauer'] = str_replace(',', '.', $request['db']['lv_dauer']);
//
//
//            $db->query("UPDATE lehrdeputat__veranstaltungen SET
//                    change_history = (
//                        case when change_history is null or change_history='' or change_history LIKE 'Copy from%' then
//                            (case when
//                                title != '".$request['db']['lehrveranstaltung']."'
//                                or lvnr != '".$request['db']['lv_number']."'
//                                or type != '".$request['db']['lv_category']."'
//                                or block != '".$request['db']['blockveranstaltung']."'
//                                or block is null
//                                or sws != '".$request['db']['lv_dauer']."'
//                                or interdisciplinary != '".$request['db']['interdisziplinaer']."'
//                                or interdisciplinary is null
//                                or sto_vorgesehen != '".$request['db']['sto_vorgesehen']."'
//                                or sto_vorgesehen is null
//                                or teilnehmer != '".$request['db']['lehrveranstaltung_teilnehmer']."'
//                                or teilnehmer is null
//                                or comments != '".$request['db']['comments']."' then
//                            concat(
//                                'title=', title,
//                                '&lvnr=', lvnr,
//                                '&type=', type,
//                                '&block=', (case when block is null or block='' then 'newly added' else block end),
//                                '&sws=', sws,
//                                '&interdisciplinary=', (case when interdisciplinary is null or interdisciplinary='' then 'newly added' else interdisciplinary end),
//                                '&sto_vorgesehen=', (case when sto_vorgesehen is null or sto_vorgesehen='' then 'newly added' else sto_vorgesehen end),
//                                '&teilnehmer=', (case when teilnehmer is null or teilnehmer='' then 'newly added' else teilnehmer end),
//                                '&comments=', (case when comments is null or comments='' then 'newly added' else comments end)
//                                )
//                            else ''
//                            end)
//                        else change_history
//                        end
//                    ),
//                    title='".$request['db']['lehrveranstaltung']."',
//                    lvnr='".$request['db']['lv_number']."',
//                    type='".$request['db']['lv_category']."',
//                    block='".$request['db']['blockveranstaltung']."',
//                    sws='".$request['db']['lv_dauer']."',
//                    interdisciplinary='".$request['db']['interdisziplinaer']."',
//                    sto_vorgesehen='".$request['db']['sto_vorgesehen']."',
//                    teilnehmer='".$request['db']['lehrveranstaltung_teilnehmer']."',
//                    comments='".$request['db']['comments']."',
//                    edit='".$userdata['id']."',
//                    timestamp='".$time."'
//                WHERE id='".$request['db']['edit']."' AND lehrstuhl_id='".$userdata['org']."'");
//            $_SESSION['success']	=	vars('suc_event_proc');
//            redirect($url_lang.$file_url);
//
//        }
//    }
//}
//
//
//if (isset($request['get']['copy'])) {
//    if ($prop_round_result->num_rows == 0) {
//        require_once($url_ftp.'templates/top.php');
//        echo vars('no_deputat_round');
//        require_once($url_ftp.'templates/bottom.php');
//    } else {
//        $round	= isset($request['get']['r']) ? (int)$request['get']['r'] : 0;
//        $all_round_req = $db->query("SELECT * FROM lehrdeputat__round WHERE active ORDER BY timelimit DESC LIMIT 6");
//        while ($all_round_sql = $all_round_req->fetch_assoc()) {
//            $all_rounds[$all_round_sql['id']] = $all_round_sql['name'];
//        }
//        foreach ($prop_round as $prop) {
//            $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$prop['id']."' AND lehrstuhl_id='".$userdata['org']."'");
//            $check_submit = $check_submit_query->num_rows;
//            if ($check_submit == 0) {
//                $rounds_not_submitted[$prop['id']] = $prop['name'];
//            }
//        }
//
//        $copy_from_validation = function ($value) use ($db, $userdata) {
//            $check_user_req	= $db->query("SELECT u.id, l.lehrverpflichtung, u.firstname, u.lastname FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE l.active AND  l.round_id='".$value."' AND l.lehrstuhl_id='".$userdata['org']."'");
//            if ($check_user_req->num_rows < 1) {
//                return vars('er_comp_stp1');
//            }
//            $source_req = $db->query("SELECT l.id, l.type, l.title, l.interdisciplinary, l.sto_vorgesehen, l.sws, l.block, l.teilnehmer, l.comments, c.art FROM lehrdeputat__veranstaltungen l JOIN lehrdeputat__lv_category c ON l.type=c.id WHERE l.active AND l.round_id='".$value."' AND l.lehrstuhl_id='".$userdata['org']."'");
//            if ($source_req->num_rows < 1) {
//                return vars('no_event_semester');
//            }
//            return 0;
//        };
//
//        $verpfl_copy = new PolyForm();
//        echo content(202);
//        echo '<h2>'.vars('copy_courses_TL').'</h2>';
//        echo '<p>'.vars('sel_copy_sem').':</p>';
//
//        $verpfl_copy->initialize($url_lang.$file_url.'kopieren', 'sent');
//        $verpfl_copy->add((new Select('copy_from', $all_rounds))->setValidation($copy_from_validation));
//        $verpfl_copy->add((new Select('copy_to', $rounds_not_submitted)));
//        $verpfl_copy->transact(vars('continue'), $url_lang.$file_url);
//
//        if ($verpfl_copy->isFilled()) {
//            $source_req = $db->query("SELECT l.id, l.type, l.title, l.interdisciplinary, l.sto_vorgesehen, l.sws, l.block, l.teilnehmer, l.comments, c.art FROM lehrdeputat__veranstaltungen l JOIN lehrdeputat__lv_category c ON l.type=c.id WHERE l.active AND l.round_id='".$request['db']['copy_from']."' AND l.lehrstuhl_id='".$userdata['org']."'");
//            if ($source_req->num_rows > 0) {
//                while ($source = $source_req->fetch_assoc()) {
//                    $copy_verpflichtete[$source['id']] = $source['title'].' ('.$source['sws'].' SWS - '.$source['art'].')';
//                }
//
//                $verpfl_copy2 = new PolyForm();
//                echo content(202);
//                echo '<h2>'.vars('copy_courses_TL').'</h2>';
//                echo '<p><strong>'.vars('sel_copy_sem').':</strong></p>';
//                echo '<p>'.$all_rounds[$request['post']['copy_from']].' -> '.$all_rounds[$request['post']['copy_to']].'</p>';
//
//                $verpfl_copy2->initialize($url_lang.$file_url.'kopieren', 'sent_2');
//                $verpfl_copy2->input_hidden('csrf_token_sent', $request['db']['csrf_token_sent']);
//                $verpfl_copy2->input_hidden('sent', true);
//                $verpfl_copy2->input_hidden('copy_approval', 'true');
//                $verpfl_copy2->input_hidden('copy_from', $request['db']['copy_from']);
//                $verpfl_copy2->input_hidden('copy_to', $request['db']['copy_to']);
//
//                $empty_validation = function ($value) {
//                    if (empty($value)) {
//                        return  vars('er_sel_one_crs');
//                    }
//                    return 0;
//                };
//
//                $verpfl_copy2->add((new MultiCheckbox('copy_id', $copy_verpflichtete))->setValidation($empty_validation));
//                $verpfl_copy2->transact(vars('lehrdeputat_copy_obligor'), $url_lang.$file_url);
//
//                if ($verpfl_copy2->isFilled()) {
//                    foreach ($request['post']['copy_id'] as $copyid) {
//                        $copy_lv_req = $db->query("SELECT * FROM lehrdeputat__veranstaltungen WHERE id='".$copyid."' AND active AND lehrstuhl_id='".$userdata['org']."' AND round_id='".$request['db']['copy_from']."'");
//
//                        if ($copy_lv_req->num_rows == 1) {
//                            $copy_lvs = $copy_lv_req->fetch_assoc();
//                            # recalc sws for old block calculation
//                            if ($copy_lvs['old_block_calc'] == 1 and $copy_lvs['block'] == 1) {
//                                $copy_lvs['sws'] = $copy_lvs['sws'] * 60 / 45;
//                            }
//                            $db->query("INSERT INTO lehrdeputat__veranstaltungen SET lehrstuhl_id='".$copy_lvs['lehrstuhl_id']."',
//                                                                                lvnr='".$copy_lvs['lvnr']."',
//                                                                                round_id='".$request['db']['copy_to']."',
//                                                                                type='".$copy_lvs['type']."',
//                                                                                title='".$copy_lvs['title']."',
//                                                                                interdisciplinary='".$copy_lvs['interdisciplinary']."',
//                                                                                sto_vorgesehen='".$copy_lvs['sto_vorgesehen']."',
//                                                                                sws='".$copy_lvs['sws']."',
//                                                                                block='".$copy_lvs['block']."',
//                                                                                teilnehmer='".$copy_lvs['teilnehmer']."',
//                                                                                comments='".$copy_lvs['comments']."',
//                                                                                edit='".$userdata['id']."',
//                                                                                timestamp='".$time."',
//                                                                                change_history='Copy from " . $copyid . "'");
//                        }
//                    }
//                    $_SESSION['success'] = vars('lehrdeputat_copied');
//                    redirect($url_lang.$file_url);
//                }
//            }
//        }
//    }
//}
//
//
//if (isset($request['get']['add'])) {
//    if ($prop_round_result->num_rows == 0) {
//        require_once($url_ftp.'templates/top.php');
//        echo vars('no_deputat_round');
//        require_once($url_ftp.'templates/bottom.php');
//    } else {
//        $round	= isset($request['get']['r']) ? (int)$request['get']['r'] : 0;
//
//        if ($round > 0) {
//            if (!isset($prop_round[$round])) {
//                unset($request['get']['r']);
//                $round = 0;
//            } else {
//
//                $check_user_req	= $db->query("SELECT u.id, l.lehrverpflichtung, u.firstname, u.lastname FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE l.active AND  l.round_id='".$round."' AND l.lehrstuhl_id='".$userdata['org']."'");
//                if ($check_user_req->num_rows < 1) {
//                    $_SESSION['error'] = vars('lehrdeputat_no_obligors');
//                    redirect($url_lang.'Lehrdeputate/Erfassung/Verpflichtete');
//                }
//
//                /* PREPARE FIELDS */
//                $fields	= ['lv_category', 'lv_number', 'lehrveranstaltung_teilnehmer', 'lehrveranstaltung', 'interdisziplinaer', 'sto_vorgesehen', 'blockveranstaltung', 'lv_dauer', 'veranstaltungsstunden', 'anrechenbar_luvf', 'comments'];
//                foreach ($fields as $tmp_arr) {
//                    $request['post'][$tmp_arr] ??= '';
//                }
//
//
//                $config['js'] = $js_category_select;
//
//                $add_lv = new PolyForm();
//                echo content(202);
//                echo '<h2>'.vars('reg_event').'</h2>';
//                $add_lv->initialize($url_lang.$file_url.'neue_LV/'.$round, 'apply');
//
//                $empty_validation = function ($value) {
//                    if (empty($value)) {
//                        return vars('enter_valid_data');
//                    }
//                    return 0;
//                };
//
//
//                $lv_number_validation = function ($value) {
//                    $value = trim((string) $value);
//                    if ($value === '') {
//                        return vars('enter_valid_data');
//                    }
//                    if (strlen($value) > 20) {
//                        return vars('exceed_range_20');
//                    }
//                    if (!preg_match('/^[a-zA-Z0-9]+$/', $value)) {
//                        return vars('enter_valid_data');
//                    }
//                    return 0;
//                };
//
//
//                $boolean_validation = function ($value) {
//                    if (empty($value) ||  $value == -1) {
//                        return vars('enter_valid_data');
//                    }
//                    return 0;
//                };
//
//                $lv_dauer_validation = function ($value) use ($request) {
//                    if ((empty($value) and $request['post']['lv_dauer_type'] != 2) or ($value == -1 and $request['post']['lv_dauer_type'] == 2)) {
//                        return vars('enter_valid_data');
//                    }
//                    return 0;
//                };
//
//                $sws_validation = function ($value) {
//                    if (empty(trim((string) $value))) {
//                        return vars('enter_valid_data');
//                    }
//                    $cleanedInput = trim(str_replace(',', '', $value));
//                    if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $cleanedInput)) {
//                        return vars('invalid_data');
//                    }
//                    return 0;
//                };
//
//                $participant_validation = function ($value) {
//                    $value = trim((string) $value);
//                    if ($value === '') {
//                        return vars('enter_valid_data');
//                    }
//                    if (strlen($value) > 10) {
//                        return vars('exceed_range_10');
//                    }
//                    if (!preg_match('/^\d+$/', $value)) {
//                        return vars('enter_valid_data');
//                    }
//                    return 0;
//                };
//
//                $add_lv->add((new FormField('lehrveranstaltung'))->setDefaultValue($request['post']['lehrveranstaltung'])->setValidation($empty_validation));
//                $add_lv->add((new FormField('lv_number'))->setDefaultValue($request['post']['lv_number'])->setValidation($lv_number_validation));
//                $add_lv->add((new Select('lv_category', $lv_cat_plain, false, false, 'selectcategory(this.value)'))->setDefaultValue($request['post']['lv_category'])->setValidation($boolean_validation));
//
//                echo '<div id="lv_dauer_type">';
//                if ($request['post']['blockveranstaltung'] == 1) {
//                    echo '<div class="row">';
//                    $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($request['post']['blockveranstaltung'])->setValidation($boolean_validation)->setSize('col-md-6')->setHelpText('Handelt es sich um eine Blockveranstaltung?'));
//                    echo '</div>';
//                    $add_lv->input_hidden('lv_dauer_type', 2);
//                    echo '<div class="row">';
//                    $add_lv->add((new Select('lv_dauer', $select_block_duration))->setDefaultValue($request['post']['lv_dauer'])->setValidation($lv_dauer_validation)->setSize('col-md-6')->setHelpText('Tage'));
//                    echo '</div>';
//                    echo '<div class="col-md-2">';
//                    echo '</div>';
//                } else {
//                    echo '<div class="row">';
//                    $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($request['post']['blockveranstaltung'])->setValidation($boolean_validation)->setSize('col-md-6')->setHelpText('Handelt es sich um eine Blockveranstaltung?'));
//                    echo '</div>';
//                    $add_lv->input_hidden('lv_dauer_type', 1);
//                    echo '<div class="row">';
//                    $add_lv->add((new FormField('lv_dauer'))->setDefaultValue($request['post']['lv_dauer'])->setValidation($sws_validation)->setSize('col-md-6')->setInputAddon('SWS'));
//                    echo '</div>';
//                    echo '<div class="col-md-2">';
//                    echo '</div>';
//                }
//                echo '</div>';
//
//                $add_lv->add((new Select('interdisziplinaer', $yesno))->setDefaultValue($request['post']['interdisziplinaer'])->setValidation($boolean_validation));
//                $add_lv->add((new Select('sto_vorgesehen', $yesno))->setDefaultValue($request['post']['sto_vorgesehen'])->setValidation($boolean_validation));
//                $add_lv->add((new FormField('lehrveranstaltung_teilnehmer'))->setDefaultValue($request['post']['lehrveranstaltung_teilnehmer'])->setValidation($participant_validation));
//                $add_lv->add((new TextArea('comments'))->setDefaultValue($request['post']['comments'])->setHelpText('(optional)')->setRequired(false));
//                $add_lv->transact(vars('submit'), $url_lang.$file_url.'?r='.$round);
//
//                if ($add_lv->isFilled()) {
//                    // Check for Exkursion (DB dauer_type=2) as this gets calculated as 60min
//                    $res_excursion_query = $db->query("SELECT dauer_type FROM lehrdeputat__lv_category WHERE id='".$request['db']['lv_category']."' AND active");
//                    $res_excursion = $res_excursion_query->fetch_assoc();
//
//
//                    if ($request['post']['lv_dauer_type'] == "2" and $res_excursion['dauer_type'] == 1) {
//                        $request['db']['lv_dauer'] = $select_block_duration[$request['db']['lv_dauer']] * $blockcourse_calc;
//                    } elseif ($request['post']['lv_dauer_type'] == "2" and $res_excursion['dauer_type'] == 2) {
//                        $request['db']['lv_dauer'] = $select_block_duration[$request['db']['lv_dauer']] * 8 / 14.5;
//                    }
//
//                    # convert from $yesno to 0/1
//                    $request['db']['interdisziplinaer'] = $request['db']['interdisziplinaer'] == 2 ? 0 : 1;
//                    $request['db']['sto_vorgesehen'] = $request['db']['sto_vorgesehen'] == 2 ? 0 : 1;
//                    $request['db']['blockveranstaltung'] = $request['db']['blockveranstaltung'] == 2 ? 0 : 1;
//                    $request['db']['lv_dauer'] = str_replace(',', '.', $request['db']['lv_dauer']);
//
//                    $db->query("INSERT INTO lehrdeputat__veranstaltungen
//                                                                SET
//                                                                    lvnr='".$request['db']['lv_number']."',
//                                                                    lehrstuhl_id='".$userdata['org']."',
//                                                                    round_id='".$round."',
//                                                                    type='".$request['db']['lv_category']."',
//                                                                    title='".$request['db']['lehrveranstaltung']."',
//                                                                    interdisciplinary='".$request['db']['interdisziplinaer']."',
//                                                                    sto_vorgesehen='".$request['db']['sto_vorgesehen']."',
//                                                                    sws='".$request['db']['lv_dauer']."',
//                                                                    block='".$request['db']['blockveranstaltung']."',
//                                                                    teilnehmer='".$request['db']['lehrveranstaltung_teilnehmer']."',
//                                                                    comments='".$request['db']['comments']."',
//                                                                    edit='".$userdata['id']."',
//                                                                    timestamp='".$time."',
//                                                                    change_history='title=newly added&lvnr=newly added&type=newly added&block=newly added&sws=newly added&interdisciplinary=newly added&sto_vorgesehen=newly added&teilnehmer=newly added&comments=newly added'");
//
//                    $_SESSION['success']	= 'Veranstaltung eingetragen';
//                    redirect($url_lang.$file_url.'?r='.$round);
//                }
//
//            } # END ROUND EXISTS
//        } # END ROUND
//
//        if ($round == 0) {
//            require_once($url_ftp.'templates/top.php');
//
//            echo content(202);
//            echo '<h2>'.vars('reg_event').'</h2>';
//
//            echo '<hr>';
//            echo '<p>'.vars('select_deputat_veranstaltung_round').'</p>';
//            echo '<div class="list-group">';
//            foreach ($prop_round as $prop) {
//                $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$prop['id']."' AND lehrstuhl_id='".$userdata['org']."'");
//                $check_submit = $check_submit_query->num_rows;
//                if ($check_submit == 0) {
//                    echo '<a class="list-group-item" href="'.$url_lang.$file_url.'neue_LV/'.$prop['id'].'">';
//                    echo '<h4 class="list-group-item-heading">'.$prop['name'].'</h4>';
//                    echo '<p class="list-group-item-text">'.vars('datepicker').': '.date('d.m.Y H:i', $prop['timelimit']).' Uhr</p>';
//                    echo '</a>';
//                }
//            }
//            echo '</div>';
//
//            require_once($url_ftp.'templates/bottom.php');
//        }	# ENDIF STEP == 0
//    } # END ELSE ROUND AVAILABLE
//}
//
//
//if (isset($request['get']['change_mark_status'])) {
//    echo '<div class="row mb-2">';
//    if (str_contains((string) $request['get']['change_mark_status'], 'interdisziplinaer')) {
//        $status_sel_interdisziplinaer = str_contains((string) $request['get']['change_mark_status'], '1') ? 1 : 2;
//        echo '<div class="row mb-2"><label for="interdisziplinaer" class="col-md-3 col-form-label text-end">'.vars('interdisziplinaer').'</label>';
//        echo '<div class="col-sm-2"><select name="interdisziplinaer" id="interdisziplinaer" class="form-control form-select" onchange="triangle_mark(\'interdisziplinaer\+this.value)">';
//        foreach ($yesno as $key => $value) {
//            echo '<option value="'.$key.'"';
//            if ($key == $status_sel_interdisziplinaer) {
//                echo ' selected';
//            }
//            echo '>'.$value.'</option>';
//        }
//    }
//    // 2. sto_vorgesehen (=According to FPSO)
//    elseif (str_contains((string) $request['get']['change_mark_status'], 'sto_vorgesehen')) {
//        $status_sel_sto_vorgesehen = str_contains((string) $request['get']['change_mark_status'], '1') ? 1 : 2;
//        echo '<div class="row mb-2"><label for="sto_vorgesehen" class="col-md-3 col-form-label text-end">'.vars('sto_vorgesehen').'</label>';
//        echo '<div class="col-sm-2"><select name="sto_vorgesehen" id="sto_vorgesehen" class="form-select" onchange="triangle_mark(\'sto_vorgesehen\'+this.value)">';
//        foreach ($yesno as $key => $value) {
//            echo '<option value="'.$key.'"';
//            if ($key == $status_sel_sto_vorgesehen) {
//                echo ' selected';
//            }
//            echo '>'.$value.'</option>';
//        }
//    }
//    // 3. lehrveranstaltung_teilnehmer (=number of participants)
//    elseif (str_contains((string) $request['get']['change_mark_status'], 'lehrveranstaltung_teilnehmer')) {
//        $teilnehmer_user_input = str_replace("lehrveranstaltung_teilnehmer", "", $request['get']['change_mark_status']);
//        echo '<div class="row mb-2">';
//        echo '<label for="lehrveranstaltung_teilnehmer" class="col-md-3 col-form-label text-end">'.vars('lehrveranstaltung_teilnehmer').'</label>';
//        echo '<div class="col-sm-2"><div class="input-group">';
//        echo '<input type="text" class="form-control" id="lehrveranstaltung_teilnehmer" name="lehrveranstaltung_teilnehmer" value="'.$teilnehmer_user_input.'" onchange="triangle_mark(\'lehrveranstaltung_teilnehmer\'+this.value)" placeholder="'.vars('lehrveranstaltung_teilnehmer').'" />';
//        echo '</div>';
//    }
//    echo '</div></div></div>';
//}
//
//
//
//if (isset($request['get']['add_deputatlv_block'])) {
//    $block_sel = isset($request['get']['add_deputatlv_block']) && $request['get']['add_deputatlv_block'] == 1 ? 1 : 2;
//
//    echo '<div class="row mb-2">';
//    echo '<div class="row mb-2">';
//    echo '<label for="blockveranstaltung" class="col-md-3 col-form-label text-end">' . vars('block_event') . '</label>';
//    echo '<div class="col-md-6">';
//    echo '<select name="blockveranstaltung" id="blockveranstaltung" class="form-select" onchange="blockcheck(this.value)">';
//    foreach ($yesno as $key => $value) {
//        echo '<option value="' . $key . '"';
//        if ($key == $block_sel) {
//            echo ' selected';
//        }
//        echo '>' . $value . '</option>';
//    }
//    echo '</select>';
//    echo '</div>';
//    echo '<div class="col-md-3">';
//    echo '<div class="form-text">' . vars('is_block_event') . '</div>';
//    echo '</div>';
//    echo '</div>';
//    echo '</div>';
//
//    if (isset($request['get']['add_deputatlv_block']) && $request['get']['add_deputatlv_block'] == 1) {
//        echo '<input name="lv_dauer_type" value="2" type="hidden">';
//        echo '<div class="row mb-2">';
//        echo '<div class="row mb-2">';
//        echo '<label for="lv_dauer" class="col-md-3 col-form-label text-end">' . vars('lv_dauer') . '</label>';
//        echo '<div class="col-md-6">';
//        echo '<select name="lv_dauer" id="lv_dauer" class="form-select">';
//        foreach ($select_block_duration as $key => $val) {
//            echo '<option value="' . $key . '">' . $val . '</option>';
//        }
//        echo '</select>';
//        echo '</div>';
//        echo '<div class="col-md-3">';
//        echo '<div class="form-text">' . vars('days') . '</div>';
//        echo '</div>';
//        echo '</div>';
//        echo '</div>';
//    } else {
//        echo '<input type="hidden" name="lv_dauer_type" value="1">';
//        echo '<div class="row mb-2">';
//        echo '<div class="row mb-2">';
//        echo '<label for="lv_dauer" class="col-md-3 col-form-label text-end">' . vars('lv_dauer') . '</label>';
//        echo '<div class="col-md-6">';
//        echo '<div class="input-group">';
//        echo '<input class="form-control" id="lv_dauer" name="lv_dauer" value="" placeholder="Veranstaltungsdauer" type="text">';
//        echo '<div class="input-group-text">SWS</div>';
//        echo '</div>';
//        echo '</div>';
//        echo '</div>';
//        echo '</div>';
//    }
//
//    // $block_sel = $request['get']['add_deputatlv_block'] == 1 ? 1 : 2;
//    // echo '<div class="form-group"><label for="blockveranstaltung" class="col-sm-3 control-label">'.vars('block_event').'</label>';
//    // echo '<div class="col-sm-2"><select name="blockveranstaltung" id="blockveranstaltung" class="form-control" onchange="blockcheck(this.value)">';
//    // foreach($yesno as $key => $value) {
//    //     echo '<option value="'.$key.'"';
//    //     if($key == $block_sel) {
//    //         echo ' selected';
//    //     }
//    //     echo '>'.$value.'</option>';
//    // }
//    // echo '</select></div><span id="helpBlock" class="help-block">'.vars('is_block_event').'</span></div>';
//
//    // if($request['get']['add_deputatlv_block'] == 1) {
//    //     echo '<input name="lv_dauer_type" value="2" type="hidden">';
//    //     echo '<div class="form-group"><label for="lv_dauer" class="col-sm-3 control-label">'.vars('lv_dauer').'</label>';
//    //     echo '<div class="col-sm-2"><select name="lv_dauer" id="lv_dauer" class="form-control">';
//    //     foreach($select_block_duration as $key => $val) {
//    //         echo '<option value="'.$key.'">'.$val.'</option>';
//    //     }
//    //     echo '</select></div><span id="helpBlock" class="help-block">'.vars('days').'</span></div>';
//    // } else {
//    //     echo '<input type="hidden" name="lv_dauer_type" value="1">';
//    //     echo '<div class="form-group"><label for="lv_dauer" class="col-sm-3 control-label">'.vars('lv_dauer').'</label>';
//    //     echo '<div class="col-sm-2"><div class="input-group"><input class="form-control" id="lv_dauer" name="lv_dauer" value="" placeholder="Veranstaltungsdauer" type="text">';
//    //     echo '<div class="input-group-addon">SWS</div></div></div></div>';
//    // }
//}
//
//if (isset($request['get']['add_deputatlv_type'])) {
//    $res_query = $db->query("SELECT dauer_type FROM lehrdeputat__lv_category WHERE id='".$request['db']['add_deputatlv_type']."' AND active");
//    $res = $res_query->fetch_assoc();
//    if ($res) {
//        if ($res['dauer_type'] == 1) {
//            echo '<div class="row mb-2">';
//            echo '<div class="row mb-2">';
//            echo '<label for="blockveranstaltung" class="col-md-3 col-form-label text-end">'.vars('block_event').'</label>';
//            echo '<div class="col-md-6"><select name="blockveranstaltung" id="blockveranstaltung" class="form-select" onchange="blockcheck(this.value)">';
//            foreach ($yesno as $key => $value) {
//                echo '<option value="'.$key.'"';
//                if ($key == 2) {
//                    echo ' selected';
//                }
//                echo '>'.$value.'</option>';
//            }
//            echo '<select name="blockveranstaltung" id="blockveranstaltung" class="form-select" onchange="blockcheck(this.value)">';
//            echo '</div>';
//            echo '</div>';
//            echo '</div>';
//            echo '<input type="hidden" name="lv_dauer_type" value="1">';
//            echo '<div class="row"><div class="row mb-3"><label for="lv_dauer" class="col-md-3 col-form-label text-end">'.vars('lv_dauer').'</label>';
//            echo '<div class="col-md-6"><div class="input-group"><input class="form-control" id="lv_dauer" name="lv_dauer" value="" placeholder="Veranstaltungsdauer" type="text">';
//            echo '<div class="input-group-text">SWS</div></div></div></div>';
//
//        } elseif ($res['dauer_type'] == 2) {
//            echo '<div class="row mb-3 align-items-center"><div class="row mb-2"><label for="blockveranstaltung" class="col-md-3 control-label text-end">'.vars('block_event').'</label>';
//            echo '<div class="col-sm-2"><p class="form-control-static" style="margin-bottom: 0; font-size: 1rem;">Ja</p></div>';
//            echo '<div class="col-md-6">';
//            echo '<div class="form-text">' . vars('is_block_event') . '</div>';
//            echo '</div></div></div>';
//            echo '<script>var sel = document.getElementById(\'blockveranstaltung\'); sel.selectedIndex=1;</script>';
//            echo '<input name="blockveranstaltung" value="1" type="hidden">';
//
//            echo '<input name="lv_dauer_type" value="2" type="hidden">';
//            echo '<div class="row mb-2"><div class="row mb-2"><label for="lv_dauer" class="col-md-3 col-form-label text-end">'.vars('lv_dauer').'</label>';
//            echo '<div class="col-md-6"><select name="lv_dauer" id="lv_dauer" class="form-select">';
//            foreach ($select_block_duration as $key => $val) {
//                echo '<option value="'.$key.'">'.$val.'</option>';
//            }
//            echo '</select></div>';
//            echo '<div class="col-md-3">';
//            echo '<div class="form-text">' . vars('days') . '</div>';
//            echo '</div>';
//        }
//    }
//
//    echo '</table>';
//}
//
//if (isset($request['get']['adddeputat_post'])) {
//    if (!empty($request['db']['lehrverpflichteter']) and !empty($request['db']['percentage']) and !empty($request['db']['lvid'])) {
//        $checksum_query = $db->query("SELECT SUM(percentage) as sum FROM lehrdeputat__lv_user WHERE active AND lv_id='".$request['db']['lvid']."'");
//        $checksum = $checksum_query->fetch_assoc();
//        $perc = $request['db']['percentage'] / 100;
//        $total = $perc + $checksum['sum'];
//
//        if ($total > 1) {
//            echo '<div class="alert alert-danger" role="alert">'.vars('not_exceed_100').'</div>';
//        } else {
//            $db->query("INSERT INTO lehrdeputat__lv_user (`user_id` ,`lv_id` ,`percentage` ,`edit`) VALUES ('".$request['db']['lehrverpflichteter']."', '".$request['db']['lvid']."', '".$perc."', '".$userdata['id']."')");
//        }
//    } else {
//        echo '<div class="alert alert-danger" role="alert">'.vars('fill_correctly').'</div>';
//    }
//
//    $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."'");
//    $check_submit = $check_submit_query->num_rows;
//    $deputat_va_query = $db->query("SELECT v.title, v.type, v.sws, v.id FROM lehrdeputat__veranstaltungen as v WHERE v.active AND v.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$get_round."' AND v.id='".$request['db']['lvid']."' ORDER BY v.type ASC, v.title ASC");
//    $deputat_va	= $deputat_va_query->fetch_assoc();
//    $lv_usr_req = $db->query("SELECT l.id, u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l JOIN user as u ON l.user_id=u.id WHERE l.lv_id='".$request['db']['lvid']."' AND l.active");
//    while ($lv_usr = $lv_usr_req->fetch_assoc()) {
//        $percentage = $lv_usr['percentage'] * 100;
//        $calc_sws = $lv_usr['percentage'] * $deputat_va['sws'] * $lv_category[$deputat_va['type']]['faktor'];
//        echo '<p>'.$percentage.' %: '.$lv_usr['lastname'].', '.$lv_usr['firstname'].': <span style="font-style:italic; color: #006400;" title="'.$deputat_va['sws'].' SWS * '.$percentage.' % * Faktor '.$lv_category[$deputat_va['type']]['faktor'].'">'.round($calc_sws, 1).' SWS</span>';
//        if ($check_submit == 0) {
//            echo '<a onclick="editdeputat('.$deputat_va['id'].', '.$lv_usr['id'].', '.$percentage.')" class="btn btn-primary" style="margin-left: 5px;"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a>';
//            echo '<a onclick="deldeputat('.$deputat_va['id'].', '.$lv_usr['id'].')" class="btn btn-danger" style="margin-left: 15px;"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
//        }
//        echo '</p>';
//    }
//
//    $total_percentage_query = $db->query("SELECT SUM(percentage) as total FROM lehrdeputat__lv_user WHERE active AND lv_id='".$request['db']['lvid']."'");
//    $total_percentage = $total_percentage_query->fetch_assoc();
//    $is_full = ($total_percentage['total'] >= 1);
//
//    if ($check_submit == 0 && !$is_full) {
//        echo '<div id="add_deputat_'.$request['db']['lvid'].'"></div>';
//        echo '<p><a onclick="adddeputat('.$request['db']['lvid'].')" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_obligors').'</a></p>';
//    }
//
//    //    if ($check_submit == 0) {
//    //        echo '<div id="add_deputat_'.$request['db']['lvid'].'"></div>';
//    //        echo '<p><a onclick="adddeputat('.$request['db']['lvid'].')" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_obligors').'</a></p>';
//    //    }
//}
//
//if (isset($request['get']['adddeputat'])) {
//    $check_user_req	= $db->query("SELECT u.id, l.id as lvid, l.lehrverpflichtung, u.firstname, u.lastname FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE l.active AND l.round_id='".$request['db']['deputatround']."' AND l.lehrstuhl_id='".$userdata['org']."' ORDER BY u.lastname ASC");
//    $checksum_query = $db->query("SELECT SUM(percentage) as sum FROM lehrdeputat__lv_user WHERE active AND lv_id='".$request['db']['lvid']."'");
//    $checksum = $checksum_query->fetch_assoc();
//    $rem_perc = round((1 - $checksum['sum']) * 100);
//
//
//    if ($rem_perc == 0) {
//        echo '<div class="alert alert-danger" role="alert">'.vars('not_exceed_100').'</div>';
//    } else {
//
//        echo '<form class="form-inline" method="post" name="adddeputatform" action="' . $url . 'src/lehrdeputat_veranstaltungen.php?adddeputat_post">';
//        echo '<div class="form-group"><input type="hidden" name="lvid" value="' . $request['db']['lvid'] . '" /></div>';
//        echo '<div class="form-group"><select name="lehrverpflichteter" class="form-select" id="lehrverpflichteter_' . $request['db']['lvid'] . '">';
//        while ($lv_user = $check_user_req->fetch_assoc()) {
//            $check_lv_user_query = $db->query("SELECT * FROM lehrdeputat__lv_user WHERE user_id='" . $lv_user['id'] . "' AND active AND lv_id='" . $request['db']['lvid'] . "'");
//            $check_lv_user = $check_lv_user_query->num_rows;
//            if ($check_lv_user == 0) {
//                echo '<option value="' . $lv_user['id'] . '">' . $lv_user['lastname'] . ', ' . $lv_user['firstname'] . '</option>';
//            }
//        }
//        echo '</select></div>';
//        echo '<div class="form-group"><div class="input-group" style="width:150px;"><input type="text" name="percentage" placeholder="Anteil" value="' . $rem_perc . '" class="form-control" style="width:50px;"><div class="input-group-addon">%</div></div></div>';
//        // echo '<input type="submit" value="Eintragen" />';
//        echo '<span><a onclick="adddeputatsubmitform(' . $request['db']['lvid'] . ', adddeputatform.lehrverpflichteter.value, adddeputatform.percentage.value)" class="btn btn-primary" role="button">' . vars('submit') . '</a></span>';
//        echo '</form>';
//    }
//}
//
//if (isset($request['get']['editdeputat'])) {
//    ob_start();
//    $check_user_req = $db->query("SELECT u.id, u.firstname, u.lastname FROM lehrdeputat__lv_user as l JOIN user as u ON l.user_id=u.id WHERE l.active AND l.id='".$request['db']['ldid']."'");
//    $lv_user = $check_user_req->fetch_assoc();
//
//    $checksum_query = $db->query("SELECT SUM(percentage) as sum FROM lehrdeputat__lv_user WHERE active AND lv_id='".$request['db']['lvid']."' AND id!='".$request['db']['ldid']."'");
//    $checksum = $checksum_query->fetch_assoc();
//    $max_perc = round((1 - $checksum['sum']) * 100);
//
//    echo '<form class="form-inline" method="post" name="editdeputatform" action="'.$url.'src/lehrdeputat_veranstaltungen.php?editdeputat_post">';
//    echo '<div class="form-group"><input type="hidden" name="lvid" value="'.$request['db']['lvid'].'" /></div>';
//    echo '<div class="form-group"><input type="hidden" name="ldid" value="'.$request['db']['ldid'].'" /></div>';
//    echo '<div class="form-group">'.$lv_user['lastname'].', '.$lv_user['firstname'].'</div>';
//    echo '<div class="form-group"><div class="input-group" style="width:150px;">'; // Added style="width:150px;"
//    echo '<input type="number" name="percentage" placeholder="Anteil" value="'.$request['db']['current'].'" class="form-control" style="width:60px;" min="1" max="'.$max_perc.'">';
//    echo '<div class="input-group-addon">%</div>';
//    echo '</div></div>';
//    echo '<span><a onclick="editdeputatsubmitform('.$request['db']['lvid'].', '.$request['db']['ldid'].', editdeputatform.percentage.value)" class="btn btn-primary" role="button">'.vars('submit').'</a></span>';
//    echo '</form>';
//
//    ob_end_flush();
//    exit();
//}
//
//if (isset($request['get']['editdeputat_post'])) {
//    ob_start();
//    if (!empty($request['db']['percentage']) and !empty($request['db']['lvid']) and !empty($request['db']['ldid'])) {
//        $checksum_query = $db->query("SELECT SUM(percentage) as sum FROM lehrdeputat__lv_user WHERE active AND lv_id='".$request['db']['lvid']."' AND id!='".$request['db']['ldid']."'");
//        $checksum = $checksum_query->fetch_assoc();
//        $perc = $request['db']['percentage'] / 100;
//        $total = $perc + $checksum['sum'];
//
//        if ($total > 1) {
//            echo '<div class="alert alert-danger" role="alert">'.vars('not_exceed_100').'</div>';
//        } else {
//            $db->query("UPDATE lehrdeputat__lv_user SET percentage='".$perc."', edit='".$userdata['id']."' WHERE id='".$request['db']['ldid']."'");
//        }
//    } else {
//        echo '<div class="alert alert-danger" role="alert">'.vars('fill_correctly').'</div>';
//    }
//
//    $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."'");
//    $check_submit = $check_submit_query->num_rows;
//    $deputat_va_query = $db->query("SELECT v.title, v.type, v.sws, v.id FROM lehrdeputat__veranstaltungen as v WHERE v.active AND v.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$get_round."' AND v.id='".$request['db']['lvid']."' ORDER BY v.type ASC, v.title ASC");
//    $deputat_va = $deputat_va_query->fetch_assoc();
//    $lv_usr_req = $db->query("SELECT l.id, u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l JOIN user as u ON l.user_id=u.id WHERE l.lv_id='".$request['db']['lvid']."' AND l.active");
//    while ($lv_usr = $lv_usr_req->fetch_assoc()) {
//        $percentage = $lv_usr['percentage'] * 100;
//        $calc_sws = $lv_usr['percentage'] * $deputat_va['sws'] * $lv_category[$deputat_va['type']]['faktor'];
//        echo '<p>'.$percentage.' %: '.$lv_usr['lastname'].', '.$lv_usr['firstname'].': <span style="font-style:italic; color: #006400;" title="'.$deputat_va['sws'].' SWS * '.$percentage.' % * Faktor '.$lv_category[$deputat_va['type']]['faktor'].'">'.round($calc_sws, 1).' SWS</span>';
//        if ($check_submit == 0) {
//            echo '<a onclick="editdeputat('.$deputat_va['id'].', '.$lv_usr['id'].', '.$percentage.')" class="btn btn-primary" style="margin-left: 5px;"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a>';
//            echo '<a onclick="deldeputat('.$deputat_va['id'].', '.$lv_usr['id'].')" class="btn btn-danger" style="margin-left: 5px;"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
//        }
//        echo '</p>';
//    }
//    if ($check_submit == 0) {
//        echo '<div id="add_deputat_'.$request['db']['lvid'].'"></div>';
//        echo '<p><a onclick="adddeputat('.$request['db']['lvid'].')" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_obligors').'</a></p>';
//    }
//
//    ob_end_flush();
//    exit();
//}
//
//if (isset($request['get']['del_lv_user'])) {
//    $check_query = $db->query("SELECT * FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON l.lv_id=v.id WHERE v.active AND v.lehrstuhl_id='".$userdata['org']."' AND l.id='".$request['db']['dep_id']."'");
//    $check = $check_query->num_rows;
//    if ($check == 1) {
//        $db->query("UPDATE lehrdeputat__lv_user SET active=0 WHERE id='".$request['db']['dep_id']."'");
//
//        echo '<p><strong>'.vars('dep_comm_del').'</strong></p>';
//
//        $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."'");
//        $check_submit = $check_submit_query->num_rows;
//
//        $deputat_va_query = $db->query("SELECT v.title, v.type, v.sws, v.id FROM lehrdeputat__veranstaltungen as v WHERE v.active AND v.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$get_round."' AND v.id='".$request['db']['lvid']."' ORDER BY v.type ASC, v.title ASC");
//        $deputat_va	= $deputat_va_query->fetch_assoc();
//        $lv_usr_req = $db->query("SELECT l.id, u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l JOIN user as u ON l.user_id=u.id WHERE l.lv_id='".$request['db']['lvid']."' AND l.active");
//        while ($lv_usr = $lv_usr_req->fetch_assoc()) {
//            $percentage = $lv_usr['percentage'] * 100;
//            $calc_sws = $lv_usr['percentage'] * $deputat_va['sws'] * $lv_category[$deputat_va['type']]['faktor'];
//            echo '<p>'.$percentage.' %: '.$lv_usr['lastname'] . ', ' . $lv_usr['firstname'].': <span style="font-style:italic; color: #006400;" title="'.$deputat_va['sws'].' SWS * '.$percentage.' % * Faktor '.$lv_category[$deputat_va['type']]['faktor'].'">'.round($calc_sws, 1).' SWS</span>';
//            if ($check_submit == 0) {
//                echo '<a onclick="deldeputat('.$deputat_va['id'].', '.$lv_usr['id'].')" class="btn btn-danger" style="margin-left: 15px;"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
//            }
//            echo '</p>';
//        }
//        if ($check_submit == 0) {
//            echo '<div id="add_deputat_'.$request['db']['lvid'].'"></div>';
//            echo '<p><a onclick="adddeputat('.$request['db']['lvid'].')" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_obligors').'</a></p>';
//        }
//    } else {
//        $request['sess']['error'] = vars('er_proc_cancel');
//    }
//}
//

//if (!isset($request['get']['add']) and !isset($request['get']['import']) and !isset($request['get']['copy']) and !isset($request['get']['adddeputat']) and !isset($request['get']['del_lv_user']) and !isset($request['get']['adddeputat_post']) and !isset($request['get']['add_deputatlv_block']) and !isset($request['get']['add_deputatlv_type']) and !isset($request['get']['change_mark_status']) and !isset($request['get']['del']) and !isset($request['get']['edit'])) {
//    // Filter lv categories
//    $filter_cat = '';
//    if (isset($request['get']['filter']) and isset($lv_category[$request['get']['filter']])) {
//        $filter_cat = "AND v.type='".$request['db']['filter']."'";
//    }
//
//    //checkbox for missing_info
//    $display_missing_info = isset($request['sess']['display_missing_info']) && $request['sess']['display_missing_info'];
//    if (isset($request['get']['display_missing_info'])) {
//        if ($request['get']['display_missing_info'] == 'true') {
//            $display_missing_info = true;
//            $_SESSION['display_missing_info'] = true;
//        } else {
//            $display_missing_info = false;
//            $_SESSION['display_missing_info'] = false;
//        }
//    }
//
//    $filter_missing_info = '';
//    if ($display_missing_info) {
//        $filter_missing_info = "AND (v.interdisciplinary IS NULL OR v.sto_vorgesehen IS NULL OR v.block IS NULL OR v.teilnehmer IS NULL)";
//    }
//
//
//    $req_va	= $db->query("SELECT v.title, v.type, v.sws, v.id, v.interdisciplinary, v.sto_vorgesehen, v.block, v.teilnehmer FROM lehrdeputat__veranstaltungen as v WHERE v.active AND v.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$get_round."' $filter_cat $filter_missing_info ORDER BY v.type ASC, v.title ASC");
//    $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."'");
//    $check_submit = $check_submit_query->num_rows;
//
//
//    $config['js'] .= '<script type="text/javascript">
//        function adddeputat(lvid)
//        {
//        if (lvid.length===0)
//            {
//            document.getElementById("add_deputat_"+lvid).innerHTML="";
//            return;
//            }
//        if (window.XMLHttpRequest)
//            {// code for IE7+, Firefox, Chrome, Opera, Safari
//            xmlhttp=new XMLHttpRequest();
//            }
//        else
//            {// code for IE6, IE5
//            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
//            }
//        xmlhttp.onreadystatechange=function()
//            {
//            if (xmlhttp.readyState===4 && xmlhttp.status===200)
//                {
//                document.getElementById("add_deputat_"+lvid).innerHTML=xmlhttp.responseText;
//                }
//            }
//            xmlhttp.open("GET","'.$url.'src/lehrdeputat_veranstaltungen.php?adddeputat&lvid="+lvid+"&deputatround='.$get_round.'",true);
//            xmlhttp.send();
//        }
//
//        function editdeputat(lvid, ldid, currentPercentage)
//        {
//             if (lvid.length===0) {
//                document.getElementById("edit_deputat_"+lvid+"_"+ldid).innerHTML="";
//                return;
//            }
//            if (window.XMLHttpRequest) {
//                xmlhttp=new XMLHttpRequest();
//            }
//            else {
//                xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
//            }
//            xmlhttp.onreadystatechange=function() {
//                if (xmlhttp.readyState===4 && xmlhttp.status===200) {
//                    document.getElementById("deputat_users_"+lvid).innerHTML=xmlhttp.responseText;
//                }
//            }
//            xmlhttp.open("GET","'.$url.'src/lehrdeputat_veranstaltungen.php?editdeputat&lvid="+lvid+"&ldid="+ldid+"&current="+currentPercentage+"&deputatround='.$get_round.'",true);
//            xmlhttp.send();
//        }
//
//        function editdeputatsubmitform(lvid, ldid, amount) {
//            if (lvid.length===0) {
//                document.getElementById("deputat_users_"+lvid).innerHTML="";
//                return;
//            }
//            if (window.XMLHttpRequest) {
//                xmlhttp=new XMLHttpRequest();
//            }
//            else {
//                xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
//            }
//            xmlhttp.onreadystatechange=function() {
//                if (xmlhttp.readyState===4 && xmlhttp.status===200) {
//                    document.getElementById("deputat_users_"+lvid).innerHTML=xmlhttp.responseText;
//                }
//            }
//            xmlhttp.open("GET","'.$url.'src/lehrdeputat_veranstaltungen.php?editdeputat_post&lvid="+lvid+"&ldid="+ldid+"&percentage="+amount+"&deputatround='.$get_round.'",true);
//            xmlhttp.send();
//        }
//
//
//        function deldeputat(lvid, ldid)
//        {
//        if (lvid.length===0)
//            {
//            document.getElementById("deputat_users_"+lvid).innerHTML="";
//            return;
//            }
//        if (window.XMLHttpRequest)
//            {// code for IE7+, Firefox, Chrome, Opera, Safari
//            xmlhttp=new XMLHttpRequest();
//            }
//        else
//            {// code for IE6, IE5
//            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
//            }
//        xmlhttp.onreadystatechange=function()
//            {
//            if (xmlhttp.readyState===4 && xmlhttp.status===200)
//                {
//                document.getElementById("deputat_users_"+lvid).innerHTML=xmlhttp.responseText;
//                }
//            }
//            xmlhttp.open("GET","'.$url.'src/lehrdeputat_veranstaltungen.php?del_lv_user&lvid="+lvid+"&dep_id="+ldid+"&deputatround='.$get_round.'",true);
//            xmlhttp.send();
//        }
//
//
//        function adddeputatsubmitform(lvid, depid, amount)
//        {
//        if (lvid.length===0)
//            {
//            document.getElementById("deputat_users_"+lvid).innerHTML="";
//            return;
//            }
//        if (window.XMLHttpRequest)
//            {// code for IE7+, Firefox, Chrome, Opera, Safari
//            xmlhttp=new XMLHttpRequest();
//            }
//        else
//            {// code for IE6, IE5
//            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
//            }
//        xmlhttp.onreadystatechange=function()
//            {
//            if (xmlhttp.readyState===4 && xmlhttp.status===200)
//                {
//                document.getElementById("deputat_users_"+lvid).innerHTML=xmlhttp.responseText;
//                }
//            }
//            xmlhttp.open("GET","'.$url.'src/lehrdeputat_veranstaltungen.php?adddeputat_post&lvid="+lvid+"&lehrverpflichteter="+depid+"&percentage="+amount+"&deputatround='.$get_round.'",true);
//            xmlhttp.send();
//        }
//        </script>';
//
//
//    require_once($url_ftp.'templates/top.php');
//
//    echo content(202);
//
//    /* SWITCH ANTRAGSRUNDE */
//    $round_select = new PolyForm();
//    $round_select->switch_round($round, $get_round);
//
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Erfassung/Verpflichtete?r='.$get_round.'">'.vars('lehrverpflichteter').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu active" href="'.$url_lang.$file_url.'?r='.$get_round.'">'.vars('events').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Erfassung/Arbeiten?r='.$get_round.'">'.vars('sup_work').'</a></li>';
//    echo '</ul>';
//
//    echo '<p></p>';
//
//    // echo '<h2 class="noborder">'.$userdata['org_name'].'</h2>';
//    if ($check_submit != 0) {
//        echo '<div class="alert alert-success" role="alert">'.vars('dep_submitted').'</div>';
//    }
//
//    if ($check_submit == 0) {
//        echo '<p><a href="'.$url_lang.$file_url.'neue_LV/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('new_course').'</a>';
//        echo ' <a href="'.$url_lang.$file_url.'kopieren/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-duplicate" aria-hidden="true"></span> '.vars('copy_courses').'</a>';
//    }
//
//
//    echo '<div class="row justify-content-center">';
//    echo '<div class="form-check ms-3">';
//    echo '<input class="form-check-input" type="checkbox" id="missingInfo" name="display_missing_info" value="true" onchange="window.location.href=\'?display_missing_info=\' + this.checked"';
//    if ($display_missing_info) {
//        echo ' checked';
//    }
//    echo '>';
//    echo '<label class="form-check-label" for="missingInfo">'.vars('courses_with_missing_info').'</label>';
//    echo '</div>';
//
//    echo '<form class="d-flex align-items-center mb-3 col-auto" method="get">';
//    echo '<div class="d-flex align-items-center">';
//    echo '<label for="filter" class="form-label me-2 col-3">'.vars('filter_view').':</label>';
//    $request['get']['filter'] ??= 0;
//    echo '<select id="filter" name="filter" class="form-select col-4" onchange="window.location.href=\'?filter=\' + this.options[this.selectedIndex].value">';
//    echo '<option value="0">'.vars('show_all').'</option>';
//    foreach ($lv_category as $key => $lvcatfilt) {
//        echo '<option value="'.$key.'"';
//        if ($key == $request['get']['filter']) {
//            echo ' selected';
//        }
//        echo '>'.$lvcatfilt['art'].'</option>';
//    }
//    echo '</select>';
//    echo '</div>';
//    echo '</form>';
//    echo '</div>';
//
//    while ($deputat_va	= $req_va->fetch_assoc()) {
//        $lv_usr_req = $db->query("SELECT l.id, u.firstname, u.lastname, l.percentage FROM lehrdeputat__lv_user as l JOIN user as u ON l.user_id=u.id WHERE l.lv_id='".$deputat_va['id']."' AND l.active");
//
//        echo '<div class="card mb-3">';
//        if (is_null($deputat_va['interdisciplinary']) or is_null($deputat_va['sto_vorgesehen']) or is_null($deputat_va['block']) or is_null($deputat_va['teilnehmer'])) {
//            echo '<div class="card-header"><h3 class="card-title">' . $deputat_va['title'] . ' ' . '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true" title="'.vars('fill_fields').'"></span></h3></div>';
//        } else {
//            echo '<div class="card-header"><h3 class="card-title">' . $deputat_va['title'] . '</h3></div>';
//        }
//        echo '<div class="card-body">';
//        echo '<p><span>'.vars('art').': '.$lv_category[$deputat_va['type']]['art'].'</span>';
//        echo '<span> | '.$deputat_va['sws'].' SWS</span>';
//        $lufv_sws = $deputat_va['sws'] * $lv_category[$deputat_va['type']]['faktor'];
//        echo '<span> | LUFV: <span style="font-style:italic; color: #006400;" title="'.$deputat_va['sws'].' SWS * Faktor '.$lv_category[$deputat_va['type']]['faktor'].'">'.round($lufv_sws, 2).' SWS</span></span>';
//        if ($check_submit == 0) {
//            echo '<span class="float-end" style="margin-left: 15px;">';
//            echo '<a href="'.$url_lang.$file_url.'LV_bearbeiten/'.$deputat_va['id'].'" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit_data').'</a> ';
//            echo '<a href="'.$url_lang.$file_url.'LV_loeschen/'.$deputat_va['id'].'" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a>';
//            echo '</span>';
//        }
//        echo '</p>';
//
//        echo '<div id="deputat_users_'.$deputat_va['id'].'">';
//        $sum_percentage = 0;
//        while ($lv_usr = $lv_usr_req->fetch_assoc()) {
//            $percentage = $lv_usr['percentage'] * 100;
//            $sum_percentage += $lv_usr['percentage'];
//            $calc_sws = $lv_usr['percentage'] * $deputat_va['sws'] * $lv_category[$deputat_va['type']]['faktor'];
//            echo '<p>'.$percentage.' %: '.$lv_usr['lastname'] . ', ' . $lv_usr['firstname'].': <span style="font-style:italic; color: #006400;" title="'.$deputat_va['sws'].' SWS * '.$percentage.' % * Faktor '.$lv_category[$deputat_va['type']]['faktor'].'">'.round($calc_sws, 1).' SWS</span>';
//            if ($check_submit == 0) {
//                echo '<a onclick="editdeputat('.$deputat_va['id'].', '.$lv_usr['id'].', '.($lv_usr['percentage'] * 100).')" class="btn btn-primary" style="margin-left: 5px;"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a>';
//                echo '<a onclick="deldeputat('.$deputat_va['id'].', '.$lv_usr['id'].')" class="btn btn-danger" style="margin-left: 15px;"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
//            }
//            echo '</p>';
//        }
//        if ($check_submit == 0 and $sum_percentage < 1) {
//            echo '<div id="add_deputat_'.$deputat_va['id'].'"></div>';
//            echo '<p><a onclick="adddeputat('.$deputat_va['id'].')" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_obligors').'</a></p>';
//        }
//        echo '</div>';
//        echo '</div>';
//        echo '</div>';
//    }
//
//    require_once($url_ftp.'templates/bottom.php');
//}
