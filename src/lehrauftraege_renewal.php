<?php

global $db, $time, $url_lang, $userdata, $ip, $url_ftp;
const koinon_cms = true;

$access	= 2;
$rights = 0;
$module = 4;
require_once('includes/global.php');

$filename	=	'lehrauftraege_renewal';
$subdir    =	'la_genehmigung';
$dir		=	'lst_extla';

$file_url	= 'Lehrauftraege/Verlaengerung/';
$config['box_right'] = content(67);

/* PREPARE DATA */

# PROP-Rounds
$prop_round_result	= $db->query("
    SELECT * FROM lehrauftrag__round WHERE (timestarting IS NULL OR timestarting <= $time) 
    AND timelimit > $time 
    AND active 
    ORDER BY timelimit ASC
");

while ($prop_round_tmp = $prop_round_result->fetch_assoc()) {
    $prop_round[$prop_round_tmp['id']]['id']	= $prop_round_tmp['id'];
    $prop_round[$prop_round_tmp['id']]['name']	= $prop_round_tmp['name'];
    $prop_round[$prop_round_tmp['id']]['sorted_name']	= $prop_round_tmp['sorted_name'];
    $prop_round[$prop_round_tmp['id']]['timelimit']	= $prop_round_tmp['timelimit'];
}

# define options
$req_studiengang	= $db->query("SELECT id, name FROM studiengang WHERE active");
$studiengang[-1] = vars('preselect_option');
while ($stud_tmp	= $req_studiengang->fetch_assoc()) {
    $studiengang[$stud_tmp['id']] = $stud_tmp['name'];
}
$vl_type_options = [-1 => vars('preselect_option'), 1 => vars('lecture'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical')];
$vl_art_options		= [-1 => vars('preselect_option'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
$besoldet_options	= [-1 => vars('preselect_option'), 2 => vars('unpaid'), 1 => vars('paid')];
$genehmigt_options	= [-1 => vars('No'), 0 => vars('pending2'), 1 => vars('Yes')];
$anrede_options = [-1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
$bscmsc_options = [-1 => vars('preselect_option'), 1 => 'B.Sc.', 2 => 'M.Sc.'];
$yesno_options = [-1 => vars('preselect_option'), 1 => vars('Yes'), 2 => vars('No')];
$semester_options = [-1 => vars('preselect_option'), 'ws' => 'WS', 'ss' => 'SS', 'wsss' => vars('both')];



### MAIN ###
if (!isset($request['get']['add']) and !isset($request['get']['del']) and !isset($request['get']['edit']) and !isset($request['get']['renew'])) {
    /* SELECT ROUND */
    $round = [];
    $round_req  = $db->query("SELECT * FROM lehrauftrag__round WHERE active ORDER BY timelimit DESC LIMIT 6");
    $round_max['value'] = 0;
    $round_max['id']    = 0;

    while ($round_tmp  = $round_req->fetch_assoc()) {
        $round[$round_tmp['id']]  = $round_tmp['name'];
        $evaround[$round_tmp['id']]['sorted_name'] = $round_tmp['sorted_name'];
        if ($round_max['value'] < $round_tmp['timelimit']) {
            $round_max['value']  = $round_tmp['timelimit'];
            $round_max['id']     = $round_tmp['id'];
        }
    }

    $request['get']['r']	= isset($request['get']['r']) ? (int)$request['get']['r'] : '';
    if (isset($round[(int)$request['get']['r']])) {
        $get_round  = (int)$request['db']['r'];
    } else {
        $get_round  = $round_max['id'];
    }


    $req_eva	= $db->query("SELECT v.id, d.type, v.round_id, d.dozent_vorname, d.dozent_name, d.dozent_titel, d.dauer_h, d.veranstaltung FROM lehrauftrag__dozenten as d JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id WHERE v.active AND d.lehrstuhl_id='".$userdata['org']."' AND v.round_id='".$get_round."'");

    require_once($url_ftp.'templates/top.php');

    echo content(45);

    echo '<p><a href="'.$url_lang.$file_url.'verlaengern/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('extend_ta').'</a></p>';

    $round_select = new PolyForm();
    $round_select->switch_round($round, $get_round);

    echo '<table class="table table-striped">';
    echo '<thead>';
    echo '<tr>
		<th>ID</th>
		<th>'.vars('dozent').'</th>
		<th>'.vars('art').'</th>
		<th>'.vars('veranstaltung').'</th>
		<th>'.vars('dauer').'</th>
		<th></th></tr>';
    echo '</thead>';
    echo '<tbody>';
    while ($eva	= $req_eva->fetch_assoc()) {
        echo '<tr>';
        echo '<td>LA-'.$evaround[$eva['round_id']]['sorted_name'].'-'.$eva['id'].'</td>';
        echo '<td>'.$eva['dozent_titel'].' '.$eva['dozent_vorname'].' '.$eva['dozent_name'].'</td>';
        echo '<td>'.$vl_type_options[$eva['type']].'</td>';
        echo '<td>'.$eva['veranstaltung'].'</td>';
        echo '<td>'.$eva['dauer_h'].' SWS</td>';
        echo '<td>';
        echo '<a href="'.$url_lang.$file_url.'loeschen/'.$eva['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a>';
        echo '</td>';
        echo '</tr>';
    }
    echo '<tbody>';
    echo '</table>';

    require_once($url_ftp.'templates/bottom.php');
}




if (isset($request['get']['del'])) {
    $check = $db->query("SELECT * FROM lehrauftrag__verlaengerung as v JOIN lehrauftrag__dozenten as d ON v.dozent_id=d.id WHERE v.id='".$request['db']['del']."' AND v.active AND d.active AND d.lehrstuhl_id='".$userdata['org']."'");

    if ($check->num_rows != 1) {
        $_SESSION['error'] = vars('not_found');
        redirect($url_lang.$file_url);
    } else {
        $eva	= $check->fetch_assoc();

        $del_gen = new PolyForm();
        require_once(__DIR__ . '/templates/top.php');
        echo content(45);
        $del_gen->initialize($url_lang.$file_url.'loeschen/'.$request['db']['del'], 'deleted');
        echo '<h2>'.vars('withdraw_ta').'</h2>';
        echo '<p>'.vars('should_extension').' <strong>'.$eva['veranstaltung'].' ('.$vl_type_options[$eva['type']].' - '.$eva['dozent_titel'].' '.$eva['dozent_vorname'].' '.$eva['dozent_name'].')</strong> '.vars('confirm_delete').'</p>';
        $del_gen->transact(vars('delete'), $url_lang.$file_url);
        require_once(__DIR__ . '/templates/bottom.php');

        if ($del_gen->isFilled()) {
            $db->query("UPDATE lehrauftrag__verlaengerung SET active=0 WHERE id='".$request['db']['del']."'");
            $_SESSION['success']	=	vars('ta_ext_del');
            redirect($url_lang.$file_url);
        } # NOT SUBMITTED
    } # ENTRY FOUND
}

### RENEW LA ###
if (isset($request['get']['renew'])) {
    $no_round = false;
    $round	= isset($request['get']['r']) ? (int)$request['get']['r'] : 0;

    if ($prop_round_result->num_rows == 0) {
        $no_round = true;
    } else {
        if ($round > 0) {
            if (!isset($prop_round[$round])) {
                unset($request['get']['r']);
                $round = 0;
            } else {
                /* PREPARE FIELDS */
                $fields	= ['lst_select', 'veranstaltung', 'dozent_mail'];
                foreach ($fields as $tmp_arr) {
                    $request['post'][$tmp_arr] ??= '';
                    $repair[$tmp_arr] = false;
                }


                $auftrag_query = "SELECT * FROM lehrauftrag__dozenten d WHERE d.active AND d.genehmigt>0 AND d.lehrstuhl_id='".$userdata['org']."' AND NOT EXISTS ( SELECT 1 FROM lehrauftrag__verlaengerung v WHERE d.id=v.dozent_id AND v.active AND round_id='".$round."' )";
                $get_auftraege = $db->query($auftrag_query);
                if ($get_auftraege->num_rows < 1) {
                    $_SESSION['error'] = vars('no_ta_renewal');
                    redirect($url_lang.$file_url);
                }

                $la_av = [];
                while ($la = $get_auftraege->fetch_assoc()) {
                    $la_av[$la['id']]['besoldet'] = $la['besoldet'];
                    $la_av[$la['id']]['finanzierung'] = $la['finanzierung'];
                    $la_av[$la['id']]['dozent_titel'] = $la['dozent_titel'];
                    $la_av[$la['id']]['dozent_vorname'] = $la['dozent_vorname'];
                    $la_av[$la['id']]['dozent_name'] = $la['dozent_name'];
                    $la_av[$la['id']]['dozent_mail'] = $la['dozent_mail'];
                    $la_av[$la['id']]['veranstaltung'] = $la['veranstaltung'];
                    $la_av[$la['id']]['tumonlinelv'] = $la['tumonlinelv'];
                    $la_av[$la['id']]['extention_active'] = $la['extention_active'];

                    //                        $request['db']['lv_number_'.$la['id']] = $la['tumonlinelv'];

                    $repair['personalbogen_'.$la['id']] = false;
                    $repair['additionaldata_'.$la['id']] = false;
                    $repair['finanzierung_'.$la['id']] = false;
                    $repair['dozent_mail_'.$la['id']] = false;

                    //                        $repair['lv_number_'.$la['id']] = false;
                }


                $la_renew = new PolyForm();
                require_once($url_ftp.'templates/top.php');

                echo content(45);

                echo '<h2>'.vars('extend_ta_for').': '.$prop_round[$round]['name'].'</h2>';

                echo '<p>'.vars('contact_ta_admin').'</p>';
                $la_renew->initialize($url_lang.$file_url.'verlaengern/'.$round, 'apply', 'post', 'multipart/form-data');

                echo '<table class="table table-striped">';
                echo '<thead>
                            <tr>
                                <th>' . vars('extend') . '</th>
                                <th>' . vars('veranstaltung') . '</th>
                                <th>' . vars('last_sem_participants') . '</th>
                            </tr>
                          </thead>';
                echo '<tbody>';
                foreach ($la_av as $id => $la) {
                    if ($la['extention_active']) {
                        echo '<tr><td>';
                        $la_renew->add((new Checkbox("veranstaltung[]", [$id => '']))->setTitle(''));
                        //                            ->setValidation(function()use($url_lang,$file_url,$id){
                        //                                if(!isset($_POST['veranstaltung']) or empty($_POST['veranstaltung']) or !is_array($_POST['veranstaltung'])){
                        //                                    return 1;
                        //                                }
                        //                                return 0;
                        //                            }));
                        echo '</td>';
                        echo '<td>
                                <p>
                                    <label for="' . $id . '">
                                        ' . $la['dozent_titel'] . ' ' . $la['dozent_vorname'] . ' ' . $la['dozent_name'] . '<br />
                                        ' . $la['veranstaltung'] . '
                                    </label>
                                </p>
                                <b>';
                        $la_renew->add((new TextArea('lv_number_' . $id, 1))
                            ->setTitle('LV')
                            ->setDefaultValue(htmlspecialchars((string)$la['tumonlinelv']))
                            ->setSize('col-sm-3')
                            ->setRequired(!empty($_POST['veranstaltung']) && is_array($_POST['veranstaltung']) && in_array($id, $_POST['veranstaltung']))
                            ->setValidation(fn ($f) => empty($f)));
                        echo '</b><b>';
                        $la_renew->add((new TextArea('mail_' . $id, 1))
                            ->setTitle(vars('tum_email'))
                            ->setDefaultValue($la['dozent_mail'] ?? '')
                            ->setSize('col-sm-8')
                            ->setRequired(!empty($_POST['veranstaltung']) && is_array($_POST['veranstaltung']) && in_array($id, $_POST['veranstaltung']))
                            ->setValidation(function ($mail) use ($la) {
                                if (empty($mail) or
                                    !preg_match("/\A\S{1,193}@((\w{1,10}\.)?tum\.de|mytum\.de)\Z/", (string) $mail) or
                                    strlen((string) $mail) > 200) {
                                    $dozent_full_name = $la['dozent_titel'] . ' ' . $la['dozent_vorname'] . ' ' . $la['dozent_name'];
                                    return sprintf(vars('error_tum_email_invalid_ansprechpartner'), vars('additional_data') . ' for ' . $dozent_full_name);
                                } else {
                                    return 0;
                                }
                            }));
                        echo '</b>';
                        $la_renew->input_hidden('besoldet_' . $id, $la['besoldet']);
                        if ($la['besoldet'] == 1) {
                            $la_renew->add((new TextArea('finanzierung_' . $id, 5))
                                ->setTitle(vars('finanzierung'))
                                ->setDefaultValue($la['finanzierung'])
                                ->setSize('col-sm-5')
                                ->setRequired(!empty($_POST['veranstaltung']) && is_array($_POST['veranstaltung']) && in_array($id, $_POST['veranstaltung']))
                                ->setHelpText(vars('finanzierung_help'))
                                ->setValidation(fn ($f) => empty($f)));
                        }
                        //                            $la_renew->input('email_' . $id, $request['post']['email_'], $repair);

                        $la_renew->add((new PdfFileInput('additionaldata_' . $id))
                            ->setHelpText(vars('file_renewal_hlp'))
                            ->setTitle(vars('additional_data'))
                            ->setMandatory(false)
                            ->setRequired(false));
                        echo '</td>';
                        echo '<td>
                                <p>' . vars('num_participants') . '</p>';
                        $la_renew->add((new TextArea('teilnehmer_' . $id, 1))
                            ->setTitle('LV')
                            ->setSize('col-sm-4')
                            ->setRequired(!empty($_POST['veranstaltung']) && is_array($_POST['veranstaltung']) && in_array($id, $_POST['veranstaltung']))
                            ->setValidation(fn ($f) => empty($f)));
                        echo '</p>
                                <p>';
                        $la_renew->add((new TextArea('prueffaelle_' . $id, 1))
                            ->setTitle(vars('examination'))
                            ->setSize('col-sm-4')
                            ->setRequired(!empty($_POST['veranstaltung']) && is_array($_POST['veranstaltung']) && in_array($id, $_POST['veranstaltung']))
                            ->setValidation(fn ($f) => empty($f)));
                        echo '</p>
                              </td>
                              </tr>';
                    }
                }
                echo '</tbody></table>';

                $la_renew->transact(vars('extend'), $url_lang.$file_url);
                require_once($url_ftp.'templates/bottom.php');

                if ($la_renew->isFilled()) {
                    if (!isset($request['post']['veranstaltung']) or empty($request['post']['veranstaltung']) or !is_array($request['post']['veranstaltung'])) {
                        $_SESSION['error'] = vars('correct_entries_no_la_selected');
                        redirect($url_lang.$file_url.'verlaengern/'.$round);
                    }

                    foreach ($request['post']['veranstaltung'] as $la_id) {
                        $extend_lehrauftrag[$la_id]['teilnehmer'] = $request['db']['teilnehmer_' . $la_id];
                        $extend_lehrauftrag[$la_id]['prueffaelle'] = $request['db']['prueffaelle_'.$la_id];
                        $extend_lehrauftrag[$la_id]['lv_number'] = $request['db']['lv_number_'.$la_id];
                        $extend_lehrauftrag[$la_id]['mail'] = $request['db']['mail_'.$la_id];
                        $extend_lehrauftrag[$la_id]['finanzierung'] = $request['db']['finanzierung_'.$la_id] ?? 0;
                        $extend_lehrauftrag[$la_id]['besoldet'] = $request['db']['besoldet_'.$la_id];
                        //                        #REQUIRE Personalbogen
                        //                        #OPTIONAL Personalbogen
                        //                            if (!empty($_FILES["personalbogen_".$la_id]['name'])) {
                        //                                if (!check_file_upload($_FILES["personalbogen_".$la_id])) {
                        //                                    $error++;
                        //                                    $repair["personalbogen_".$la_id] = true;
                        //                                }
                        //                            }
                    }
                    foreach ($extend_lehrauftrag as $key => $val) {
                        $lehrauftrag_dir = $config['lehrauftrag_dir'] . $key . '/' . $round . '/';
                        if (!file_exists($lehrauftrag_dir)) {
                            mkdir($lehrauftrag_dir, 0777, true);
                        }
                        #$file_personalbogen = $time . '_Personalbogen.pdf';
                        $file_personalbogen = '';
                        ###move_uploaded_file($_FILES["personalbogen_".$key]["tmp_name"], $lehrauftrag_dir . $file_personalbogen);
                        $file_verguetung = '';
                        if (!empty($_FILES["additionaldata_".$key]['name'])) {
                            $file_verguetung = $time . '_weitereDaten.pdf';
                            move_uploaded_file($_FILES["additionaldata_".$key]["tmp_name"], $lehrauftrag_dir . $file_verguetung);
                        }


                        $query = "INSERT INTO lehrauftrag__verlaengerung SET round_id='" . $round . "', dozent_id='" . $key . "', teilnehmer='" . $val['teilnehmer'] . "', prueffaelle='" . $val['prueffaelle'] . "', file_personalbogen='".$file_personalbogen."', file_additionaldata='".$file_verguetung."', edit='" . $userdata['id'] . "', timestamp='" . $time . "'";
                        $db->query($query);

                        $change_str_renew = ";renewed by " . $userdata['username'] . " on " . $time . " from " . $ip;
                        $update_query = "UPDATE lehrauftrag__dozenten
                                             SET  tumonlinelv='".$val['lv_number']."', finanzierung='" . $val['finanzierung'] . "', dozent_mail='" . $val['mail'] . "', edit='".$userdata['id']."', change_history=CONCAT(IFNULL(change_history, ''), '".$change_str_renew."')
                                             WHERE id='".$key."'";
                        $db->query($update_query);
                        #Can use: SET change_history = CONCAT(SUBSTRING(change_history, LOCATE(';', change_history) + 1), ' $change_str_renew')  to reset the renewals

                        #MESSAGE TO USER
                        $contactmgmt = getSchoolContactEmail('Lehraufträge - School');
                        $msg = require __DIR__ . '/content/lehrauftrag_renewal_user.php';
                        #$msg = $la_av[$key]['dozent_name'];
                        $msg_title = 'Lehrauftrag #' . $key . 'Verlängerung beantragt';
                        $msg_recipient_user = $userdata['username'].'@mytum.de';
                        $mail = new MyMailer($msg, $msg_title, $msg_recipient_user);
                        if ($contactmgmt) {
                            $mail->addCC($contactmgmt['email']);
                        }
                        $mailSuccess = $mail->sendMyMail();

                        #Message(same as new LA) to school office
                        if ($contactmgmt) {
                            $msg = require __DIR__ . '/content/lehrauftrag_renewal_school_office.php';
                            $msg_title = 'Neuer Lehrauftrag #' . $config['school'] .'-LA-' . $key;
                            $msg_recipient = $contactmgmt['email'];
                            $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                            $mailSuccess = $mail->sendMyMail();
                        } else {
                            $_SESSION['error'] = vars('contact_mail_not_exist') . "'Lehraufträge'";
                            redirect($url_lang . $file_url);
                        }
                    }
                    $_SESSION['success'] = vars('la_success_session');
                    redirect($url_lang . $file_url);
                } # LAs vorhanden
            } # ROUND available
        } # $_GET > 0
    }

    if ($round == 0) {
        require_once($url_ftp.'templates/top.php');
        echo content(45);
        echo '<h2>'.vars('extend_ta').'</h2>';

        if ($no_round) {
            echo ''.vars('no_ta_renewed').'';
        } else {
            echo '<p>'.vars('select_la_round').'</p>';
            echo '<div class="list-group">';
            foreach ($prop_round as $prop) {
                echo '<a class="list-group-item" href="'.$url_lang.$file_url.'verlaengern/'.$prop['id'].'">';
                echo '<h4 class="list-group-item-heading">'.$prop['name'].'</h4>';
                echo '<p class="list-group-item-text">'.vars('frist').': '.date('d.m.Y H:i', $prop['timelimit']).' '.vars('time').'</p>';
                echo '</a>';
            }
            echo '</div>';
        }
        require_once($url_ftp.'templates/bottom.php');
    }
}
