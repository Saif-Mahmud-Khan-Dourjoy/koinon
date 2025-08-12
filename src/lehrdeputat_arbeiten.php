<?php

//
//global $db, $time, $url_lang, $userdata, $url_ftp,$request;
//const koinon_cms = true;
//
//$access	=	2;
//$rights =	0;
//require_once('includes/global.php');
//
//$filename	=	'lehrdeputat_arbeiten';
//$dir		=	'lst_deputat';
//$subdir		=	'ld_erfassung';
//$file_url	=	'Lehrdeputate/Erfassung/Arbeiten/';
//$config['box_right'] = content(65);
//
//use App\view\lehrdeputat\LehrdeputatArbeitenView;
//use App\model\lehrdeputat\LehrdeputatArbeitenModel;
//use App\controller\lehrdeputat\LehrdeputatArbeitenController;
//
//require_once('lehrdeputat/view/LehrdeputatArbeitenView.php');
//require_once('lehrdeputat/model/LehrdeputatArbeitenModel.php');
//require_once('lehrdeputat/controller/LehrdeputatArbeitenController.php');
//
//
//$model = new LehrdeputatArbeitenModel($db);
//$view = new LehrdeputatArbeitenView();
//$controller = new LehrdeputatArbeitenController($model, $view, $request);
//
//$controller->handleRequest($request);

/* PREPARE DATA */

# PROP-Rounds
//$prop_round_result = $db->query("
//    SELECT *
//    FROM lehrdeputat__round
//    WHERE (timestarting IS NULL OR timestarting <= $time)
//    AND timelimit > $time
//    AND active
//    ORDER BY timelimit
//    LIMIT 6
//");
//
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
//$round_max['semesterid']    = 0;
//
//while ($round_tmp  = $round_req->fetch_assoc()) {
//    $round[$round_tmp['id']]  = $round_tmp['name'];
//    $deputat_varound[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
//    if ($round_max['value'] < $round_tmp['timelimit']) {
//        $round_max['value']  = $round_tmp['timelimit'];
//        $round_max['id']     = $round_tmp['id'];
//        $round_max['semesterid']     = $round_tmp['semesterid'];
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
//$req_ab_cat	= $db->query("SELECT * FROM lehrdeputat__sa_category WHERE active");
//$ab_cat_options[-1] = vars('preselect_option');
//while ($ab_cat_tmp = $req_ab_cat->fetch_assoc()) {
//    $ab_cat[$ab_cat_tmp['id']]['id']	= $ab_cat_tmp['id'];
//    $ab_cat[$ab_cat_tmp['id']]['art']	= $ab_cat_tmp['art'];
//    $ab_cat[$ab_cat_tmp['id']]['faktor']	= $ab_cat_tmp['faktor'];
//    $ab_cat[$ab_cat_tmp['id']]['is_unique']	= $ab_cat_tmp['is_unique'];
//
//    $ab_cat_options[$ab_cat_tmp['id']] = $ab_cat_tmp['art'].' ('.$ab_cat_tmp['faktor'].' SWS)';
//}
//
//
//if (isset($request['get']['del'])) {
//    $deputat_va_req =	$db->query("SELECT * FROM lehrdeputat__arbeiten as a JOIN lehrdeputat__sa_category as c ON a.sa_category=c.id WHERE a.id='".$request['db']['del']."' AND a.active AND a.lehrstuhl_id='".$userdata['org']."'");
//
//    if ($deputat_va_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang.$file_url);
//    } else {
//        $deputat_va	= $deputat_va_req->fetch_assoc();
//
//        $del_ab = new PolyForm();
//        $del_ab->initialize($url_lang.$file_url.'loeschen/'.$request['db']['del'], 'deleted');
//        echo '<h3>'.vars('delete_thesis').'?</h3>';
//        echo '<p>'.vars('thesisWrittenBy').' <strong>"'.$deputat_va['firstname'].' '.$deputat_va['lastname'].' ('.$deputat_va['art'].')"</strong> ' .vars('confirm_delete') .'</p>';
//
//        $del_ab->transact(vars('delete'), $url_lang.$file_url);
//
//        if ($del_ab->isFilled()) {
//            $db->query("UPDATE lehrdeputat__arbeiten SET active=0 WHERE id='".$request['db']['del']."' AND lehrstuhl_id='".$userdata['org']."'");
//            $_SESSION['success']	=	vars('search_complete');
//            redirect($url_lang.$file_url);
//        }
//
//    }
//
//}
//
//
//
//if (isset($request['get']['edit'])) {
//    /* PREPARE FIELDS */
//    $fields	= ['type', 'lehrverpflichteter'];
//    foreach ($fields as $tmp_arr) {
//        $request['post'][$tmp_arr] ??= '';
//    }
//
//    $deputat_ab_req =	$db->query("SELECT * FROM lehrdeputat__arbeiten WHERE id='".$request['db']['edit']."' AND active AND lehrstuhl_id='".$userdata['org']."'");
//
//    if ($deputat_ab_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang.$file_url);
//    }
//    $deputat_ab = $deputat_ab_req->fetch_assoc();
//
//    $check_user_req	= $db->query("SELECT u.id, l.lehrverpflichtung, u.firstname, u.lastname FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE l.active AND l.round_id='".$deputat_ab['round_id']."' AND l.lehrstuhl_id='".$userdata['org']."'");
//    if ($check_user_req->num_rows < 1) {
//        $_SESSION['error'] = vars('lehrdeputat_no_obligors');
//        redirect($url_lang.'Lehrdeputate/Verpflichtete');
//    }
//    while ($lv_user_tmp = $check_user_req->fetch_assoc()) {
//        $lv_user[$lv_user_tmp['id']] = $lv_user_tmp['firstname'].' '.$lv_user_tmp['lastname'];
//    }
//
//    $request['db']['type'] ??= $deputat_ab['sa_category'];
//    $request['db']['lehrverpflichteter'] ??= $lv_user[$deputat_ab['user_id']];
//
//    $edit_ab = new PolyForm();
//    echo '<h2>'.vars('thesis').' '.vars('edit').'</h2>';
//    $edit_ab->initialize($url_lang.$file_url.'bearbeiten/'.$request['db']['edit'], 'edited');
//
//    echo '<h3>Student</h3>';
//    $edit_ab->input_fixed(vars('matrikel'), $deputat_ab['matrikel']);
//    $edit_ab->input_fixed(vars('name'), $deputat_ab['lastname'].', '.$deputat_ab['firstname']);
//
//    echo '<h3>'.vars('betreuer').'</h3>';
//    $edit_ab->input_fixed(vars('lehrverpflichteter'), $lv_user[$deputat_ab['user_id']]);
//
//    $type_validation = function ($value) use ($db, $request, $deputat_ab, $ab_cat) {
//        if (empty($value)) {
//            return vars('correct_entries');
//        }
//
//        if ($ab_cat[$value]['is_unique'] == 1) {
//            $check_qry = $db->query("SELECT id FROM lehrdeputat__arbeiten
//                                                WHERE matrikel=(SELECT matrikel FROM lehrdeputat__arbeiten WHERE id='".$request['db']['edit']."')
//                                                AND sa_category='".$request['db']['type']."' AND active AND id!='".$request['db']['edit']."'");
//
//            if ($check_qry->num_rows > 0) {
//                return vars('thesisAlreadyRecorded');
//            }
//        }
//        return 0;
//    };
//
//    $edit_ab->add(
//        (new Select('type', $ab_cat_options))
//            ->setDefaultValue($request['db']['type'])
//            ->setValidation($type_validation)
//            ->setRequired(true)
//            ->setHelpText('<span id="sa_category-help" class="glyphicon glyphicon-warning-sign"
//style="color:orange" aria-hidden="true"></span>')
//    );
//
//    $edit_ab->transact(vars('edit'), $url_lang.$file_url);
//
//    $config['js'] .= '<script>
//            var selectElement = document.getElementById("type");
//            var initialValue = selectElement.value;
//
//            var warningSign = document.getElementById("sa_category-help");
//            warningSign.style.display = (initialValue.trim() < 1) ? "inline" : "none";
//
//            // Add an event listener for the "change" event
//            selectElement.addEventListener("change", function() {
//                var currentValue = selectElement.value;
//                warningSign.style.display = (currentValue.trim() < 1) ? "inline" : "none";
//            });
//            </script>';
//
//
//    if ($edit_ab->isFilled()) {
//        $db->query("UPDATE lehrdeputat__arbeiten
//                                                SET
//                                                    sa_category='".$request['db']['type']."',
//                                                    edit='".$userdata['id']."',
//                                                    timestamp='".$time."'
//                            WHERE id='".$request['db']['edit']."' AND lehrstuhl_id='".$userdata['org']."'");
//        $_SESSION['success']	=	vars('search_complete');
//        redirect($url_lang.$file_url);
//    }
//
//}
//
//
//### ADD AB ###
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
//                $check_user_req	= $db->query("SELECT u.id, l.lehrverpflichtung, u.firstname, u.lastname FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE l.active AND l.round_id='".$round."' AND l.lehrstuhl_id='".$userdata['org']."' ORDER BY u.lastname");
//                if ($check_user_req->num_rows < 1) {
//                    $_SESSION['error'] = vars('lehrdeputat_no_obligors');
//                    redirect($url_lang.'Lehrdeputate/Erfassung/Verpflichtete');
//                }
//                $lv_user[-1] = vars('preselect_option');
//                while ($lv_user_tmp = $check_user_req->fetch_assoc()) {
//                    $lv_user[$lv_user_tmp['id']] = $lv_user_tmp['firstname'].' '.$lv_user_tmp['lastname'];
//                }
//                /* PREPARE FIELDS */
//                $fields	= ['matrikel', 'sa_category', 'lehrverpflichteter'];
//                foreach ($fields as $tmp_arr) {
//                    $request['post'][$tmp_arr] ??= '';
//                }
//
//                //polyform 1
//
//                $add_ab = new PolyForm();
//                $add_ab->initialize($url_lang.$file_url.'neu/'.$round, 'apply');
//
//                echo '<h2>'.vars('Abschlussarbeiten').' '.vars('submit').'</h2>';
//                echo '<p>'.vars('ld_arbeiten_TwoStepsMessage').'</p>';
//
//
//                $validateMatrikelInput = function ($value) use ($db) {
//
//                    if (strlen((int)$value) != 7) {
//                        return vars('matNumberNotFound');
//                    }
//
//                    // Check if matrikel is empty
//                    if (empty($value)) {
//                        return vars('correct_entries');
//                    }
//
//                    // Check maximum number of entries
//                    $matrikel = explode(PHP_EOL, (string) $value);
//
//                    if (count($matrikel) > 40) {
//                        return vars('lehrdeputat_max_40_matrikel');
//                    }
//
//
//                    $ldaprdn = LDAPRDN;
//                    $ldappass = LDAPPASS;
//                    $ds = ldap_connect(LDAPDS)
//                    or die("Keine Verbindung zum LDAP server möglich.");
//
//                    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
//                    //ldap_start_tls($ds);
//                    if ($ds) {
//                        $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
//                        if ($ldapbind) {
//                            $ignorelist = [];
//                            $studentlist = [];
//                            foreach ($matrikel as $mat) {
//                                if (strlen((int)$mat) != 7) {
//                                    $ignorelist[] = $mat;
//                                } else {
//                                    $result = ldap_search($ds, "dc=tum,dc=de", "immatrikelnr=0" . (int)$mat) or die("Error in search query");
//                                    $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
//                                    if (ldap_count_entries($ds, $result) == 1) {
//                                        if (isset($info[0]['uid'][0])) {
//                                            $lrz_kennung = $info[0]['uid'][0];
//                                            $usr_check_req = $db->query("SELECT id, firstname, lastname, matrikel FROM user WHERE username='" . $db->real_escape_string($lrz_kennung) . "'");
//                                            if ($usr_check_req->num_rows == 0) {
//                                                $db->query("INSERT INTO user SET username='" . $db->real_escape_string($lrz_kennung) . "',
//                                                        firstname='" . $db->real_escape_string($info[0]['imvorname'][0]) . "',
//                                                        lastname='" . $db->real_escape_string($info[0]['sn'][0]) . "',
//                                                        matrikel='" . $db->real_escape_string($info[0]['immatrikelnr'][0]) . "',
//                                                        contact_mail='" . $db->real_escape_string($info[0]['imemailadressen'][0]) . "'");
//                                            } else {
//                                                $db->query("UPDATE user SET firstname='" . $db->real_escape_string($info[0]['imvorname'][0]) . "',
//                                                        lastname='" . $db->real_escape_string($info[0]['sn'][0]) . "',
//                                                        matrikel='" . $db->real_escape_string($info[0]['immatrikelnr'][0]) . "',
//                                                        contact_mail='" . $db->real_escape_string($info[0]['imemailadressen'][0]) . "' WHERE username='" . $db->real_escape_string($lrz_kennung) . "'");
//                                            }
//                                        }
//                                        $new_usr_query = $db->query("SELECT id, firstname, lastname, matrikel FROM user WHERE username='" . $db->real_escape_string($lrz_kennung) . "'");
//                                        $new_usr = $new_usr_query->fetch_assoc();
//                                        if (isset($new_usr['id'])) {
//                                            $studentlist[$new_usr['id']]['matrikel'] = $new_usr['matrikel'];
//                                            $studentlist[$new_usr['id']]['firstname'] = $new_usr['firstname'];
//                                            $studentlist[$new_usr['id']]['lastname'] = $new_usr['lastname'];
//                                        } else {
//                                            $ignorelist[] = $mat;
//                                        }
//                                    } else {
//                                        return vars('not_found');
//                                    }
//                                }
//                            }
//                        }
//                    }
//                    ldap_close($ds);
//
//                    if (count($studentlist) == 0) {
//                        return vars('not_found');
//                    }
//
//                    $_SESSION['success'] = vars('search_complete');
//                    if (count($ignorelist) > 0) {
//                        $_SESSION['success'] .= '<br />' . vars('matNumberNotFound') . '<br />';
//                        foreach ($ignorelist as $ign) {
//                            $_SESSION['success'] .= '- ' . $ign . '<br />';
//                        }
//                    }
//
//                    return 0; // Validation passed
//                };
//
//                $add_ab->add(
//                    (new TextArea('matrikel', 10))
//                    ->setDefaultValue($request['post']['matrikel'] ?? '')
//                    ->setValidation($validateMatrikelInput)
//                    ->setHelpText(vars('maximum_40'))
//                );
//
//                $add_ab->transact(vars('search_student'), $url_lang.$file_url);
//
//                if ($add_ab->isFilled()) {
//
//                    $matrikel = explode(PHP_EOL, (string) $request['post']['matrikel']);
//
//                    $ldaprdn = LDAPRDN;
//                    $ldappass = LDAPPASS;
//                    $ds = ldap_connect(LDAPDS)
//                    or die("Keine Verbindung zum LDAP server möglich.");
//
//                    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
//                    //ldap_start_tls($ds);
//                    if ($ds) {
//                        $ldapbind = ldap_bind($ds, $ldaprdn, $ldappass);
//                        if ($ldapbind) {
//                            $ignorelist = [];
//                            $studentlist = [];
//                            foreach ($matrikel as $mat) {
//                                if (strlen((int)$mat) != 7) {
//                                    $ignorelist[] = $mat;
//                                } else {
//                                    $result = ldap_search($ds, "dc=tum,dc=de", "immatrikelnr=0" . (int)$mat) or die("Error in search query");
//                                    $info = ldap_get_entries($ds, $result) or die("Error while getting entries");
//                                    if (ldap_count_entries($ds, $result) == 1) {
//                                        $lrz_kennung = $info[0]['uid'][0];
//                                        $usr_check_req = $db->query("SELECT id, firstname, lastname, matrikel FROM user WHERE username='" . $db->real_escape_string($lrz_kennung) . "'");
//                                        if ($usr_check_req->num_rows == 0) {
//                                            $db->query("INSERT INTO user SET username='" . $db->real_escape_string($lrz_kennung) . "',
//                                                        firstname='" . $db->real_escape_string($info[0]['imvorname'][0]) . "',
//                                                        lastname='" .  $db->real_escape_string($info[0]['sn'][0]) . "',
//                                                        matrikel='" .  $db->real_escape_string($info[0]['immatrikelnr'][0]) . "',
//                                                        contact_mail='" . $db->real_escape_string($info[0]['imemailadressen'][0]) . "'");
//                                        } else {
//                                            $db->query("UPDATE user SET firstname='" . $db->real_escape_string($info[0]['imvorname'][0]) . "',
//                                                        lastname='" .  $db->real_escape_string($info[0]['sn'][0]) . "',
//                                                        matrikel='" .  $db->real_escape_string($info[0]['immatrikelnr'][0]) . "',
//                                                        contact_mail='" . $db->real_escape_string($info[0]['imemailadressen'][0]) . "' WHERE username='" . $db->real_escape_string($lrz_kennung) . "'");
//                                        }
//                                    }
//                                    $new_usr_query = $db->query("SELECT id, firstname, lastname, matrikel FROM user WHERE username='" . $db->real_escape_string($lrz_kennung) . "'");
//                                    $new_usr = $new_usr_query->fetch_assoc();
//                                    if (isset($new_usr['id'])) {
//                                        $studentlist[$new_usr['id']]['matrikel'] = $new_usr['matrikel'];
//                                        $studentlist[$new_usr['id']]['firstname'] = $new_usr['firstname'];
//                                        $studentlist[$new_usr['id']]['lastname'] = $new_usr['lastname'];
//                                    } else {
//                                        $ignorelist[] = $mat;
//                                    }
//                                }
//                            }
//                        }
//                    }
//                    ldap_close($ds);
//
//                    $config['box_right'] = false;
//
//                    $add_ab2 = new PolyForm();
//                    $add_ab2->initialize($url_lang . $file_url . 'neu/' . $round, 'submit');
//
//                    echo '<h2>' . vars('Abschlussarbeiten') . ' ' . vars('submit') . '</h2>';
//
//                    $add_ab2->input_hidden('apply', 'true');
//                    $add_ab2->input_hidden('matrikel', $request['post']['matrikel']);
//
//                    $add_ab2->input_hidden('csrf_token_apply', $request['db']['csrf_token_apply']);
//                    $add_ab2->input_hidden('matrikel', $request['db']['matrikel']);
//
//                    echo '<div class="form-group row"><label class="col-sm-3 control-label">Student</label><div class="col-sm-6"><p class="form-control-static">Art</p></div><div class="col-sm-3"><p class="form-control-static">' . vars('betreuer') . '</p></div></div>';
//                    echo '<hr />';
//
//                    foreach ($studentlist as $key => $newstudent) {
//                        $studenttitle = $newstudent['lastname'] . ', ' . $newstudent['firstname'] . ' (' . $newstudent['matrikel'] . ')';
//                        $request['post']['type_' . $key] ??= '';
//                        $request['post']['lehrverpflichteter_' . $key] ??= '';
//
//                        $validateThesisType = function ($value) use ($db, $newstudent, $ab_cat, $request) {
//
//                            $error = 0;
//                            $error_unique_work = 0;
//                            $unique_wrong_mat = [];
//
//                            if (empty($value)) {
//                                return vars('correct_entries');
//                            }
//
//                            $usr_check_req1 = $db->query("SELECT id, firstname, lastname, matrikel FROM user WHERE matrikel='" . $db->real_escape_string((int)$newstudent['matrikel']) . "'");
//                            if ($usr_check_req1->num_rows == 1) {
//                                $check_usr = $usr_check_req1->fetch_assoc();
//                                if (!isset($request['post']['type_' . $check_usr['id']]) or $request['post']['type_' . $check_usr['id']] < 1 or !isset($request['post']['lehrverpflichteter_' . $check_usr['id']]) or $request['post']['lehrverpflichteter_' . $check_usr['id']] < 1) {
//                                    $error++;
//                                } elseif ($ab_cat[$request['post']['type_' . $check_usr['id']]]['is_unique'] == 1) {
//                                    $check_qry = $db->query("SELECT * FROM lehrdeputat__arbeiten WHERE matrikel='" . $check_usr['matrikel'] . "' AND sa_category='" . $request['db']['type_' . $check_usr['id']] . "' AND active");
//                                    $unique_check = $check_qry->num_rows;
//                                    if ($unique_check > 0) {
//                                        $error_unique_work++;
//                                        $unique_wrong_mat[] = $check_usr['matrikel'] . ', ' . $check_usr['lastname'] . ': ' . $ab_cat[$request['post']['type_' . $check_usr['id']]]['art'];
//                                    }
//                                }
//                            }
//
//                            if ($error > 0) {
//                                $_SESSION['error'] = vars('correct_entries');
//                            }
//
//                            if ($error_unique_work > 0) {
//                                $_SESSION['error'] = vars('er_studentsInSystem'). '<br />';
//                                foreach ($unique_wrong_mat as $errortext) {
//                                    $_SESSION['error'] .= '- '.$errortext.'<br />';
//                                }
//                            }
//
//                            return 0;
//                        };
//
//                        // Validation function for supervisor
//                        $validateSupervisor = function ($value) {
//                            if (empty($value) || $value < 1) {
//                                return vars('correct_entries');
//                            }
//                            return 0;
//                        };
//
//
//                        $add_ab2->add(
//                            (new SelectDouble(
//                                'type_' . $key,
//                                'lehrverpflichteter_' . $key,
//                                $ab_cat_options,
//                                $lv_user,
//                                $request['post']['type_' . $key],
//                                $request['post']['lehrverpflichteter_' . $key]
//                            ))
//                                ->setSizes('col-sm-6', 'col-sm-3')
//                                ->setTitle($studenttitle)
//                                ->setValidation1($validateThesisType)
//                                ->setValidation2($validateSupervisor)
//                        );
//
//                    }
//
//                    $add_ab2->transact(vars('submit'), $url_lang . $file_url);
//
//                    if ($add_ab2->isFilled()) {
//                        $unique_check = 0;
//                        $insert_counter = 0;
//                        $insert_query = '';
//                        $matrikel = explode(PHP_EOL, (string)$request['post']['matrikel']);
//                        foreach ($matrikel as $mat) {
//
//                            $usr_check_req1 = $db->query("SELECT id, firstname, lastname, matrikel FROM user WHERE matrikel='" . $db->real_escape_string((int)$mat) . "'");
//                            if ($usr_check_req1->num_rows == 1) {
//                                $check_usr = $usr_check_req1->fetch_assoc();
//                                $check_qry = $db->query("SELECT * FROM lehrdeputat__arbeiten WHERE matrikel='" . $check_usr['matrikel'] . "' AND sa_category='" . $request['db']['type_' . $check_usr['id']] . "' AND active");
//                                $unique_check = $check_qry->num_rows;
//                                if ($unique_check == 0) {
//                                    $insert_query = strlen($insert_query) > 0 ? $insert_query . ', ' : '';
//                                    $check_usr['firstname'] = $db->real_escape_string($check_usr['firstname']);
//                                    $check_usr['lastname'] = $db->real_escape_string($check_usr['lastname']);
//                                    $insert_query .= "('" . $userdata['org'] . "', '" . $round . "', '" . $request['db']['lehrverpflichteter_' . $check_usr['id']] . "', '" . $request['db']['type_' . $check_usr['id']] . "', '" . $check_usr['firstname'] . "', '" . $check_usr['lastname'] . "', '" . $check_usr['matrikel'] . "', '" . $userdata['id'] . "', '" . $time . "')";
//                                    $insert_counter++;
//                                }
//                            }
//
//                        }
//                        if ($insert_counter > 0) {
//                            $import_query = 'INSERT INTO lehrdeputat__arbeiten (lehrstuhl_id, round_id, user_id, sa_category, firstname, lastname, matrikel, edit, timestamp) VALUES ';
//                            $import_query .= $insert_query;
//                            $db->query($import_query);
//                            $_SESSION['success'] = vars('lehrdeputat_theses_entered');
//                        }
//
//                        redirect($url_lang . $file_url . '?r=' . $round);
//                    }
//                }
//            }
//        } # END ROUND EXISTS
//    } # END ROUND
//
//    if ($round == 0) {
//        require_once($url_ftp.'templates/top.php');
//
//        //            echo content(54);
//        echo '<h2>'.vars('Abschlussarbeiten').' '.vars('submit').'</h2>';
//
//        echo '<hr>';
//        echo '<strong>'.vars('select_deputat_arbeit_round').'</strong>';
//
//        echo '<div class="list-group">';
//        foreach ($prop_round as $prop) {
//            $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$prop['id']."' AND lehrstuhl_id='".$userdata['org']."'");
//            $check_submit = $check_submit_query->num_rows;
//            if ($check_submit == 0) {
//                echo '<a class="list-group-item" href="'.$url_lang.$file_url.'neu/'.$prop['id'].'">';
//                echo '<h4 class="list-group-item-heading">'.$prop['name'].'</h4>';
//                echo '<p class="list-group-item-text">First: '.date('d.m.Y H:i', $prop['timelimit']).' '.vars('time').'</p>';
//                echo '</a>';
//            }
//        }
//        echo '</div>';
//        require_once($url_ftp.'templates/bottom.php');
//    }	# ENDIF STEP == 0
//} # END ADD
//
//
//### IMPORT AB ###
//if (isset($request['get']['import'])) {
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
//                $check_user_req	= $db->query("SELECT u.id, l.lehrverpflichtung, u.firstname, u.lastname FROM lehrdeputat__user as l JOIN user as u ON l.user_id=u.id WHERE l.active AND l.round_id='".$round."' AND l.lehrstuhl_id='".$userdata['org']."' ORDER BY u.lastname");
//                if ($check_user_req->num_rows < 1) {
//                    $_SESSION['error'] = vars('lehrdeputat_no_obligors');
//                    redirect($url_lang.$file_url);
//                }
//                $lv_user[-1] = vars('preselect_option');
//                $lv_user_id_array = [];
//                while ($lv_user_tmp = $check_user_req->fetch_assoc()) {
//                    $lv_user_id_array[] = $lv_user_tmp['id'];
//                    $lv_user[$lv_user_tmp['id']] = $lv_user_tmp['firstname'].' '.$lv_user_tmp['lastname'];
//                }
//                /* PREPARE FIELDS */
//                $fields	= ['matrikel', 'sa_category', 'lehrverpflichteter'];
//                foreach ($fields as $tmp_arr) {
//                    $request['post'][$tmp_arr] ??= '';
//                    $repair[$tmp_arr] = false;
//                }
//                // find the respective semester
//                $respective_semester_query = $db->query("SELECT s.*
//                                              FROM semester s
//                                              JOIN lehrdeputat__round lr ON lr.semesterid=s.semesterid
//                                              WHERE lr.id = '".$round."'");
//                if ($respective_semester_query->num_rows != 1) {
//                    $_SESSION['error'] = vars('prev_semester_not_found');
//                    redirect($url_lang . $file_url);
//                } else {
//                    $respective_semester = $respective_semester_query->fetch_assoc();
//                    $semester_start_date = $respective_semester['startdate'];
//                    $semester_end_date = $respective_semester['enddate'];
//
//                    // get thesis and exclude already imported theses in lehrdeputat__arbeiten
//                    $thesis_query = "SELECT la.id as thesis_id, la.status, la.date_beurteilung, la.betreuer, u1.id as betreuer_uid, la.betreuer_2, u2.id as betreuer2_uid, la.firstname, la.lastname, la.pruefer_1, la.pruefer_2, la.matrikel, s.type_deputat
//                                                      FROM lehre__abschlussarbeiten la
//                                                      JOIN lehre__abschlussarbeiten_studiengang s ON la.type=s.id
//                                                      JOIN user u1 ON la.betreuer=u1.username
//                                                      LEFT JOIN user u2 ON la.betreuer_2=u2.username
//                                                      LEFT JOIN lehrdeputat__arbeiten lb ON lb.thesis_id = la.id
//                                                      WHERE la.date_abgabe >= '".$semester_start_date."'
//                                                      AND la.date_abgabe <= '".$semester_end_date."'
//                                                      AND la.status = 4
//                                                      AND la.lehrstuhl = '".$userdata['org']."'
//                                                      AND lb.thesis_id IS NULL";
//
//                    $betreuer_of_student_query = $db->query($thesis_query);
//                    if ($betreuer_of_student_query->num_rows == 0) {
//                        $_SESSION['error'] = vars('lehrdeputat_no_theses');
//                        redirect($url_lang . $file_url);
//                    } else {
//                        $thesis_list = [];
//                        $thesis_supervisors = [];
//                        $thesis_supervisor_ids = [];
//                        while ($thesis_data = $betreuer_of_student_query->fetch_assoc()) {
//                            $thesis_list[$thesis_data['thesis_id']] = $thesis_data;
//                            // populate supervisor array
//                            $thesis_supervisors[$thesis_data['thesis_id']][] = $thesis_data['betreuer_uid'];
//                            $thesis_supervisor_ids[] = $thesis_data['betreuer_uid'];
//                            if (!empty($thesis_data['betreuer_2'])) {
//                                $thesis_supervisors[$thesis_data['thesis_id']][] = $thesis_data['betreuer2_uid'];
//                                $thesis_supervisor_ids[] = $thesis_data['betreuer2_uid'];
//                            }
//                        }
//                        $thesis_supervisor_ids = array_unique($thesis_supervisor_ids);
//
//                        // check if any supervisor (out of 2 possibilities) from the thesis module is listed in teaching obligors
//                        if (empty(array_intersect($thesis_supervisor_ids, $lv_user_id_array))) {
//                            // supervisor is not listed in teaching obligors
//                            $_SESSION['error'] = vars('betreuer_not_in_obligors');
//                            redirect($url_lang . $file_url);
//                        } else {
//
//                            $add_ab_import = new PolyForm();
//                            $add_ab_import->initialize($url_lang . $file_url . 'import/' . $round, 'submit');
//
//                            echo '<h2>' . vars('import_theses') . '</h2>';
//                            $matrikel_import_string = '';
//
//                            echo '<table class="table table-bordered">';
//                            echo '<thead>';
//                            echo '<tr>';
//                            echo '<th scope="col">' . vars('select') . '</th>';
//                            echo '<th scope="col">Student</th>';
//                            echo '<th scope="col">' . vars('betreuer') . '</th>';
//                            echo '</tr>';
//                            echo '</thead>';
//                            echo '<tbody>';
//
//                            foreach ($thesis_list as $thesis_key => $thesis_value) {
//                                // get a selectable list of supervisors
//                                $selectable_supervisor_array = [];
//
//                                foreach ($lv_user as $u_key => $u_value) {
//                                    if (in_array($u_key, $thesis_supervisors[$thesis_value['thesis_id']])) {
//                                        $selectable_supervisor_array[$u_key] = $u_value;
//                                    }
//                                }
//                                if (!empty($selectable_supervisor_array)) {
//                                    $studenttitle = $thesis_value['lastname'] . ', ' . $thesis_value['firstname'] . ' (' . $thesis_value['matrikel'] . ') - ' . $ab_cat[$thesis_value['type_deputat']]['art'];
//                                    $add_ab_import->add(
//                                        (new SelectCheckbox(
//                                            'lehrverpflichteter_' . $thesis_key,
//                                            $selectable_supervisor_array,
//                                            true,
//                                            $studenttitle,
//                                            'import_checkbox' . $thesis_key,
//                                        ))
//                                    );
//                                }
//                            }
//
//                            echo '</tbody>';
//                            echo '</table>';
//
//                            $add_ab_import->transact(vars('submit'), $url_lang . $file_url);
//
//                            if ($add_ab_import->isFilled()) {
//                                $insert_query = '';
//                                $insert_counter = 0;
//
//                                foreach ($thesis_list as $key => $thesis_data) {
//                                    // ignore the import if the entry is not selected
//                                    if (isset($request['post']['import_checkbox' . $key])) {
//                                        $insert_query = strlen($insert_query) > 0 ? $insert_query . ', ' : '';
//                                        $insert_query .= "('" . $userdata['org'] . "', '" . $round . "', '" . $request['db']['lehrverpflichteter_' . $key] . "', '" . $key . "', '" . $thesis_data['type_deputat'] . "', '" . $thesis_data['firstname'] . "', '" . $thesis_data['lastname'] . "', '" . $thesis_data['matrikel'] . "', '" . $userdata['id'] . "', '" . $time . "')";
//                                        $insert_counter++;
//                                    }
//                                }
//
//                                if (empty($insert_query)) {
//                                    $_SESSION['error'] = vars('correct_entries');
//                                    redirect($url_lang . $file_url);
//                                } else {
//                                    $myQuery = 'INSERT IGNORE INTO lehrdeputat__arbeiten (lehrstuhl_id, round_id, user_id, thesis_id, sa_category, firstname, lastname, matrikel, edit, timestamp) VALUES ';
//                                    $myQuery = $myQuery . $insert_query;
//                                    $db->query($myQuery);
//                                    $_SESSION['success'] = 'Abschlussarbeit(en) eingetragen';
//
//                                    redirect($url_lang . $file_url . '?r=' . $round);
//                                }
//                            }
//                        }
//                    }
//                }
//            } # END ROUND EXISTS
//        } # END ROUND
//
//        // select round
//        if ($round == 0) {
//            // get the semester round automatically (the 1 round that is closest and opened)
//            // add time starting and active condition
//            $previous_round_query = $db->query("SELECT id
//                                      FROM lehrdeputat__round
//                                      WHERE (timestarting IS NULL OR timestarting <= $time )
//                                      AND  timelimit > $time
//                                      AND active
//                                      ORDER BY timelimit DESC
//                                      LIMIT 1");
//
//            // succeed to fetch the round
//            if ($previous_round_query->num_rows == 1) {
//                $round = $request['get']['r'] = $previous_round_query->fetch_assoc()['id'];
//                redirect($url_lang . $file_url . 'import/' . $round);
//            } else {
//                // failed to fetch the round -> let user select the round manually
//                require_once($url_ftp . 'templates/top.php');
//
//                echo '<h2>' . vars('Abschlussarbeiten') . ' ' . vars('submit') . '</h2>';
//
//                echo '<hr>';
//                echo '<strong>' . vars('select_deputat_arbeit_round') . '</strong>';
//
//                echo '<div class="list-group">';
//                foreach ($prop_round as $prop) {
//                    $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='" . $prop['id'] . "' AND lehrstuhl_id='" . $userdata['org'] . "'");
//                    $check_submit = $check_submit_query->num_rows;
//                    if ($check_submit == 0) {
//                        echo '<a class="list-group-item" href="' . $url_lang . $file_url . 'import/' . $prop['id'] . '">';
//                        echo '<h4 class="list-group-item-heading">' . $prop['name'] . '</h4>';
//                        echo '<p class="list-group-item-text">First: ' . date('d.m.Y H:i', $prop['timelimit']) . ' ' . vars('time') . '</p>';
//                        echo '</a>';
//                    }
//                }
//                echo '</div>';
//                require_once($url_ftp . 'templates/bottom.php');
//            }
//        }	# ENDIF STEP == 0
//    } # END ELSE ROUND AVAILABLE
//}
//
//
//if (!isset($request['get']['add']) and !isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['import'])) {
//    $req_ab	= $db->query("SELECT a.id, a.firstname, a.lastname, a.matrikel, a.sa_category, u.firstname as ufirstname, u.lastname as ulastname, a.user_id
//                          FROM lehrdeputat__arbeiten as a
//                          JOIN user as u ON a.user_id=u.id
//                          WHERE a.active AND a.lehrstuhl_id='".$userdata['org']."' AND a.round_id='".$get_round."'
//                          ORDER BY a.sa_category, a.lastname");
//    $check_submit_query = $db->query("SELECT * FROM lehrdeputat__submitted WHERE round_id='".$get_round."' AND lehrstuhl_id='".$userdata['org']."'");
//    $check_submit = $check_submit_query->num_rows;
//
//    require_once($url_ftp.'templates/top.php');
//
//    echo content(203);
//
//    /* SWITCH ANTRAGSRUNDE */
//    $round_select = new PolyForm();
//    $round_select->switch_round($round, $get_round);
//
//    echo '<br>';
//    echo '<ul class="nav nav-tabs" role="tablist">';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Erfassung/Verpflichtete?r='.$get_round.'">'.vars('lehrverpflichtete').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu" href="'.$url_lang.'Lehrdeputate/Erfassung/Veranstaltungen?r='.$get_round.'">'.vars('events').'</a></li>';
//    echo '<li class="nav-item"><a class="nav-link amenu active" href="'.$url_lang.$file_url.'?r='.$get_round.'">'.vars('supervisedWork').'</a></li>';
//    echo '</ul>';
//
//    echo '<p></p>';
//    if ($check_submit != 0) {
//        echo '<div class="alert alert-success" role="alert">'.vars('deputationsSubmitted').'</div>';
//    }
//
//    if ($check_submit == 0) {
//        echo '<p><a href="'.$url_lang.$file_url.'neu/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span>'.vars('enterNewThesis').'</a>';
//        echo ' <a href="'.$url_lang.$file_url.'import/'.$get_round.'" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-import" aria-hidden="true"></span>'.vars('import_theses').'</a></p>';
//    }
//
//    echo '<table class="table table-striped"><thead><tr><th>Student</th><th>'.vars('art').'</th><th>SWS</th><th>'.vars('betreuer').'</th><th class="col-sm-2">'.vars('action').'</th></tr></thead>';
//    echo '<tbody>';
//    while ($deputat_ab	= $req_ab->fetch_assoc()) {
//        echo '<tr>';
//        if (!$deputat_ab['sa_category']) {
//            echo '<td>'.$deputat_ab['firstname'].' '.$deputat_ab['lastname'].' ('.$deputat_ab['matrikel'].') '.'<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true" title="'.vars('fill_fields').'"></span></td>';
//        } else {
//            echo '<td>'.$deputat_ab['firstname'].' '.$deputat_ab['lastname'].' ('.$deputat_ab['matrikel'].')</td>';
//        }
//        if (isset($deputat_ab['sa_category'])) {
//            echo '<td>'.$ab_cat[$deputat_ab['sa_category']]['art'].'</td>';
//            echo '<td>'.$ab_cat[$deputat_ab['sa_category']]['faktor'].'</td>';
//        } else {
//            echo '<td></td>';
//            echo '<td></td>';
//        }
//        echo '<td>'.$deputat_ab['ufirstname'].' '.$deputat_ab['ulastname'].'</td>';
//        echo '<td>';
//        if ($check_submit == 0) {
//            echo '<a href="'.$url_lang.$file_url.'bearbeiten/'.$deputat_ab['id'].'" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a> ';
//            echo '<a href="'.$url_lang.$file_url.'loeschen/'.$deputat_ab['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
//        }
//        echo '</td>';
//        echo '</tr>';
//    }
//    echo '</tbody>';
//    echo '</table>';
//
//    require_once($url_ftp.'templates/bottom.php');
//}
