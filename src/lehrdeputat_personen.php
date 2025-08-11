<?php

//
//global $time, $db, $url_lang, $userdata, $url_ftp, $request;
//const koinon_cms = true;
//
//$access	=	2;
//$rights = 0;
//require_once('includes/global.php');
//
//$filename	=	'lehrdeputat_personen';
//$dir		=	'lst_deputat';
//$subdir		=	'ld_erfassung';
//$file_url	=	'Lehrdeputate/Erfassung/Verpflichtete/';
//
//
//use App\model\lehrdeputat\LehrdeputatPersonenModel;
//use App\view\lehrdeputat\LehrdeputatPersonenView;
//use App\controller\lehrdeputat\LehrdeputatPersonenController;
//
//require_once('lehrdeputat/view/LehrdeputatPersonenView.php');
//require_once('lehrdeputat/model/LehrdeputatPersonenModel.php');
//require_once('lehrdeputat/controller/LehrdeputatPersonenController.php');
//
//$config['box_right'] = content(65);
//
//
//$model = new LehrdeputatPersonenModel($db);
//$view = new LehrdeputatPersonenView($model);
//$controller = new LehrdeputatPersonenController($model, $view, $request);
//
//$controller->handleRequest($request);

/* PREPARE DATA */
//$sws_helptext = '<a href="https://www.gesetze-bayern.de/Content/Document/BayLUFV-4" target="_blank">Details '.vars('here').'</a>';
//
//# PROP-Rounds
//$round_query = "SELECT * FROM lehrdeputat__round WHERE (timestarting IS NULL OR timestarting <= $time) AND timelimit > $time AND active ORDER BY timelimit ASC";
//$prop_round_result	= $db->query($round_query);
//
//$prop_round = [];
//while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
//    $prop_round[$prop_round_tmp['id']]['id']	= $prop_round_tmp['id'];
//    $prop_round[$prop_round_tmp['id']]['name']	= $prop_round_tmp['name'];
//    $prop_round[$prop_round_tmp['id']]['sorted_name']	= $prop_round_tmp['sorted_name'];
//    $prop_round[$prop_round_tmp['id']]['timelimit']	= $prop_round_tmp['timelimit'];
//}
//
///* SELECT ROUND */
//$all_rounds_query = "SELECT * FROM lehrdeputat__round WHERE active ORDER BY timelimit DESC, id DESC LIMIT 6";
//$round_req  = $db->query($all_rounds_query);
//$round_max['value'] = 0;
//$round_max['id']    = 0;
//
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]  = $round_tmp['name'];
//    $evaround[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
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
//
//# CHECK IF CHAIR IS REQUIRED TO SUBMIT LD
//$ld_required = $db->query("SELECT * FROM lehrstuhl WHERE deputat_req AND active AND id='".$userdata['org']."'");
//if ($ld_required->num_rows != 1) {
//    $_SESSION['error']	=	vars('no_ld_required');
//    redirect($url_lang.'Lehrdeputate');
//}
//
//$amtsbezeichnung_req = $db->query("SELECT * FROM lehrdeputat__amtsbezeichnung WHERE active");
//$amtsbezeichnung = [0 => vars('preselect_option')];
//while ($abz_temp = $amtsbezeichnung_req->fetch_assoc()) {
//    $amtsbezeichnung[$abz_temp['id']] = $abz_temp['bezeichnung'];
//}


//if (isset($request['get']['del'])) {
//    $lvdelquery = "SELECT a.bezeichnung, u.firstname, u.lastname, u.id, l.round_id FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id WHERE l.id='".$request['db']['del']."' AND l.active AND l.lehrstuhl_id='".$userdata['org']."'";
//    $eva_req =	$db->query($lvdelquery);
//    if ($eva_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        $_SESSION['error'] .= '<br />'.vars('data_wont_chg').'';
//        redirect($url_lang.$file_url.'?r='.$get_round);
//    } else {
//        $lv	= $eva_req->fetch_assoc();
//
//        # CHECK FOR AVAILABLE DATA
//        $va_query = "SELECT * FROM lehrdeputat__veranstaltungen as v JOIN lehrdeputat__lv_user as l ON v.id=l.lv_id WHERE v.round_id='".$lv['round_id']."' AND l.user_id='".$lv['id']."' AND v.active AND l.active AND v.lehrstuhl_id='".$userdata['org']."'";
//        $ab_query = "SELECT * FROM lehrdeputat__arbeiten WHERE round_id='".$lv['round_id']."' AND user_id='".$lv['id']."' AND active AND lehrstuhl_id='".$userdata['org']."'";
//        $check_for_va = $db->query($va_query)->num_rows;
//        $check_for_ar = $db->query($ab_query)->num_rows;
//
//        if ($check_for_ar != 0 or $check_for_va != 0) {
//            $_SESSION['error'] = vars('lehrdeputat_error_associated_obligor');
//            redirect($url_lang.$file_url.'?r='.$lv['round_id']);
//        } else {
//            $ld_del = new PolyForm();
//            echo content(53);
//            echo '<h2>'.vars('del_teaching_oblig').'</h2>';
//            echo '<p>'.vars('should_TA').' <strong>"'.$lv['firstname'].' '.$lv['lastname'].' ('.$lv['bezeichnung'].')"</strong> '.vars('confirm_delete').'</p>';
//            $ld_del->initialize($url_lang.$file_url.'loeschen/'.$request['db']['del'], 'deleted');
//            $ld_del->transact(vars('delete'), $url_lang.$file_url.'?r='.$lv['round_id']);
//
//            if ($ld_del->isFilled()) {
//                $del_query = "UPDATE lehrdeputat__user SET active=0 WHERE id='".$request['db']['del']."' AND lehrstuhl_id='".$userdata['org']."'";
//                $db->query($del_query);
//                $_SESSION['success']	=	vars('suc_TO_deleted');
//                redirect($url_lang.$file_url);
//            }
//        }
//    }
//}


//if (isset($request['get']['edit'])) {
//    /* PREPARE FIELDS */
//    $fields = ['dienstbezeichnung', 'lehrverpflichtung', 'submit_comment'];
//    foreach ($fields as $tmp_arr) {
//        $request['post'][$tmp_arr] ??= '';
//    }
//
//    $edit_query = "SELECT l.amtsbezeichnung_id, l.lehrverpflichtung, l.submit_comment, u.firstname, u.lastname, l.round_id, l.lehrstuhl_id FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE l.id='".$request['db']['edit']."' AND l.active AND l.lehrstuhl_id='".$userdata['org']."'";
//    $edit_req =	$db->query($edit_query);
//
//    if ($edit_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang.$file_url.'?r='.$get_round);
//    } else {
//        $edit_ld_user	= $edit_req->fetch_assoc();
//        $request['db']['dienstbezeichnung'] ??= $edit_ld_user['amtsbezeichnung_id'];
//        $request['db']['lehrverpflichtung'] ??= $edit_ld_user['lehrverpflichtung'];
//        $request['db']['submit_comment'] ??= $edit_ld_user['submit_comment'];
//        $submit_query = "SELECT * FROM lehrdeputat__submitted WHERE round_id='".$edit_ld_user['round_id']."' AND lehrstuhl_id='".$edit_ld_user['lehrstuhl_id']."'";
//        $check_submit = $db->query($submit_query)->num_rows;
//        if ($check_submit != 0) {
//            $_SESSION['error'] = vars('lehrdeputat_error_submitted');
//            redirect($url_lang.$file_url.'?r='.$get_round);
//        } else {
//            $ld_user = new PolyForm();
//            echo content(53);
//            echo '<h2>'.vars('edit_teaching_oblig').'</h2>';
//            $ld_user->initialize($url_lang . $file_url . 'bearbeiten/' . $request['db']['edit'], 'edited');
//            $ld_user->input_fixed(vars('name'), $edit_ld_user['lastname'] . ', ' . $edit_ld_user['firstname']);
//
//            $field_validation = function ($value) use ($amtsbezeichnung) {
//                if (empty($value) || !array_key_exists($value, $amtsbezeichnung)) {
//                    return  vars('employee_category');
//                }
//                return 0;
//            };
//
//            $ld_user->add((new Select('dienstbezeichnung', $amtsbezeichnung))->setDefaultValue($request['db']['dienstbezeichnung'] ?? '')->setValidation($field_validation)->setHelpText('<span id="dienstbezeichnung-help" class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>'));
//            $ld_user->add((new FormField('lehrverpflichtung'))->setDefaultValue($request['db']['lehrverpflichtung'] ?? '')->setSize('col-sm-3')->setInputAddon('SWS') ->setHelpText('<span id="lehrverpflichtung-help" class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span> ' . $sws_helptext));
//            $ld_user->add((new TextArea('submit_comment'))->setDefaultValue($request['db']['submit_comment'] ?? '')->setHelpText('Begründung für eine Abweichung von der festgesetzten Lehrverpflichtung')->setRequired(false));
//            $ld_user->transact(vars('edit'), $url_lang . $file_url . '?r=' . $get_round);
//
//            if ($ld_user->isFilled()) {
//
//                $request['db']['lehrverpflichtung'] = str_replace(',', '.', $request['db']['lehrverpflichtung']);
//                // only keep the original data when actually anything is changed, further changes will not affect the original stored data
//                $lehr = is_numeric($request['db']['lehrverpflichtung']) ? $request['db']['lehrverpflichtung'] : "NULL";
//
//                $update_query = "UPDATE lehrdeputat__user SET
//                    change_history = (
//                        CASE WHEN change_history IS NULL OR change_history = '' THEN (
//                            CASE WHEN amtsbezeichnung_id != '".$request['db']['dienstbezeichnung']."'
//                                OR amtsbezeichnung_id IS NULL
//                                OR lehrverpflichtung != $lehr
//                                OR lehrverpflichtung IS NULL
//                                OR submit_comment != '".$request['db']['submit_comment']."' THEN
//                                CONCAT(
//                                    'amtsbezeichnung_id=', COALESCE(NULLIF(amtsbezeichnung_id, ''), 'newly added'),
//                                    '&lehrverpflichtung=', COALESCE(CAST(lehrverpflichtung AS CHAR), 'newly added'),
//                                    '&submit_comment=', COALESCE(NULLIF(submit_comment, ''), 'newly added')
//                                )
//                            ELSE '' END
//                        )
//                        ELSE change_history END
//                    ),
//                    amtsbezeichnung_id='".$request['db']['dienstbezeichnung']."',
//                    lehrverpflichtung=$lehr,
//                    submit_comment='".$request['db']['submit_comment']."',
//                    edit='".$userdata['id']."',
//                    timestamp='".$time."'
//                WHERE id='".$request['db']['edit']."' AND lehrstuhl_id='".$userdata['org']."'";
//
//
//                $db->query($update_query);
//                $_SESSION['success']	=	vars('lehrdeputat_edited');
//                redirect($url_lang.$file_url.'?r='.$get_round);
//            }
//
//            // Display warning only if input empty/invalid
//            $config['js'] .= '<script>
//                // For dienstbezeichnung
//                var selectElement = document.getElementById("dienstbezeichnung");
//                var initialValue = selectElement.value;
//
//                var warningSign = document.getElementById("dienstbezeichnung-help");
//                warningSign.style.display = (initialValue.trim() < 1) ? "inline" : "none";
//
//                // Add an event listener for the "change" event
//                selectElement.addEventListener("change", function() {
//                    var currentValue = selectElement.value;
//                    warningSign.style.display = (currentValue.trim() < 1) ? "inline" : "none";
//                });
//
//                // For lehrverpflichtung
//                var warningSign2 = document.getElementById("lehrverpflichtung-help");
//                warningSign2.style.display = (initialValue.trim() < 1) ? "inline" : "none";
//
//                document.getElementById("lehrverpflichtung").addEventListener("input", function() {
//                    warningSign2.style.display = isNaN(parseFloat(this.value.trim())) ? "inline" : "none";
//                });
//
//                </script>';
//        }
//    }
//}


### ADD Verantwortlichen ###
//if (isset($request['get']['add'])) {
//    if ($prop_round_result->num_rows == 0) {
//        require_once($url_ftp.'templates/top.php');
//        echo vars('no_deputat_round');
//        require_once($url_ftp.'templates/bottom.php');
//    } else {
//
//        $round	= isset($request['get']['r']) ? (int)$request['get']['r'] : 0;
//
//        if ($round > 0) {
//            if (!isset($prop_round[$round])) {
//                unset($request['get']['r']);
//                $round = 0;
//            } else {
//                /* PREPARE FIELDS */
//                $fields	= ['dienstbezeichnung', 'lehrverpflichtung', 'email', 'submit_comment'];
//                foreach ($fields as $tmp_arr) {
//                    $request['post'][$tmp_arr] ??= '';
//
//                }
//
//                $email_validation = function ($value) {
//                    $depuserid = validate_ldap_user($value);
//                    if (empty($value) || !valid_email($value) || !$depuserid) {
//                        return vars('Enter_valid_email');
//                    }
//                    return 0;
//                };
//
//                $dienstbezeichnung_validation = function ($value) use ($amtsbezeichnung) {
//                    if (empty($value) || !array_key_exists($value, $amtsbezeichnung)) {
//                        return  vars('employee_category');
//                    }
//                    return 0;
//                };
//
//                $ld_user = new PolyForm();
//                echo content(53);
//                echo '<h2>'.vars('create_teaching_oblig').'</h2>';
//                $ld_user->initialize($url_lang.$file_url.'eintragen/'.$round, 'apply');
//                $ld_user->add((new FormField('email'))->setDefaultValue($request['post']['email'])->setHelpText('(@tum.de oder @mytum.de)')->setValidation($email_validation));
//                $ld_user->add((new Select('dienstbezeichnung', $amtsbezeichnung))->setDefaultValue($request['post']['dienstbezeichnung'])->setValidation($dienstbezeichnung_validation));
//                $ld_user->add((new FormField('lehrverpflichtung'))->setDefaultValue($request['post']['lehrverpflichtung'])->setInputAddon('SWS') ->setSize('col-sm-3')->setHelpText($sws_helptext));
//                $ld_user->add((new TextArea('submit_comment'))->setDefaultValue($request['db']['submit_comment'] ?? '')->setHelpText(vars('lehr_comment_hlp'))->setRequired(false));
//                $ld_user->transact(vars('submit'), $url_lang.$file_url);
//
//                if ($ld_user->isFilled()) {
//                    $depuserid = validate_ldap_user($request['db']['email']);
//                    $check_query = "SELECT id FROM lehrdeputat__user WHERE user_id='".$depuserid."' AND lehrstuhl_id='".$userdata['org']."' AND round_id='".$round."' AND active";
//                    if ($db->query($check_query)->num_rows == 1) {
//                        $_SESSION['error'] = vars("lehrdeputat_user_already_exist");
//                        redirect($url_lang.$file_url);
//                    } else {
//                        $request['db']['lehrverpflichtung'] = str_replace(',', '.', $request['db']['lehrverpflichtung']);
//                        $update_query = "INSERT INTO lehrdeputat__user
//                                        SET
//                                            round_id='".$round."',
//                                            lehrstuhl_id='".$userdata['org']."',
//                                            user_id='".$depuserid."',
//                                            amtsbezeichnung_id='".$request['db']['dienstbezeichnung']."',
//                                            lehrverpflichtung='".$request['db']['lehrverpflichtung']."',
//                                            submit_comment='".$request['db']['submit_comment']."',
//                                            edit='".$userdata['id']."',
//                                            timestamp='".$time."',
//                                            change_history='amtsbezeichnung_id=newly added&lehrverpflichtung=newly added&submit_comment=newly added'";
//                        $db->query($update_query);
//
//                        $_SESSION['success']	= vars('lehrdep_angelegt');
//                        redirect($url_lang.$file_url.'?r='.$round);
//                    }
//
//                }
//
//            } # END ROUND EXISTS
//        } # END ROUND
//
//        if ($round == 0) {
//            require_once($url_ftp.'templates/top.php');
//
//            echo content(54);
//            echo '<h2>'.vars('create_tl').'</h2>';
//
//            echo '<hr>';
//            echo '<strong>'.vars('select_deputat_round').'</strong>';
//            echo '<div class="list-group">';
//            $i = 0;
//            foreach ($prop_round as $prop) {
//                $check_query = "SELECT * FROM lehrdeputat__submitted WHERE round_id='".$prop['id']."' AND lehrstuhl_id='".$userdata['org']."'";
//                if ($db->query($check_query)->num_rows == 0) {
//                    echo '<a class="list-group-item" href="'.$url_lang.$file_url.'eintragen/'.$prop['id'].'">';
//                    echo '<h4 class="list-group-item-heading">'.$prop['name'].'</h4>';
//                    echo '<p class="list-group-item-text">'.vars('datepicker').': '.date('d.m.Y H:i', $prop['timelimit']).' Uhr</p>';
//                    echo '</a>';
//                    $i++;
//                }
//            }
//            if ($i == 0) {
//                echo '<div class="list-group-item">'.vars('no_sem_active').'</div>';
//            }
//            echo '</div>';
//            require_once($url_ftp.'templates/bottom.php');
//        }	# ENDIF STEP == 0
//    } # END ELSE ROUND AVAILABLE
//} # END ADD

### COPY Verantwortlichen ###
//if (isset($request['get']['copy'])) {
//    if ($prop_round_result->num_rows == 0) {
//        require_once($url_ftp.'templates/top.php');
//        echo vars('no_deputat_round');
//        require_once($url_ftp.'templates/bottom.php');
//    } else {
//        $round	= isset($request['get']['r']) ? (int)$request['get']['r'] : 0;
//        $round_query = "SELECT r.id, r.name FROM lehrdeputat__round r LEFT JOIN lehrdeputat__submitted s ON r.id=s.round_id WHERE r.active AND s.lehrstuhl_id='".$userdata['org']."' ORDER BY r.timelimit DESC LIMIT 5";
//        $all_round_req = $db->query($round_query);
//        $all_rounds = [];
//        while ($all_round_sql = $all_round_req->fetch_assoc()) {
//            $all_rounds[$all_round_sql['id']] = $all_round_sql['name'];
//        }
//        foreach ($prop_round as $prop) {
//            $check_submit_query = "SELECT * FROM lehrdeputat__submitted WHERE round_id='".$prop['id']."' AND lehrstuhl_id='".$userdata['org']."'";
//            if ($db->query($check_submit_query)->num_rows == 0) {
//                $rounds_not_submitted[$prop['id']] = $prop['name'];
//            }
//        }
//
//
//        // Polyform of kopieren
//
//        $verpfl_copy = new PolyForm();
//        echo content(54);
//        echo '<h2>'.vars('copy_tl').'</h2>';
//        echo '<p>'.vars('sel_sem_copy').'</p>';
//
//        $verpfl_copy->initialize($url_lang.$file_url.'kopieren', 'sent');
//        $verpfl_copy->add((new Select('copy_from', $all_rounds)));
//        $verpfl_copy->add((new Select('copy_to', $rounds_not_submitted)));
//        $verpfl_copy->transact(vars('continue'), $url_lang.$file_url);
//
//        if ($verpfl_copy->isFilled()) {
//
//            //copy_approval polyform
//            $source_query = "SELECT l.id, u.id as userid, u.firstname, u.lastname, l.lehrverpflichtung FROM lehrdeputat__user l JOIN user u ON l.user_id=u.id WHERE active AND round_id='".$request['db']['copy_from']."' AND lehrstuhl_id='".$userdata['org']."'";
//            $source_req = $db->query($source_query);
//            if ($source_req->num_rows > 0) {
//                while ($source = $source_req->fetch_assoc()) {
//                    $copy_verpflichtete[$source['id']] = $source['firstname'].' '.$source['lastname'].' - '.$source['lehrverpflichtung'].' SWS';
//                }
//
//                $verpfl_copy2 = new PolyForm();
//                echo content(54);
//                echo '<h2>'.vars('copy_tl').'</h2>';
//                echo '<p>'.$all_rounds[$request['post']['copy_from']].' -> '.$rounds_not_submitted[$request['post']['copy_to']].'</p>';
//                echo '<p>'.vars('sel_sem_copy').'</p>';
//                echo '<div class="alert alert-info" role="alert">'.vars('note_person_copy').'</div>';
//
//                $verpfl_copy2->initialize($url_lang.$file_url.'kopieren', 'sent_2');
//                $verpfl_copy2->input_hidden('csrf_token_sent', $request['db']['csrf_token_sent']);
//                $verpfl_copy2->input_hidden('sent', true);
//                $verpfl_copy2->input_hidden('copy_approval', 'true');
//                $verpfl_copy2->input_hidden('copy_from', $request['db']['copy_from']);
//                $verpfl_copy2->input_hidden('copy_to', $request['db']['copy_to']);
//                $verpfl_copy2->add((new MultiCheckbox('copy_id', $copy_verpflichtete)));
//                $verpfl_copy2->transact(vars('lehrdeputat_copy_obligor'), $url_lang.$file_url);
//
//                if ($verpfl_copy2->isFilled()) {
//
//                    $temp_check_amtsbezeichnung = 0;
//                    foreach ($request['post']['copy_id'] as $copyid) {
//                        $check_ld_query = "SELECT * FROM lehrdeputat__user WHERE id='".$copyid."' AND active AND lehrstuhl_id='".$userdata['org']."' AND round_id='".$request['db']['copy_from']."'";
//                        $check_ld_usr = $db->query($check_ld_query)->fetch_assoc();
//                        $check_num_query = "SELECT * FROM lehrdeputat__user WHERE user_id='".$check_ld_usr['user_id']."' AND active AND lehrstuhl_id='".$userdata['org']."' AND round_id='".$request['db']['copy_to']."'";
//                        if ($db->query($check_num_query)->num_rows == 0 and $check_ld_usr['amtsbezeichnung_id'] > 0) {
//                            $insertquery = "INSERT INTO lehrdeputat__user SET user_id='".$check_ld_usr['user_id']."',
//                                                                                lehrstuhl_id='".$userdata['org']."',
//                                                                                round_id='".$request['db']['copy_to']."',
//                                                                                amtsbezeichnung_id='".$check_ld_usr['amtsbezeichnung_id']."',
//                                                                                lehrverpflichtung='".$check_ld_usr['lehrverpflichtung']."',
//                                                                                edit='".$userdata['id']."',
//                                                                                timestamp='".$time."',
//                                                                                change_history=''";
//                            $db->query($insertquery);
//                        }
//
//                        if ($check_ld_usr['amtsbezeichnung_id'] == 0) {
//                            $temp_check_amtsbezeichnung++;
//                        }
//                    }
//                    $_SESSION['success'] = vars('suc_teach_copied');
//                    if ($temp_check_amtsbezeichnung > 0) {
//                        $_SESSION['warning'] = vars('war_sys_chg');
//                    }
//                    redirect($url_lang.$file_url);
//                }
//            }
//        }
//
//    }
//}

//if (!isset($request['get']['add']) and !isset($request['get']['copy']) and !isset($request['get']['del']) and !isset($request['get']['edit'])) {
//    $check_query = "SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."'";
//    $check_submit = $db->query($check_query)->num_rows;
//
//    $pers_query = "SELECT l.id, l.user_id, a.bezeichnung, l.lehrverpflichtung, u.firstname, u.lastname FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id LEFT JOIN lehrdeputat__amtsbezeichnung a ON l.amtsbezeichnung_id = a.id WHERE l.active AND l.lehrstuhl_id='".$userdata['org']."' AND l.round_id='".$get_round."' ORDER BY u.lastname ASC";
//    $req_pers = $db->query($pers_query);
//
//    require_once($url_ftp.'templates/top.php');
//    echo content(54);
//    /* SWITCH ANTRAGSRUNDE */
//    $round_select = new PolyForm();
//
//    $round_select->switch_round($round, $get_round);
//
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link active amenu" href="'.$url_lang.$file_url.'?r='.$get_round.'">'.vars('lehrverpflichteter').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Erfassung/Veranstaltungen?r='.$get_round.'">'.vars('events').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Erfassung/Arbeiten?r='.$get_round.'">'.vars('sup_work').'</a></li>';
//    echo '</ul>';
//
//    echo '<p></p>';
//
//    if ($check_submit == 0) {
//        echo '<p><a href="'.$url_lang.$file_url.'eintragen/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('new_teaching_oblig').'</a>';
//        echo ' <a href="'.$url_lang.$file_url.'kopieren/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-duplicate" aria-hidden="true"></span> '.vars('copy_teaching_oblig').'</a></p>';
//    }
//
//    if ($check_submit != 0) {
//        echo '<div class="alert alert-success" role="alert">'.vars('dep_submitted').'</div>';
//    }
//
//    $sumsws = 0;
//    echo '<table class="table table-striped">';
//    echo '<thead>';
//    echo '<tr>
//            <th>Name</th>
//            <th>'.vars('dienstbezeichnung').'</th>
//            <th>'.vars('commitment').'</th>
//            <th>'.vars('action').'</th>
//        </tr>';
//    echo '</thead>';
//    echo '<tbody>';
//    while ($pers	= $req_pers->fetch_assoc()) {
//        $sumsws += $pers['lehrverpflichtung'];
//        echo '<tr>';
//        if (is_null($pers['bezeichnung']) || is_null($pers['lehrverpflichtung'])) {
//            echo '<td>'.$pers['lastname'].', '.$pers['firstname'].' '.'<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true" title="'.vars('fill_fields').'"></span></td>';
//        } else {
//            echo '<td>'.$pers['lastname'].', '.$pers['firstname'].'</td>';
//        }
//        echo '<td>'.$pers['bezeichnung'].'</td>';
//        echo '<td>'.$pers['lehrverpflichtung'].' SWS</td>';
//        echo '<td>';
//        if ($check_submit == 0) {
//            echo '<a href="'.$url_lang.$file_url.'bearbeiten/'.$pers['id'].'" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit').'</a> ';
//            echo '<a href="'.$url_lang.$file_url.'loeschen/'.$pers['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></a>';
//        } else {
//            echo ''.vars('transmitted').'';
//        }
//        echo '</td>';
//        echo '</tr>';
//    }
//    if ($req_pers->num_rows == 0) {
//        echo '<tr><td colspan="4">'.vars('no_parties_reg').'</td></tr>';
//    } else {
//        echo '<tr class="active"><td colspan="2"><strong>'.vars('sum').'</strong></td><td><strong>'.number_format($sumsws, 2, '.', '').' SWS</strong></td><td></td></tr>';
//    }
//    echo '</tbody>';
//    echo '</table>';
//    require_once($url_ftp.'templates/bottom.php');
//}
