<?php

global $url, $userdata,$request, $db, $url_lang, $date_today, $url_ftp, $config, $time, $ip, $user_type, $userrights, $userright_cat, $js_optional_section;
const koinon_cms = true;

$access = 4;
$rights = 13;
$module = 13;
require_once('includes/global.php');

$filename = 'thesis_grading';
$subdir = 'thesis_management';
$dir = 'thesis';
$file_url = 'Theses/Verwaltung/';

require_once('thesis/models/ThesisGradingModel.php');
require_once('thesis/views/ThesisGradingView.php');
require_once('thesis/controllers/ThesisGradingController.php');


$view = new ThesisGradingView();
$model = new ThesisGradingModel($db);
$controller = new ThesisGradingController($model, $view);

$controller->handleRequest($request);


//$js_datalist = '    <link href="' . $url . 'css/select2.min.css" rel="stylesheet" />
//                    <link href="' . $url . 'css/select2-bootstrap.css" rel="stylesheet" />
//                    <script src="' . $url . 'js/select2.min.js"></script>
//                    <script> $(document).ready(function() {
//                        $("#chair").select2();
//                    });
//                                </script>';
//$ab_type = [0 => vars('preselect_option'), 1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
//$ab_lang = [0 => vars('not_defined'), 1 => vars('german'), 2 => vars('english')];
//$filtered_ab_lang = array_filter($ab_lang, fn ($value, $key) => $key !== 0, ARRAY_FILTER_USE_BOTH);
//$ab_status = [-2 => vars('thesis_returned'), -1 => vars('zulassung_nicht'), 0 => vars('gemeldet_confstu'), 1 => vars('gemeldet_varaussetzung'), 2 => vars('zulassungsvoraussetzungen_gep'), -4 => vars('thesis_uploaded_grade'), -3 => vars('not_confirmed_thesis'), 3 => vars('bewertet'), 4 => vars('online_eintragen'), 5 => vars('alle_abschlussarbeiten')];
//$yesno = [0 => vars('no'), 1 => vars('yes')];
//$yesno_options = [1 => vars('yes'), 2 => vars('no')];
//$verlaengerung_typ = [0 => vars('preselect_option'), 1 => vars('sickness'), 2 => vars('other')];
//
//
//# If $userdata['study_responsible_str'] is an empty string, we use '' instead so that `IN ('')` stays valid SQL (`IN ()` would be invalid).
//# If it is not empty, we do not want quotes (because `IN ('1,2,3')` gets interpreted as though 1,2,3 was some kind of float)
//$study_responsible_str = $userdata['study_responsible_str'];
//if ($study_responsible_str == '') {
//    $study_responsible_str = "''";
//}
//
//$abschlussid_req = $db->query("SELECT * FROM abschluss_mgmt WHERE active");
//$abschlussid_sel[0] = vars('preselect_option');
//while ($abschlussid_tmp = $abschlussid_req->fetch_assoc()) {
//    $abschlussid_sel[$abschlussid_tmp['abschlussid']] = $abschlussid_tmp['ab_name'];
//}
//
//
//$study_req = $db->query("SELECT a.id, s.id as studiengangid, m.exchange_prog, m.abschlussid as ab_id, m.ab_name,s.tumonline_id, s.name, s.kennzahl, a.type, a.abschlussid, a.type_duration, a.duration_unit, a.meldung, a.questionnaire, a.zulassung, a.presentation_req, a.graded_presentation, a.ft_ranking, a.ansprechpartner, a.ansprechpartner_mail FROM lehre__abschlussarbeiten_studiengang a JOIN studiengang s ON a.studiengang=s.id JOIN abschluss_mgmt m ON m.abschlussid=a.abschlussid WHERE s.active AND a.active AND m.active ORDER BY a.studiengang, a.type");
//$study_type_select[0] = vars('preselect_option');
//while ($study_tmp = $study_req->fetch_assoc()) {
//    if ($study_tmp['exchange_prog'] == 1) {
//        $addon_erasmus = ' (' . $study_tmp['ab_name'] . ')';
//    } else {
//        $addon_erasmus = '';
//    }
//    $study_type_select[$study_tmp['id']] = $ab_type[$study_tmp['type']] . $addon_erasmus . ' ' . $study_tmp['name'];
//    if (in_array($study_tmp['studiengangid'], $userdata['study_responsible'])) {
//        $study_type[$study_tmp['studiengangid']] = $study_tmp['name'];
//    }
//    $as_kennzahl[$study_tmp['id']] = $study_tmp['kennzahl'];
//    $study_type_email[$study_tmp['id']] = $study_tmp['name'];
//    $study_type_by_id[$study_tmp['id']] = $study_tmp['name'];
//    $study_type_contact[$study_tmp['id']] = $study_tmp['ansprechpartner'];
//    $ab_type_def[$study_tmp['id']] = $ab_type[$study_tmp['type']] . $addon_erasmus;
//    $study_program_id[$study_tmp['id']] = $study_tmp['studiengangid'];
//    $ab_type_duration[$study_tmp['id']] = $study_tmp['type_duration'];
//    $ab_duration_unit[$study_tmp['id']] = $study_tmp['duration_unit'];
//    $meldung_required[$study_tmp['id']] = $study_tmp['meldung'] == 1;
//    $zulassung_required[$study_tmp['id']] = $study_tmp['zulassung'] == 1;
//    $graded_presentation[$study_tmp['id']] = $study_tmp['graded_presentation'] == 1;
//    $presentation_req[$study_tmp['id']] = $study_tmp['presentation_req'] == 1;
//    $questionnaire_required[$study_tmp['id']] = $study_tmp['questionnaire'] == 1;
//    $ansprechpartner_mail[$study_tmp['id']] = $study_tmp['ansprechpartner_mail'];
//    $ab_tumonline_ref[$study_tmp['kennzahl']][$study_tmp['abschlussid']][] = $study_tmp['id'];
//    $study_to_type[$study_tmp['studiengangid']][$study_tmp['type']] = true;
//    $org_tumonline[$study_tmp['id']] = $study_tmp['tumonline_id'];
//    $abschluss_type_id[$study_tmp['id']] = $study_tmp['type'];
//
//}

//if (isset($request['get']['done'])) {
//    $req_ab = $db->query("SELECT status FROM lehre__abschlussarbeiten WHERE active AND id='" . $request['db']['done'] . "'");
//    if ($req_ab->num_rows == 1) {
//        $ab = $req_ab->fetch_assoc();
//        if ($ab['status'] == 3 and isset($request['get']['reset'])) {
//            $updqry = "UPDATE lehre__abschlussarbeiten SET status=2, grade=NULL, grade_tumonline=NULL, grade_presentation=NULL, grade_presentation_tumonline=NULL, grade_confirmed=0 WHERE active AND id='" . $request['db']['done'] . "'";
//        } else {
//            $updqry = "UPDATE lehre__abschlussarbeiten SET status=3 WHERE active AND id='" . $request['db']['done'] . "'";
//        }
//        $db->query($updqry);
//        $_SESSION['success'] = vars('success_editedthesis');
//        redirect($url_lang . $file_url);
//    } else {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    }
//}
//
//if (isset($request['get']['finished'])) {
//    $req_ab = $db->query("SELECT a.status, a.sperrvermerk, a.additional_data_link, a.grade,a.grade_tumonline, a.grade_presentation, a.grade_presentation_tumonline, a.type, s.type as stype, s.abschlussid, s.presentation_req, s.graded_presentation, a.lastname, a.firstname, a.matrikel, a.title_de, a.title_en, a.language, l.name as lehrstuhl, a.title_temp, a.date_abgabe, a.verlaengerung_final, a.date_vortrag, a.date_beurteilung, a.date_beginn, a.date_end, a.unterbrechung, a.verlaengerung_begruendung, a.auslaendischer_pruefer, a.betreuer,a.betreuer_2, a.pruefer_1, a.pruefer_2, l.tumonline_orgid," .
//        " concat(sup.firstname, ' ', sup.lastname) AS betreuer_name" .
//        " FROM lehre__abschlussarbeiten a" .
//        " LEFT JOIN user sup ON a.betreuer=sup.username" .
//        " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
//        " JOIN lehrstuhl l ON a.lehrstuhl=l.id WHERE a.id='" . $request['db']['finished'] . "' AND a.active");
//    if ($req_ab->num_rows == 1) {
//        $ab = $req_ab->fetch_assoc();
//
//        $ab_lehrstuhl_orgid[$ab['lehrstuhl']] = htmlspecialchars_decode((string) $ab['tumonline_orgid']);
//
//        $ungraded_presentation = false;
//        if ($ab['presentation_req'] == 1 and $ab['graded_presentation'] == 0) {
//            $ungraded_presentation = true;
//        }
//        $typenConfig = '';
//        if ($ab['abschlussid'] == 17) {
//            $typenConfig = "Bachelor' Thesis";
//        } else {
//            $typenConfig = "Master' Thesis";
//        }
//        if ($ungraded_presentation) {
//            if ($ab['abschlussid'] == 17) {
//                $typenConfig = "Bachelor' Thesis mit Zusatzleistung";
//            } else {
//                $typenConfig = "Master' Thesis mit Zusatzleistung";
//            }
//        }
//        $date_final = $ab['verlaengerung_final'] ?? $ab['date_end'];
//
//        $thesis_transmit = new PolyForm();
//        $thesis_transmit->initialize($url_lang . $file_url . 'Beendet/' . $request['db']['finished'], 'submit');
//        echo '<h1>' . vars('data_tumonline') . '</h1>';
//        echo '<p>' . vars('data_tumonline_info') . '</p>';
//
//        echo '<table class="table table-striped">';
//        echo '<tr class="fw-bold"><td>' . vars('field_defination_in_koinon') . '</td><td>' . vars('info_in_field') . '</td><td>' . vars('field_defination_in_tumonline') . '</td></tr>';
//        echo '<tr><td>' . vars('type_and_configration') . '</td><td>' . $typenConfig. '</td><td>' . vars('type') . '</td></tr>';
//        echo '<tr><td>' . vars('title_temp') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_temp']) . '</td><td>' . vars('tum_online_topic') . '</td></tr>';
//        echo '<tr><td>' . vars('title_en') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_en']) . '</td><td>' . vars('tum_online_en_title') . '</td></tr>';
//        if ($ab['title_de']) {
//            echo '<tr><td>' . vars('title_de') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_de']) . '</td><td></td></tr>';
//        }
//        echo '<tr><td>' . vars('language') . '</td><td>' . $ab_lang[$ab['language']] . '</td><td>' . vars('tum_online_language') . '</td></tr>';
//        if ($ab['language'] == '1') {
//            echo '<tr><td>' . vars('title_final') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_de']) . '</td><td></td></tr>';
//        } elseif ($ab['language'] == '2') {
//            echo '<tr><td>' . vars('title_final') . '</td><td>' . htmlspecialchars_decode((string) $ab['title_en']) . '</td><td>' . vars('tum_online_final_title') . '</td></tr>';
//        }
//        echo '<tr><td>' . vars('name') . '</td><td>' . $ab['firstname'] . ' ' . $ab['lastname'] . '</td><td></td></tr>';
//        echo '<tr><td>' . vars('matrikel') . '</td><td>' . $ab['matrikel'] . '</td><td>' . vars('tum_online_matriculation') . '</td></tr>';
//        echo '<tr><td>' . vars('grade') . '</td><td>' . grade($ab['grade_tumonline']) . '</td><td>' . vars('tum_online_grade') . '</td></tr>';
//        echo '<tr><td>' . vars('betreuer') . '</td><td>' . $ab['betreuer_name'] . '</td><td>' . vars('tum_online_contributor') . '</td></tr>';
//        if ($ab['betreuer_2'] != null) {
//            echo '<tr><td>' . vars('betreuer_2') . '</td><td>' . getFullNameByUsername($ab['betreuer_2']) . '</td><td></td></tr>';
//        }
//        echo '<tr><td>' . vars('pruefer_1') . '</td><td>' . getFullNameByUsername($ab['pruefer_1']) . '</td><td>' . vars('tum_online_assessor_1') . '</td></tr>';
//        if ($ab['pruefer_2'] != null) {
//            echo '<tr><td>' . vars('pruefer_2') . '</td><td>' . getFullNameByUsername($ab['pruefer_2']) . '</td><td>' . vars('tum_online_assessor_2') . '</td></tr>';
//        }
//        $date_abgabe_td = !empty($ab['date_abgabe']) ? format_date($ab['date_abgabe']) : '';
//        $date_vortrag_td = !empty($ab['date_vortrag']) ? format_date($ab['date_vortrag']) : '';
//        $date_beurteilung_td = !empty($ab['date_beurteilung']) ? format_date($ab['date_beurteilung']) : '';
//
//        echo '<tr><td>' . vars('date_beginn') . '</td><td>' . format_date($ab['date_beginn']) . '</td><td>' . vars('tum_online_begin_date') . '</td></tr>';
//        echo '<tr><td>' . vars('date_due') . '</td><td>' . format_date($date_final) . '</td><td>' . vars('tum_online_due_date') . '</td></tr>';
//        echo '<tr><td>' . vars('date_abgabe') . '</td><td>' . $date_abgabe_td . '</td><td>' . vars('tum_online_submission_date') . '</td></tr>';
//        if ($ab['presentation_req']) {
//            echo '<tr><td>' . vars('date_vortrag') . '</td><td>' . $date_vortrag_td . '</td><td>' . vars('date_vortrag') . '</td></tr>';
//
//        }
//        echo '<tr><td>' . vars('date_beurteilung') . '</td><td>' . $date_beurteilung_td . '</td><td>' . vars('tum_online_assesment') . '</td></tr>';
//        echo '<tr><td>' . vars('kennzahl') . '</td><td>' . $as_kennzahl[$ab['type']] . '</td><td>' . vars('tum_online_degree') . '</td></tr>';
//        echo '<tr><td>' . vars('ab_type') . '</td><td>' . $ab_type_def[$ab['type']] . '</td><td>' . vars('tum_online_type') . '</td></tr>';
//        echo '<tr><td>' . vars('lehrstuhl') . '</td><td>' . htmlspecialchars_decode((string) $ab['lehrstuhl']) . '</td><td>' . vars('tum_online_lehrstuhl') . '</td></tr>';
//        echo '</table>';
//        $thesis_transmit->input_hidden('title_temp', htmlspecialchars_decode((string) $ab['title_temp']));
//        $thesis_transmit->input_hidden('title_en', htmlspecialchars_decode((string) $ab['title_en']));
//        if ($ab['title_de']) {
//            $thesis_transmit->input_hidden('title_de', $ab['title_de']);
//        }
//        $thesis_transmit->input_hidden('language', $ab_lang[$ab['language']]);
//        if ($ab['language'] == '1') {
//            $thesis_transmit->input_hidden('title_final', htmlspecialchars_decode((string) $ab['title_de']));
//        } elseif ($ab['language'] == '2') {
//            $thesis_transmit->input_hidden('title_final', htmlspecialchars_decode((string) $ab['title_en']));
//        }
//        $thesis_transmit->input_hidden('firstname', $ab['firstname']);
//        $thesis_transmit->input_hidden('lastname', $ab['lastname']);
//        $thesis_transmit->input_hidden('matrikel', $ab['matrikel']);
//        $thesis_transmit->input_hidden('grade', $ab['grade_tumonline']);
//        $thesis_transmit->input_hidden('betreuer', $ab['betreuer']);
//        if ($ab['betreuer_2'] != null) {
//            $thesis_transmit->input_hidden('betreuer_2', $ab['betreuer_2']);
//        }
//        $thesis_transmit->input_hidden('pruefer_1', $ab['pruefer_1']);
//        if ($ab['pruefer_2'] != null) {
//            $thesis_transmit->input_hidden('pruefer_2', $ab['pruefer_2']);
//        }
//        $thesis_transmit->input_hidden('date_beginn', $ab['date_beginn']);
//        $thesis_transmit->input_hidden('date_end', $date_final);
//        $thesis_transmit->input_hidden('date_abgabe', $ab['date_abgabe'] ?? '');
//        if ($ab['presentation_req']) {
//            $thesis_transmit->input_hidden('date_vortrag', $ab['date_vortrag'] ?? '');
//        }
//        $thesis_transmit->input_hidden('date_beurteilung', $ab['date_beurteilung'] ?? '');
//        $thesis_transmit->input_hidden('language_h', $ab['language']);
//        $thesis_transmit->input_hidden('kennzahl', $as_kennzahl[$ab['type']]);
//        if ($ungraded_presentation) {
//            $thesis_transmit->input_hidden('ungraded_presentation', 'true');
//        }
//        $thesis_transmit->input_hidden('abschlussid', $ab['abschlussid']);
//        $thesis_transmit->input_hidden('org_tumonline', $org_tumonline[$ab['type']] ?? '');
//        $thesis_transmit->input_hidden('stype', $ab['stype']);
//        $thesis_transmit->input_hidden('lehrstuhl', $ab_lehrstuhl_orgid[$ab['lehrstuhl']]);
//        if ($ab['stype'] == 3) {
//            echo '<div class="alert alert-info" role="alert">' . vars('info_studienarbeit') . '</div>';
//            $thesis_transmit->input_hidden('finalize_data_without_sending_to_tum', 'true');
//            $thesis_transmit->transact(vars('finalize_data_without_sending_totum'), $url_lang . $file_url);
//        } else {
//            echo '<div class="alert alert-info" role="alert">' . vars('info_api_time') . '</div>';
//            $thesis_transmit->transact(vars('submit_data_to_tum'), $url_lang . $file_url, button_alt: 'finalize_data_without_sending_to_tum', button_alt_vars: vars("finalize_data_without_sending_totum"));
//        }
//
//        if ($thesis_transmit->isFilled()) {
//            /* Case for thesis - Gitlab Task #540
//            * case 1 : finalize without submit (employee of School Office wants to enter the data manually in TUMOnline)
//            * case 2 : finalize with submit (data has been successfully uploaded to TUMOnline)
//            * case 3 : finalize with submit and error (due to an error the data was not uploaded to TUMOnline.)
//            */
//            $status = 4;
//            // case 1
//            if (isset($request['post']['finalize_data_without_sending_to_tum'])) {
//                $db->query("INSERT INTO lehre__abschlussarbeiten_logs (thesis_id,user_id,action,ip) VALUES ('" . $request['db']['finished'] . "','" . $userdata['id'] . "', 'finalize_without_submit', '" . $userdata['ip'] . "')");
//                $_SESSION['success'] = vars('success_without_thesis_api');
//            } else {
//
//                if ($request['post']['org_tumonline'] == '') {
//                    $_SESSION['error'] = vars('no_tumonline_id');
//                    redirect($url_lang . $file_url);
//                }
//
//                $_SESSION['api_error'] = 0;
//                $_SESSION['api_error_message'] = '';
//                require_once('tumapi.php');
//
//                // case 3
//                if ($_SESSION['api_error'] > 0) {
//                    $status = 3;
//                    $db->query("INSERT INTO lehre__abschlussarbeiten_logs (thesis_id,user_id,action,ip) VALUES ('" . $request['db']['finished'] . "','" . $userdata['id'] . "', 'finalize_submit_with_failure', '" . $userdata['ip'] . "')");
//                    $_SESSION['error'] = vars('submit_and_finalize_error') . ' Error: ' . $_SESSION['api_error_message'];
//                } else {
//                    // Case 2
//                    $attest_req = $db->query("SELECT verlaengerung_attest FROM lehre__abschlussarbeiten WHERE id='" . $request['db']['finished'] . "' AND active AND status<4");
//                    $attest = $attest_req->fetch_assoc();
//                    if ($attest && !empty($attest['verlaengerung_attest'])) {
//                        $file_path = $config['thesis_dir'] . $request['db']['finished'] . '/' . $attest['verlaengerung_attest'];
//                        // Check if the file exists
//                        if (file_exists($file_path)) {
//                            // Delete the file from the filesystem
//                            unlink($file_path);
//                        }
//                    }
//                    $db->query("UPDATE lehre__abschlussarbeiten SET verlaengerung_attest='' WHERE active AND id='" . $request['db']['finished'] . "'");
//                    $db->query("INSERT INTO lehre__abschlussarbeiten_logs (thesis_id,user_id,action,ip) VALUES ('" . $request['db']['finished'] . "','" . $userdata['id'] . "', 'finalize_submit_with_success', '" . $userdata['ip'] . "')");
//                    $_SESSION['success'] = vars('success_sentdata_to_tumonline');
//                }
//                unset($_SESSION['api_error']);
//                unset($_SESSION['api_error_message']);
//            }
//            // Update status for all case
//            $db->query("UPDATE lehre__abschlussarbeiten SET status=$status WHERE active AND id='" . $request['db']['finished'] . "'");
//            redirect($url_lang . $file_url);
//        }
//    } else {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    }
//}

//if (isset($request['get']['delete'])) {
//    error_log("DELETE ==================================================================================");
//    $ab_req = $db->query("SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name FROM lehre__abschlussarbeiten a" .
//        " LEFT JOIN user sup ON a.betreuer=sup.username" .
//        " WHERE a.active AND a.id='" . $request['db']['delete'] . "'");
//    if ($ab_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    } else {
//        $ab = $ab_req->fetch_assoc();
//
//        if (isset($request['post']['do'])) {
//
//            $change_str = "<br />thesis deleted by " . $userdata['id'] . " (" . $userdata['lastname'] . ") at " . $date_today;
//            $delqry = "UPDATE lehre__abschlussarbeiten SET active=0, change_history = concat(change_history, '" . $change_str . "'), edited_by='" . $userdata['id'] . "' WHERE active AND id='" . $request['db']['delete'] . "'";
//            $db->query($delqry);
//            $action = 'delete';
//            $db->query("INSERT INTO lehre__abschlussarbeiten_logs(thesis_id,user_id,action,ip) VALUES('" . $request['db']['delete'] . "','" . $userdata['id'] . "', '" . $action . "', '" . $userdata['ip'] . "')");
//
//            $msg = require __DIR__ . '/content/thesis_deleted.php';
//
//            $msg_title = 'Abschlussarbeit gelöscht: ' . htmlspecialchars_decode((string) $ab['title_temp']);
//
//            $mail = new MyMailer($msg, $msg_title, $ab['betreuer'] . '@mytum.de');
//            $mail->AddCC($ab['pruefer_1'] . '@mytum.de');
//            if (!empty($ab['betreuer_2'])) {
//                $mail->AddCC($ab['betreuer_2'] . '@mytum.de');
//            }
//            if (!empty($ab['pruefer_2'])) {
//                $mail->AddCC($ab['pruefer_2'] . '@mytum.de');
//            }
//            if (!$mail->sendMyMail()) {
//                $request['sess']['error'] = MyMailer::$errorqueue;
//                unset($request['post']['do']);
//            }
//
//            $_SESSION['success'] = vars('success_withdrawn');
//            redirect($url_lang . $file_url);
//        } else {
//            require_once($url_ftp . 'templates/top.php');
//            $abdel = new Form();
//            $abdel->initialize($url_lang . $file_url . 'Delete/' . $request['db']['delete'], 'do');
//            echo '<h1>' . vars('reg_delete') . '</h1>';
//            echo '<p>' . vars('reg_reason') . '</p>';
//            $abdel->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $ab['title_temp']));
//            $abdel->input_fixed(vars('name'), $ab['lastname'] . ', ' . $ab['firstname']);
//            $abdel->transact('delete', $url_lang . $file_url);
//            require_once($url_ftp . 'templates/bottom.php');
//        }
//    }
//}

// if (isset($request['get']['zul'])) {
//     $req_ab = $db->query("SELECT * FROM lehre__abschlussarbeiten WHERE active AND id='" . $request['db']['sid'] . "'");
//     if ($req_ab->num_rows == 1) {
//         $updqry = '';
//         $ab = $req_ab->fetch_assoc();
//         require_once __DIR__ . '/entities/thesis.php';
//         $thesis = new Thesis($ab);
//         $date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($ab['date_beginn'], $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);
//         $secondary_recipient = $ab['betreuer'] . '@mytum.de';
//         $tertiary_recipient = $ab['pruefer_1'] . '@mytum.de';
//         require_once __DIR__ . '/entities/thesis.php';
//         $thesis = new Thesis($ab);

//         if ($ab['status'] == 1) {
//             if ($request['get']['zul'] == 1) {
//                 $updqry = "UPDATE lehre__abschlussarbeiten SET status=2 WHERE active AND id='" . $request['db']['sid'] . "'";

//                 $msg = require __DIR__ . '/content/thesis_acceptance_student.php';
//                 $msgtitle = ' Anmeldung Ihrer Abschlussarbeit / Registration of Your Thesis';
//                 $new_msgtitle = 'Anmeldung der Abschlussarbeit genehmigt/Registration of thesis approved: ' . $ab['firstname'] . ' ' . $ab['lastname'];
//                 $msg_recipient = $ab['student_mail'];
//                 $mail = new MyMailer($msg, $new_msgtitle, $msg_recipient);
//                 $mail->AddCC($secondary_recipient);
//                 if (!empty($ab['betreuer_2'])) {
//                     $mail->AddCC($ab['betreuer_2'] . '@mytum.de');
//                 }
//                 // adding examiner in CC
//                 $mail->AddCC($tertiary_recipient);
//                 if (!empty($ab['pruefer_2'])) {
//                     $mail->AddCC($ab['pruefer_2'] . '@mytum.de');
//                 }

//                 if (!$mail->sendMyMail()) {
//                     $request['sess']['error'] = MyMailer::$errorqueue;
//                     unset($request['post']['apply']);
//                 }
//                 $db->query($updqry);
//                 $thesis->logAction('thesis_pre_check');
//                 $_SESSION['success'] = vars('success_acceptmail');
//                 redirect($url_lang . $file_url);
//             }
//             if ($request['get']['zul'] == 2) { //#526 - additional rejection confirmation page

//                 $date_begin = new DateTime($ab['date_beginn']);
//                 $denial_validation = function ($data) {
//                     $data = htmlspecialchars(strip_tags(trim((string) $data)), ENT_QUOTES, 'UTF-8');
//                     if (strlen($data) > 255) {
//                         return vars('too_long_max_255');
//                     }
//                     return 0;
//                 };

//                 $form = new PolyForm();
//                 echo '<h2>' . vars('deny_thesis') . '</h2>';
//                 $form->initialize($url_lang . $file_url . 'Zulassung/nein/' . $request['db']['sid']);
//                 $form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $ab['title_temp']));
//                 $form->input_fixed(vars('student'), $ab['lastname'] . ', ' . $ab['firstname']);
//                 $form->input_fixed(vars('matrikel'), $ab['matrikel']);
//                 $form->input_fixed(vars('betreuer_arbeit'), getFullNameByUsername($ab['betreuer']) . ', ' . getFullNameByUsername($ab['betreuer_2']) ?? null);
//                 $form->input_fixed(vars('examiner'), getFullNameByUsername($ab['pruefer_1']) . ', ' . getFullNameByUsername($ab['pruefer_2']) ?? null);
//                 $form->input_fixed(vars('date_beginn'), $date_begin->format('d.m.Y'));
//                 //$form->textarea('denial_reason', '');
//                 $form->add((new TextArea('denial_reason'))->setValidation($denial_validation)->setRequired(false));

//                 $form->transact(vars('confirm'), $url_lang . $file_url);

//                 #var_dump($form->isFilled());
//                 if ($form->isFilled()) {
//                     $updqry = "UPDATE lehre__abschlussarbeiten SET status=-1, denial_reason = \"" . $request['post']['denial_reason'] . "\" WHERE active AND id='" . $request['db']['sid'] . "'";
//                     $msg = require __DIR__ . '/content/abschlussarbeit_rejection_student.php';

//                     $msg_title = 'Zulassungsvoraussetzungen nicht erfüllt/Admission requirements not met: ' . $ab['firstname'] . ' ' . $ab['lastname'];

//                     $msg_recipient = $ab['student_mail'];
//                     $mail = new MyMailer($msg, $msg_title, $msg_recipient);
//                     $mail->AddCC($secondary_recipient);
//                     // adding examiner in CC
//                     $mail->AddCC($tertiary_recipient);

//                     if (!$mail->sendMyMail()) {
//                         $request['sess']['error'] = MyMailer::$errorqueue;
//                         unset($request['post']['apply']);
//                     }

//                     $db->query($updqry);
//                     $thesis->logAction('thesis_rejected');
//                     $_SESSION['success'] = vars('success_rejectmail');
//                     redirect($url_lang . $file_url);
//                 }
//             }
//         } else {
//             $updqry = "UPDATE lehre__abschlussarbeiten SET status=1, grade_tumonline=0, grade_presentation_tumonline=0 WHERE active AND id='" . $request['db']['sid'] . "'";
//             $db->query($updqry);
//             $_SESSION['success'] = vars('success_editedthesis');
//             redirect($url_lang . $file_url);
//         }
//     } else {
//         $_SESSION['error'] = vars('not_found');
//         redirect($url_lang . $file_url);
//     }

// }

//if (isset($request['get']['rueckgabe'])) {
//
//    $get_thesis_query = $db->query("SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname FROM lehre__abschlussarbeiten a" .
//        " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
//        " LEFT JOIN user sup ON a.betreuer=sup.username" .
//        " JOIN lehrstuhl l ON l.id = a.lehrstuhl" .
//        " WHERE a.active AND a.id='" . $request['db']['sid'] . "' AND s.studiengang IN (" . $study_responsible_str . ") AND a.return_topic_requested = 1");
//    if ($get_thesis_query->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    }
//    require_once __DIR__ . '/entities/thesis.php';
//    $thesis_db = $get_thesis_query->fetch_assoc();
//    $thesis = new Thesis($thesis_db);
//    $date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($thesis_db['date_beginn'], $ab_type_duration[$thesis_db['type']], $ab_duration_unit[$ab['type']]);
//
//    $return_thesis_form = new PolyForm();
//    echo content(143);
//
//    echo '<table class="table table-bordered">';
//    echo '<tr><td>' . vars('art') . '</td><td>' . $thesis->printType($ab_type_def) . '</td></tr>';
//    echo '<tr><td>' . vars('thesis') . '</td><td>' . $thesis->printTitle() . '<br/>' . ($thesis_db['status'] < 3 ? $thesis_db['shortname'] . '<br>' : '') . $thesis->printExaminer() . '</td></tr>';
//    $date_beginn = new DateTime($thesis_db['date_beginn']);
//    echo '<tr><td>' . vars('date_beginn') . '</td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>';
//    echo '<tr><td>' . vars('return_possible_until') . '</td><td>' . $thesis->printReturnDate($ab_type_duration, $ab_duration_unit) . '</td></tr>';
//    echo '<tr><td>' . vars('accepted') . '</td><td>' . $yesno[$thesis_db['student_approved']] . '</td></tr>';
//    echo '</table>';
//
//    $return_thesis_form->initialize($url_lang . $file_url . 'rueckgabe/' . $thesis_db['id'], 'submit');
//    $return_thesis_form->input_hidden('submitted', 'true');
//    $return_thesis_form->input_fixed(vars('comment'), $thesis_db['return_justification']);
//    $return_thesis_form->add(new Select('approve_return', $yesno_options));
//    $return_thesis_form->transact(vars('submit'), $url_lang . $file_url);
//

//    if ($return_thesis_form->isFilled()) {
//
//        if ($request['db']['approve_return'] == '1') {
//            # Delet attest file
//            $attest_req = $db->query("SELECT verlaengerung_attest FROM lehre__abschlussarbeiten WHERE id='" . $request['db']['sid'] . "' AND active AND status<4");
//            $attest = $attest_req->fetch_assoc();
//            if ($attest && !empty($attest['verlaengerung_attest'])) {
//                $file_path = $config['thesis_dir'] . $request['db']['sid'] . '/' . $attest['verlaengerung_attest'];
//
//                // Check if the file exists
//                if (file_exists($file_path)) {
//                    // Delete the file from the filesystem
//                    unlink($file_path);
//                }
//            }
//
//            $change_str = "<br />return_topic allowed by " . $userdata['id'] . " (" . $userdata['lastname'] . ") at " . $date_today;
//            $query = "UPDATE lehre__abschlussarbeiten SET status=-2, verlaengerung_attest='', change_history = concat(change_history, '" . $change_str . "') WHERE id='" . $request['db']['sid'] . "'";
//            $db->query($query);
//            $thesis->logAction('thesis_returned');
//            #send mail to student & betreuers & pruefur
//            $msg = require __DIR__ . '/content/thesis_return_confirmation_student+supervisor.php';
//            $msg_title = "Abbruch der Abschlussarbeit von/Cancellation of the final thesis of: " . $thesis_db['firstname'] . ' ' . $thesis_db['lastname'];
//            $mail = new MyMailer($msg, $msg_title, $thesis_db['student_mail']);
//            $mail->addCC($thesis_db['betreuer'] . '@mytum.de');
//            $mail->addCC($thesis_db['pruefer_1'] . '@mytum.de');
//            // add all examiners and supervisors
//            if (isset($thesis_db['betreuer_2']) && $thesis_db['betreuer_2'] != $thesis_db['betreuer']) {
//                $mail->addCC($thesis_db['betreuer_2'] . '@mytum.de');
//            }
//
//            if (isset($thesis_db['pruefer_2']) && ($thesis_db['pruefer_1'] != $thesis_db['pruefer_2'])) {
//                $mail->addCC($thesis_db['pruefer_2'] . '@mytum.de');
//            }
//
//            if (!$mail->sendMyMail()) {
//                $_SESSION['error'] = MyMailer::$errorqueue;
//            } else {
//                $_SESSION['success'] = vars('success_mail');
//            }
//        } elseif ($request['db']['approve_return'] == '2') {
//            $change_str = "<br />return_topic allowed by " . $userdata['id'] . " (" . $userdata['lastname'] . ") at " . $date_today;
//            $query = "UPDATE lehre__abschlussarbeiten SET return_topic_requested=2, change_history = concat(change_history, '" . $change_str . "') WHERE id='" . $request['db']['sid'] . "'";
//            $db->query($query);
//            $thesis->logAction('thesis_returned');
//

//            $msg = require __DIR__ . '/content/abschlussarbeit_rueckgabe_ablehnung_student+betreuer.php';
//            $msg_title = 'Ablehnung des Abbruchs der Abschlussarbeit von/Refusal of Termination of the thesis of: ' . $thesis_db['firstname'] . ' ' . $thesis_db['lastname'];
//            $mail = new MyMailer($msg, $msg_title, $thesis_db['student_mail']);
//            $mail->addCC($thesis_db['betreuer'] . '@mytum.de');
//            if (isset($thesis_db['betreuer_2']) && $thesis_db['betreuer_2'] != $thesis_db['betreuer']) {
//                $mail->addCC($thesis_db['betreuer_2'] . '@mytum.de');
//            }
//            $mail->addCC($thesis_db['pruefer_1'] . '@mytum.de');
//            if (isset($thesis_db['pruefer_2']) && $thesis_db['pruefer_1'] != $thesis_db['pruefer_2']) {
//                $mail->addCC($thesis_db['pruefer_2'] . '@mytum.de');
//            }
//
//            if (!$mail->sendMyMail()) {
//                $_SESSION['error'] = MyMailer::$errorqueue;
//            } else {
//                $_SESSION['success'] = vars('success_mail');
//            }
//        }
//        redirect($url_lang . $file_url);
//    }
//}

// if (isset($request['get']['verlaengerung_verwaltung'])) {
//     if (!in_array(21, $userrights)) {
//         $_SESSION['error'] = sprintf(vars('page_need_user_right'), $userright_cat[21]);
//         redirect($url);
//     }

//     $chair_req = $db->query("SELECT l.id, l.name FROM lehrstuhl l WHERE l.active ORDER BY l.deputat_req DESC, l.lrz");
//     $chair[0] = vars('all_chairs');
//     while ($chairtmp = $chair_req->fetch_assoc()) {
//         $chair[$chairtmp['id']] = $chairtmp['name'];
//     }

//     $ab_req1 = $db->query("SELECT a.*" .
//         " FROM lehre__abschlussarbeiten a" .
//         " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
//         " WHERE a.active AND a.status<3 AND s.active AND a.verlaengerung_req AND a.verlaengerung_typ=1 AND (a.verlaengerung_final is NULL OR a.verlaengerung_req_date IS NOT NULL) AND s.studiengang IN (" . $study_responsible_str . ")" .
//         " ORDER BY ABS(DATEDIFF(a.date_end, CURDATE())) ASC");

//     $ab_req2 = $db->query("SELECT a.*" .
//         " FROM lehre__abschlussarbeiten a" .
//         " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
//         " WHERE a.active AND a.status<3 AND s.active AND a.verlaengerung_req AND a.verlaengerung_typ=2 AND (a.verlaengerung_final is NULL OR a.verlaengerung_req_date IS NOT NULL) AND s.studiengang IN (" . $study_responsible_str . ")" .
//         " ORDER BY ABS(DATEDIFF(a.date_end, CURDATE())) ASC");

//     require_once($url_ftp . 'templates/top.php');

//     echo '<h1>' . vars('thesis_requested_verlaengerung') . '</h1>';

//     echo '<h2>' . vars('sickness') . '</h2>';
//     echo '<table class="table table-striped sortableTable">';
//     $table_headers = ['text','text','text','dates','text','text','text'];
//     tableSorter($table_headers);
//     echo '<thead><tr><th class="sortable">' . vars('matrikel') . '</th><th class="sortable">' . vars('student') . '</th><th class="sortable">' . vars('studiengang') . '</th><th class="sortable">' . vars('date_due') . '</th><th class="sortable">' . vars('chair') . '</th><th class="sortable">' . vars('betreuer') . '</th><th class="sortable">' . vars('examiner') . '</th><th>Details</th></tr></thead>';
//     if ($ab_req1->num_rows == 0) {
//         echo '<tr><td colspan="7">' . vars('no_workrep') . '</td></tr>';
//     } else {
//         while ($ab = $ab_req1->fetch_assoc()) {
//             $date_end = $ab['verlaengerung_final'] != null ? new DateTime($ab['verlaengerung_final']) : new DateTime($ab['date_end']);
//             echo '<tr><td>' . $ab['matrikel'] . '</td><td>' . $ab['lastname'] . ', ' . $ab['firstname'] . '</td><td>' . $study_type_by_id[$ab['type']] . '</td><td>' . $date_end->format('d.m.Y') . '</td><td>' . htmlspecialchars_decode((string) $chair[$ab['lehrstuhl']]) . '</td>';
//             echo '<td>' . (isset($ab['betreuer']) ? getFullNameByUsername($ab['betreuer']) : '') . '<br />' . (isset($ab['betreuer_2']) ? '2: ' . getFullNameByUsername($ab['betreuer_2']) : '') . '</td>';
//             echo '<td>' . (isset($ab['pruefer_1']) ? getFullNameByUsername($ab['pruefer_1']) : '') . '<br />' . (isset($ab['pruefer_2']) ? '2: ' . getFullNameByUsername($ab['pruefer_2']) : '') . '</td>';
//             echo '<td><a href="' . $url_lang . $file_url . 'Verlaengerung/' . $ab['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> ' . vars('details') . '</a></td></tr>';
//         }
//     }
//     echo '</table>';


//     echo '<h2>' . vars('other') . '</h2>';
//     echo '<table class="table table-striped sortableTable">';
//     $table_headers = ['text','text','text','text','dates','text','text','text'];
//     tableSorter($table_headers);

//     echo '<thead><tr><th class="sortable">' . vars('matrikel') . '</th><th class="sortable">' . vars('student') . '</th><th class="sortable">' . vars('studiengang') . '</th><th class="sortable">' . vars('comment') . '</th><th class="sortable">' . vars('date_due') . '</th><th class="sortable">' . vars('chair') . '</th><th class="sortable">' . vars('betreuer') . '</th><th class="sortable">' . vars('examiner') . '</th><th>Details</th></tr></thead>';
//     if ($ab_req2->num_rows == 0) {
//         echo '<tr><td colspan="8">' . vars('no_workrep') . '</td></tr>';
//     } else {
//         while ($ab = $ab_req2->fetch_assoc()) {
//             $date_end = $ab['verlaengerung_final'] != null ? new DateTime($ab['verlaengerung_final']) : new DateTime($ab['date_end']);
//             echo '<tr><td>' . $ab['matrikel'] . '</td><td>' . $ab['lastname'] . ', ' . $ab['firstname'] . '</td><td>' . $study_type_by_id[$ab['type']] . '</td><td>' . $ab['verlaengerung_comment'] . '</td><td>' . $date_end->format('d.m.Y') . '</td><td>' . htmlspecialchars_decode((string) $chair[$ab['lehrstuhl']]) . '</td>';
//             echo '<td>' . (isset($ab['betreuer']) ? getFullNameByUsername($ab['betreuer']) : '') . '<br />' . (isset($ab['betreuer_2']) ? '2: ' . getFullNameByUsername($ab['betreuer_2']) : '') . '</td>';
//             echo '<td>' . (isset($ab['pruefer_1']) ? getFullNameByUsername($ab['pruefer_1']) : '') . '<br />' . (isset($ab['pruefer_2']) ? '2: ' . getFullNameByUsername($ab['pruefer_2']) : '') . '</td>';
//             echo '<td><a href="' . $url_lang . $file_url . 'Verlaengerung/' . $ab['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> ' . vars('details') . '</a></td></tr>';
//         }
//     }
//     echo '</table>';


//     echo '<a href="' . $url_lang . $file_url . '" class="btn btn-secondary"><span aria-hidden="true"></span>' . vars('back') . '</a>';
//     require_once($url_ftp . 'templates/bottom.php');
// }

// if (isset($request['get']['verlaengerung'])) {
//     if (!in_array(21, $userrights)) {
//         $_SESSION['error'] = sprintf(vars('page_need_user_right'), $userright_cat[21]);
//         redirect($url);
//     }
//     $ab_req = $db->query("SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name" .
//         " FROM lehre__abschlussarbeiten a" .
//         " LEFT JOIN user sup ON a.betreuer=sup.username" .
//         " WHERE a.active AND a.status<3 AND a.id='" . $request['db']['verlaengerung'] . "'");
//     if ($ab_req->num_rows != 1) {
//         $_SESSION['error'] = vars('not_found');
//         redirect($url_lang . $file_url);
//     } else {
//         $ab = $ab_req->fetch_assoc();
//         require_once __DIR__ . '/entities/thesis.php';
//         $thesis = new Thesis($ab);
//         /* PREPARE FIELDS */
//         $fields = ['verlaengerung_final'];
//         foreach ($fields as $tmp_arr) {
//             $request['post'][$tmp_arr] ??= '';
//             $repair[$tmp_arr] = false;
//         }

//         if (isset($request['post']['do'])) {
//             $error = 0;
//             if (isset($request['post']['reject_action'])) {
//                 $change_str = "<br />rejected by " . $userdata['id'] . " (" . $userdata['lastname'] . ") remains " . $ab['date_end'] . " at " . $date_today;
//                 $rejqry = "UPDATE lehre__abschlussarbeiten SET verlaengerung_req = NULL, verlaengerung_req_date = NULL, verlaengerung_begruendung= '".$ab['verlaengerung_begruendung']."', change_history = if(change_history is null, '" . $change_str . "', concat(change_history, '" . $change_str . "')) WHERE active AND id='" . $request['db']['verlaengerung'] . "'";
//                 $db->query($rejqry);
//                 $thesis->logAction('thesis_extend_rejected');
//                 $_SESSION['success'] = vars('reject_extapp');

//                 #send mail ONLY to student #issue527 - 07/2024
//                 $msg = require __DIR__ . '/content/thesis_extension_rejection_student.php';

//                 $msg_title = 'Antrag auf Verlängerung der Abschlussarbeit abgelehnt // Thesis Extension Request Denied: ' . $ab['firstname'] . ' ' . $ab['lastname'];
//                 $mail = new MyMailer($msg, $msg_title, $ab['student_mail']);
//                 # CC chair supervisors for exension type 2
//                 /*if($ab['verlaengerung_typ'] == 2) {
//                     $mail->AddAddress($ab['betreuer'] . '@mytum.de');
//                     if (!empty($ab['betreuer_2'])) {
//                         $mail->AddCC($ab['betreuer_2'] . '@mytum.de');
//                     }
//                     $mail->AddCC($ab['pruefer_1'] . '@mytum.de');
//                     if (!empty($ab['pruefer_2'])) {
//                         $mail->AddCC($ab['pruefer_2'] . '@mytum.de');
//                     }
//                 }*/
//                 if (!$mail->sendMyMail()) {
//                     $request['sess']['error'] = MyMailer::$errorqueue;
//                     unset($request['post']['apply']);
//                 }

//                 redirect($url_lang . $file_url);
//             } else {
//                 # DATE FORMATTING
//                 $verlaengerung_final = valid_date($request['db']['verlaengerung_final']);
//                 $date_due = valid_date($request['db']['date_due']);

//                 if (!$verlaengerung_final or $verlaengerung_final <= $date_due) { //should be due_date not date_abgabe
//                     $repair['verlaengerung_final'] = true;
//                     $request['sess']['error'] = vars('enter_valid_data');
//                     unset($request['post']['do']);
//                 } else {
//                     $adjusted_date = adjust_thesis_date_to_working_day($verlaengerung_final, $ab['type']);
//                     if ($adjusted_date) { // if function returns date => use it
//                         $verlaengerung_final = $adjusted_date;
//                     }
//                     $change_str = "<br />extended by " . $userdata['id'] . " (" . $userdata['lastname'] . ") to " . $verlaengerung_final->format('Y-m-d') . " at " . $date_today
//                     . " student reason - " . $ab['verlaengerung_begruendung'];
//                     $verqry = "UPDATE lehre__abschlussarbeiten SET verlaengerung_req = 0, verlaengerung_req_date = NULL, verlaengerung_begruendung='".$ab['verlaengerung_begruendung']."',verlaengerung_final='" . $verlaengerung_final->format('Y-m-d') . "', change_history = if(change_history is null, '" . $change_str . "', concat(change_history, '" . $change_str . "')) WHERE active AND id='" . $request['db']['verlaengerung'] . "'";
//                     $db->query($verqry);
//                     $thesis->logAction('thesis_extended');
//                     $_SESSION['success'] = vars('success_extapp');

//                     #send mail to student & betreuer
//                     $msg = require __DIR__ . '/content/abschlussarbeit_verlaengerung_student+betreuer.php'; //create new content file extension approval .php

//                     $msg_title = $study_type_select[$ab['type']] . ' Änderung der Bearbeitungszeit für ' . $ab['lastname'] . ', ' . $ab['firstname'];
//                     $new_msg_title = $study_type_select[$ab['type']] . 'Antrag auf Verlängerung der Abschlussarbeit genehmigt//Thesis Extension Request Approved: ' . $ab['firstname'] . ' ' . $ab['lastname'];
//                     $mail = new MyMailer($msg, $new_msg_title, $ab['student_mail']);
//                     $mail->AddAddress($ab['betreuer'] . '@mytum.de');
//                     if (!empty($ab['betreuer_2'])) {
//                         $mail->AddCC($ab['betreuer_2'] . '@mytum.de');
//                     }
//                     $mail->AddCC($ab['pruefer_1'] . '@mytum.de');
//                     if (!empty($ab['pruefer_2'])) {
//                         $mail->AddCC($ab['pruefer_2'] . '@mytum.de');
//                     }

//                     if (!$mail->sendMyMail()) {
//                         $request['sess']['error'] = MyMailer::$errorqueue;
//                         unset($request['post']['apply']);
//                     }

//                     redirect($url_lang . $file_url);
//                 }
//             }
//         }
//         if (!isset($request['post']['do'])) {
//             $date_beginn = new DateTime($ab['date_beginn']);
//             $date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);
//             if ($ab['verlaengerung_final'] != null) {
//                 $date_end = new DateTime($ab['verlaengerung_final']);
//             }
//             $req_date = '';
//             if ($ab['verlaengerung_req_date'] != null) {//condition to deal with legacy data
//                 $extension_date = new Datetime($ab['verlaengerung_req_date']);
//                 $req_date = $extension_date->format('d.m.Y');
//             }
//             require_once($url_ftp . 'templates/top.php');
//             $abver = new Form();
//             $abver->initialize($url_lang . $file_url . 'Verlaengerung/' . $request['db']['verlaengerung'], 'do');
//             echo '<h1>' . vars('ext_proccess') . '</h1>';
//             echo '<p>' . vars('here_proccess') . '</p>';
//             $abver->input_fixed('title_temp', htmlspecialchars_decode((string) $ab['title_temp']));
//             $abver->input_fixed('name', $ab['lastname'] . ', ' . $ab['firstname']);
//             $abver->input_fixed('type', 'Example');
//             if ($ab['verlaengerung_req_date'] != null) {//condition to deal with legacy data
//                 $abver->input_fixed('request_date', $req_date);
//             }
//             $abver->select('verlaengerung_typ', $verlaengerung_typ, $ab['verlaengerung_typ']);
//             $abver->input_fixed('comment_by_student', $ab['verlaengerung_begruendung']);
//             if ($ab['verlaengerung_typ'] == 2) {
//                 $abver->input_fixed('verlaengerung_comment', $ab['verlaengerung_comment']);
//             }
//             $abver->textarea('verlaengerung_begruendung_gradeoffice', null, null, null, null, null, vars('extension_gradeoffice_helptext'));
//             $abver->input_fixed('verlaengerung_req', $ab['verlaengerung_req'] . ' Wochen');
//             $abver->input_fixed('date_beginn', $date_beginn->format('d.m.Y'));
//             $abver->input_fixed('date_due', $date_end->format('d.m.Y'));
//             $abver->input_date('verlaengerung_final', $request['post']['verlaengerung_final'], $repair['verlaengerung_final']);
//             $abver->transact(vars('approve_ext'), $url_lang . $file_url, null, 'reject_action', vars('reject'), null, null, 'btn-success mb-1', 'glyphicon glyphicon-thumbs-up', 'btn-danger mb-1', 'glyphicon glyphicon-remove');
//             echo '<div class="offset-md-3 col-md-6">';
//             echo '<button type="button" class="btn btn-info" onclick="window.print()">';
//             echo '<span class="glyphicon glyphicon-print"></span> ' . vars('print');
//             echo '</button>';
//             if (!empty($ab['verlaengerung_attest'])) {
//                 echo '&nbsp;<a href="' . $url_lang . 'Download/Attest/' . $ab['id'] . '" id="download-attest" class="btn btn-primary ">';
//                 echo '<span class="glyphicon glyphicon-save-file"></span> ' . vars('download_attest');
//                 echo '</a>';
//             }
//             echo '</div>';
//             require_once($url_ftp . 'templates/bottom.php');
//         }
//     }
// }

//if (isset($request['get']['reminder'])) {
//
//    $chair_req = $db->query("SELECT l.id, l.name FROM lehrstuhl l WHERE l.active ORDER BY l.deputat_req DESC, l.lrz");
//    while ($chairtmp = $chair_req->fetch_assoc()) {
//        $chair[$chairtmp['id']] = $chairtmp['name'];
//    }
//    $studiengang_req = $db->query("SELECT id, name FROM studiengang WHERE active");
//    while ($studiengangtmp = $studiengang_req->fetch_assoc()) {
//        $studiengang[$studiengangtmp['id']] = $studiengangtmp['name'];
//    }
//
//    $ab_req = $db->query("SELECT * FROM lehre__abschlussarbeiten WHERE id='" . $request['db']['reminder'] . "'
//    AND (status = 1 OR status = 2) AND (grade = null OR grade_tumonline = null) AND thesis_version = 0");
//    if ($ab_req->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    } else {
//        $ab = $ab_req->fetch_assoc();
//        $date_beginn = new DateTime($ab['date_beginn']);
//        $date_now = new DateTime();
//        $date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);
//        $verl = false;
//        if (!is_null($ab['verlaengerung_final'])) {
//            $date_verl = new DateTime($ab['verlaengerung_final']);
//            if ($date_verl > $date_end) {
//                $verl = true;
//                $date_end = $date_verl;
//            }
//        }
//        if (isset($request['post']['do'])) {
//            #send reminder to student ONLY #issue 527 - 07/2024
//            $msg = require __DIR__ . '/content/thesis_reminder_deadline.php';
//            $msg_title = $config['school'] . '-Portal | Reminder/Erinnerung: Deadline Abgabetermin Thesis am ' . $date_end->format('d.m.Y');
//
//            $mail = new MyMailer($msg, $msg_title, $ab['student_mail']);
//
//            if (!$mail->sendMyMail()) {
//                $request['sess']['error'] = MyMailer::$errorqueue;
//                unset($request['post']['do']);
//            }
//
//            $_SESSION['success'] = vars('mail_sent');
//            redirect($url_lang . $file_url);
//        }
//
//        if (!isset($request['post']['do'])) {
//
//            require_once($url_ftp . 'templates/top.php');
//
//            $ab_form = new Form();
//            $ab_form->initialize($url_lang . $file_url . 'Reminder/' . $request['db']['reminder'], 'do');
//            echo '<h2>' . vars('send_reminder') . '</h2>';
//            echo '<p>' . vars('confirm_send_reminder') . '</p>';
//            $ab_form->input_fixed(vars('student'), $ab['lastname'] . ', ' . $ab['firstname'] . ' - ' . $ab['matrikel']);
//            $ab_form->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $ab['title_temp']));
//            $ab_form->transact(vars('reminder'), $url_lang . $file_url);
//
//            require_once($url_ftp . 'templates/bottom.php');
//        }
//    }
//}

//if (isset($request['get']['details'])) {
//    error_log("DETAILS ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++");
//    $req_ab = $db->query("SELECT s.central_upload AS c_up, a.id, a.handed_in,a.status, a.sperrvermerk, a.additional_data_link, a.grade,a.grade_tumonline, a.grade_presentation, a.grade_presentation_tumonline, a.date_end, a.type, s.type as stype, a.lastname, a.firstname, a.matrikel, a.title_de, a.title_en, a.language, l.name as lehrstuhl, a.title_temp, a.date_abgabe, a.verlaengerung_final, a.date_vortrag, a.date_beurteilung, a.date_beginn, a.unterbrechung, a.verlaengerung_begruendung, a.auslaendischer_pruefer, a.betreuer, a.betreuer_2, a.pruefer_1, a.pruefer_2, a.cooperative, a.company_name,
//    a.company_type, a.external_uni, a.ext_uni_name, a.ext_sup_name, a.ext_sup_mail, " .
//        " concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, " .
//        " concat(sup2.firstname, ' ', sup2.lastname) AS betreuer_2_name" .
//        " FROM lehre__abschlussarbeiten a" .
//        " LEFT JOIN user sup ON a.betreuer=sup.username" .
//        " LEFT JOIN user sup2 ON a.betreuer_2=sup2.username" .
//        " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
//        " JOIN lehrstuhl l ON a.lehrstuhl=l.id WHERE a.id='" . $request['db']['details'] . "' AND a.active");
//    if ($req_ab->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    } else {
//        $ab = $req_ab->fetch_assoc();
//        $date_beginn = new DateTime($ab['date_beginn']);
//
//
//        require_once($url_ftp . 'templates/top.php');
//        echo '<h1 style="margin-top: 50px;">' . vars('eva_formthesis') . '</h1>';
//        echo '<h2>' . $ab_type[$ab['stype']] . ' ' . vars('im_studiengang') . ' ' . $study_type_select[$ab['type']] . '</h2>';
//        echo '<h3>Student</h3>';
//        echo '<table class="table table-bordered">';
//        echo '<tr><th class="col-xs-3">' . vars('lastname') . '</th><td>' . $ab['lastname'] . '</td></tr>';
//        echo '<tr><th class="col-xs-3">' . vars('firstname') . '</th><td>'  . $ab['firstname'] . '</td></tr>';
//        echo '<tr><th>' . vars('matrikel') . '</th><td>' . $ab['matrikel'] . '</td></tr>';
//        echo '</table>';
//        echo '<h3>' . vars('work') . '</h3>'; ////////////////////////////////////////////////////////
//        echo '<table class="table table-bordered">';
//        if ($ab['status'] > 2) {
//            echo '<tr><th class="col-xs-3">' . vars('title_de') . '</th><td>' . htmlspecialchars_decode((string) $ab['title_de']) . '</td></tr>';
//            echo '<tr><th>' . vars('title_en') . '</th><td>' . htmlspecialchars_decode((string) $ab['title_en']) . '</td></tr>';
//            echo '<tr><th>' . vars('title_temp') . '</th><td>' . htmlspecialchars_decode((string) $ab['title_temp']) . '</td></tr>';
//            echo '<tr><th>' . vars('language_thesis') . '</th><td>' . $ab_lang[$ab['language']] . '</td></tr>';
//            echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string) $ab['lehrstuhl']) . '</td></tr>';
//            echo '<tr><th>' . vars('betreuer_arbeit') . '</th><td>' . $ab['betreuer_name'];
//            if (!empty($ab['betreuer_2_name'])) {
//                echo '; ' . $ab['betreuer_2_name'];
//            }
//            echo '<tr><th>' . vars('examiner') . '</th><td>' . getFullNameByUsername($ab['pruefer_1']);
//            if (!empty($ab['pruefer_2'])) {
//                echo '; ' . getFullNameByUsername($ab['pruefer_2']);
//            }
//            echo '<tr><th>' . vars('grade') . '</th><td>' . (($ab['grade'] > 0) ? $ab['grade'] : grade($ab['grade_tumonline'])) . '</td></tr>';
//            if ($graded_presentation[$ab['type']]) {
//                echo '<tr><th>' . vars('grade_presentation') . '</th><td>' . (($ab['grade_presentation'] > 0) ? $ab['grade_presentation'] : grade($ab['grade_presentation_tumonline'])) . '</td></tr>';
//            }
//            if ($ab['additional_data_link'] != '') {
//                echo '<tr><th>' . vars('sync_n_share') . '</th><td>' . $ab['additional_data_link'] . '</td></tr>';
//            }
//        } else {
//            echo '<tr><th class="col-xs-3">' . vars('title_temp') . '</th><td>' . htmlspecialchars_decode((string) $ab['title_temp']) . '</td></tr>';
//            echo '<tr><th>' . vars('language_thesis') . '</th><td>' . $ab_lang[$ab['language']] . '</td></tr>';
//            echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string) $ab['lehrstuhl']) . '</td></tr>';
//            echo '<tr><th>' . vars('betreuer_arbeit') . '</th><td>' . $ab['betreuer_name'];
//            if (!empty($ab['betreuer_2_name'])) {
//                echo '; ' . $ab['betreuer_2_name'];
//            }
//            echo '<tr><th>' . vars('examiner') . '</th><td>' . getFullNameByUsername($ab['pruefer_1']);
//            if (!empty($ab['pruefer_2'])) {
//                echo '; ' . getFullNameByUsername($ab['pruefer_2']);
//            }
//            echo '<tr><th>' . vars('date_beginn') . '</th><td>' . $date_beginn->format('d.m.Y') . '</td></tr>';
//            echo '<tr><th>' . vars('date_due') . '</th><td>';
//
//            if (!is_null($ab['verlaengerung_final'])) {
//                $date_verl = new DateTime($ab['verlaengerung_final']);
//                echo $date_verl->format('d.m.Y');
//                echo ' (' . vars('extented') . ')';
//            } else {
//                $date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($ab['date_beginn'], $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);
//                echo $date_end->format('d.m.Y');
//            }
//            echo '</td></tr>';
//
//            echo '<tr><th>' . vars('date_abgabe') . '</th><td>';//#570 - add submission date which shows data for status -3 and -4, empty for others up to 2
//            if (!is_null($ab['date_abgabe'])) {
//                $submission_date = new DateTime($ab['date_abgabe']);
//                echo $submission_date->format('d.m.Y');
//            }
//            echo '</td></tr>';
//
//            if ($ab['additional_data_link'] != '') {
//                echo '<tr><th>' . vars('sync_n_share') . '</th><td>' . $ab['additional_data_link'] . '</td></tr>';
//            }
//        }
//        echo '<tr><th>' . vars('sperrvermerk') . '</th><td>' . $yesno[$ab['sperrvermerk']] . '</td></tr>';
//        echo '</table>';
//
//        echo '<h3>' . vars('comp_coll') . '</h3>';
//        echo '<table class="table table-bordered">';
//        echo '<tr><th>' . vars('coop_p') . '</th><td>' . $yesno[$ab['cooperative']] . '</td></tr>';
//        if ($ab['cooperative'] == 1) {
//            echo '<tr><td>' . vars('comp_name') . '</td><td>' . $ab['company_name'] . '</td></tr>';
//            echo '<tr><td>' . vars('comp_type') . '</td><td>' . $ab['company_type'] . '</td></tr>';
//        }
//
//        echo '<tr><th>' . vars('coop_p_ext') . '</th><td>' . $yesno[$ab['external_uni']] . '</td></tr>';
//        if ($ab['external_uni'] == 1) {
//            echo '<tr><td>' . vars('ext_uni_name') . '</td><td>' . $ab['ext_uni_name'] . '</td></tr>';
//            echo '<tr><td>' . vars('ext_sup_name') . '</td><td>' . $ab['ext_sup_name'] . '</td></tr>';
//            echo '<tr><td>' . vars('ext_sup_mail') . '</th><td>' . (!empty($ab['ext_sup_mail']) ? $ab['ext_sup_mail'] : '-') . '</td></tr>';
//        }
//
//        echo '</table>';
//
//        echo '</table>';
//
//        if ($ab['status'] > 2) {
//            $date_abgabe =  $ab['date_abgabe'] != null ? (new DateTime($ab['date_abgabe']))->format('d.m.Y') : vars('no_data');
//            $date_vortrag = $ab['date_vortrag'] != null ? (new DateTime($ab['date_vortrag']))->format('d.m.Y') : vars('no_data');
//            $date_beurteilung = $ab['date_beurteilung'] != null ? (new DateTime($ab['date_beurteilung']))->format('d.m.Y') : vars('no_data');
//            echo '<h3>' . vars('organiz') . '</h3>';
//            echo '<table class="table table-bordered">';
//            echo '<tr><th class="col-xs-4">' . vars('date_beginn') . '</th><td class="col-xs-2">' . $date_beginn->format('d.m.Y') . '</td>';
//            echo '<th class="col-xs-4">' . vars('date_abgabe') . '</th><td class="col-xs-2">' . $date_abgabe . '</td></tr>';
//            echo '<tr><th>' . vars('date_vortrag') . '</th><td>';
//            if ($graded_presentation[$ab['type']] or $presentation_req[$ab['type']]) {
//                echo $date_vortrag;
//            }
//            echo '</td>';
//            echo '<th>' . vars('date_beurteilung') . '</th><td>' . $date_beurteilung . '</td></tr>';
//            echo '<tr><th  colspan="3">' . vars('unterbrechung') . ' (Attest beifügen)</th><td>' . $ab['unterbrechung'] . '</td></tr>';
//            echo '<tr><th>' . vars('verlaengerung_begruendung') . '</th><td colspan="3">' . $ab['verlaengerung_begruendung'] . '</td></tr>';
//            echo '<tr><th>' . vars('auslaendischer_pruefer') . '</th><td colspan="3">' . $ab['auslaendischer_pruefer'] . '</td></tr>';
//            echo '</table>';
//        }
//
//        $req_logs = $db->query("SELECT * FROM lehre__abschlussarbeiten_logs WHERE thesis_id='" . $request['db']['details'] . "'");
//        echo '<table class="table table-bordered">';
//        echo '<tr><th>' . vars('date') . '</th><th>' . vars('action') . '</th><th>' . vars('user') . '</th></tr>';
//        while ($log = $req_logs->fetch_assoc()) {
//            $date = new DateTime($log['last_edit']);
//            $log_date = $date->format('d.m.Y H:i');
//            echo '<tr>';
//            echo '<td>' . $log_date . '</td>';
//            if (!empty($log['action_de'])) { // need this check to handle empty legacy data
//                if ($request['db']['language'] == 'de') {
//                    echo '<td>' . $log['action_de']. '</td>';
//                } elseif ($request['db']['language'] == 'en') {
//                    echo '<td>' . $log['action']. '</td>';
//                }
//            } else {
//                echo '<td>' . vars($log['action']). '</td>';
//            }
//            echo '<td>' . getFullNameByUserId($log['user_id']) . '</td>';
//            echo '</tr>';
//        }
//        echo '</table>';
//
//        echo '<div class="noprint">';
//        if ($ab['status'] == 3) {
//            echo '<a class="btn btn-success" href="' . $url_lang . $file_url . 'Beendet/' . $request['db']['details'] . '"><span class="glyphicon glyphicon-thumbs-up"></span> ' . vars('thesis_completed') . '</a> ';
//        }
//
//        echo '<a class="btn btn-primary" href="' . $url_lang . $file_url . 'Edit/' . $request['db']['details'] . '">
//            <span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> ';
//
//        echo '<a class="btn btn-danger" href="' . $url_lang . $file_url . 'Delete/' . $request['db']['details'] . '">
//            <span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a> ';
//
//        echo '<a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('drucken') . '</a> <a href="' . $url_lang . $file_url . '" class="btn btn-secondary">' . vars('back') . '</a></div>';
//
//        require_once($url_ftp . 'templates/bottom.php');
//    }
//}

//if (isset($request['get']['edit'])) {
//
//    $req_ab = $db->query("SELECT a.id,a.status, a.sperrvermerk, a.uploaded_file, a.verlaengerung_attest, a.grade, a.grade_tumonline, a.grade_presentation, a.grade_presentation_tumonline, a.type, s.type as stype, a.lastname, a.firstname, a.matrikel, a.title_de, a.title_en, a.language, l.name as lehrstuhl, a.title_temp, a.date_abgabe, a.verlaengerung_final, a.date_vortrag, a.date_beurteilung, a.date_beginn, a.unterbrechung, a.verlaengerung_begruendung, a.betreuer, a.betreuer_2, a.pruefer_1, a.pruefer_2, a.additional_data_link, a.cooperative, a.company_name, a.company_type, a.company_operate, a.external_uni,a.ext_uni_name,a.ext_sup_name, a.ext_sup_mail, s.studiengang as studiengangid, " .
//        "concat(sup.firstname, ' ', sup.lastname) AS betreuer_name " .
//        "FROM lehre__abschlussarbeiten a " .
//        "LEFT JOIN user sup ON a.betreuer=sup.username " .
//        "JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id " .
//        "JOIN lehrstuhl l ON a.lehrstuhl=l.id " .
//        "WHERE a.id='" . $request['db']['edit'] . "' AND a.active ");
//    $fields = ['uploaded_file', 'verlaengerung_attest'];
//    foreach ($fields as $tmp_arr) {
//        $request['post'][$tmp_arr] ??= '';
//        $repair[$tmp_arr] = false;
//    }
//    if ($req_ab->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url . 'Details/');
//    } else {
//
//        $req = $req_ab->fetch_assoc();
//        $studiengangid = $req['studiengangid'];
//
//
//        $pruefberechtigte = [];
//        $examiner_query = "SELECT u.username, concat(u.firstname, ' ', u.lastname) AS fullname FROM user u" .
//            " JOIN lehre__pruefberechtigte p ON p.user_id=u.id" .
//            " WHERE p.studiengang_id = '$studiengangid'";
//        $query = $db->query($examiner_query);
//        if ($query->num_rows < 1) {
//            $_SESSION['error'] = vars('keine_pruefberechtigte');
//            redirect($url_lang . $file_url);
//        }
//        while ($row = $query->fetch_assoc()) {
//            $pruefberechtigte[$row['username']] = $row['fullname'];
//        }
//        $chair_req = $db->query("SELECT * FROM lehrstuhl WHERE active");
//        $chairs = [];
//        while ($ls_tmp = $chair_req->fetch_assoc()) {
//            $chairs[$ls_tmp['id']] = $ls_tmp['name'];
//        }
//
//        $date_beginn = new DateTime($req['date_beginn']);
//        $ab_edit = new PolyForm();
//        $config['js'] .= $js_optional_section;
//
//        echo '<h1>' . vars('edit') . '</h1>';
//        echo '<div class="alert alert-info" role="alert">' . vars('notice_thesis_edit') . '</div></br>';
//
//        $ab_edit->initialize($url_lang . $file_url . 'Edit/' . $request['db']['edit'], 'submit', 'post', 'multipart/form-data');
//        $ab_edit->input_fixed('matrikel', $req['matrikel']);
//        if ($user_type > 5 ||  in_array(13, $userrights)) {
//            $ab_edit->add((new FormField('firstname'))->setDefaultValue($req['firstname'])->setRequired(true));
//            $ab_edit->add((new FormField('lastname'))->setDefaultValue($req['lastname'])->setRequired(true));
//
//            $ab_edit->add((new FormField('title_de'))->setDefaultValue(htmlspecialchars_decode((string) $req['title_de']) ?? '')->setRequired(!($req['title_de'] == '')));
//            $ab_edit->add((new FormField('title_en'))->setDefaultValue(htmlspecialchars_decode((string) $req['title_en']) ?? '')->setRequired(!($req['title_en'] == '')));
//            $ab_edit->add((new FormField('title_temp'))->setDefaultValue(htmlspecialchars_decode((string) $req['title_temp']) ?? '')->setRequired(!($req['title_temp'] == '')));
//            $ab_edit->add((new Select('sprache', $filtered_ab_lang, true))->setDefaultValue($req['language'])->setRequired(!($req['language'] == '')));
//            $ab_edit->add((new Select('lehrstuhl', $chairs, true, true))->setDefaultValue(is_null($req['lehrstuhl']) ? '' : array_search($req['lehrstuhl'], $chairs))->setRequired(true));
//            echo '<hr>';
//        }
//        $valid_supervisor = function ($value) {
//            $supervisor_data = get_tum_credentials($value);
//            if (!$supervisor_data) {
//                return vars('valid_mail');
//            } else {
//                return 0;
//            }
//        };
//        $valid_supervisor_2 = function ($value) {
//            $supervisor_data_2 = get_tum_credentials($value);
//            if (!$supervisor_data_2) {
//                return vars('valid_mail');
//            } else {
//                return 0;
//            }
//        };
//        $old_b1 = $req['betreuer'];
//        $old_b2 = $req['betreuer_2'];
//        $old_p1 = $req['pruefer_1'];
//        $old_p2 = $req['pruefer_2'];
//
//        $ab_edit->input_fixed('betreuer', $req['betreuer'], null, getFullNameByUsername($req['betreuer']));
//        $ab_edit->add((new FormField('betreuer_arbeit_edit'))->setDefaultValue(getEmailByTUMuserId($req['betreuer']))->setValidation($valid_supervisor)->setRequired(false)->setHelpText(vars('email_tum')));
//
//        $ab_edit->input_fixed('betreuer_2', $req['betreuer_2'], null, ($req['betreuer_2'] != null) ? getFullNameByUsername($req['betreuer_2']) : vars('no_data'));
//        $ab_edit->add((new FormField('betreuer_2_arbeit_edit'))->setDefaultValue(getEmailByTUMuserId($req['betreuer_2']))->setValidation($valid_supervisor_2)->setRequired(false)->setHelpText(vars('email_tum')));
//        echo '<hr>';
//
//        $ab_edit->input_fixed('pruefer_1', $req['pruefer_1'], null, getFullNameByUsername($req['pruefer_1']));
//        $ab_edit->add((new Select('pruefer_1_edit', $pruefberechtigte, true, true))->setDefaultValue($req['pruefer_1'] ?? '')->setRequired(false));
//        $ab_edit->input_fixed('pruefer_2', $req['pruefer_2'], null, ($req['pruefer_2'] != null) ? getFullNameByUsername($req['pruefer_2']) : vars('no_data'));
//        $ab_edit->add((new Select('pruefer_2_edit', $pruefberechtigte, true, true))->setDefaultValue($req['pruefer_2'] ?? '')->setRequired(false));
//
//        echo '<hr>';
//        if ($user_type > 5 ||  in_array(13, $userrights)) {
//            $ab_edit->input_fixed('sync_n_share', $req['additional_data_link'], null, ($req['additional_data_link'] != null) ? $req['additional_data_link'] : vars('no_data'));
//            $ab_edit->add((new FormField('sync_n_share_edit'))->setRequired(false)->setDefaultValue($req['additional_data_link'] ?? ''));
//            echo '<hr>';
//        }
//        $ab_edit->input_fixed('date_beginn', $date_beginn->format('d.m.Y'));
//        $ab_edit->add((new DateInput('date_beginn_edit'))->setRequired(false)->setDefaultValue($date_beginn->format('d.m.Y') ?? ''));
//        //Files
//        echo '<hr>';
//        if ($user_type > 5 ||  in_array(13, $userrights)) {
//            $filehelpttext = vars('no_data');
//            if (!empty($req['uploaded_file'])) {
//                $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/Thesis-Uploaded-File/' . $req['id'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//            }
//            $ab_edit->file('uploaded_file', $filehelpttext, $repair['uploaded_file'], 'central_upload');
//
//            if (!empty($req['verlaengerung_attest'])) {
//                $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/Attest/' . $req['id'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//            }
//            $ab_edit->file('verlaengerung_attest', $filehelpttext, $repair['verlaengerung_attest'], 'attest');
//            echo '<hr>';
//            // End files
//
//            //Company cooperation block
//            echo '<h3>' . vars('coop_p') . '</h3>';
//            $comp_op = ['national' => 'National', 'international' => 'International'];
//            $comp_type = ['startup' => vars('startup'), 'established' => vars('established'), 'ngo' => 'NGO'];
//            $valid_comp_name = function ($data, $name) {
//                $data = htmlspecialchars(strip_tags(trim((string) $data)), ENT_QUOTES, 'UTF-8');
//                if (strlen($data) > 255) {
//                    return vars('too_long_max_255');
//                }
//                return 0;
//            };
//
//            $reqiredCondition = isset($request['post']['comp_coll']) ? (($request['post']['ext_uni'] == 1) ? true : false) : false;
//            $ab_edit->optional_section('comp_coll', [
//                (new TextArea('comp_name'))->setValidation($valid_comp_name)->setDefaultValue($req['company_name'])->setRequired($reqiredCondition),
//                (new Radio('comp_op', $comp_op))->setDefaultValue($req['company_operate'])->setRequired($reqiredCondition),
//                (new Radio('comp_type', $comp_type))->setDefaultValue($req['company_type'])->setRequired($reqiredCondition)
//            ], null, $req['cooperative']);
//
//            //Company cooperation block end
//            // external uni block
//            $valid_email = function ($data) {
//                if (!filter_var($data, FILTER_VALIDATE_EMAIL)) {
//                    return vars('enter_valid_email');
//                } else {
//                    return 0;
//                }
//            };
//            $valid_ext_name = function ($data) {
//                global $request;
//                if (isset($request['post']['ext_uni']) and $request['post']['ext_uni'] == 1) {
//                    $data = htmlspecialchars(strip_tags(trim((string) $data)), ENT_QUOTES, 'UTF-8');
//                    if (strlen($data) > 255) {
//                        return vars('too_long_max_255');
//                    }
//                }
//                return 0;
//            };
//            echo '<h3>' . vars('coop_p_ext') . '</h3>';
//
//            //if external uni is choosen yes
//            $reqiredCondition = isset($request['post']['ext_uni']) ? (($request['post']['ext_uni'] == 1) ? true : false) : false;
//            $ab_edit->optional_section('ext_uni', [
//                (new TextArea('ext_uni_name'))->setValidation($valid_ext_name)->setDefaultValue($req['ext_uni_name'] ?? '')->setRequired($reqiredCondition),
//                (new FormField('ext_sup_name'))->setValidation($valid_ext_name)->setDefaultValue($req['ext_sup_name'] ?? '')->setRequired($reqiredCondition),
//                (new FormField('ext_sup_mail'))->setValidation($valid_email)->setDefaultValue($req['ext_sup_mail'] ?? '')->setRequired(false) #656 mail now optional
//            ], null, $req['external_uni']);
//            // external uni block end
//        }
//        $ab_edit->transact(vars('submit'), $url_lang . $file_url);
//
//
//        if ($ab_edit->isFilled()) {
//            // if data is in db than it should be entred and not empty.
//            $error = 0; // for file fields, because they are not from polyforms
//            if ($user_type > 5 ||  in_array(13, $userrights)) {
//                if (($req['firstname'] != '' && $request['db']['firstname'] == '') || ($req['lastname'] != '' && $request['db']['lastname'] == '')
//                    || ($req['title_de'] != '' && $request['db']['title_de'] == '') || ($req['title_en'] != '' && $request['db']['title_en'] == '')
//                    || ($req['title_temp'] != '' && $request['db']['title_temp'] == '') || ($req['language'] != '' && $request['db']['sprache'] == '')
//                    || ($req['lehrstuhl'] != '' && $request['db']['lehrstuhl'] == '') || ($req['betreuer'] != '' && $request['db']['betreuer_arbeit_edit'] == '')
//                    || ($req['pruefer_1'] != '' && $request['db']['pruefer_1_edit'] == '')
//                    || ($req['date_beginn'] != '' && $request['db']['date_beginn'] == '') || ($req['cooperative'] != '' && $request['db']['comp_coll'] == '')
//                    || ($req['external_uni'] != '' && $request['db']['ext_uni'] == '')) {
//                    $error++;
//                }
//                // if old data was not there and new edit also don't have data than fill with empty to avoid error in query execution
//                $new_firstname = $request['db']['firstname'] ?? '';
//                $new_lastname = $request['db']['lastname'] ?? '';
//                $new_title_de = $request['db']['title_de'] ?? '';
//                $new_title_en = $request['db']['title_en'] ?? '';
//                $new_title_temp = $request['db']['title_temp'] ?? '';
//                $new_language = $request['db']['sprache'] ?? 0;
//                $new_lehrstuhl = $request['db']['lehrstuhl'];
//                $betreuer = (isset($request['db']['betreuer_arbeit_edit'])) ? get_tum_credentials($request['db']['betreuer_arbeit_edit']) : '';
//                $new_betreur_1 = $betreuer['id'] ?? '';
//                $betreuer_2 = (isset($request['db']['betreuer_2_arbeit_edit'])) ? get_tum_credentials($request['db']['betreuer_2_arbeit_edit']) : '';
//                $new_betreur_2 = $betreuer_2['id'] ?? '';
//                $new_pruefer_1 = $request['db']['pruefer_1_edit'] ?? '';
//                $new_pruefer_2 = $request['db']['pruefer_2_edit'] ?? '';
//                $new_date_beginn = $request['db']['date_beginn_edit'] ?? '';
//                $new_sync_n_share = $request['db']['sync_n_share_edit'] ?? '';
//                $new_comp_coll = $request['db']['comp_coll'] ?? '';
//                $new_comp_name = $request['db']['comp_name'] ?? '';
//                $new_comp_op = $request['db']['comp_op'] ?? '';
//                $new_comp_type = $request['db']['comp_type'] ?? '';
//                $new_ext_uni = $request['db']['ext_uni'] ?? '';
//                $new_ext_uni_name = $request['db']['ext_uni_name'] ?? '';
//                $new_ext_sup_name = $request['db']['ext_sup_name'] ?? '';
//                $new_ext_sup_mail = $request['db']['ext_sup_mail'] ?? '';
//
//
//                //company if it is No
//                $new_comp_coll = $request['db']['comp_coll'];
//                $new_comp_name = $new_comp_coll == 1 ? $request['db']['comp_name'] : ''; // if comp_opp is not 1, it means no cooperation => set db value to default
//                $new_comp_op = $new_comp_coll == 1 ? $request['db']['comp_op'] : '';
//                $new_comp_type = $new_comp_coll == 1 ? $request['db']['comp_type'] : '';
//                //ext_uni if it is no
//                $new_ext_uni = $request['db']['ext_uni'];
//                $new_ext_uni_name = $new_ext_uni == 1 ? $request['db']['ext_uni_name'] : '';
//                $new_ext_sup_name = $new_ext_uni == 1 ? $request['db']['ext_sup_name'] : '';
//                $new_ext_sup_mail = $new_ext_uni == 1 ? $request['db']['ext_sup_mail'] : '';
//
//
//                $all_files = ['uploaded_file', 'verlaengerung_attest'];
//                foreach ($all_files as $file) {
//                    if (!empty($_FILES[$file]["name"])) {
//                        if (!isset($_FILES[$file])) {
//                            $error++;
//                            $repair[$file] = true;
//                        } else {
//                            $temp = explode(".", (string) $_FILES[$file]["name"]);
//                            $extension[$file] = strtolower(end($temp));
//                            if (!in_array($_FILES[$file]["type"], $config['mime_pdf'])
//                                || ($_FILES[$file]["size"] > $config['max_filesize'])
//                                || !in_array($extension[$file], $config['allowed_extensions'])
//                            ) {
//                                $error++;
//                                $repair[$file] = true;
//                            }
//                        }
//                    }
//                }
//
//                $error_messages = [vars('correct_entries')];
//                foreach ($all_files as $individual_file) {
//                    if (isset($_FILES[$individual_file]) && !empty($_FILES[$individual_file]["name"])) {
//                        $uploadedFile = $_FILES[$individual_file]["tmp_name"];
//                        $fileType = mime_content_type($uploadedFile);
//
//                        $fileHandle = fopen($uploadedFile, 'rb');
//                        $header = fread($fileHandle, 4);
//                        fclose($fileHandle);
//
//                        if (!str_starts_with($header, '%PDF')) {
//                            $error++;
//                            $repair[$individual_file] = true;
//                            $error_messages[] = sprintf(vars('error_invalid_pdf'), vars($individual_file));
//                        }
//
//                        $contents = file_get_contents($uploadedFile);
//                        if (preg_match('/\/JavaScript|\/JS|\/AA|\/OpenAction|\/RichMedia/i', $contents)) {
//                            $error++;
//                            $repair[$individual_file] = true;
//                            $error_messages[] = sprintf(vars('error_malicious_content'), vars($individual_file));
//                        }
//                    }
//                }
//                if ($error > 0) {
//                    unset($request['post']['submit']);
//                    $_SESSION['error'] = implode('<br>', $error_messages);
//                    ;
//                    redirect($url_lang . $file_url . 'Edit/' . $request['db']['edit']);
//                }
//
//
//                //no errors => creating files
//                $thesis_dir = $config['thesis_dir'] . $req['id'] . '/';
//                if (!file_exists($thesis_dir)) {
//                    mkdir($config['thesis_dir'] . $req['id'], 0777, true);
//                }
//                $myfiles = [];
//                foreach ($all_files as $individual_file) {
//                    if (isset($_FILES[$individual_file]) && !empty($_FILES[$individual_file]["name"])) {
//                        $myfiles[$individual_file] = $time . '_' . gen_code(30) . '.' . $extension[$individual_file];
//                        while (file_exists($thesis_dir . $myfiles[$individual_file])) {
//                            $myfiles[$individual_file] = $time . '_' . gen_code(30) . '.' . $extension[$individual_file];
//                        }
//                        move_uploaded_file($_FILES[$individual_file]["tmp_name"], $thesis_dir . $myfiles[$individual_file]);
//                    } else {
//                        $myfiles[$individual_file] = $req[$individual_file];
//                    }
//                }
//
//            } else {
//                if (($req['betreuer'] != '' && $request['db']['betreuer_arbeit_edit'] == '')
//                    || ($req['pruefer_1'] != '' && $request['db']['pruefer_1_edit'] == '')) {
//                    $error++;
//                }
//                $betreuer = (isset($request['db']['betreuer_arbeit_edit'])) ? get_tum_credentials($request['db']['betreuer_arbeit_edit']) : '';
//                $new_betreur_1 = $betreuer['id'] ?? '';
//                $betreuer_2 = (isset($request['db']['betreuer_2_arbeit_edit'])) ? get_tum_credentials($request['db']['betreuer_2_arbeit_edit']) : '';
//                $new_betreur_2 = $betreuer_2['id'] ?? '';
//                $new_pruefer_1 = $request['db']['pruefer_1_edit'] ?? '';
//                $new_pruefer_2 = $request['db']['pruefer_2_edit'] ?? '';
//                $new_date_beginn = $request['db']['date_beginn_edit'] ?? $request['db']['date_beginn'];
//            }
//            if ($error > 0) {
//                unset($request['post']['submit']);
//                $_SESSION['error'] = vars('correct_entries');
//                redirect($url_lang . $file_url . 'Edit/' . $request['db']['edit']);
//            }
//
//
//            $date_beginn_DT = new DateTime($new_date_beginn);
//            $date_end_DT = modify_date_regulations($date_beginn_DT, $ab_type_duration[$req['type']], $ab_duration_unit[$req['type']]);
//            $date_end_adj = adjust_thesis_date_to_working_day($date_end_DT, $req['type']);
//            if ($date_end_adj) {
//                $date_end_db = $date_end_adj->format('Y-m-d');
//            } else {
//                $date_end_db = $date_end_DT->format('Y-m-d');
//            }
//            $date_beginn_db = $date_beginn_DT->format('Y-m-d');
//
//
//            if ($new_betreur_2 === $new_betreur_1 or $new_betreur_2 == '') {
//                $new_betreur_2 = null;
//            }
//            if ($new_pruefer_2 === $new_pruefer_1 or $new_pruefer_2 == '') {
//                $new_pruefer_2 = null;
//            }
//
//            $change_str_update = addslashes("edited by " . $userdata['username'] . " on " . $time . " from " . $ip);
//            //Edit superpower only for super admin
//            if ($user_type > 5 ||  in_array(13, $userrights)) {
//                $stmt = $db->prepare("UPDATE lehre__abschlussarbeiten
//                SET uploaded_file = ?, verlaengerung_attest = ?, title_de = ?, title_en = ?, title_temp = ?,
//                    firstname = ?, lastname = ?, language = ?, edited_by= ?, lehrstuhl = ?, betreuer = ?,
//                    betreuer_2 = ?, pruefer_1 = ?, pruefer_2 = ?, date_beginn = ?,
//                    date_end = ?, change_history = CONCAT(IFNULL(change_history, ''), ?), additional_data_link = ?, cooperative = ?, company_name = ?,
//                    company_operate = ?, company_type = ?,external_uni = ?, ext_uni_name = ?, ext_sup_name = ?,
//                    ext_sup_mail = ?
//                WHERE id = ?");
//
//                $stmt->bind_param(
//                    "sssssssiiissssssssisssissss",
//                    $myfiles['uploaded_file'],
//                    $myfiles['verlaengerung_attest'],
//                    $new_title_de,
//                    $new_title_en,
//                    $new_title_temp,
//                    $new_firstname,
//                    $new_lastname,
//                    $new_language,
//                    $userdata['id'],
//                    $new_lehrstuhl,
//                    $new_betreur_1,
//                    $new_betreur_2,
//                    $new_pruefer_1,
//                    $new_pruefer_2,
//                    $date_beginn_db,
//                    $date_end_db,
//                    $change_str_update,
//                    $new_sync_n_share,
//                    $new_comp_coll,
//                    $new_comp_name,
//                    $new_comp_op,
//                    $new_comp_type,
//                    $new_ext_uni,
//                    $new_ext_uni_name,
//                    $new_ext_sup_name,
//                    $new_ext_sup_mail,
//                    $request['db']['edit']
//                );
//
//                $newValue = [
//                    "uploaded_file" => $myfiles['uploaded_file'],
//                    "verlaengerung_attest" => $myfiles['verlaengerung_attest'],
//                    "title_de" => $new_title_de,
//                    "title_en" => $new_title_en,
//                    "title_temp" => $new_title_temp,
//                    "firstname" => $new_firstname,
//                    "lastname" => $new_lastname,
//                    "language" => $new_language,
//                    "lehrstuhl" => $new_lehrstuhl,
//                    "betreuer" => $new_betreur_1,
//                    "betreuer_2" => $new_betreur_2,
//                    "pruefer_1" => $new_pruefer_1,
//                    "pruefer_2" => $new_pruefer_2,
//                    "date_beginn" => $date_beginn_db,
//                    "date_end" => $date_end_db,
//                    "additional_data_link" => $new_sync_n_share, // Assumed "new_sync_n_share" maps to "additional_data_link"
//                    "cooperative" => $new_comp_coll,
//                    "company_name" => $new_comp_name,
//                    "company_operate" => $new_comp_op,
//                    "company_type" => $new_comp_type,
//                    "external_uni" => $new_ext_uni,
//                    "ext_uni_name" => $new_ext_uni_name,
//                    "ext_sup_name" => $new_ext_sup_name,
//                    "ext_sup_mail" => $new_ext_sup_mail
//                ];
//
//            } else {
//                // edit power with accessright
//                $stmt = $db->prepare("UPDATE lehre__abschlussarbeiten
//                SET betreuer = ?,
//                    betreuer_2 = ?, pruefer_1 = ?, pruefer_2 = ?, date_beginn = ?, edited_by= ?,
//                    date_end = ?, change_history = CONCAT(IFNULL(change_history, ''), ?)
//                WHERE id = ?");
//
//                $stmt->bind_param(
//                    "sssssissi",
//                    $new_betreur_1,
//                    $new_betreur_2,
//                    $new_pruefer_1,
//                    $new_pruefer_2,
//                    $date_beginn_db,
//                    $userdata['id'],
//                    $date_end_db,
//                    $change_str_update,
//                    $request['db']['edit']
//                );
//
//                $newValue = [
//                    "betreuer" => $new_betreur_1,
//                    "betreuer_2" => $new_betreur_2,
//                    "pruefer_1" => $new_pruefer_1,
//                    "pruefer_2" => $new_pruefer_2,
//                    "date_beginn" => $date_beginn_db,
//                    "date_end" => $date_end_db,
//                    "change_history" => $change_str_update
//                ];
//
//            }
//            // getting existing data
//            $sql1 = "SELECT * FROM lehre__abschlussarbeiten WHERE id = {$request['db']['edit']}";
//
//            $result = $db->query($sql1);
//            $oldValues = $result->fetch_assoc();
//            // enter new edited data
//            $stmt->execute();
//            if ($stmt->affected_rows === 1) {
//                $myid = $request['db']['edit'];
//            } else {
//                echo vars('update_failed');
//            }
//            $stmt->close();
//
//            // comparing old and new values afetr edit
//            $differences = [];
//            foreach ($newValue as $key => $value) {
//                if (!array_key_exists($key, $oldValues) || $oldValues[$key] !== $value) {
//                    $differences[$key] = $value;
//                }
//            }
//
//
//            if (!isset($myid) or $myid < 1) {
//                $_SESSION['error'] = vars('valid_data');
//                redirect($url_lang . $file_url . 'Edit/' . $request['db']['edit']);
//            }
//
//
//            if ($request['db']['pruefer_1_edit'] !== '' or $request['db']['pruefer_2_edit'] !== '' or $request['db']['betreuer_arbeit_edit'] !== '' or $request['db']['betreuer_2_arbeit_edit'] !== '' or $request['db']['date_beginn_edit'] !== '' or $request['db']['sync_n_share_edit'] !== '') {
//                #log entry
//                $get_thesis_query = $db->query("SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname
//                FROM lehre__abschlussarbeiten a
//                LEFT JOIN user sup ON a.betreuer=sup.username
//                JOIN lehrstuhl l ON l.id = a.lehrstuhl
//                WHERE a.id = " . $myid);
//                $thesis_db = $get_thesis_query->fetch_assoc();
//                require_once __DIR__ . '/entities/thesis.php';
//                $thesis = new Thesis($thesis_db);
//
//                if (count($differences) > 0) {
//                    $statement_de = 'Abschlussarbeiten bearbeitet: ';
//                    $statement_en = 'Thesis Edited: ';
//
//                    foreach ($differences as $key => $value) {
//                        $old = !$oldValues[$key] ? 'empty' : $oldValues[$key];
//                        $oldTime = strtotime((string) $old);
//                        $valueTime = strtotime((string) $value);
//                        $oldName = getFullNameByUsername((string) $old);
//                        $valueName = getFullNameByUsername((string) $value);
//
//                        //#714 - check if old/value is a time then convert to d.m.Y or getFullNameByUsername is not '' then pass lastname,firstname
//                        if ($oldName !== '') {
//                            $old = $oldName;
//                        }
//                        if ($valueName !== '') {
//                            $value = $valueName;
//                        }
//                        if ($oldTime !== false) {
//                            $oldDateTime = DateTime::createFromFormat('Y-m-d ', $old);
//                            if ($oldDateTime !== false) {
//                                $old = $oldDateTime->format('d.m.Y');
//                            }
//                        }
//                        if ($valueTime !== false) {
//                            $valDateTime = DateTime::createFromFormat('Y-m-d', $value);
//                            if ($valDateTime !== false) {
//                                $value = $valDateTime->format('d.m.Y');
//                            }
//                        }
//                        $field_name_de = vars($key, 'de');
//                        $field_name_en = vars($key, 'en');
//                        $changed_from_de = vars('changed_from', 'de');
//                        $changed_from_en = vars('changed_from', 'en');
//                        $to_the_de = vars('to', 'de');
//                        $to_the_en = vars('to', 'en');
//
//                        $statement_de .= ' '.$field_name_de . ' ' . $changed_from_de . ' ' .htmlspecialchars_decode((string) '"'.$old.'"').' '.$to_the_de . ' ' . htmlspecialchars_decode((string) '"'.$value.'". ');
//                        $statement_en .= ' '.$field_name_en . ' ' . $changed_from_en . ' ' .htmlspecialchars_decode((string) '"'.$old.'"').' '.$to_the_en . ' ' . htmlspecialchars_decode((string) '"'.$value.'". ');
//
//
//                        //$statement .=  "vars('{$key}').' '.vars('changed_from').' '. {$old}.' '.vars('to_the').' '.{$value}";
//                    }
//                    $thesis->logAction('thesis_edited');
//                    $sql = $db->query("SELECT MAX(id) AS max_id FROM lehre__abschlussarbeiten_logs");
//                    $row = mysqli_fetch_assoc($sql);
//                    $latest_id = $row['max_id'];
//                    $statement_query = $db->query("UPDATE lehre__abschlussarbeiten_logs
//                                                    SET action_de = '" . $statement_de . "', action = '" . $statement_en . "'
//                                                    WHERE id = " . $latest_id);
//                }
//
//                $_SESSION['success'] = vars('thesis_edited');
//                $msg = require __DIR__ . '/content/abschlussarbeit_edited.php';
//
//                $msg_title = 'Änderungen für Abschlussarbeit/Edit for thesis: ' . htmlspecialchars_decode((string) $thesis_db['title_temp']);
//
//                $mail = new MyMailer($msg, $msg_title, $thesis_db['betreuer'] . '@mytum.de');
//                $mail->AddCC($thesis_db['pruefer_1'] . '@mytum.de');
//                if (!empty($thesis_db['betreuer_2'])) {
//                    $mail->AddCC($thesis_db['betreuer_2'] . '@mytum.de');
//                }
//
//                //The email must be sent to the student, Supervisor(s) (old and new) and Examiner(s) (old and new).
//                $mail->AddCC($thesis_db['student_mail']);
//                if ($old_b1 != $thesis_db['betreuer']) {
//                    $mail->AddCC($old_b1 . '@mytum.de');
//                }
//                if ($old_b2 !== '' and $old_b2 != $thesis_db['betreuer_2']) {
//                    $mail->AddCC($old_b2 . '@mytum.de');
//                }
//                if ($old_p1 != $thesis_db['pruefer_1']) {
//                    $mail->AddCC($old_p1 . '@mytum.de');
//                }
//                if ($old_p2 !== '' and $old_p2 != $thesis_db['pruefer_2']) {
//                    $mail->AddCC($old_p2 . '@mytum.de');
//                }
//                // -----------
//
//                if (isset($pruefer_2_edit)) {
//                    $mail->AddCC($thesis_db['pruefer_2'] . '@mytum.de');
//                }
//                if (!$mail->sendMyMail()) {
//                    $request['sess']['error'] = MyMailer::$errorqueue;
//                    unset($request['post']['apply']);
//                }
//
//            }
//
//            redirect($url_lang . $file_url);
//
//        }
//    }
//}

//if (isset($request['get']['nicht_abgegeben'])) {
//    $req_ab = $db->query("SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name FROM lehre__abschlussarbeiten a".
//        " LEFT JOIN user sup ON a.betreuer=sup.username".
//        " WHERE a.id='" . $request['db']['nicht_abgegeben'] . "' AND a.active");
//    if ($req_ab->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    } else {
//        $ab = $req_ab->fetch_assoc();
//
//        $fields = ['title_de', 'title_en', 'language_thesis', 'grade', 'grade_presentation', 'pruefer_1', 'pruefer_2', 'thesis_handed_in', 'date_abgabe', 'date_vortrag', 'date_beurteilung', 'unterbrechung', 'verlaengerung_begruendung', 'auslaendischer_pruefer'];
//        foreach ($fields as $tmp_arr) {
//            $request['post'][$tmp_arr] ??= '';
//            $repair[$tmp_arr] = false;
//        }
//        $date_beginn = new DateTime($ab['date_beginn']);
//        function fetchGradeList_id($db, $abschlussTypeId): array
//        {
//            $abschlussTypeId = $abschlussTypeId == 1 ? '17' : '16';
//            $grade_id_List = [];
//            $reqGrades = $db->query("SELECT * FROM grading_sys WHERE grading_scale_name='ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0' AND grade_comment_key='W' AND abschlussid = ".$abschlussTypeId);
//
//            // Since there will always be one entry
//            $grade = $reqGrades->fetch_assoc();
//
//            // Return as a simple array with id and grade
//            return [
//                'id' => $grade['id'],
//                'grade' => grade($grade['id']),
//            ];
//        }
//        require_once __DIR__ . '/entities/thesis.php';
//        $thesis = new Thesis($ab);
//        $add_ab = new PolyForm();
//        $add_ab->initialize($url_lang . $file_url . 'Nicht-Abgegeben/' . $request['db']['nicht_abgegeben'], 'submit');
//        $config['js'] .= $js_optional_section;
//
//        echo '<h1>'.vars('meldung_note').'</h1>';
//        echo '<h3>'.vars('stu_data').'</h3>';
//        $add_ab->input_fixed(vars('lastname'), $ab['lastname']);
//        $add_ab->input_fixed(vars('firstname'), $ab['firstname']);
//        $add_ab->input_fixed(vars('matrikel'), $ab['matrikel']);
//        $add_ab->input_fixed(vars('email'), $ab['student_mail']);
//
//        echo '<h3>'.vars('thesis').'</h3>';
//        $add_ab->input_fixed(vars('ab_type'), $ab_type_def[$ab['type']]);
//        $add_ab->input_fixed(vars('study_type'), $study_type_by_id[$ab['type']]);
//        $add_ab->input_fixed(vars('title_temp'), htmlspecialchars_decode((string) $ab['title_temp']));
//
//        $validate_title = fn ($value, $name) => strlen((string) $value) > 200 ? vars('titel200') : 0;
//        $add_ab->input_fixed(vars('title_de'), '');
//        //only required if the thesis is in German
//        $add_ab->input_fixed(vars('title_en'), '');
//        $add_ab->input_fixed(vars('language_thesis'), $ab['language'] ?? 0, 'language_thesis', $ab_lang[$ab['language']]);
//
//        $grade_list = fetchGradeList_id($db, $abschluss_type_id[$ab['type']]);
//
//        $add_ab->input_fixed(vars('grade'), $grade_list['id'], 'grade', $grade_list['grade']);
//
//        if ($graded_presentation[$ab['type']]) {
//            $add_ab->input_fixed(vars('grade_presentation'), $grade_list['id'], 'grade_presentation', $grade_list['grade']);
//        }
//        $add_ab->input_fixed(vars('betreuer_arbeit'), $ab['betreuer_name']);
//        if (!empty($ab['betreuer_2'])) {
//            $add_ab->input_fixed(vars('betreuer_2'), getFullNameByUsername($ab['betreuer_2']));
//        }
//        $add_ab->input_fixed(vars('pruefer_1'), getFullNameByUsername($ab['pruefer_1']));
//        if (!empty($ab['pruefer_2'])) {
//            $add_ab->input_fixed(vars('pruefer_2'), getFullNameByUsername($ab['pruefer_2']));
//        }
//
//        echo '<h3>'.vars('organiz').'</h3>';
//        $add_ab->input_fixed(vars('date_beginn'), $date_beginn->format('d.m.Y'));
//        $add_ab->input_fixed('date_due', $thesis->printDeliveryDate($ab_type_duration, $ab_duration_unit));
//        $add_ab->input_fixed(vars('thesis_handed_in'), vars('no'));
//        $add_ab->input_fixed(vars('date_abgabe'), '');
//        if ($graded_presentation[$ab['type']] and $presentation_req[$ab['type']]) {
//            $add_ab->input_fixed(vars('date_vortrag'), '');
//        };
//
//        $add_ab->transact(vars('submit'), $url_lang . $file_url);
//
//        if ($add_ab->isFilled()) {
//
//            $grade_presentation = '';
//            if ($graded_presentation[$ab['type']]) {
//                $grade_presentation = "grade_presentation_tumonline='" . $request['db']['grade_presentation'] . "',";
//            }
//
//
//            $change_str_pres = $graded_presentation[$ab['type']] ? " (presentation ".$request['db']['grade_presentation'].")" : "";
//            $change_str_submit = ";grade ".$grade_list['id'].$change_str_pres." entered by ".$userdata['username']." on ".$time." from ".$ip;
//            $handed_in_value = 2;
//
//            $updatequery = "UPDATE lehre__abschlussarbeiten SET
//                                  title_de='',
//                                  title_en='',
//                                  grade_tumonline='" . $request['db']['grade'] . "',
//                                  $grade_presentation
//                                  status=3,
//                                  date_abgabe=null,
//                                  date_vortrag=null,
//                                  language='" . $request['db']['language_thesis'] . "',
//                                  handed_in='" . $handed_in_value . "',
//                                  change_history = concat(change_history, '" . $change_str_submit . "')
//                                WHERE
//                                    id='" . $ab['id'] . "'";
//
//            $db->query($updatequery);
//
//            $get_thesis_query = $db->query("SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname
//                                    FROM lehre__abschlussarbeiten a
//                                    LEFT JOIN user sup ON a.betreuer=sup.username
//                                    JOIN lehrstuhl l ON l.id = a.lehrstuhl
//                                    WHERE (a.grade IS NOT NULL OR a.grade_tumonline IS NOT NULL) AND a.id = ".$ab['id']);
//            $thesis_db = $get_thesis_query->fetch_assoc();
//            require_once __DIR__ . '/entities/thesis.php';
//            $thesis = new Thesis($thesis_db);
//
//            $thesis->logAction('nicht_abgegeben');
//
//            $_SESSION['success'] = vars('edited');
//            redirect($url_lang . $file_url);
//        }
//    }
//}
