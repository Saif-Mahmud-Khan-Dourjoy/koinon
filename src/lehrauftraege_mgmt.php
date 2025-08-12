<?php

global $db, $userdata, $url_lang, $config, $time, $url_ftp, $url, $date_today, $ip, $request, $la_id;
const koinon_cms = true;

$access	=	2;
$rights = 4;
$module = 4;
require_once('includes/global.php');

$filename	=	'lehrauftraege_mgmt';
$dir		=	'lst_extla';
$subdir     =   'lehrauftraege_mgmt';
$file_url	= 'Lehrauftraege/Verwaltung/Uebersicht/';


$study_req = $db->query("SELECT a.id, s.id as studiengangid, m.exchange_prog, m.abschlussid as ab_id, m.ab_name, s.name, s.kennzahl, a.type, a.abschlussid, a.type_duration, a.duration_unit, a.meldung, a.questionnaire, a.zulassung, a.presentation_req, a.graded_presentation, a.ft_ranking, a.ansprechpartner, a.ansprechpartner_mail FROM lehre__abschlussarbeiten_studiengang a JOIN studiengang s ON a.studiengang=s.id JOIN abschluss_mgmt m ON m.abschlussid=a.abschlussid WHERE s.active AND a.active AND m.active ORDER BY a.studiengang, a.type");
$study_type_select[0] = vars('preselect_option');

$check = $db->query("SELECT * FROM lehrauftrag__config");
/* initialize global variable
 * if the value is set in the database, it will be overwritten
 * 0 => mandatory,
 * 1 => optional,
 * 2 => not requested
*/
global $modul,$rem_justification,$justification_compulsory,$publication_list;
while ($check_tmp = $check->fetch_assoc()) {
    if ($check_tmp['config'] == 'bestaetigung_genehmigung_required') {
        $bestaetigung =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'modul_upload_required') {
        $modul  =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'rem_justification_required') {
        $rem_justification  =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'justification_compulsory_required') {
        $justification_compulsory  =  $check_tmp['value'];
    }
    if ($check_tmp['config'] == 'publication_list_required') {
        $publication_list  =  $check_tmp['value'];
    }
}
while ($study_tmp = $study_req->fetch_assoc()) {
    if ($study_tmp['exchange_prog'] == 1) {
        $addon_erasmus = ' ('. $study_tmp['ab_name']. ')';
    } else {
        $addon_erasmus = '';
    }
    //    $study_type_select[$study_tmp['id']] = $ab_type[$study_tmp['type']].$addon_erasmus.' '.$study_tmp['name'];
    //    if(in_array($study_tmp['studiengangid'],$userdata['study_responsible'])) {
    //        $study_type[$study_tmp['studiengangid']] = $study_tmp['name'];
    //    }
    $study_type_by_id[$study_tmp['id']] = $study_tmp['name'];
    $study_type_contact[$study_tmp['id']] = $study_tmp['ansprechpartner'];
    //    $ab_type_def[$study_tmp['id']] = $ab_type[$study_tmp['type']].$addon_erasmus;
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
}

# define options
$req_studiengang	= $db->query("SELECT id, name FROM studiengang WHERE active");
$studiengang[-1] = vars('preselect_option');
while ($stud_tmp	= $req_studiengang->fetch_assoc()) {
    if (in_array($stud_tmp['id'], $userdata['study_responsible'])) {
        $study_type[$stud_tmp['id']] = $stud_tmp['name'];
    }
    $studiengang[$stud_tmp['id']] = $stud_tmp['name'];
}
$la_status = [-1 => vars('rejected'), 0 => vars('handed_in'), 1 => vars('upcoming'), 2 => vars('formal_approve'), 3 => vars('sc_approve'),
    4 => vars('approved_2'), 5 => vars('renewed_upcoming'), 6 => vars('renewed_formal'), 7 => vars('renewed_sc'),
    8 => vars('renewed_approved_2'), 9 => vars('renewed_rejected')];
$vl_type = [-1 => vars('preselect_option'), 1 => vars('vorlesung'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical')];
$vl_art		= [-1 => vars('preselect_option'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'), 4 => vars('others')];
$besoldet	= [0 => vars('preselect_option'), 2 => vars('unpaid'), 1 => vars('paid')];
$genehmigt	= [-1 => vars('No'), 0 => vars('pending2'), 1 => vars('Yes')];
$anrede = [-1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
$bscmsc = [-1 => vars('preselect_option'), 1 => 'B.Sc.', 2 => 'M.Sc.'];
$yesno = [0 => vars('preselect_option'), 1 => vars('Yes'), 2 => vars('No')];
$semester_options = [-1 => vars('preselect_option'), 'ws' => 'WS', 'ss' => 'SS', 'wsss' => vars('both')];
$sem_switch	= ['ws' => 'WS', 'ss' => 'SS', 'wsss' => 'WS & SS', '' => '( - )'];

$round_options = [-1 => vars('preselect_option')];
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
    $round_options[$prop_round_tmp['id']] = $prop_round_tmp['name'];
}

$round = [];
$round_req	= $db->query("SELECT * FROM lehrauftrag__round WHERE active ORDER BY timelimit DESC");
while ($round_tmp	= $round_req->fetch_assoc()) {
    $round[$round_tmp['id']]['name']	= $round_tmp['name'];
    $round[$round_tmp['id']]['short']	= $round_tmp['sorted_name'];

    //for direct extension during approval
    $rounds[$round_tmp['id']]	= $round_tmp['name'];
}

$request['get']['v'] ??= 'overview';

//Function decalaration
function get_LA_status($la_data): false|string
{
    if (!isset($la_data['genehmigt']) or !isset($la_data['sc_approved']) or !isset($la_data['formal_approved']) or !isset($la_data['completed'])) {
        return false;
    }
    if ($la_data['genehmigt'] == 1) {
        return 'approved_2';
    }
    if ($la_data['sc_approved'] == 1) {
        return 'sc_approve';
    }
    if ($la_data['formal_approved'] == 1) {
        return 'formal_approve';
    }
    if ($la_data['completed'] == 1) {
        return 'upcoming';
    }
    return false;
}
function logLAStatusChange($la_data, $newstatus, $username): void
{
    $oldstatus_de = '';
    $oldstatus = get_LA_status($la_data);
    if (!$oldstatus) {
        $oldstatus = 'undefined';
    } else {
        $oldstatus = vars($oldstatus, 'en');
        $oldstatus_de = vars($oldstatus, 'de');
    }
    $newstatus = vars($newstatus, 'en');
    $newstatus_de = vars($newstatus, 'de');
    $action = vars("status_change_from", 'en')." ".$oldstatus." ".vars('to', 'en')." ".$newstatus;
    $action_de = vars("status_change_from", 'de')." ".$oldstatus_de." ".vars('to', 'de')." ".$newstatus_de;
    logAction($la_data['id'], $action, $action_de, $username);
}
function logAction($la_id, $action, $action_de, $username): void
{
    global $db, $ip;
    $timestamp = time();  // getting current timestamp
    $db->query("INSERT INTO lehrauftrag__dozenten_logs (la_id, action,action_de, username, timestamp, ip) VALUES ('$la_id', '$action', '$action_de', '$username', '$timestamp', '$ip')");
}


if (isset($request['get']['confirm'])) {

    if ($request['get']['lid'] == -1) { // action to several LA
        $la_req = $db->query("SELECT d.*, l.name as lsname FROM lehrauftrag__dozenten d
                                        JOIN lehrstuhl l ON d.lehrstuhl_id=l.id
                                        WHERE d.id in(" . $request['db']['la_ids'] . ")");

    } else {
        $la_req = $db->query("SELECT d.*, l.name as lsname FROM lehrauftrag__dozenten d JOIN lehrstuhl l ON d.lehrstuhl_id=l.id WHERE d.id='" . $request['db']['lid'] . "'");
    }
    if ($la_req->num_rows < 1) {
        $_SESSION['error'] = vars('not_found');
        redirect($url_lang.$file_url);
    }

    $la_detail = [];
    while ($row = $la_req->fetch_assoc()) {
        $la_detail[] = $row;
    }

    $confirm_form = new PolyForm();
    require_once($url_ftp . 'templates/top.php');
    echo content(47);
    $vars = '';
    $p = '';
    switch ($request['get']['mode']) {
        case 'delete':
            $vars = 'reject';
            break;
        case 'reset_formal':
        case 'reset_sc':
        case 'reset':
            $vars = 'reset';
            break;
        case 'sc_approve':
        case 'formal_approve':
            $vars = 'continue';
            $p = '<p>'.vars('click_next_LA').'</p>';
            break;
        default:
            $vars = 'approve';
    }
    echo '<h2>' . vars($vars) . '</h2>';
    echo $p;
    echo '<table class="table table-striped">';
    echo '<tbody>';
    if ($request['get']['lid'] != -1) {
        echo '<tr><th>' . vars('veranstaltung') . '</th><td>' . htmlspecialchars_decode((string) $la_detail[0]['veranstaltung']) . '</td></tr>';
        echo '<tr><th>' . vars('dozent') . '</th><td>' . htmlspecialchars_decode((string) $la_detail[0]['dozent_name']) . ', ' . htmlspecialchars_decode((string) $la_detail[0]['dozent_vorname']) . '</td></tr>';
        echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string) $la_detail[0]['lsname']) . '</td></tr>';
        echo '</tbody></table>';
        echo '<br>';
        $confirm_form->initialize($url_lang . $file_url . 'confirm/' . $la_detail[0]['id'] . '/?mode=' . $request['get']['mode'], 'submit');

        $confirm_form->initialize($url_lang . $file_url . 'confirm/-1/?mode=' . $request['get']['mode'], 'submit');
    } else {
        echo '<p>'.vars('confirm_ta').'</p>';
        foreach ($la_detail as $la) {
            echo '<tr><td>' . vars('veranstaltung') . '</td><td>' . htmlspecialchars_decode((string) $la['veranstaltung']) . '</td></tr>';
        }
        echo '</tbody></table>';
        echo '<br>';
        $confirm_form->initialize($url_lang . $file_url . 'confirm/-1/?mode=' . $request['get']['mode'], 'submit');
        $confirm_form->input_hidden('la_ids', $request['db']['la_ids']);
    }
    $confirm_form->transact(vars($vars), $url_lang . $file_url);
    require_once($url_ftp . 'templates/bottom.php');

    if ($confirm_form->isFilled()) {
        if ($request['get']['mode'] == 'upcoming') {
            $la_data = $db->query("SELECT l.id, l.completed, l.genehmigt, l.sc_approved, l.formal_approved FROM lehrauftrag__dozenten l JOIN user u ON l.edit=u.id WHERE l.id='$la_id'")->fetch_assoc();
            $db->query("UPDATE lehrauftrag__dozenten SET completed=1 WHERE id='" . $request['db']['lid'] . "'");
            if ($db->affected_rows != 1) {
                unset($request['post']['apply']);
                $_SESSION['error'] = vars('db_error');
                redirect($url_lang.$file_url.'?status=0');
            }
            logLAStatusChange($la_data, 'upcoming', $userdata['username']);
            $la_data = $db->query("SELECT l.*, u.username FROM lehrauftrag__dozenten l JOIN user u ON l.edit=u.id WHERE l.id='" . $request['db']['lid'] . "'")->fetch_assoc();
            $msg = '<h1>' . vars('ta_req_approved') . '</h1>';

            $msg .= '<h3>' . vars('dozent') . '</h3>
                <table class="std">
                <tr><td><strong>' . vars('title') . '</strong></td><td colspan="2">' . $la_data['dozent_titel'] . '</td></tr>
                <tr><td><strong>' . vars('nachname') . '</strong></td><td colspan="2">' . $la_data['dozent_name'] . '</td></tr>
                <tr><td><strong>' . vars('vorname') . '</strong></td><td colspan="2">' . $la_data['dozent_vorname'] . '</td></tr>
                <tr><td><strong>' . vars('lehrveranstaltung') . '</strong></td><td colspan="2">' . $la_data['veranstaltung'] . '</td></tr></table>
                <p><a href="' . $url_lang . 'Lehrauftraege/Verlaengerung/">' . vars('contracts_next_semester') . '</a></p>';

            $msg_title = 'Lehrauftrag #' . $request['db']['lid'] . ' Schulrat genehmigt';
            $msg_recipient = $la_data['username'] . '@mytum.de';
            $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

            if (!$mailSuccess) {
                unset($request['post']['apply']);
            }

            $_SESSION['success'] = vars('la_approved_sc');
            redirect($url_lang.$file_url.'?status=0');
        }
        if ($request['get']['mode'] == 'formal_approve') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];
            foreach ($la_ids as $laid) {

                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN user u ON l.edit=u.id
                                                WHERE l.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__dozenten SET formal_approved=1 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'formal_approve', $userdata['username']);

                if ($la_data) {
                    $new_id = str_pad((string) $la_data['id'], 3, '0', STR_PAD_LEFT);
                    $id = $config['school'] . '-LA-' . $new_id;
                } else {
                    unset($request['post']['apply']);
                    redirect($url_lang . $file_url);
                }

                $msg = require __DIR__ . '/content/lehrauftrag_formally_approved.php';
                $msg_title = 'Lehrauftrag #' . $request['db']['lid'] . ' formal geprüft';
                $msg_recipient = $la_data['username'] . '@mytum.de';
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
                if (!$mailSuccess) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }

            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] =  vars('la_formally_approved_success') .' '. $emails['errors'] .' '.  vars('sent_unsuccessfully_email') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') :
                $_SESSION['success'] = vars('la_formally_approved_success') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') .' '.  $emails['errors'] .' '.  vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'sc_approve') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];
            foreach ($la_ids as $laid) {

                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN user u ON l.edit=u.id
                                                WHERE l.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__dozenten SET sc_approved=1 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'sc_approve', $userdata['username']);

                if ($la_data) {
                    $new_id = str_pad((string) $la_data['id'], 3, '0', STR_PAD_LEFT);
                    $id = $config['school'] . '-LA-' . $new_id;
                } else {
                    unset($request['post']['apply']);
                    redirect($url_lang . $file_url);
                }

                $msg = require __DIR__ . '/content/lehrauftrag_studycouncil_approved.php';
                $msg_title = 'Lehrauftrag #' . $laid . ' durch den School Council genehmigt';
                $msg_recipient = $la_data['username'] . '@mytum.de';
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

                if (!$mailSuccess) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }
            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] =  vars('la_studycouncil_approved_success') .' '. $emails['errors'] .' '.  vars('sent_unsuccessfully_email') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') :
                $_SESSION['success'] = vars('la_studycouncil_approved_success') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') .' '.  $emails['errors'] .' '.  vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'approve') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];

            $send_dean_mail = false;
            $la_dean_mail_config = $db->query("SELECT * FROM lehrauftrag__config WHERE config = 'deans_mail_required'")->fetch_assoc();
            if ($la_dean_mail_config) {
                if ($la_dean_mail_config['value'] == 1) {
                    $send_dean_mail = true;
                }
            }
            $dean = getSchoolContactEmail("Dean");

            foreach ($la_ids as $laid) {
                $msg_title = '';
                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN user u ON l.edit=u.id
                                                WHERE l.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__dozenten SET genehmigt=1 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'approved_2', $userdata['username']);
                $msg_title = 'Lehrauftrag #' . $laid . ' genehmigt';

                $extend_msg = '';
                $la_data = $db->query("SELECT * FROM lehrauftrag__dozenten l JOIN user u ON l.edit=u.id WHERE l.id='" . $laid . "'")->fetch_assoc();

                $msg = '<h1>Die Personalabteilung hat den Lehrauftrag genehmigt -- The HR Department has approved the teaching assignment. </h1>';

                $msg .= '<h3>' . vars('dozent') . '</h3>
                <table class="std">
                <tr><td><strong>' . vars('title') . '</strong></td><td colspan="2">' . $la_data['dozent_titel'] . '</td></tr>
                <tr><td><strong>' . vars('nachname') . '</strong></td><td colspan="2">' . $la_data['dozent_name'] . '</td></tr>
                <tr><td><strong>' . vars('vorname') . '</strong></td><td colspan="2">' . $la_data['dozent_vorname'] . '</td></tr>
                <tr><td><strong>' . vars('lehrveranstaltung') . '</strong></td><td colspan="2">' . $la_data['veranstaltung'] . '</td></tr></table>
                <p><a href="' . $url_lang . 'Lehrauftraege/Verlaengerung/">' . vars('contracts_next_semester') . '</a></p>';

                $msg_recipient = $la_data['username'] . '@mytum.de';
                $cc_recipient = $la_data['dozent_mail'];
                $mailSuccess = new MyMailer($msg, $msg_title, $msg_recipient);
                $mailSuccess->addCC($cc_recipient);
                if (!$mailSuccess->sendMyMail()) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }

                if ($send_dean_mail and $dean) {
                    $la_data = "";

                    $la_data = $db->query("SELECT d.id, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.veranstaltung, d.type, d.dauer_h, d.besoldet, d.dozent_mail, l.name as lehrstuhl,
                                        r.name as application_round_title, r.sorted_name as semester_sortable_name, s.startdate as semester_startdate, s.enddate as semester_enddate, u.lastname as applicant_lastname,
                                        u.firstname as applicant_firstname, u.username as applicant_username, vt.name as vt_lv_type
                                        FROM lehrauftrag__dozenten as d
                                        JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
                                        JOIN lehrauftrag__round as r ON d.round_id=r.id
                                        JOIN semester as s ON r.semester_id=s.semesterid
                                        JOIN vorlesung_type as vt ON d.type=vt.id
                                        JOIN user as u ON d.edit=u.id
                                        WHERE d.id='" . $laid . "'")->fetch_assoc();

                    $remuneration_type = [1 => "vergütet/payed", 2 => "Keine/no"];
                    $second_msg_title = "Dekansschreiben/Dean's Letter";
                    $second_msg_template =  require __DIR__ . '/content/lehrauftrag_dean_email.php';
                    $second_msg = content(58) . "\n<br><br>" . sprintf(
                        $second_msg_template,
                        $la_data['dozent_titel'] . ' ' . $la_data['dozent_vorname'] . ' ' . $la_data['dozent_name'], // lecturer
                        $la_data['applicant_lastname'] . ' ' . $la_data['applicant_firstname'], // applicant
                        $la_data['vt_lv_type'], // course type
                        $la_data['application_round_title'], // application round
                        $la_data['vt_lv_type'], // course type
                        $la_data['dauer_h'], //duration
                        $la_data['vt_lv_type'], // course type
                        $la_data['dauer_h'], // duration
                        $la_data['dauer_h'], //duration
                        $la_data['dauer_h'], //duration
                        $remuneration_type[$la_data['besoldet']] // paid/unpaid
                    );

                    $second_msg .= "\n<br><br>" . content(59);

                    $secondMail = new MyMailer($second_msg, $second_msg_title, $la_data['dozent_mail']);
                    $secondMail->AddAddress($la_data['applicant_username'] . '@mytum.de');
                    $secondMail->addCC($dean['email']);
                    if (!$secondMail->sendMyMail()) {
                        $emails['errors']++;
                    } else {
                        $emails['success']++;
                    }
                }
            }

            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] = vars('la_formally_approved_success') . ' ' . $emails['errors'] . ' ' . vars('sent_unsuccessfully_email') . ' ' . $emails['success'] . ' ' . vars('sent_successfully_email') :
                $_SESSION['success'] = vars('la_formally_approved_success') . ' ' . $emails['success'] . ' ' . vars('sent_successfully_email') . ' ' . $emails['errors'] . ' ' . vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'reset') {
            if ($request['get']['lid'] == -1) {//several
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = (int)$request['get']['lid'];
            }
            foreach ($la_ids as $laid) {
                $la_data = $db->query("SELECT l.id, l.completed, l.genehmigt, l.sc_approved, l.formal_approved FROM lehrauftrag__dozenten l JOIN user u ON l.edit=u.id WHERE l.id='" . $laid . "'")->fetch_assoc();
                $db->query("UPDATE lehrauftrag__dozenten SET completed=0 WHERE active and id='$laid'");
                if ($db->affected_rows > 0) {
                    logLAStatusChange($la_data, 'handed_in', $userdata['username']);
                }
            }
            if ($db->affected_rows > 0) {
                $_SESSION['success'] = vars('la_success_reset');
            } else {
                $_SESSION['error'] = vars('database_error');
            }
            redirect($url_lang . $file_url . '?status=0');
        }
        if ($request['get']['mode'] == 'reset_formal') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }

            foreach ($la_ids as $laid) {
                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN user u ON l.edit=u.id
                                                WHERE l.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__dozenten SET formal_approved=0 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'upcoming', $userdata['username']);
            }
            if ($db->affected_rows > 0) {
                $_SESSION['success'] = vars('la_success_reset');
            } else {
                $_SESSION['error'] = vars('database_error');
            } redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'reset_sc') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];
            foreach ($la_ids as $laid) {
                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN user u ON l.edit=u.id
                                                WHERE l.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__dozenten SET sc_approved=0 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'formal_approve', $userdata['username']);

                $msg = require __DIR__ . '/content/lehrauftrag_studycouncil_reset.php';
                $msg_title = 'Lehrauftrag #' . $laid . ' School Council genehmigt';
                $msg_recipient = $la_data['username'] . '@mytum.de';
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
                if (!$mailSuccess) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }
            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] =  vars('la_success_reset') .'. '. $emails['errors'] .' '.  vars('sent_unsuccessfully_email') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') :
                $_SESSION['success'] = vars('la_success_reset') .'. '.  $emails['success'] .' '.  vars('sent_successfully_email') .' '.  $emails['errors'] .' '.  vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'reset_rejected') {
            $idfilter = '';
            if ($request['get']['lid'] == -1) {//several
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            foreach ($la_ids as $laid) {

                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN user u ON l.edit=u.id
                                                WHERE l.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__dozenten SET sc_approved=0, genehmigt=0, formal_approved=0, completed=0  WHERE active and id='$laid'");
                if ($db->affected_rows > 0) {
                    logLAStatusChange($la_data, 'handed_in', $userdata['username']);
                }
            }
            if ($db->affected_rows > 0) {
                $_SESSION['success'] = vars('la_success_reset');
            } else {
                $_SESSION['error'] = vars('database_error');
            }
            redirect($url_lang . $file_url . '?status=0');
        }
        if ($request['get']['mode'] == 'delete') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];
            foreach ($la_ids as $laid) {
                $msg_title = '';
                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN user u ON l.edit=u.id
                                                WHERE l.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__dozenten SET genehmigt=-1 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'rejected', $userdata['username']);
                $msg_title = 'Lehrauftrag #' . $laid . ' Abgelehnt';

                if ($la_data) {
                    $new_id = str_pad((string) $la_data['id'], 3, '0', STR_PAD_LEFT);
                    $id = $config['school'] . '-LA-' . $new_id;
                } else {
                    unset($request['post']['apply']);
                    redirect($url_lang . $file_url);
                }

                $msg = require __DIR__ . '/content/lehrauftrag_rejection.php';
                $msg_recipient = $la_data['username'] . '@mytum.de';
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

                if (!$mailSuccess) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }
            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] =  vars('rejected') .' '. $emails['errors'] .' '.  vars('sent_unsuccessfully_email') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') :
                $_SESSION['success'] = vars('rejected') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') .' '.  $emails['errors'] .' '.  vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
    }
}

if (isset($request['get']['confirm_extension'])) {

    if ($request['get']['lid'] == -1) { // action to several LA
        $la_req = $db->query("SELECT d.*, l.name as lsname, v.id as vlg_id
                                        FROM lehrauftrag__dozenten d
                                        JOIN lehrauftrag__verlaengerung v ON d.id=v.dozent_id
                                        JOIN lehrstuhl l ON d.lehrstuhl_id=l.id
                                        WHERE v.id in(" . $request['db']['la_ids'] . ")");

    } else {
        $la_req = $db->query("SELECT d.*, l.name as lsname, v.id as vlg_id
                                    FROM lehrauftrag__dozenten d
                                    JOIN lehrauftrag__verlaengerung v ON d.id=v.dozent_id  
                                    JOIN lehrstuhl l ON d.lehrstuhl_id=l.id
                                    WHERE v.id='" . $request['get']['lid'] . "'");
    }
    if ($la_req->num_rows == 0) {
        $_SESSION['error'] = vars('not_found');
        redirect($url_lang.$file_url);
    }

    $la_detail = [];
    while ($row = $la_req->fetch_assoc()) {
        $la_detail[] = $row;
    }

    $confirm_form = new PolyForm();
    require_once($url_ftp . 'templates/top.php');
    echo content(47);
    $vars = '';
    $p = '';
    switch ($request['get']['mode']) {
        case 'delete':
            $vars = 'reject';
            break;
        case 'reset_formal':
        case 'reset_sc':
        case 'reset':
            $vars = 'reset';
            break;
        case 'sc_approve':
        case 'formal_approve':
            $vars = 'continue';
            $p = '<p>'.vars('click_next_LA').'</p>';
            break;
        default:
            $vars = 'approve';
    }
    echo '<h2>' . vars($vars) . '</h2>';
    echo $p;
    echo '<table class="table table-striped">';
    echo '<tbody>';
    if ($request['get']['lid'] != -1) {
        echo '<tr><th>' . vars('veranstaltung') . '</th><td>' . htmlspecialchars_decode((string) $la_detail[0]['veranstaltung']) . '</td></tr>';
        echo '<tr><th>' . vars('dozent') . '</th><td>' . htmlspecialchars_decode((string) $la_detail[0]['dozent_name']) . ', ' . htmlspecialchars_decode((string) $la_detail[0]['dozent_vorname']) . '</td></tr>';
        echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . htmlspecialchars_decode((string) $la_detail[0]['lsname']) . '</td></tr>';
        echo '</tbody></table>';
        echo '<br>';

        $confirm_form->initialize($url_lang . $file_url . 'confirm_extension/' . $la_detail[0]['vlg_id'] . '/?mode=' . $request['get']['mode'], 'submit');

        $confirm_form->initialize($url_lang . $file_url . 'confirm_extension/-1/?mode=' . $request['get']['mode'], 'submit');
    } else {
        echo '<p>'.vars('confirm_ta').'</p>';
        foreach ($la_detail as $la) {
            echo '<tr><td>' . vars('veranstaltung') . '</td><td>' . htmlspecialchars_decode((string) $la['veranstaltung']) . '</td></tr>';
        }
        echo '</tbody></table>';
        echo '<br>';

        $confirm_form->initialize($url_lang . $file_url . 'confirm_extension/-1/?mode=' . $request['get']['mode'], 'submit');
        $confirm_form->input_hidden('la_ids', $request['db']['la_ids']);
    }
    $confirm_form->transact(vars($vars), $url_lang . $file_url);
    require_once($url_ftp . 'templates/bottom.php');

    if ($confirm_form->isFilled()) {
        if ($request['get']['mode'] == 'formal_approve') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];
            foreach ($la_ids as $laid) {

                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN lehrauftrag__verlaengerung v ON l.id=v.dozent_id  
                                                JOIN user u ON l.edit=u.id
                                                WHERE v.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__verlaengerung SET formal_approved=1 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'renewed_formal', $userdata['username']);
                if ($la_data) {
                    $new_id = str_pad((string) $la_data['id'], 3, '0', STR_PAD_LEFT);
                    $id = $config['school'] . '-LA-' . $new_id;
                } else {
                    unset($request['post']['apply']);
                    redirect($url_lang . $file_url);
                }

                $msg = require __DIR__ . '/content/lehrauftrag_formally_approved.php';
                $msg_title = 'Lehrauftrag #' . $request['db']['lid'] . ' formal geprüft';
                $msg_recipient = $la_data['username'] . '@mytum.de';
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
                if (!$mailSuccess) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }

            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] =  vars('la_formally_approved_success') .' '. $emails['errors'] .' '.  vars('sent_unsuccessfully_email') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') :
                $_SESSION['success'] = vars('la_formally_approved_success') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') .' '.  $emails['errors'] .' '.  vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'sc_approve') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];
            foreach ($la_ids as $laid) {

                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN lehrauftrag__verlaengerung v ON l.id=v.dozent_id  
                                                JOIN user u ON l.edit=u.id
                                                WHERE v.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__verlaengerung SET sc_approved=1 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'renewed_sc', $userdata['username']);

                if ($la_data) {
                    $new_id = str_pad((string) $la_data['id'], 3, '0', STR_PAD_LEFT);
                    $id = $config['school'] . '-LA-' . $new_id;
                } else {
                    unset($request['post']['submit']);
                    redirect($url_lang . $file_url);
                }

                $msg = require __DIR__ . '/content/lehrauftrag_studycouncil_approved.php';
                $msg_title = 'Lehrauftrag #' . $laid . ' durch den School Council genehmigt';
                $msg_recipient = $la_data['username'] . '@mytum.de';
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
                if (!$mailSuccess) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }
            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] =  vars('la_studycouncil_approved_success') .' '. $emails['errors'] .' '.  vars('sent_unsuccessfully_email') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') :
                $_SESSION['success'] = vars('la_studycouncil_approved_success') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') .' '.  $emails['errors'] .' '.  vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'approve') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];

            $send_dean_mail = false;
            $la_dean_mail_config = $db->query("SELECT * FROM lehrauftrag__config WHERE config = 'deans_mail_required'")->fetch_assoc();
            if ($la_dean_mail_config) {
                if ($la_dean_mail_config['value'] == 1) {
                    $send_dean_mail = true;
                }
            }
            $dean = getSchoolContactEmail('Dean');

            foreach ($la_ids as $laid) {
                $msg_title = '';

                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN lehrauftrag__verlaengerung v ON l.id=v.dozent_id  
                                                JOIN user u ON l.edit=u.id
                                                WHERE v.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__verlaengerung SET genehmigt=1 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'renewed_approved_2', $userdata['username']);

                $msg_title = 'Lehrauftrag Verlängerung #' . $laid . ' genehmigt';
                $extend_msg = '';

                $msg = '<h1>Die Personalabteilung hat den Lehrauftrag genehmigt -- The HR Department has approved the teaching assignment. </h1>';

                $msg .= '<h3>' . vars('dozent') . '</h3>
                <table class="std">
                <tr><td><strong>' . vars('title') . '</strong></td><td colspan="2">' . $la_data['dozent_titel'] . '</td></tr>
                <tr><td><strong>' . vars('nachname') . '</strong></td><td colspan="2">' . $la_data['dozent_name'] . '</td></tr>
                <tr><td><strong>' . vars('vorname') . '</strong></td><td colspan="2">' . $la_data['dozent_vorname'] . '</td></tr>
                <tr><td><strong>' . vars('lehrveranstaltung') . '</strong></td><td colspan="2">' . $la_data['veranstaltung'] . '</td></tr></table>
                <p><a href="' . $url_lang . 'Lehrauftraege/Verlaengerung/">' . vars('contracts_next_semester') . '</a></p>';

                $msg_recipient = $la_data['username'] . '@mytum.de';
                $cc_recipient = $la_data['dozent_mail'];
                $mailSuccess = new MyMailer($msg, $msg_title, $msg_recipient);
                $mailSuccess->addCC($cc_recipient);
                if (!$mailSuccess->sendMyMail()) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }

                if ($send_dean_mail and $dean) {
                    $la_data = "";

                    $la_data = $db->query("SELECT d.id, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.veranstaltung, d.type, d.dauer_h, d.besoldet, d.dozent_mail, l.name as lehrstuhl, r.name as application_round_title, r.sorted_name as semester_sortable_name, s.startdate as semester_startdate, s.enddate as semester_enddate, u.lastname as applicant_lastname, u.firstname as applicant_firstname, u.username as applicant_username
                                        FROM lehrauftrag__verlaengerung v
                                        JOIN lehrauftrag__dozenten d ON d.id=v.dozent_id
                                        JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
                                        JOIN lehrauftrag__round as r ON v.round_id=r.id
                                        JOIN semester as s ON r.semester_id=s.semesterid
                                        JOIN user as u ON v.edit=u.id
                                        WHERE v.id='" . $laid . "'")->fetch_assoc();

                    $remuneration_type = [1 => "vergütet/payed", 2 => "Keine/no"];
                    $second_msg_title = "Dekansschreiben/Dean's Letter";
                    $second_msg_template =  require __DIR__ . '/content/lehrauftrag_dean_email.php';
                    $second_msg = content(58) . "\n<br><br>" . sprintf(
                        $second_msg_template,
                        $la_data['dozent_titel'] . ' ' . $la_data['dozent_vorname'] . ' ' . $la_data['dozent_name'], // lecturer
                        $la_data['applicant_lastname'] . ' ' . $la_data['applicant_firstname'], // applicant
                        $vl_type[$la_data['type']], // course type
                        $la_data['application_round_title'], // application round
                        $vl_type[$la_data['type']], // course type
                        $la_data['dauer_h'], //duration
                        $vl_type[$la_data['type']], // course type
                        $la_data['dauer_h'], // duration
                        $la_data['dauer_h'], //duration
                        $la_data['dauer_h'], //duration
                        $remuneration_type[$la_data['besoldet']] // paid/unpaid
                    );

                    $second_msg .= "\n<br><br>" . content(59);

                    $secondMail = new MyMailer($second_msg, $second_msg_title, $la_data['dozent_mail']);
                    $secondMail->AddAddress($la_data['applicant_username'] . '@mytum.de');
                    $secondMail->addCC($dean['email']);
                    if (!$secondMail->sendMyMail()) {
                        $emails['errors']++;
                    } else {
                        $emails['success']++;
                    }
                }
            }

            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] = vars('la_formally_approved_success') . ' ' . $emails['errors'] . ' ' . vars('sent_unsuccessfully_email') . ' ' . $emails['success'] . ' ' . vars('sent_successfully_email') :
                $_SESSION['success'] = vars('la_formally_approved_success') . ' ' . $emails['success'] . ' ' . vars('sent_successfully_email') . ' ' . $emails['errors'] . ' ' . vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'reset_formal') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }

            foreach ($la_ids as $laid) {

                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN lehrauftrag__verlaengerung v ON l.id=v.dozent_id  
                                                JOIN user u ON l.edit=u.id
                                                WHERE v.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__verlaengerung SET formal_approved=0 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'renewed_upcoming', $userdata['username']);

            }
            if ($db->affected_rows > 0) {
                $_SESSION['success'] = vars('la_success_reset');
            } else {
                $_SESSION['error'] = vars('database_error');
                redirect($url_lang . $file_url);
            }
        }
        if ($request['get']['mode'] == 'reset_sc') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];
            foreach ($la_ids as $laid) {

                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved
                                                FROM lehrauftrag__dozenten l
                                                JOIN lehrauftrag__verlaengerung v ON l.id=v.dozent_id  
                                                JOIN user u ON l.edit=u.id
                                                WHERE v.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__verlaengerung SET sc_approved=0 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'renewed_formal', $userdata['username']);

                $msg = require __DIR__ . '/content/lehrauftrag_studycouncil_reset.php';
                $msg_title = 'Lehrauftrag #' . $laid . ' School Council genehmigt';
                $msg_recipient = $la_data['username'] . '@mytum.de';
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);
                if (!$mailSuccess) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }
            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] =  vars('la_success_reset') .'. '. $emails['errors'] .' '.  vars('sent_unsuccessfully_email') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') :
                $_SESSION['success'] = vars('la_success_reset') .'. '.  $emails['success'] .' '.  vars('sent_successfully_email') .' '.  $emails['errors'] .' '.  vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
        if ($request['get']['mode'] == 'delete') {
            $la_ids = [];
            if ($request['get']['lid'] == -1) {//action is applied for several LA
                $la_ids = explode(',', (string) $request['post']['la_ids']);
            } else {
                $la_ids[] = $request['db']['lid'];
            }
            $emails = [
                'errors' => 0,
                'success' => 0
            ];
            foreach ($la_ids as $laid) {
                $msg_title = '';
                $la_data = $db->query("SELECT l.id, l.dozent_name, l.dozent_vorname, l.veranstaltung, l.dozent_mail, u.username, l.completed, l.genehmigt, l.sc_approved, l.formal_approved, v.id as vlg_id
                                                FROM lehrauftrag__dozenten l
                                                JOIN lehrauftrag__verlaengerung v ON l.id=v.dozent_id  
                                                JOIN user u ON l.edit=u.id
                                                WHERE v.id='$laid'")->fetch_assoc();

                $db->query("UPDATE lehrauftrag__verlaengerung SET genehmigt=-1 WHERE id='" . $laid . "'");
                logLAStatusChange($la_data, 'renewed_rejected', $userdata['username']);
                $msg_title = 'Lehrauftrag Verlängerung #' . $laid . ' Abgelehnt';

                if ($la_data) {
                    $new_id = str_pad((string) $la_data['id'], 3, '0', STR_PAD_LEFT);
                    $id = $config['school'] . '-LA-' . $new_id;
                } else {
                    unset($request['post']['submit']);
                    redirect($url_lang . $file_url);
                }

                $msg = require __DIR__ . '/content/lehrauftrag_rejection.php';
                $msg_recipient = $la_data['username'] . '@mytum.de';
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $msg_recipient);

                if (!$mailSuccess) {
                    $emails['errors']++;
                } else {
                    $emails['success']++;
                }
            }
            $emails['errors'] > $emails['success'] ?
                $_SESSION['error'] =  vars('renewed_rejected') .' '. $emails['errors'] .' '.  vars('sent_unsuccessfully_email') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') :
                $_SESSION['success'] = vars('renewed_rejected') .' '.  $emails['success'] .' '.  vars('sent_successfully_email') .' '.  $emails['errors'] .' '.  vars('sent_unsuccessfully_email');
            redirect($url_lang . $file_url);
        }
    }

}

if (isset($request['get']['del'])) {
    $user_query = $db->query("SELECT d.dozent_name, d.dozent_vorname, d.veranstaltung FROM lehrauftrag__dozenten as d WHERE d.active AND d.id='".$request['db']['del']."'");
    $lduser	= $user_query->fetch_assoc();

    $del_user_form = new PolyForm();
    require_once(__DIR__ . '/templates/top.php');
    echo content(47);
    echo '<h2>'.vars('delete_user').'</h2>';
    echo '<p>'.vars('should_ta').'  '.$lduser['dozent_name'].', '.$lduser['dozent_vorname'].' '.vars('for_event').'"'.$lduser['veranstaltung'].'" '.vars('confirm_delete').'</p>';
    echo '<br>';
    $del_user_form->initialize($url_lang.$file_url.'?del='.$request['db']['del'], 'deleted', 'post');
    $del_user_form->transact('Lehrauftrag löschen', $url_lang.$file_url);
    require_once(__DIR__ . '/templates/bottom.php');
    if ($del_user_form->isFilled()) {
        $db->query("UPDATE lehrauftrag__dozenten SET active=0 WHERE id='".$request['db']['del']."'");

        $la_id = $request['db']['del'];
        $username = $userdata['username'];
        $action = "deleted";
        $action_de = "gelöscht";


        logAction($la_id, $action, $action_de, $username);

        $_SESSION['success']	=	vars('account_deleted');
        redirect($url_lang.$file_url);
    }
}

if (isset($request['get']['del_vlg'])) {
    $vl_type_options = [-1 => vars('preselect_option'), 1 => vars('lecture'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical')];

    $vlg_query = $db->query("SELECT d.dozent_name, d.dozent_vorname, d.dozent_titel, d.veranstaltung, d.type, v.id as vid
                              FROM lehrauftrag__dozenten as d 
                              JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id
                              WHERE d.active AND v.active AND v.id='".$request['db']['del_vlg']."'");
    $vlg	= $vlg_query->fetch_assoc();

    $del_gen = new PolyForm();
    require_once(__DIR__ . '/templates/top.php');
    echo content(45);
    $del_gen->initialize($url_lang.$file_url.'?del_vlg='.$request['db']['del_vlg'], 'deleted', 'post');
    echo '<h2>'.vars('withdraw_ta').'</h2>';
    echo '<p>'.vars('should_extension').' <strong>'.$vlg['veranstaltung'].' ('.$vl_type_options[$vlg['type']].' - '.$vlg['dozent_titel'].' '.$vlg['dozent_vorname'].' '.$vlg['dozent_name'].')</strong> '.vars('confirm_delete').'</p>';
    $del_gen->transact('Löschen', $url_lang.$file_url, button_class_transact_custom: 'btn-danger mb-1');
    require_once(__DIR__ . '/templates/bottom.php');

    if ($del_gen->isFilled()) {
        $db->query("UPDATE lehrauftrag__verlaengerung SET active=0 WHERE id='".$vlg['vid']."'");
        $_SESSION['success']	=	vars('ta_ext_del');
        redirect($url_lang.$file_url);
    }
}

//if (isset($request['get']['edit'])) {
//
//    $la_query = '';
//    $mode_var = false;
//    if (isset($request['get']['mode']) and $request['get']['mode'] == 'dozent') {
//        $la_query = "SELECT * FROM lehrauftrag__dozenten
//                                WHERE active AND id ='".$request['db']['edit']."'";
//        $mode_var = true;
//
//    } else {
//        $la_query = "SELECT d.*, v.teilnehmer, v.prueffaelle, v.edit AS user_extension, v.round_id as v_round, v.file_personalbogen as v_personalbogen,
//                        v.edit as v_edit, v.timestamp as v_timestamp, v.id as vid
//                                FROM lehrauftrag__dozenten AS d
//                                JOIN lehrauftrag__verlaengerung AS v
//                                ON d.id = v.dozent_id
//                                WHERE d.active AND v.id ='".$request['db']['edit']."'";
//    }
//    $la_req = $db->query($la_query);
//
//    $fields = ['participants','exam_participants','application_round', 'module_number', 'lv_number', 'fachsemester', 'semester', 'studiengang', 'abschluss', 'lehrveranstaltung', 'lehrveranstaltung_teilnehmer',
//        'lv_type', 'lv_art', 'dauer_h', 'lv_dauer', 'lv_besoldung', 'finanzierung', 'lehrstuhl', 'titel', 'anrede', 'nachname', 'vorname', 'email', 'block', 'credits', 'lehrerfahrung', 'tum_lehrerfahrung',
//        'lehrdeputate_erf', 'weitere_la', 'email_applicant','file_general_justification', 'file_remuneration_justification', 'file_pflichtfach', 'file_cv', 'file_publication_list', 'file_certificate',
//        'file_scientology', 'file_verfassung', 'file_personalbogen', 'file_general_justification', 'file_module_description', 'v_round'];
//
//    foreach ($fields as $tmp_arr) {
//        $request['post'][$tmp_arr] ??= '';
//        $repair[$tmp_arr] = false;
//    }
//
//    $ls_req = $db->query("SELECT id, name FROM lehrstuhl WHERE active ORDER BY name");
//    $all_ls = [0 => vars('preselect_option')];
//    while ($ls_tmp = $ls_req->fetch_assoc()) {
//        $all_ls[$ls_tmp['id']] = htmlspecialchars_decode((string) $ls_tmp['name']);
//    }
//
//
//    if ($la_req->num_rows == 1) {
//        $error_messages = [];
//        $error_messages[] = vars('correct_entries');
//        $active_tab = 'dozent';
//
//        $la = $la_req->fetch_assoc();
//        $la_id = $la['id'];
//        if (strlen((string) $la['id']) == 1) {
//            $la['id'] = '00'.$la['id'];
//        }
//        if (strlen((string) $la['id']) == 2) {
//            $la['id'] = '0'.$la['id'];
//        }
//        $id = $config['school'].'-LA-'.$la['id'];
//        if (isset($la['vid'])) {
//            $la_vid = $la['vid'];
//            if (strlen((string)$la['vid']) == 1) {
//                $la['vid'] = '00' . $la['vid'];
//            }
//            if (strlen((string)$la['vid']) == 2) {
//                $la['vid'] = '0' . $la['vid'];
//            }
//            $vid = $config['school'] . '-VLG-' . $la['vid'];
//        }
//        $applicant_data = [];
//        if (!empty($ab['user_extention'])) {
//            $applicant_data = $db->query("SELECT u.username as applicant_username, u.firstname, u.lastname FROM user as u WHERE id='".$la['user_extention']."'")->fetch_assoc();
//        } else {
//            $applicant_data = $db->query("SELECT u.username as applicant_username, u.firstname, u.lastname FROM user as u WHERE id='".$la['edit']."'")->fetch_assoc();
//        }
//
//        $editform = new PolyForm();
//        require_once($url_ftp. 'templates/top.php');
//        echo '<h1>'.vars('chg_assignment').'</h1>';
//        echo '<p>'.vars('teaching_assignment').': '.$id.'</p>';
//        echo '<ul class="nav nav-tabs" role="tablist">';
//        echo '<li class="nav-item" role="presentation"';
//
//        echo '><a class="nav-link';
//        echo ' class= active'; // open first tab by default
//        echo '" href="#dozent" aria-controls="dozent" role="tab" data-bs-toggle="tab">'.vars('daten_dozent').'</a></li>';
//        echo '<li class="nav-item" role="presentation"';
//        echo '><a class="nav-link" href="#courseData" aria-controls="courseData" role="tab" data-bs-toggle="tab">'.vars('veranstaltung').'</a></li>';
//        echo '<li class="nav-item" role="presentation"';
//        echo '><a class="nav-link" href="#anlagen" aria-controls="anlagen" role="tab" data-bs-toggle="tab">'.vars('attachments').'</a></li>';
//        if (!$mode_var and $la['teilnehmer'] != null) {
//            echo '<li class="nav-item" role="presentation"';
//            echo '><a class="nav-link" href="#extention" aria-controls="extention" role="tab" data-bs-toggle="tab">' . vars('extention_data') . '</a></li>';
//        }
//        echo '</ul>';
//        echo '<p></p>';
//
//        if ($mode_var) {
//            $editform->initialize($url_lang.$file_url.'?edit='.$request['db']['edit'].'&mode=dozent', 'submit', 'post', 'multipart/form-data');
//        } else {
//            $editform->initialize($url_lang.$file_url.'?edit='.$request['db']['edit'], 'submit', 'post', 'multipart/form-data');
//        }
//        echo '<div class="tab-content">';
//        //dozent tab
//        echo '<div role="tabpanel" class="jumbotron tab-pane';
//        if ($active_tab == 'dozent') {
//            echo ' active';
//        }
//        echo '" id="dozent">';
//        echo '<h3>'.vars('dozent').'</h3>';
//        $editform->add((new Select('anrede', $anrede))
//            ->setDefaultValue($la['dozent_anrede'] ?? -1)
//            ->setTitle(vars('anrede'))
//            ->setSize('col-sm-3')
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($anr) => ($anr < 0 or !array_key_exists($anr, $anrede))));
//        $editform->add((new InputValidation('titel'))
//            ->setDefaultValue($la['dozent_titel'] ?? '')
//            ->setTitle(vars('dozent_titel'))
//            ->setHelpText(vars('dozent_titel_help'))
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($titel) => (empty($titel))));
//        $editform->add((new InputValidation('nachname'))
//            ->setDefaultValue($la['dozent_name'] ?? '')
//            ->setTitle(vars('nachname'))
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($name) => (empty($name))));
//        $editform->add((new InputValidation('vorname'))
//            ->setDefaultValue($la['dozent_vorname'] ?? '')
//            ->setTitle(vars('vorname'))
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($vorname) => (empty($vorname))));
//        $editform->add((new InputValidation('email'))
//            ->setDefaultValue($la['dozent_mail'] ?? '')
//            ->setTitle(vars('email'))
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($email) => (empty($email) or !valid_email($email))));
//        $editform->add((new Select('lehrerfahrung', $yesno))
//            ->setDefaultValue($la['lehrerfahrung'] ?? 0)
//            ->setHelpText(vars('lehrerfahrung_small'))
//            ->setSize('col-sm-3')
//            ->setValidation(fn ($lehrerfahrung) => ($lehrerfahrung < 1 or !array_key_exists($lehrerfahrung, $yesno))));
//        $editform->add((new Select('tum_lehrerfahrung', $yesno))
//            ->setDefaultValue($la['tum_lehrerfahrung'] ?? 0)
//            ->setHelpText(vars('tum_lehrerfahrung_small'))
//            ->setSize('col-sm-3')
//            ->setValidation(fn ($tum_lehrerfahrung) => ($tum_lehrerfahrung < 1 || !array_key_exists($tum_lehrerfahrung, $yesno))));
//        $editform->add((new Select('lehrdeputate_erf', $yesno))
//            ->setDefaultValue($la['lehrdeputate_erf'] ?? 0)
//            ->setHelpText(vars('lehrdeputate_erf_small'))
//            ->setSize('col-sm-3')
//            ->setValidation(fn ($lehrdeputate_erf) => ($lehrdeputate_erf < 1 || !array_key_exists($lehrdeputate_erf, $yesno))));
//        $editform->add((new InputValidation('weitere_la'))
//            ->setDefaultValue($la['weitere_la'] ?? '0')
//            ->setTitle(vars('weitere_la'))
//            ->setSize('col-sm-3')
//            ->setInputAddon('SWS')
//            ->setHelpText(vars('weitere_la_small').'*'));
//
//        echo '</div>';
//        echo '<div role="tabpanel" class="jumbotron tab-pane';
//        if ($active_tab == 'courseData') {
//            echo ' active';
//        }
//        echo '" id="courseData">';
//        echo '<h3>'.vars('veranstaltung').'</h3>';
//        $editform->add((new Select('lehrstuhl', $all_ls))
//            ->setDefaultValue($la['lehrstuhl_id'] ?? 0));
//        $editform->add((new Select('application_round', $round_options))
//            ->setDefaultValue($la['round_id'] ?? -1)
//            ->setTitle(vars('prop_round'))
//            ->setMandatory()
//            ->setRequired()
//            ->setValidation(fn ($application_round) => ($application_round < 1 || !array_key_exists($application_round, $round_options))));
//
//        $editform->add((new SelectDouble(
//            'studiengang',
//            'abschluss',
//            $studiengang,
//            $bscmsc,
//            $la['studiengang_id'] ?? '',
//            $la['bsc_msc'] ?? ''
//        ))
//            ->setTitle(vars('studiengang') . '*')
//            ->setSizes('col-sm-5', 'col-sm-3')
//            ->setValidation1(function ($val) use ($studiengang) {
//                if ($val < 1 || !array_key_exists($val, $studiengang)) {
//                    return 1;
//                }
//                return 0;
//            })
//            ->setValidation2(function ($val) use ($bscmsc) {
//                if ($val < 1 || !array_key_exists($val, $bscmsc)) {
//                    return 1;
//                }
//                return 0;
//            }));
//
//        $editform->add((new InputValidation('lehrveranstaltung'))
//            ->setDefaultValue($la['veranstaltung'] ?? '')
//            ->setTitle(vars('lehrveranstaltung'))
//            ->setHelpText(vars('lehrveranstaltung_help'))
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($lehrveranstaltung) => (empty($lehrveranstaltung))));
//        $editform->add((new InputValidation('module_number'))
//            ->setDefaultValue($la['modul_nr'] ?? '')
//            ->setValidation(fn ($module_number) => (strlen((string) $module_number) > 255)));
//        $editform->add((new InputValidation('lv_number'))
//            ->setDefaultValue($la['tumonlinelv'] ?? '')
//            ->setValidation(fn ($lv_number) => (strlen((string) $lv_number) > 255)));
//        $editform->add((new Select('lv_type', $vl_type))
//            ->setDefaultValue($la['type'] ?? -1)
//            ->setTitle(vars('lv_type'))
//            ->setMandatory()
//            ->setRequired()
//            ->setValidation(fn ($lv_type) => ($lv_type < 1 or !array_key_exists($lv_type, $vl_type))));
//        $editform->add((new Select('lv_art', $vl_art))
//            ->setDefaultValue($la['art'] ?? -1)
//            ->setTitle(vars('lv_art'))
//            ->setMandatory()
//            ->setRequired()
//            ->setValidation(fn ($lv_art) => ($lv_art < 1 or !array_key_exists($lv_art, $vl_art))));
//        $editform->add((new Select('lv_besoldung', $besoldet))
//            ->setDefaultValue($la['besoldet'] ?? 0)
//            ->setTitle(vars('lv_besoldung'))
//            ->setMandatory()
//            ->setRequired()
//            ->setValidation(fn ($lv_besoldung) => ($lv_besoldung < 1 or !array_key_exists($lv_besoldung, $besoldet))));
//        $editform->add((new InputValidation('finanzierung'))
//            ->setDefaultValue($la['finanzierung'] ?? ''));
//        $editform->add((new InputValidation('lv_dauer'))
//            ->setDefaultValue($la['dauer_h'] ?? '0')
//            ->setInputAddon('SWS')
//            ->setTitle(vars('lv_dauer'))
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($lv_dauer) => (empty($lv_dauer))));
//        $editform->add((new InputValidation('fachsemester'))
//            ->setDefaultValue($la['fachsemester'] ?? '')
//            ->setSize('col-sm-2')
//            ->setValidation(fn ($fachsemester) => (
//                !($fachsemester === '') &&
//                (filter_var($request['post']['fachsemester'], FILTER_VALIDATE_INT) === false)
//            )));
//        $editform->add((new Select('semester', $sem_switch))
//            ->setDefaultValue($la['semester'] ?? '')
//            ->setTitle(vars('semester'))
//            ->setMandatory()
//            ->setRequired()
//            ->setValidation(fn ($semester) => ($semester == -1 or !array_key_exists($semester, $semester_options))));
//        $editform->add((new Select('block', $yesno))
//            ->setDefaultValue($la['block'] ?? 0)
//            ->setTitle(vars('block'))
//            ->setMandatory()
//            ->setRequired()
//            ->setValidation(fn ($block) => ($block < 1 or !array_key_exists($block, $yesno))));
//        $editform->add((new InputValidation('credits'))
//            ->setDefaultValue($la['credits'] ?? '0')
//            ->setInputAddon('ECTS')
//            ->setTitle(vars('credits'))
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($credits) => (!isset($credits))));
//        echo '<h3>'.vars('applicant_data').'</h3>';
//        $email_applicant = getEmailByTUMuserId($applicant_data['applicant_username']);
//        $editform->input_fixed('email_applicant', $email_applicant ?? '');
//
//        $editform->add((new InputValidation('email_applicant'))
//            ->setDefaultValue($email_applicant ?? '')
//            ->setTitle(vars('email_applicant'))
//            ->setRequired()
//            ->setMandatory()
//            ->setValidation(fn ($email_applicant) => (empty($email_applicant) or !valid_email($email_applicant))));
//        echo '</div>';
//
//        if (!$mode_var) {
//            echo '<div role="tabpanel" class="jumbotron tab-pane';
//            if ($active_tab == 'extention') {
//                echo ' active';
//            }
//            echo '" id="extention">';
//            echo '<h3>'.vars('extention_data').'</h3>';
//            $editform->add((new InputValidation('participants'))
//                ->setDefaultValue($la['teilnehmer'] ?? '')
//                ->setTitle(vars('participants'))
//                ->setRequired()
//                ->setMandatory()
//                ->setValidation(fn ($participants) => (($la['teilnehmer'] != null and $participants == null) ? vars('participants') : 0)));
//            $editform->add((new InputValidation('exam_participants'))
//                ->setDefaultValue($la['prueffaelle'] ?? '')
//                ->setTitle(vars('exam_participants'))
//                ->setRequired()
//                ->setMandatory()
//                ->setValidation(fn ($exam_participants) => (($la['prueffaelle'] != null and $exam_participants == null) ? vars('exam_participants') : 0)));
//            echo '</div>';
//        }
//
//        echo '<div role="tabpanel" class="jumbotron tab-pane';
//        if ($active_tab == 'anlagen') {
//            echo ' active';
//        }
//        echo '" id="anlagen">';
//        echo '<h3>'.vars('attachments').'</h3>';
//        # Anlagen
//        // uncomment once legal requirements are clear ( tum experience ) remove below block mark with start to end
//        //            if(
//        //                $la_edit_data['tum_lehrerfahrung'] != 1
//        //            ) {
//        //                # Begründung allgemein
//        //                $filehelpttext = '';
//        //                if (!empty($la_edit_data['file_general_justification'])) {
//        //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_general_justification'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //                }
//        //                $la_edit->file('file_general_justification', $filehelpttext, $repair['file_general_justification']);
//        //                # Modulbeschreibung
//        //                $filehelpttext = '';
//        //                if (!empty($la_edit_data['file_module_description'])) {
//        //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //                }
//        //                $la_edit->file('file_module_description', $filehelpttext, $repair['file_module_description']);
//        //
//        //
//        //            } elseif ($modul == 1) {
//        //                # Modulbeschreibung
//        //                $filehelpttext = '';
//        //                if (!empty($la_edit_data['file_module_description'])) {
//        //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //                }
//        //                $la_edit->file('file_module_description', $filehelpttext, $repair['file_module_description']);
//        //
//        //            }
//        //start
//        # Anlagen
//        # Begründung allgemein
//        $editform->add((new PdfFileInput('file_general_justification'))
//            ->setTitle(vars('file_general_justification'))
//            ->setHelpText(!empty($la['file_general_justification'])
//                ? 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la['file_general_justification'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                : '')
//            ->setMandatory()
//            ->setRequired(empty($la['file_general_justification'])));
//
//        if ($modul == 0 or $modul == 1) {
//            # Modulbeschreibung
//            $editform->add((new PdfFileInput('file_module_description'))
//            ->setTitle(vars('module_description'))
//            ->setHelpText(!empty($la['file_module_description'])
//                ? 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                : '')
//            ->setMandatory(false)
//            ->setRequired(false));
//        }
//        # Begründung Vergütung (optional)
//        if ($la['besoldet'] == 1 && ($rem_justification == 0 or $rem_justification == 1)) {
//            $editform->add(
//                (new PdfFileInput('file_remuneration_justification'))
//                ->setHelpText(vars('remuneration_justification_optional') . (!empty($la['file_remuneration_justification'])
//                    ? ' | Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la['file_remuneration_justification'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                    : ''))
//                ->setMandatory(false)
//                ->setRequired(false)
//            );
//        }
//        # Pflichtfach opt. Zusätzliche Begründung
//        if ($la['art'] == 1 && ($justification_compulsory == 0 or $justification_compulsory == 1)) {
//            $editform->add(
//                (new PdfFileInput('file_pflichtfach'))
//                ->setHelpText(vars('file_pflichtfach_optional') . (!empty($la['file_pflichtfach'])
//                        ? ' | Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la['file_pflichtfach'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                        : ''))
//                ->setMandatory(false)
//                ->setRequired(false)
//            );
//        }
//        # CV
//        $editform->add((new PdfFileInput('file_cv'))
//            ->setHelpText(!empty($la['file_cv'])
//                ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_cv'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                : '')
//            ->setMandatory()
//            ->setRequired(empty($la['file_cv'])));
//
//        if ($publication_list == 0 or $publication_list == 1) {
//            # Publikationsliste
//            $editform->add((new PdfFileInput('file_publication_list'))
//                ->setHelpText(!empty($la['file_publication_list'])
//                    ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_publication_list'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                    : '')
//                ->setMandatory(false)
//                ->setRequired(false));
//        }
//        # Zeugnis (höchster Abschluss)
//        $editform->add((new PdfFileInput('file_certificate'))
//            ->setHelpText(!empty($la['file_certificate'])
//                ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_certificate'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                : '')
//            ->setMandatory()
//            ->setRequired(empty($la['file_certificate'])));
//
//        # Personalbogen
//        $editform->add((new PdfFileInput('file_personalbogen'))
//            ->setHelpText(!empty($la['file_personalbogen'])
//                ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_personalbogen'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                : '')
//            ->setMandatory(false)
//            ->setRequired(false));
//
//        # Verfassungstreue
//        $editform->add((new PdfFileInput('file_verfassung'))
//            ->setHelpText(!empty($la['file_verfassung'])
//                ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_verfassung'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                : '')
//            ->setMandatory(false)
//            ->setRequired(false));
//
//        # Scientology
//        $editform->add((new PdfFileInput('file_scientology'))
//            ->setHelpText(!empty($la['file_scientology'])
//                ? 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_scientology'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>'
//                : '')
//            ->setMandatory(false)
//            ->setRequired(false));
//
//        echo '</div>';
//        echo '</div>';
//        $config['js'] .=
//            <<<'EOT'
//<script>
//$(document).ready(function(){
//  var $error = $('.is-invalid').first();
//  if ($error.length) {
//    var $tabPane = $error.closest('.tab-pane');
//    if ($tabPane.length && $tabPane.attr('id')) {
//      $('a[data-bs-toggle="tab"][href="#' + $tabPane.attr('id') + '"]').tab('show');
//    }
//  }
//});
//</script>
//EOT;
//        $editform->transact(vars('update'), $url_lang.$file_url);
//
//
//        require_once($url_ftp.'templates/bottom.php');
//
//        if ($editform->isFilled()) {
//            if ($request['post']['fachsemester'] === '') {
//                $fachsemester = null;
//            } elseif (filter_var($request['post']['fachsemester'], FILTER_VALIDATE_INT) !== false) {
//                $fachsemester = (int)$request['post']['fachsemester'];
//            }
//            if (empty($request['post']['weitere_la'])) {
//                $request['db']['weitere_la'] = 0;
//            }
//
//            $all_files = ['file_general_justification', 'file_module_description', 'file_remuneration_justification', 'file_pflichtfach', 'file_cv', 'file_publication_list', 'file_certificate', 'file_scientology', 'file_verfassung', 'file_personalbogen'];
//
//            $old_data = $db->query("SELECT * FROM lehrauftrag__dozenten WHERE id='" . $request['db']['edit'] . "'")->fetch_assoc();
//            $old_data['edit'] = getEmailByTUMuserId($applicant_data['applicant_username']);
//            if (!$mode_var) {
//                $old_data['teilnehmer'] = $la['teilnehmer'];
//                $old_data['prueffaelle'] = $la['prueffaelle'];
//            }
//            if (!$username = get_tum_id($request['post']['email_applicant'])) {
//                $_SESSION['error'] = vars('no_unique_user_found');
//                redirect($url_lang . $file_url);
//            }
//
//            $new_applicant = $db->query("SELECT id FROM user WHERE username='" . $username . "'")->fetch_assoc() ?? $username;
//
//            $changes = [];
//            $changes_de = [];
//            $fields_updated = [];
//            $fields_updated_de = [];
//            $fields_to_compare = [
//                'application_round' => 'round_id',
//                'module_number' => 'modul_nr',
//                'lv_number' => 'tumonlinelv',
//                'fachsemester' => 'fachsemester',
//                'semester' => 'semester',
//                'studiengang' => 'studiengang_id',
//                'abschluss' => 'bsc_msc',
//                'lehrveranstaltung' => 'veranstaltung',
//                'lv_type' => 'type',
//                'lv_art' => 'art',
//                'lv_dauer' => 'dauer_h',
//                'lv_besoldung' => 'besoldet',
//                'block' => 'block',
//                'credits' => 'credits',
//                'lehrerfahrung' => 'lehrerfahrung',
//                'tum_lehrerfahrung' => 'tum_lehrerfahrung',
//                'lehrdeputate_erf' => 'lehrdeputate_erf',
//                'weitere_la' => 'weitere_la',
//                'anrede' => 'dozent_anrede',
//                'titel' => 'dozent_titel',
//                'nachname' => 'dozent_name',
//                'vorname' => 'dozent_vorname',
//                'email' => 'dozent_mail',
//                'lehrstuhl' => 'lehrstuhl_id',
//                'email_applicant' => 'edit',
//                'participants' => 'teilnehmer',
//                'exam_participants' => 'prueffaelle'
//            ];
//
//            foreach ($fields_to_compare as $post_field => $db_field) {
//                $old_value = !empty($old_data[$db_field]) ? $old_data[$db_field] : 'empty';
//                $new_value = !empty($request['db'][$post_field]) ? $request['db'][$post_field] : 'empty';
//                if ($old_value != $new_value) {
//                    $fields_updated[] = vars($post_field, 'en')." | ".vars('old', 'en')." : ".$old_value." | ".vars('new', 'en')." : ".$new_value;
//                    $fields_updated_de[] = vars($post_field.'de')." | ".vars('old', 'de')." : ".$old_value." | ".vars('new', 'de')." : ".$new_value;
//                }
//            }
//            if (count($fields_updated) > 0) {
//                $changes[] = vars("update_from", 'en').' '. implode("; ", $fields_updated);
//                $changes_de[] = vars("update_from", 'de').' '. implode("; ", $fields_updated_de);
//            }
//
//            if (count($changes) > 0) {
//                $action_log = implode("; ", $changes);
//                $action_log_de = implode("; ", $changes_de);
//                $username = $userdata['username'];
//                $timestamp = time();
//
//                $db->query("INSERT INTO lehrauftrag__dozenten_logs (la_id, action,action_de, username, timestamp, ip) VALUES ('" . $request['db']['edit'] . "', '$action_log', '$action_log_de', '$username', '$timestamp', '$ip')");
//            }
//            //in any case update files
//            $lehrauftrag_dir = $config['lehrauftrag_dir'] . $la['id'] . '/';
//
//            if (!file_exists($lehrauftrag_dir)) {
//                mkdir($lehrauftrag_dir, 0777, true);
//            }
//            $myfiles = [];
//            foreach ($all_files as $individual_file) {
//                if (isset($_FILES[$individual_file]) && !empty($_FILES[$individual_file]["name"])) {
//                    $temp = explode(".", (string) $_FILES[$individual_file]["name"]);
//                    $extension = strtolower(end($temp));
//                    $uniqueFileName = $time . '_' . gen_code(30) . '.' . $extension;
//
//                    // Ensure unique file name
//                    while (file_exists($lehrauftrag_dir . $uniqueFileName)) {
//                        $uniqueFileName = $time . '_' . gen_code(30) . '.' . $extension;
//                    }
//
//                    $source = $_FILES[$individual_file]["tmp_name"];
//                    $destination = $lehrauftrag_dir . $uniqueFileName;
//
//                    // Move the uploaded file
//                    if (move_uploaded_file($source, $destination)) {
//                        $myfiles[$individual_file] = $uniqueFileName;
//                    } else {
//
//                        $error_messages[] = sprintf("Failed to upload file: %s", $individual_file);
//                    }
//                } else {
//                    // Retain the existing file if no new file is uploaded
//                    $myfiles[$individual_file] = $la[$individual_file] ?? null;
//                }
//            }
//            if (!empty($error_messages)) {
//                $request['sess']['error'] = implode('<br>', $error_messages);
//                unset($request['post']['submit']);
//            }
//
//            $whereClause = $mode_var ? "d.id='" . $request['db']['edit'] . "'" : "v.id='" . $request['db']['edit'] . "'";
//
//            $db->query("UPDATE lehrauftrag__dozenten d
//                                JOIN lehrauftrag__verlaengerung v ON d.id=v.dozent_id
//                                SET
//                                    file_general_justification='" . $myfiles['file_general_justification'] . "',
//                                    file_module_description='" . $myfiles['file_module_description'] . "',
//                                    file_remuneration_justification='" . $myfiles['file_remuneration_justification'] . "',
//                                    file_pflichtfach='" . $myfiles['file_pflichtfach'] . "',
//                                    file_cv='" . $myfiles['file_cv'] . "',
//                                    file_publication_list='" . $myfiles['file_publication_list'] . "',
//                                    file_certificate='" . $myfiles['file_certificate'] . "',
//                                    file_scientology='" . $myfiles['file_scientology'] . "',
//                                    file_verfassung='" . $myfiles['file_verfassung'] . "',
//                                    d.file_personalbogen='" . $myfiles['file_personalbogen'] . "'
//                                WHERE $whereClause");
//
//
//
//            $fachsemester_query = $fachsemester ?? "NULL";
//
//            if (!$mode_var) {
//                $db->query("UPDATE lehrauftrag__dozenten d
//                                    JOIN lehrauftrag__verlaengerung v
//                                    ON d.id=v.dozent_id
//                                    SET
//                                    d.round_id='" . $request['db']['application_round'] . "',
//                                    veranstaltung='" . $request['db']['lehrveranstaltung'] . "',
//                                    modul_nr='".$request['post']['module_number']."',
//                                    d.edit=".(isset($new_applicant['id']) ? ("'".$new_applicant['id']."'") : 'd.edit').",
//                                    tumonlinelv='".$request['post']['lv_number']."',
//                                    type='" . $request['db']['lv_type'] . "',
//                                    block='" . $request['db']['block'] . "',
//                                    studiengang_id='" . $request['db']['studiengang'] . "',
//                                    bsc_msc='" . $request['db']['abschluss'] . "',
//                                    art='" . $request['db']['lv_art'] . "',
//                                    besoldet='" . $request['db']['lv_besoldung'] . "',
//                                    finanzierung='" . $request['db']['finanzierung'] . "',
//                                    fachsemester=" . ($fachsemester_query === "NULL" ? "NULL" : "'" . $fachsemester_query . "'") . ",
//                                    semester='" . $request['db']['semester'] . "',
//                                    dauer_h='".(float)str_replace(",", ".", $request['db']['lv_dauer'])."',
//                                    lehrstuhl_id='".$request['db']['lehrstuhl']."',
//                                    dozent_anrede='" . $request['db']['anrede'] . "',
//                                    dozent_titel='" . $request['db']['titel'] . "',
//                                    dozent_name='" . $request['db']['nachname'] . "',
//                                    dozent_vorname='" . $request['db']['vorname'] . "',
//                                    dozent_mail='" . $request['db']['email'] . "',
//                                    d.timestamp='" . $time . "',
//                                    credits='" . $request['db']['credits'] . "',
//                                    lehrerfahrung='" . $request['db']['lehrerfahrung'] . "',
//                                    tum_lehrerfahrung='" . $request['db']['tum_lehrerfahrung'] . "',
//                                    lehrdeputate_erf='" . $request['db']['lehrdeputate_erf'] . "',
//                                    weitere_la='".(float)str_replace(",", ".", $request['db']['weitere_la'])."',
//                                    teilnehmer='" . $request['db']['participants'] . "',
//                                    prueffaelle='" . $request['db']['exam_participants'] . "',
//                                    v.timestamp='" . $time . "',
//                                    v.edit=" .(isset($new_applicant['id']) ? ("'".$new_applicant['id']."'") : 'v.edit'). ",
//                                    v.round_id='" . $request['db']['v_round'] . "'
//                                WHERE
//                                    v.id='" . $request['db']['edit'] . "'");
//            } else {
//                $db->query("UPDATE lehrauftrag__dozenten
//                                        SET
//                                        round_id='" . $request['db']['application_round'] . "',
//                                        veranstaltung='" . $request['db']['lehrveranstaltung'] . "',
//                                        modul_nr='".$request['post']['module_number']."',
//                                        edit=".(isset($new_applicant['id']) ? ("'".$new_applicant['id']."'") : 'edit').",
//                                        tumonlinelv='".$request['post']['lv_number']."',
//                                        type='" . $request['db']['lv_type'] . "',
//                                        block='" . $request['db']['block'] . "',
//                                        studiengang_id='" . $request['db']['studiengang'] . "',
//                                        bsc_msc='" . $request['db']['abschluss'] . "',
//                                        art='" . $request['db']['lv_art'] . "',
//                                        besoldet='" . $request['db']['lv_besoldung'] . "',
//                                        finanzierung='" . $request['db']['finanzierung'] . "',
//                                        fachsemester=" . ($fachsemester_query === "NULL" ? "NULL" : "'" . $fachsemester_query . "'") . ",
//                                        semester='" . $request['db']['semester'] . "',
//                                        dauer_h='".(float)str_replace(",", ".", $request['db']['lv_dauer'])."',
//                                        lehrstuhl_id='".$request['db']['lehrstuhl']."',
//                                        dozent_anrede='" . $request['db']['anrede'] . "',
//                                        dozent_titel='" . $request['db']['titel'] . "',
//                                        dozent_name='" . $request['db']['nachname'] . "',
//                                        dozent_vorname='" . $request['db']['vorname'] . "',
//                                        dozent_mail='" . $request['db']['email'] . "',
//                                        timestamp='" . $time . "',
//                                        credits='" . $request['db']['credits'] . "',
//                                        lehrerfahrung='" . $request['db']['lehrerfahrung'] . "',
//                                        tum_lehrerfahrung='" . $request['db']['tum_lehrerfahrung'] . "',
//                                        lehrdeputate_erf='" . $request['db']['lehrdeputate_erf'] . "',
//                                        weitere_la='".(float)str_replace(",", ".", $request['db']['weitere_la'])."'
//                                    WHERE
//                                        id='" . $request['db']['edit'] . "'");
//            }
//
//            $_SESSION['success'] = vars('la_success_session');
//            redirect($url_lang . $file_url);
//        }
//
//
//        //        if (!isset($request['post']['submit'])) {
//        //
//        //            require_once($url_ftp. 'templates/top.php');
//        //            if (isset($request['get']['mode']) && $request['get']['mode'] === 'dozent') {
//        //                echo '<h1>' . vars('chg_assignment') . '</h1>';
//        //            } else {
//        //                echo '<h1>' . vars('chg_verlaengerung') . '</h1>';
//        //                echo '<p>'.vars('verlaengerung').': '.$vid.'</p>';
//        //            }
//        //            echo '<p>'.vars('teaching_assignment').': '.$id.'</p>';
//        //            echo '<ul class="nav nav-tabs" role="tablist">';
//        //            echo '<li class="nav-item" role="presentation"';
//        //
//        //            echo '><a class="nav-link';
//        //            echo ' class= active'; // open first tab by default
//        //            echo '" href="#dozent" aria-controls="dozent" role="tab" data-bs-toggle="tab">'.vars('daten_dozent').'</a></li>';
//        //            echo '<li class="nav-item" role="presentation"';
//        //            echo '><a class="nav-link" href="#courseData" aria-controls="courseData" role="tab" data-bs-toggle="tab">'.vars('veranstaltung').'</a></li>';
//        //            echo '<li class="nav-item" role="presentation"';
//        //            echo '><a class="nav-link" href="#anlagen" aria-controls="anlagen" role="tab" data-bs-toggle="tab">'.vars('attachments').'</a></li>';
//        //            if (!$mode_var and $la['teilnehmer'] != null) {
//        //                echo '<li class="nav-item" role="presentation"';
//        //                echo '><a class="nav-link" href="#extention" aria-controls="extention" role="tab" data-bs-toggle="tab">' . vars('extention_data') . '</a></li>';
//        //            }
//        //            echo '</ul>';
//        //            echo '<p></p>';
//        //
//        //            $editform = new Form();
//        //            if ($mode_var) {
//        //                $editform->initialize($url_lang.$file_url.'?edit='.$request['db']['edit'].'&mode=dozent', 'submit', 'post', 'multipart/form-data');
//        //            } else {
//        //                $editform->initialize($url_lang.$file_url.'?edit='.$request['db']['edit'], 'submit', 'post', 'multipart/form-data');
//        //            }
//        //            echo '<div class="tab-content">';
//        //            //dozent tab
//        //            echo '<div role="tabpanel" class="jumbotron tab-pane';
//        //            if ($active_tab == 'dozent') {
//        //                echo ' active';
//        //            }
//        //            echo '" id="dozent">';
//        //            echo '<h3>'.vars('dozent').'</h3>';
//        //            $editform->select('anrede', $anrede, $la['dozent_anrede'], $repair['anrede'], 'col-sm-3', null, vars('anrede').'*');
//        //            $editform->input('titel', $la['dozent_titel'], $repair['titel'], null, null, vars('dozent_titel_help'), vars('dozent_titel').'*');
//        //            $editform->input('nachname', $la['dozent_name'], $repair['nachname'], null, null, null, vars('nachname').'*');
//        //            $editform->input('vorname', $la['dozent_vorname'], $repair['vorname'], null, null, null, vars('vorname').'*');
//        //            $editform->input('email', $la['dozent_mail'], $repair['email'], null, null, null, vars('email').'*');
//        //            $editform->select('lehrerfahrung', $yesno, $la['lehrerfahrung'], $repair['lehrerfahrung'], 'col-sm-3', vars('lehrerfahrung_small'));
//        //            $editform->select('tum_lehrerfahrung', $yesno, $la['tum_lehrerfahrung'], $repair['tum_lehrerfahrung'], 'col-sm-3', vars('tum_lehrerfahrung_small'));
//        //            $editform->select('lehrdeputate_erf', $yesno, $la['lehrdeputate_erf'], $repair['lehrdeputate_erf'], 'col-sm-3', null, null, vars('lehrdeputate_erf_small').'*');
//        //            $editform->input('weitere_la', $la['weitere_la'], $repair['weitere_la'], 'col-sm-3', 'SWS', vars('weitere_la_small').'*');
//        //            echo '</div>';
//        //            echo '<div role="tabpanel" class="jumbotron tab-pane';
//        //            if ($active_tab == 'courseData') {
//        //                echo ' active';
//        //            }
//        //            echo '" id="courseData">';
//        //            echo '<h3>'.vars('veranstaltung').'</h3>';
//        //            $editform->select('lehrstuhl', $all_ls, $la['lehrstuhl_id']);
//        //            $editform->select('application_round', $round_options, $la['round_id'], $repair['application_round'], null, null, vars('prop_round').'*');
//        //            $editform->select_double('studiengang', 'abschluss', $studiengang, $bscmsc, $la['studiengang_id'], $la['bsc_msc'], $repair['studiengang'], 'col-sm-5', 'col-sm-3', vars('studiengang').'*');
//        //            $editform->input('lehrveranstaltung', $la['veranstaltung'], $repair['lehrveranstaltung'], null, null, vars('lehrveranstaltung_help'), vars('lehrveranstaltung').'*');
//        //            $editform->input('module_number', $la['modul_nr']);
//        //            $editform->input('lv_number', $la['tumonlinelv']);
//        //            $editform->select('lv_type', $vl_type, $la['type'], $repair['lv_type'], null, null, vars('lv_type').'*');
//        //            $editform->select('lv_art', $vl_art, $la['art'], $repair['lv_art'], null, null, vars('lv_art').'*');
//        //            $editform->select('lv_besoldung', $besoldet, $la['besoldet'], $repair['lv_besoldung'], null, null, vars('lv_besoldung').'*');
//        //            $editform->input('finanzierung', $la['finanzierung']);
//        //            $editform->input('lv_dauer', $la['dauer_h'], $repair['lv_dauer'], null, 'SWS', null, vars('lv_dauer').'*');
//        //            $editform->input('fachsemester', $la['fachsemester'], $repair['fachsemester'], 'col-sm-2');
//        //            $editform->select('semester', $sem_switch, $la['semester'], $repair['semester'], null, null, vars('semester').'*');
//        //            $editform->select('block', $yesno, $la['block'], $repair['block'], null, null, vars('block').'*');
//        //            $editform->input('credits', $la['credits'], $repair['credits'], null, 'ECTS', null, vars('credits').'*');
//        //            echo '<h3>'.vars('applicant_data').'</h3>';
//        //            $email_applicant = getEmailByTUMuserId($applicant_data['applicant_username']);
//        //            $editform->input_fixed('email_applicant', $email_applicant);
//        //
//        //            $editform->input('email_applicant', $email_applicant, $repair['email_applicant'], null, null, null, vars('email_applicant').'*');
//        //            echo '</div>';
//        //
//        //            if (!$mode_var) {
//        //                echo '<div role="tabpanel" class="jumbotron tab-pane';
//        //                if ($active_tab == 'extention') {
//        //                    echo ' active';
//        //                }
//        //                echo '" id="extention">';
//        //                echo '<h3>'.vars('extention_data').'</h3>';
//        //                $editform->select('v_round', $round_options, $la['v_round'], $repair['v_round'], null, null, vars('prop_round').'*');
//        //                $editform->input('participants', $la['teilnehmer'], $repair['participants'], null, null, null, vars('participants').'*');
//        //                $editform->input('exam_participants', $la['prueffaelle'], $repair['exam_participants'], null, null, null, vars('exam_participants').'*');
//        //                echo '</div>';
//        //            }
//        //
//        //            echo '<div role="tabpanel" class="jumbotron tab-pane';
//        //            if ($active_tab == 'anlagen') {
//        //                echo ' active';
//        //            }
//        //            echo '" id="anlagen">';
//        //            echo '<h3>'.vars('attachments').'</h3>';
//        //            # Anlagen
//        //            // uncomment once legal requirements are clear ( tum experience ) remove below block mark with start to end
//        //            //            if(
//        //            //                $la_edit_data['tum_lehrerfahrung'] != 1
//        //            //            ) {
//        //            //                # Begründung allgemein
//        //            //                $filehelpttext = '';
//        //            //                if (!empty($la_edit_data['file_general_justification'])) {
//        //            //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_general_justification'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            //                }
//        //            //                $la_edit->file('file_general_justification', $filehelpttext, $repair['file_general_justification']);
//        //            //                # Modulbeschreibung
//        //            //                $filehelpttext = '';
//        //            //                if (!empty($la_edit_data['file_module_description'])) {
//        //            //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            //                }
//        //            //                $la_edit->file('file_module_description', $filehelpttext, $repair['file_module_description']);
//        //            //
//        //            //
//        //            //            } elseif ($modul == 1) {
//        //            //                # Modulbeschreibung
//        //            //                $filehelpttext = '';
//        //            //                if (!empty($la_edit_data['file_module_description'])) {
//        //            //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            //                }
//        //            //                $la_edit->file('file_module_description', $filehelpttext, $repair['file_module_description']);
//        //            //
//        //            //            }
//        //            //start
//        //            # Anlagen
//        //            # Begründung allgemein
//        //            $filehelpttext = '';
//        //            if (!empty($la['file_general_justification'])) {
//        //                $filehelpttext = 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_general_justification'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            }
//        //            $editform->file('file_general_justification', $filehelpttext, $repair['file_general_justification']);
//        //            if ($modul == 0 or $modul == 1) {
//        //                # Modulbeschreibung
//        //                $filehelpttext = '';
//        //                if (!empty($la['file_module_description'])) {
//        //                    $filehelpttext = 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_module_description'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //                }
//        //                $editform->file('file_module_description', $filehelpttext, $repair['file_module_description']);
//        //            }
//        //            # Begründung Vergütung (optional)
//        //            if ($la['besoldet'] == 1) {
//        //                if ($rem_justification == 0 or $rem_justification == 1) {
//        //                    $filehelpttext = '';
//        //                    if (!empty($la['file_remuneration_justification'])) {
//        //                        $filehelpttext = ' | Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la['file_remuneration_justification'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //                    }
//        //                    $editform->file('file_remuneration_justification', vars('remuneration_justification_optional') . $filehelpttext, $repair['file_remuneration_justification']);
//        //                }
//        //            }
//        //            # Pflichtfach opt. Zusätzliche Begründung
//        //            if ($la['art'] == 1) {
//        //                if ($justification_compulsory == 0 or $justification_compulsory == 1) {
//        //                    $filehelpttext = '';
//        //                    if (!empty($la['file_pflichtfach'])) {
//        //                        $filehelpttext = ' | Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la['file_pflichtfach'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //                    }
//        //                    $editform->file('file_pflichtfach', vars('file_pflichtfach_optional') . $filehelpttext, $repair['file_pflichtfach']);
//        //                }
//        //            }
//        //            # CV
//        //            $filehelpttext = '';
//        //            if (!empty($la['file_cv'])) {
//        //                $filehelpttext = 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_cv'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            }
//        //            $editform->file('file_cv', $filehelpttext, $repair['file_cv']);
//        //            if ($publication_list == 0 or $publication_list == 1) {
//        //                # Publikationsliste
//        //                $filehelpttext = '';
//        //                if (!empty($la['file_publication_list'])) {
//        //                    $filehelpttext = 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_publication_list'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //                }
//        //                $editform->file('file_publication_list', $filehelpttext, $repair['file_publication_list']);
//        //            }
//        //            # Zeugnis (höchster Abschluss)
//        //            $filehelpttext = '';
//        //            if (!empty($la['file_certificate'])) {
//        //                $filehelpttext = 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la['file_certificate'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            }
//        //            $editform->file('file_certificate', $filehelpttext, $repair['file_certificate']);
//        //
//        //            /*
//        //            # Personalbogen
//        //            $filehelpttext = '';
//        //            if(!empty($la_edit_data['file_personalbogen']))
//        //            {
//        //                $filehelpttext = 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la_edit_data['file_personalbogen'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            }
//        //            $la_edit->file('file_personalbogen', $filehelpttext,$repair['file_pflichtfach']);
//        //            # Verfassungstreue
//        //            $filehelpttext = '';
//        //            if(!empty($la_edit_data['file_verfassung']))
//        //            {
//        //                $filehelpttext = 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la_edit_data['file_verfassung'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            }
//        //            $la_edit->file('file_verfassung', $filehelpttext,$repair['file_verfassung']);
//        //            # Scientology
//        //            $filehelpttext = '';
//        //            if(!empty($la_edit_data['file_scientology']))
//        //            {
//        //                $filehelpttext = 'Aktuelle Datei: <a href="'.$url_lang.'Download/LA/'.$la_edit_data['file_scientology'].'"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
//        //            }
//        //            $la_edit->file('file_scientology', $filehelpttext,$repair['file_scientology']);
//        //            */
//        //            echo '</div>';
//        //            echo '</div>';
//        //            $editform->transact(vars('update'), $url_lang.$file_url);
//        //
//        //            require_once($url_ftp.'templates/bottom.php');
//        //        }
//    } else {
//        unset($request['get']['edit']);
//        $request['sess']['error'] = vars('err_entry404');
//    }
//}

//if (isset($request['get']['view'])) {
//    $la_req = $db->query("SELECT d.id, d.genehmigt, d.fachsemester, d.semester, d.block, d.studiengang_id, d.credits, d.weitere_la, d.lehrerfahrung, d.tum_lehrerfahrung, d.lehrdeputate_erf, d.dozent_anrede, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, d.veranstaltung, d.modul_nr, d.tumonlinelv, d.file_general_justification,d.file_module_description, d.file_remuneration_justification, d.file_pflichtfach, d.file_cv, d.file_publication_list, d.file_certificate, d.file_scientology, d.file_verfassung, d.file_personalbogen, l.name as lehrstuhl, d.bsc_msc, d.art, d.dauer_h, d.besoldet, u.firstname, u.lastname, u.contact_mail, d.finanzierung, v.name as lv_type, d.round_id
//			FROM lehrauftrag__dozenten as d
//			JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
//			JOIN user as u ON d.edit=u.id
//			JOIN vorlesung_type as v ON d.type=v.id
//			WHERE d.active AND d.id='".$request['db']['view']."'");
//    if ($la_req->num_rows == 1) {
//        $la = $la_req->fetch_assoc();
//        $la_id = $la['id'];
//        if (strlen((string) $la['id']) == 1) {
//            $la['id'] = '00'.$la['id'];
//        }
//        if (strlen((string) $la['id']) == 2) {
//            $la['id'] = '0'.$la['id'];
//        }
//        $id = $config['school'].'-LA-'.$la['id'];
//
//        $studiengang_req = $db->query("SELECT name FROM studiengang WHERE id='".$la['studiengang_id']."'");
//        $this_studiengang['name'] = '';
//        if ($studiengang_req->num_rows == 1) {
//            $this_studiengang = $studiengang_req->fetch_assoc();
//        }
//
//        require_once($url_ftp.'templates/top.php');
//        echo '<h2>'.$id.'</h2>';
//        echo '<h3>'.vars('veranstaltung').'</h3>
//		<table class="table table-striped">
//		<tr><td><strong>'.vars('chair').'</strong></td><td colspan="2">'.htmlspecialchars_decode((string) $la['lehrstuhl']).'</td></tr>
//		<tr><td><strong>'.vars('studiengang').'</strong></td><td>'.$this_studiengang['name'].'</td><td>'.$bscmsc[$la['bsc_msc']].'</td></tr>
//		<tr><td><strong>'.vars('lehrveranstaltung').'</strong></td><td colspan="2">'.$la['veranstaltung'].'</td></tr>
//        <tr><td><strong>'.vars('application_round').'</strong></td><td>'.(!is_null($la['round_id']) ? $round[$la['round_id']]['name'] : '').'</td></tr>
//        <tr><td><strong>'.vars('module_number').'</strong></td><td colspan="2">'.$la['modul_nr'].'</td></tr>
//        <tr><td><strong>'.vars('lv_number').'</strong></td><td colspan="2">'.$la['tumonlinelv'].'</td></tr>
//		<tr><td><strong>'.vars('vl_type').'</strong></td><td colspan="2">'.$la['lv_type'].'</td></tr>
//		<tr><td><strong>'.vars('lv_art').'</strong></td><td colspan="2">'.$vl_art[$la['art']].'</td></tr>
//		<tr><td><strong>'.vars('lv_besoldung').'</strong></td><td colspan="2">'.$besoldet[$la['besoldet']].'</td></tr>
//		<tr><td><strong>'.vars('finanzierung').'</strong></td><td colspan="2">'.($la['finanzierung'] ?: "n/a").'</td></tr>
//		<tr><td><strong>'.vars('lv_dauer').'</strong></td><td colspan="2">'.$la['dauer_h'].' SWS</td></tr>
//		<tr><td><strong>'.vars('fachsemester').'</strong></td><td colspan="2">'.($la['fachsemester'] ?: "").'</td></tr>
//		<tr><td><strong>'.vars('semester').'</strong></td><td colspan="2">'.$sem_switch[$la['semester']].'</td></tr>
//		<tr><td><strong>'.vars('blockveranstaltung').'</strong></td><td colspan="2">'.$yesno[$la['block']].'</td></tr>
//		<tr><td><strong>'.vars('credits').'</strong></td><td colspan="2">'.($la['credits'] ?: "").' ECTS</td></tr>
//		<tr><td><strong>'.vars('genehmigt').'</strong></td><td colspan="2">'.$genehmigt[$la['genehmigt']].'</td></tr>
//		</table>
//		<h3>'.vars('dozent').'</h3>
//		<table class="table table-striped">
//		<tr><td><strong>'.vars('anrede').'</strong></td><td colspan="2">'.$anrede[$la['dozent_anrede']].'</td></tr>
//		<tr><td><strong>'.vars('title').'</strong></td><td colspan="2">'.$la['dozent_titel'].'</td></tr>
//		<tr><td><strong>'.vars('nachname').'</strong></td><td colspan="2">'.$la['dozent_name'].'</td></tr>
//		<tr><td><strong>'.vars('vorname').'</strong></td><td colspan="2">'.$la['dozent_vorname'].'</td></tr>
//		<tr><td><strong>'.vars('email').'</strong></td><td colspan="2">'.$la['dozent_mail'].'</td></tr>
//		<tr><td><strong>'.vars('lehrerfahrung').'</strong></td><td colspan="2">'.$yesno[$la['lehrerfahrung']].'</td></tr>
//		<tr><td><strong>'.vars('tum_lehrerfahrung').'</strong></td><td colspan="2">'.(!is_null($la['tum_lehrerfahrung']) ? $yesno[$la['tum_lehrerfahrung']] : '').'</td></tr>
//		<tr><td><strong>'.vars('lehrdeputate_erf').'</strong></td><td colspan="2">'.(!is_null($la['lehrdeputate_erf']) ? $yesno[$la['lehrdeputate_erf']] : '').'</td></tr>
//		<tr><td><strong>'.vars('weitere_la').'</strong></td><td colspan="2">'.$la['weitere_la'].'</td></tr>
//		</table>';
//        echo '<h3>'.vars('responsible').'</h3>';
//        echo '<table class="table table-striped">
//		<tr><td><strong>'.vars('name').'</strong></td><td>'.$la['firstname'].' '.$la['lastname'].'</td></tr>';
//        echo '<tr><td><strong>'.vars('email').'</strong></td><td>'.$la['contact_mail'].'</td></tr>';
//        echo '</table>';
//
//        echo '<h3>'.vars('attachments').'</h3>
//		<table class="table table-striped">';
//        echo '<tr><td><strong>'.vars('general_justification').'</strong></td><td>';
//        if (!empty($la['file_general_justification'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_general_justification'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('module_description').'</strong></td><td>';
//        if (!empty($la['file_module_description'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_module_description'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('remuneration_justification_optional').'</strong></td><td>';
//        if (!empty($la['file_remuneration_justification']) and $la['besoldet'] == 1) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_remuneration_justification'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('pflichtfach').'</strong></td><td>';
//        if (!empty($la['file_pflichtfach']) and $la['art'] == 1) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_pflichtfach'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('CV').'</strong></td><td>';
//        if (!empty($la['file_cv'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_cv'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('publication_list').'</strong></td><td>';
//        if (!empty($la['file_publication_list'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_publication_list'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('certificate').'</strong></td><td>';
//        if (!empty($la['file_certificate'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_certificate'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_personalbogen').'</strong></td><td>';
//        if (!empty($la['file_personalbogen'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_personalbogen'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_verfassung').'</strong></td><td>';
//        if (!empty($la['file_verfassung'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_verfassung'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '<tr><td><strong>'.vars('file_scientology').'</strong></td><td>';
//        if (!empty($la['file_scientology'])) {
//            echo '<a href="'.$url_lang.'Download/LA/'.$la['file_scientology'].'"><img src="'.$url.'img/pdf.png" alt="Download" /> Download</a>';
//        }
//        echo '</td></tr>';
//        echo '</table>';
//
//        /*
//         * LOGS
//         */
//
//        //fetch logs:
//        $la_logs_query = $db->query("SELECT action,action_de, username, timestamp, ip FROM lehrauftrag__dozenten_logs WHERE la_id = '".$request['db']['view']."' ORDER BY timestamp DESC");
//        if ($la_logs_query->num_rows > 0) {
//            echo '<h3>' . vars('Logs') . '</h3>';
//            echo '<table class="table table-striped">';
//            echo '<thead>';
//            echo '<tr>';
//            echo '<th>'.vars('action').'</th>';
//            echo '<th>'.vars('username').'</th>';
//            echo '<th>Timestamp</th>';
//            echo '</tr>';
//            echo '</thead>';
//            echo '<tbody>';
//            while ($row = $la_logs_query->fetch_assoc()) {
//                $userdata = get_tum_credentials($row['username']."@mytum.de");
//                // Convert the timestamp to d-m-y h-m-s format
//                $formatted_timestamp = date('d-m-Y H:i:s', $row['timestamp']);
//                echo '<tr>';
//                if ($request['db']['language'] == 'de' && !empty($row['action_de'])) {
//                    echo '<td>' . htmlspecialchars_decode((string) $row['action_de']) . '</td>';
//                } else {
//                    echo '<td>' . htmlspecialchars_decode((string) $row['action']) . '</td>';
//                }
//                echo '<td>' . htmlspecialchars_decode((string) $userdata['contact_name']) . '</td>';
//                echo '<td>' . htmlspecialchars_decode($formatted_timestamp) . '</td>';
//                echo '</tr>';
//            }
//            echo '</tbody>';
//            echo '</table>';
//        }
//
//        echo '<p><a href="'.$url_lang.$file_url.'" class="btn btn-secondary">'.vars('back').'</a></p>';
//
//        require_once($url_ftp.'templates/bottom.php');
//    } else {
//        unset($request['get']['view']);
//        $request['sess']['error'] = vars('err_entry404');
//    }
//}

//if (isset($request['get']['details'])) {
//    $req_ab = $db->query("SELECT
//                                    d.*,
//                                    v.teilnehmer,
//                                    v.prueffaelle,
//                                    v.edit AS user_extension,
//                                    v.file_personalbogen
//                                FROM
//                                    lehrauftrag__dozenten AS d
//                                LEFT JOIN
//                                    (
//                                        SELECT
//                                            v1.*
//                                        FROM
//                                            lehrauftrag__verlaengerung AS v1
//                                        INNER JOIN
//                                            (
//                                                SELECT
//                                                    dozent_id,
//                                                    MAX(id) AS latest_id
//                                                FROM
//                                                    lehrauftrag__verlaengerung
//                                                GROUP BY
//                                                    dozent_id
//                                            ) AS latest ON v1.id = latest.latest_id
//                                    ) AS v ON d.id = v.dozent_id
//                                WHERE
//                                    d.active AND d.id ='".$request['db']['details']."'");
//
//    if ($req_ab->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    }
//    $ab = $req_ab->fetch_assoc();
//    $og_applicant_mail = $db->query("SELECT contact_mail, firstname, lastname FROM user WHERE id='".$ab['edit']."'")->fetch_assoc();
//    $new_applicant_mail = null;
//    if (!empty($ab['user_extention'])) {
//        $new_applicant_mail = $db->query("SELECT contact_mail, firstname, lastname FROM user WHERE id='".$ab['user_extention']."'")->fetch_assoc();
//    }
//    require_once($url_ftp . 'templates/top.php');
//
//    // Format timestamp to d-m-Y
//    $timestamp = new DateTime();
//    $timestamp->setTimestamp($ab['timestamp']);
//    $formattedTimestamp = $timestamp->format('d-m-Y');
//
//    $id = $ab['id'];
//    if (strlen((string) $ab['id']) == 1) {
//        $id = '00'.$ab['id'];
//    }
//    if (strlen((string) $ab['id']) == 2) {
//        $id = '0'.$ab['id'];
//    }
//    $id = $config['school'].'-LA-'.$id;
//
//    echo '<h3>'.vars('details').'</h3>';
//    echo '<p>'.vars('teaching_assignment').': '.$id.'</p>';
//    echo '<table class="table table-bordered">';
//    echo '<tr><td>' . vars('dozent_titel') . '</td><td>' . $ab['dozent_titel'] . '</td></tr>';
//    echo '<tr><td>' . vars('dozent_name') . '</td><td>' . $ab['dozent_name'] . '</td></tr>';
//    echo '<tr><td>' . vars('dozent_vorname') . '</td><td>' . $ab['dozent_vorname'] . '</td></tr>';
//    echo '<tr><td>' . vars('dozent_mail') . '</td><td>' . $ab['dozent_mail'] . '</td></tr>';
//    echo '<tr><td>' . vars('veranstaltung') . '</td><td>' . $ab['veranstaltung'] . '</td></tr>';
//    echo '<tr><td>' . vars('application_round') . '</td><td>' . (!is_null($ab['round_id']) ? $round[$ab['round_id']]['name'] : '') . '</td></tr>';
//    echo '<tr><td>' . vars('modul_nr') . '</td><td>' . $ab['modul_nr'] . '</td></tr>';
//    echo '<tr><td>' . vars('tumonlinelv') . '</td><td>' . $ab['tumonlinelv'] . '</td></tr>';
//    echo '<tr><td>' . vars('studiengang_id') . '</td><td>' . $ab['studiengang_id'] . '</td></tr>';
//    echo '<tr><td>' . vars('bsc_msc') . '</td><td>' . $bscmsc[$ab['bsc_msc']]  . '</td></tr>';
//    echo '<tr><td>' . vars('lehrstuhl_id') . '</td><td>' . $ab['lehrstuhl_id'] . '</td></tr>';
//    echo '<tr><td>' . vars('art') . '</td><td>' . $vl_art[$ab['art']] . '</td></tr>';
//    echo '<tr><td>' . vars('fachsemester') . '</td><td>' . $ab['fachsemester'] . '</td></tr>';
//    echo '<tr><td>' . vars('semester') . '</td><td>' . $ab['semester'] . '</td></tr>';
//    echo '<tr><td>' . vars('dauer_h') . '</td><td>' . $ab['dauer_h'] . '</td></tr>';
//    echo '<tr><td>' . vars('type') . '</td><td>' . $vl_type[$ab['type']] . '</td></tr>';
//    echo '<tr><td>' . vars('besoldet') . '</td><td>' . $besoldet[$ab['besoldet']]. '</td></tr>';
//    echo '<tr><td>' . vars('antragsteller_la') . '</td><td>' . $og_applicant_mail['lastname'] .', '.$og_applicant_mail['firstname'].'<br>'.$og_applicant_mail['contact_mail'].'</td></tr>';
//    echo '<tr><td>' . vars('timestamp') . '</td><td>' . $formattedTimestamp . '</td></tr>';
//    echo '<tr><td>' . vars('file_general_justification') . '</td><td>' . (!empty($ab['file_general_justification']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_module_description') . '</td><td>' . (!empty($ab['file_module_description']) ? '✔' : '❌'). '</td></tr>';
//    echo '<tr><td>' . vars('file_remuneration_justification') . '</td><td>' . (!empty($ab['file_remuneration_justification']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_pflichtfach') . '</td><td>' . (!empty($ab['file_pflichtfach']) ? '✔' : '❌')  . '</td></tr>';
//    echo '<tr><td>' . vars('file_cv') . '</td><td>' . (!empty($ab['file_cv']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_publication_list') . '</td><td>' . (!empty($ab['file_publication_list']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_certificate') . '</td><td>' . (!empty($ab['file_certificate']) ? '✔' : '❌'). '</td></tr>';
//    echo '<tr><td>' . vars('file_scientology') . '</td><td>' . (!empty($ab['file_scientology']) ? '✔' : '❌'). '</td></tr>';
//    echo '<tr><td>' . vars('file_verfassung') . '</td><td>' . (!empty($ab['file_verfassung']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_personalbogen') . '</td><td>' .(!empty($ab['file_personalbogen']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('credits') . '</td><td>' . $ab['credits'] . '</td></tr>';
//    echo '<tr><td>' . vars('lehrerfahrung') . '</td><td>' . (!is_null($ab['lehrerfahrung']) ? $yesno[$ab['lehrerfahrung']] : '') . '</td></tr>';
//    echo '<tr><td>' . vars('tum_lehrerfahrung') . '</td><td>' . (!is_null($ab['tum_lehrerfahrung']) ? $yesno[$ab['tum_lehrerfahrung']] : '') . '</td></tr>';
//    echo '<tr><td>' . vars('lehrdeputate_erf') . '</td><td>' . (!is_null($ab['lehrdeputate_erf']) ? $yesno[$ab['lehrdeputate_erf']] : '')  . '</td></tr>';
//    echo '<tr><td>' . vars('agreement') . '</td><td>' . $ab['agreement'] . '</td></tr>';
//    echo '<tr><td>' . vars('weitere_la') . '</td><td>' . $ab['weitere_la'] . '</td></tr>';
//    echo '</table>';
//
//    //extention data
//    if ($new_applicant_mail != null) {
//        echo '<h3>'.vars('extention_data').'</h3>';
//        echo '<table class="table table-bordered">';
//        echo '<tr><td>' . vars('participants') . '</td><td>' . $ab['teilnehmer'] . '</td></tr>';
//        echo '<tr><td>' . vars('exam_participants') . '</td><td>' . $ab['prueffaelle'] . '</td></tr>';
//        echo '<tr><td>' . vars('extention_applicant') . '</td><td>' . $new_applicant_mail['lastname'] .', '.$new_applicant_mail['firstname']. '</td></tr>';
//        echo '<tr><td>' . vars('extention_applicant') . '</td><td>' . $new_applicant_mail['contact_mail'] . '</td></tr>';
//        echo '</table>';
//    }
//
//    // Change History Table
//    echo '<h3>' . vars('change_history') . '</h3>';
//    echo '<table class="table table-bordered">';
//    echo '<thead><tr>
//    <th>' . vars('date') . '</th>
//    <th>' . vars('action') . '</th>
//    <th>' . vars('user') . '</th>
//    </tr></thead>';
//    echo '<tbody>';
//
//    // fetching initial change history
//    $req_initial_logs = $db->query("SELECT change_history FROM lehrauftrag__dozenten WHERE id='" . $request['db']['details'] . "'");
//    if ($initial_log = $req_initial_logs->fetch_assoc()) {
//        $changeHistory = $initial_log['change_history'];
//        if (preg_match('/(\w+) by (\w+) on (\d+)/', (string) $changeHistory, $matches)) {
//            $action = $matches[1];
//            if ($request['db']['language'] == 'de') {
//                $action = 'Erstellt';
//            }
//            $person = $matches[2];
//            $timestamp = new DateTime();
//            $timestamp->setTimestamp($matches[3]);
//            $timestamp->setTimezone(new DateTimeZone('Europe/Berlin'));
//            $formattedChangeTimestamp = $timestamp->format('d.m.Y H:i');
//
//            echo '<tr>';
//            echo '<td>' . $formattedChangeTimestamp . '</td>';
//            echo '<td>' . $action . '</td>';
//            echo '<td>' . getFullNameByUsername($person) . '</td>';
//            echo '</tr>';
//        }
//    }
//
//    // fetching subsequent change history logs
//    $req_logs = $db->query("SELECT action,action_de, username, timestamp FROM lehrauftrag__dozenten_logs WHERE la_id='" . $request['db']['details'] . "'");
//    while ($log = $req_logs->fetch_assoc()) {
//        $action = $log['action'];
//        $action_de = $log['action_de'];
//        if ($log['action_de'] == null) {
//            $action_de = $log['action'];
//        }
//        $person = getFullNameByUsername($log['username']);
//        $timestamp = new DateTime();
//        $timestamp->setTimestamp($log['timestamp']);
//        $timestamp->setTimezone(new DateTimeZone('Europe/Berlin'));
//        $formattedChangeTimestamp = $timestamp->format('d.m.Y H:i');
//
//        echo '<tr>';
//        echo '<td>' . $formattedChangeTimestamp . '</td>';
//        if ($request['db']['language'] == 'de') {
//            echo '<td>' . htmlspecialchars_decode((string) $action_de) . '</td>'; // displaying each change on a new line .
//        } else {
//            echo '<td>' . htmlspecialchars_decode((string) $action) . '</td>'; // displaying each change on a new line .
//        }
//        echo '<td>' . $person . '</td>';
//        echo '</tr>';
//    }
//    echo '</tbody>';
//    echo '</table>';
//
//    echo '<div class="noprint">';
//    echo '<a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> '.vars('drucken').'</a> ';
//    echo '<a href="' . $url_lang . $file_url . '" class="btn btn-secondary">'.vars('back').'</a></div>';
//
//    require_once($url_ftp . 'templates/bottom.php');
//}

//if (isset($request['get']['details_vlg'])) {
//    $req_ab = $db->query("SELECT
//                                    d.*,
//                                    v.teilnehmer,
//                                    v.prueffaelle,
//                                    v.edit AS user_extension,
//                                    v.file_personalbogen,
//                                    v.file_additionaldata,
//                                    v.round_id as round_extension
//                                FROM
//                                    lehrauftrag__dozenten AS d
//                                LEFT JOIN
//                                    (
//                                        SELECT
//                                            v1.*
//                                        FROM
//                                            lehrauftrag__verlaengerung AS v1
//                                        INNER JOIN
//                                            (
//                                                SELECT
//                                                    dozent_id,
//                                                    MAX(id) AS latest_id
//                                                FROM
//                                                    lehrauftrag__verlaengerung
//                                                GROUP BY
//                                                    dozent_id
//                                            ) AS latest ON v1.id = latest.latest_id
//                                    ) AS v ON d.id = v.dozent_id
//                                WHERE
//                                    v.active AND v.id ='".$request['db']['details_vlg']."'");
//
//    if ($req_ab->num_rows != 1) {
//        $_SESSION['error'] = vars('not_found');
//        redirect($url_lang . $file_url);
//    }
//
//    $ab = $req_ab->fetch_assoc();
//    $applicant_la = $db->query("SELECT contact_mail, firstname, lastname FROM user WHERE id='".$ab['edit']."'")->fetch_assoc();
//    $applicant_vlg = $db->query("SELECT contact_mail, firstname, lastname FROM user WHERE id='".$ab['user_extension']."'")->fetch_assoc();
//
//    require_once($url_ftp . 'templates/top.php');
//
//    // Format timestamp to d-m-Y
//    $timestamp = new DateTime();
//    $timestamp->setTimestamp($ab['timestamp']);
//    $formattedTimestamp = $timestamp->format('d-m-Y');
//
//    $id = $ab['id'];
//    if (strlen((string) $ab['id']) == 1) {
//        $id = '00'.$ab['id'];
//    }
//    if (strlen((string) $ab['id']) == 2) {
//        $id = '0'.$ab['id'];
//    }
//    $id = $config['school'].'-LA-'.$id;
//
//    $vid = $request['db']['details_vlg'];
//    if (strlen((string)$request['db']['details_vlg']) == 1) {
//        $vid = '00' . $request['db']['details_vlg'];
//    }
//    if (strlen((string)$request['db']['details_vlg']) == 2) {
//        $vid = '0' . $request['db']['details_vlg'];
//    }
//    $vid = $config['school'] . '-VLG-' . $vid;
//
//    echo '<h3>'.vars('details').'</h3>';
//    echo '<p>'.vars('verlaengerung').': '.$vid.'</p>';
//    echo '<p>'.vars('teaching_assignment').': '.$id.'</p>';
//    echo '<table class="table table-bordered">';
//    echo '<tr><td>' . vars('dozent_titel') . '</td><td>' . $ab['dozent_titel'] . '</td></tr>';
//    echo '<tr><td>' . vars('dozent_name') . '</td><td>' . $ab['dozent_name'] . '</td></tr>';
//    echo '<tr><td>' . vars('dozent_vorname') . '</td><td>' . $ab['dozent_vorname'] . '</td></tr>';
//    echo '<tr><td>' . vars('dozent_mail') . '</td><td>' . $ab['dozent_mail'] . '</td></tr>';
//    echo '<tr><td>' . vars('veranstaltung') . '</td><td>' . $ab['veranstaltung'] . '</td></tr>';
//    echo '<tr><td>' . vars('application_round') . '</td><td>' . (!is_null($ab['round_extension']) ? $round[$ab['round_extension']]['name'] : '') . '</td></tr>';
//    echo '<tr><td>' . vars('modul_nr') . '</td><td>' . $ab['modul_nr'] . '</td></tr>';
//    echo '<tr><td>' . vars('tumonlinelv') . '</td><td>' . $ab['tumonlinelv'] . '</td></tr>';
//    echo '<tr><td>' . vars('studiengang_id') . '</td><td>' . $ab['studiengang_id'] . '</td></tr>';
//    echo '<tr><td>' . vars('bsc_msc') . '</td><td>' . $bscmsc[$ab['bsc_msc']]  . '</td></tr>';
//    echo '<tr><td>' . vars('lehrstuhl_id') . '</td><td>' . $ab['lehrstuhl_id'] . '</td></tr>';
//    echo '<tr><td>' . vars('art') . '</td><td>' . $vl_art[$ab['art']] . '</td></tr>';
//    echo '<tr><td>' . vars('fachsemester') . '</td><td>' . $ab['fachsemester'] . '</td></tr>';
//    echo '<tr><td>' . vars('semester') . '</td><td>' . $ab['semester'] . '</td></tr>';
//    echo '<tr><td>' . vars('dauer_h') . '</td><td>' . $ab['dauer_h'] . '</td></tr>';
//    echo '<tr><td>' . vars('type') . '</td><td>' . $vl_type[$ab['type']] . '</td></tr>';
//    echo '<tr><td>' . vars('besoldet') . '</td><td>' . $besoldet[$ab['besoldet']]. '</td></tr>';
//    echo '<tr><td>' . vars('antragsteller_la') . '</td><td>' . $applicant_la['lastname'] .', '.$applicant_la['firstname'].'<br>'.$applicant_la['contact_mail'].'</td></tr>';
//    echo '<tr><td>' . vars('timestamp') . '</td><td>' . $formattedTimestamp . '</td></tr>';
//    echo '<tr><td>' . vars('file_general_justification') . '</td><td>' . (!empty($ab['file_general_justification']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_module_description') . '</td><td>' . (!empty($ab['file_module_description']) ? '✔' : '❌'). '</td></tr>';
//    echo '<tr><td>' . vars('file_remuneration_justification') . '</td><td>' . (!empty($ab['file_remuneration_justification']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_pflichtfach') . '</td><td>' . (!empty($ab['file_pflichtfach']) ? '✔' : '❌')  . '</td></tr>';
//    echo '<tr><td>' . vars('file_cv') . '</td><td>' . (!empty($ab['file_cv']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_publication_list') . '</td><td>' . (!empty($ab['file_publication_list']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_certificate') . '</td><td>' . (!empty($ab['file_certificate']) ? '✔' : '❌'). '</td></tr>';
//    echo '<tr><td>' . vars('file_scientology') . '</td><td>' . (!empty($ab['file_scientology']) ? '✔' : '❌'). '</td></tr>';
//    echo '<tr><td>' . vars('file_verfassung') . '</td><td>' . (!empty($ab['file_verfassung']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('file_personalbogen') . '</td><td>' .(!empty($ab['file_personalbogen']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('additional_data') . '</td><td>' .(!empty($ab['file_additionaldata']) ? '✔' : '❌') . '</td></tr>';
//    echo '<tr><td>' . vars('credits') . '</td><td>' . $ab['credits'] . '</td></tr>';
//    echo '<tr><td>' . vars('lehrerfahrung') . '</td><td>' . (!is_null($ab['lehrerfahrung']) ? $yesno[$ab['lehrerfahrung']] : '') . '</td></tr>';
//    echo '<tr><td>' . vars('tum_lehrerfahrung') . '</td><td>' . (!is_null($ab['tum_lehrerfahrung']) ? $yesno[$ab['tum_lehrerfahrung']] : '') . '</td></tr>';
//    echo '<tr><td>' . vars('lehrdeputate_erf') . '</td><td>' . (!is_null($ab['lehrdeputate_erf']) ? $yesno[$ab['lehrdeputate_erf']] : '')  . '</td></tr>';
//    echo '<tr><td>' . vars('agreement') . '</td><td>' . $ab['agreement'] . '</td></tr>';
//    echo '<tr><td>' . vars('weitere_la') . '</td><td>' . $ab['weitere_la'] . '</td></tr>';
//    echo '</table>';
//
//    echo '<h3>'.vars('extention_data').'</h3>';
//    echo '<table class="table table-bordered">';
//    echo '<tr><td>' . vars('participants') . '</td><td>' . $ab['teilnehmer'] . '</td></tr>';
//    echo '<tr><td>' . vars('exam_participants') . '</td><td>' . $ab['prueffaelle'] . '</td></tr>';
//    echo '<tr><td>' . vars('antragsteller_vlg') . '</td><td>' . $applicant_vlg['lastname'] .', '.$applicant_vlg['firstname'].'<br>'.$applicant_vlg['contact_mail']. '</td></tr>';
//    echo '</table>';
//
//
//    // Change History Table
//    echo '<h3>' . vars('change_history') . '</h3>';
//    echo '<table class="table table-bordered">';
//    echo '<thead><tr>
//    <th>' . vars('date') . '</th>
//    <th>' . vars('action') . '</th>
//    <th>' . vars('user') . '</th>
//    </tr></thead>';
//    echo '<tbody>';
//
//    // fetching initial change history
//    $req_initial_logs = $db->query("SELECT change_history FROM lehrauftrag__verlaengerung WHERE id='" . $request['db']['details_vlg'] . "'");
//    if ($initial_log = $req_initial_logs->fetch_assoc()) {
//        $changeHistory = $initial_log['change_history'];
//        if (preg_match('/(\w+) by (\w+) on (\d+)/', (string) $changeHistory, $matches)) {
//            $action = $matches[1];
//            if ($request['db']['language'] == 'de') {
//                $action = 'Erstellt';
//            }
//            $person = $matches[2];
//            $timestamp = new DateTime();
//            $timestamp->setTimestamp($matches[3]);
//            $timestamp->setTimezone(new DateTimeZone('Europe/Berlin'));
//            $formattedChangeTimestamp = $timestamp->format('d.m.Y H:i');
//
//            echo '<tr>';
//            echo '<td>' . $formattedChangeTimestamp . '</td>';
//            echo '<td>' . $action . '</td>';
//            echo '<td>' . getFullNameByUsername($person) . '</td>';
//            echo '</tr>';
//        }
//    }
//
//    // fetching subsequent change history logs
//    $req_logs = $db->query("SELECT action,action_de, username, timestamp FROM lehrauftrag__verlaengerung_logs WHERE vlg_id='" . $request['db']['details_vlg'] . "'");
//    while ($log = $req_logs->fetch_assoc()) {
//        $action = $log['action'];
//        $action_de = $log['action_de'];
//        if ($log['action_de'] == null) {
//            $action_de = $log['action'];
//        }
//        $person = getFullNameByUsername($log['username']);
//        $timestamp = new DateTime();
//        $timestamp->setTimestamp($log['timestamp']);
//        $timestamp->setTimezone(new DateTimeZone('Europe/Berlin'));
//        $formattedChangeTimestamp = $timestamp->format('d.m.Y H:i');
//
//        echo '<tr>';
//        echo '<td>' . $formattedChangeTimestamp . '</td>';
//        if ($request['db']['language'] == 'de') {
//            echo '<td>' . htmlspecialchars_decode((string) $action_de) . '</td>'; // displaying each change on a new line .
//        } else {
//            echo '<td>' . htmlspecialchars_decode((string) $action) . '</td>'; // displaying each change on a new line .
//        }
//        echo '<td>' . $person . '</td>';
//        echo '</tr>';
//    }
//    echo '</tbody>';
//    echo '</table>';
//
//    echo '<div class="noprint">';
//    echo '<a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> '.vars('drucken').'</a> ';
//    echo '<a href="' . $url_lang . $file_url . '" class="btn btn-secondary">'.vars('back').'</a></div>';
//
//    require_once($url_ftp . 'templates/bottom.php');
//}

if (isset($request['get']['deactive'])) {
    $status = $db->query("SELECT extention_active FROM lehrauftrag__dozenten WHERE id = '".$request['db']['deactive']."'");
    $status = $status->fetch_assoc();
    $value = 0;
    if ($status['extention_active'] == 0) {
        $value = 1;
    }

    $db->query("UPDATE lehrauftrag__dozenten SET extention_active = '$value' WHERE id = '".$request['db']['deactive']."'");
    $_SESSION['success'] = vars('success_deactive');
    unset($request['get']['deactive']);
    redirect($url_lang.$file_url);
}

//if (!isset($request['get']['overview']) and !isset($request['get']['details']) and !isset($request['get']['confirm']) and !isset($request['get']['confirm_extension']) and !isset($request['get']['upcoming']) and !isset($request['get']['handed_in']) and !isset($request['get']['sc_approved']) and !isset($request['get']['rejected_la']) and !isset($request['get']['formal_approved']) and !isset($request['get']['view']) and !isset($request['get']['edit']) and !isset($request['get']['del']) and !isset($request['get']['del_vlg']) and !isset($request['get']['details_vlg'])) {
//
//    $chair[0] = vars('all_chairs');
//    $study_type[0] = vars('all_studiengänge');
//    $department[0] = vars('department');
//    $applicant[0] = vars('select_applicant');
//
//    $dep_req = $db->query("SELECT id, title FROM department WHERE active");
//    while ($depttmp = $dep_req->fetch_assoc()) {
//        $department[$depttmp['id']] = $depttmp['title'];
//    }
//
//    $view_sess_array = ["view_c", "view_dp", "view_st", "view_status", "view_dz", "view_app", "view_rd"];
//    foreach ($view_sess_array as $item) {
//        $request['sess'][$item] ??= 0;
//    }
//
//    if (isset($request['get']['dp']) and array_key_exists($request['get']['dp'], $department)) {
//        $_SESSION['view_dp'] = $request['sess']['view_dp'] = $request['db']['dp'];
//    } elseif (!isset($request['get']['view_dp']) or (isset($request['sess']['view_dp']) and !array_key_exists($request['sess']['view_dp'], $department))) {
//        $_SESSION['view_dp'] = $request['sess']['view_dp'] = 0;
//    }
//    $query = "SELECT id, shortname, department FROM lehrstuhl WHERE active = 1";
//
//    if (!empty($request['get']['dp'])) {
//        $query .= " AND department = '" . $request['get']['dp'] . "'";
//    }
//
//    $chair_req = $db->query($query);
//    while ($chairtmp = $chair_req->fetch_assoc()) {
//        $chair[$chairtmp['id']] = $chairtmp['shortname'];
//    }
//
//    $selected_department = (isset($request['sess']['view_dp']) and $request['sess']['view_dp'] != 0) ? ' AND l.department ='.$request['sess']['view_dp'] : '';
//
//    if (isset($request['get']['c']) && array_key_exists($request['get']['c'], $chair)) {
//        $_SESSION['view_c'] = $request['sess']['view_c'] = $request['db']['c'];
//    }
//
//    $selected_chair = (isset($request['sess']['view_c']) and $request['sess']['view_c'] != 0) ? ' AND d.lehrstuhl_id='.$request['sess']['view_c'] : '';
//
//
//
//    if (isset($request['get']['st']) and array_key_exists($request['get']['st'], $study_type)) {
//        $_SESSION['view_st'] = $request['sess']['view_st'] = $request['db']['st'];
//    }
//    $selected_studytype = (isset($request['sess']['view_st']) and $request['sess']['view_st'] != 0) ? ' AND d.studiengang_id='.$request['sess']['view_st'] : '';
//
//    if (isset($request['get']['status']) and array_key_exists($request['get']['status'], $la_status)) {
//        $_SESSION['view_status'] = $request['sess']['view_status'] = $request['db']['status'];
//    } elseif (!isset($request['sess']['view_status']) || !array_key_exists($request['sess']['view_status'], $la_status)) {
//        $_SESSION['view_status'] = $request['sess']['view_status'] = 1;
//    }
//
//    /*   my part */
//    $dozenten_req = $db->query("SELECT id, CONCAT(dozent_vorname, ' ', dozent_name) AS dozent_fullname FROM lehrauftrag__dozenten WHERE active = 1");
//    $dozent = [];
//    $dozent[0] = vars('select_dozent');
//
//    while ($dozenttmp = $dozenten_req->fetch_assoc()) {
//        $dozent[$dozenttmp['id']] = $dozenttmp['dozent_fullname'];
//    }
//
//    if (isset($request['get']['dz']) and array_key_exists($request['get']['dz'], $dozent)) {
//        $_SESSION['view_dz'] = $request['sess']['view_dz'] = $request['get']['dz'];
//    } elseif (!isset($request['sess']['view_dz']) || !array_key_exists($request['sess']['view_dz'], $dozent)) {
//        $_SESSION['view_dz'] = $request['sess']['view_dz'] = 0;
//    }
//
//    $selected_dozent = ($request['sess']['view_dz'] != 0) ? ' AND d.id=' . $request['sess']['view_dz'] : '';
//
//    #Antragsrunde filter for VLG LA.
//    $round = [];
//
//    // Fetch all required data and calculate the maximum `id` in a single query
//    $round_req = $db->query("SELECT r.*, v.round_id, MAX(r.id) OVER() as max_id
//                                    FROM lehrauftrag__round r
//                                    JOIN lehrauftrag__verlaengerung v ON r.id = v.round_id
//                                    WHERE r.active AND v.active");
//
//    $max_round_id = 0; // Default to 0 if no rows are returned
//
//    while ($round_tmp = $round_req->fetch_assoc()) {
//        $round[$round_tmp['id']] = $round_tmp['name'];
//        if ($max_round_id == 0) { // Initialize from the first row
//            $max_round_id = (int)$round_tmp['max_id'];
//        }
//    }
//
//    // Check view_status condition
//    if (isset($request['sess']['view_status']) and (int)$request['sess']['view_status'] >= -1 and (int)$request['sess']['view_status'] <= 4) {
//
//        $round = [];
//        $round[0] = vars('all_rounds');
//        $round[-1] = vars('all_rounds_old');
//
//        $round_req = $db->query("SELECT r.*, d.round_id
//                                        FROM lehrauftrag__round r
//                                        JOIN lehrauftrag__dozenten d ON r.id = d.round_id
//                                        WHERE r.active");
//
//        while ($round_tmp = $round_req->fetch_assoc()) {
//            $round[$round_tmp['id']] = $round_tmp['name'];
//        }
//
//        if (isset($request['get']['rd']) && array_key_exists($request['get']['rd'], $round)) {
//            $_SESSION['view_rd'] = $request['sess']['view_rd'] = $request['get']['rd'];
//        } else {
//            $_SESSION['view_rd'] = $request['sess']['view_rd'] = 0;
//        }
//    } else {
//        if (isset($request['get']['rd']) && array_key_exists($request['get']['rd'], $round)) {
//            $_SESSION['view_rd'] = $request['sess']['view_rd'] = $request['get']['rd'];
//        } else {
//            $_SESSION['view_rd'] = $request['sess']['view_rd'] = $max_round_id;
//        }
//    }
//
//    $selected_round = '';
//    if (isset($request['sess']['view_rd'])) {
//        if ($request['sess']['view_rd'] != 0) {
//            $selected_round = ' AND d.round_id=' . $request['sess']['view_rd'];
//        }
//        if ($request['sess']['view_rd'] == -1) {
//            $selected_round = ' AND d.round_id IS NULL';
//        }
//    }
//
//    $selected_round_renewal = (isset($request['sess']['view_rd']) && $request['sess']['view_rd'] != 0) ? ' AND v.round_id=' . $request['sess']['view_rd'] : '';
//
//
//    $applicant_req = $db->query("SELECT id, CONCAT(firstname, ' ', lastname) AS fullname FROM user WHERE id IN (SELECT DISTINCT edit FROM lehrauftrag__dozenten WHERE active=1)");
//    $applicant = [];
//    $applicant[0] = vars('select_applicant');
//
//    while ($applicanttmp = $applicant_req->fetch_assoc()) {
//        $applicant[$applicanttmp['id']] = $applicanttmp['fullname'];
//    }
//
//    if (isset($request['get']['app']) and array_key_exists($request['get']['app'], $applicant)) {
//        $_SESSION['view_app'] = $request['sess']['view_app'] = $request['get']['app'];
//    } elseif (!array_key_exists($request['sess']['view_app'], $applicant)) {
//        $_SESSION['view_app'] = $request['sess']['view_app'] = 0;
//    }
//
//    $selected_app = ($request['sess']['view_app'] != 0) ? ' AND d.edit='.$request['sess']['view_app'] : '';
//
//    $dozenten_req = $db->query("SELECT id, CONCAT(dozent_vorname, ' ', dozent_name) AS dozent_fullname FROM lehrauftrag__dozenten WHERE active = 1");
//    $dozent = [];
//    $dozent[0] = vars('select_dozent');
//
//    while ($dozenttmp = $dozenten_req->fetch_assoc()) {
//        $dozent[$dozenttmp['id']] = $dozenttmp['dozent_fullname'];
//    }
//
//    if (isset($request['get']['dz']) and array_key_exists($request['get']['dz'], $dozent)) {
//        $_SESSION['view_dz'] = $request['sess']['view_dz'] = $request['get']['dz'];
//    } elseif (!array_key_exists($request['sess']['view_dz'], $dozent)) {
//        $_SESSION['view_dz'] = $request['sess']['view_dz'] = 0;
//    }
//
//    $selected_dozent = ($request['sess']['view_dz'] != 0) ? ' AND d.id='.$request['sess']['view_dz'] : '';
//
//    $req_sem = $db->query("SELECT * FROM semester WHERE startdate<'".$date_today."' ORDER BY enddate DESC LIMIT 6");
//    $sem = [];
//    while ($semtmp = $req_sem->fetch_assoc()) {
//        $sem[$semtmp['semesterid']] = $semtmp['title'];
//    }
//    $selected_sem = (isset($request['get']['s']) and array_key_exists($request['get']['s'], $sem)) ? $request['get']['s'] : max(array_keys($sem));
//
//    $config['js'] = '<link href="' . $url . '/css/select2.min.css" rel="stylesheet" />
//                    <script src="' . $url . '/js/select2.min.js"></script>
//                    <link href="' . $url . '/css/select2.css" rel="stylesheet">
//                    <link href="' . $url . '/css/select2-bootstrap.css" rel="stylesheet">
//                    <script src="'.$url.'js/jquery.tablesorter.min.js"></script>
//                    <script>
//                        $(document).ready(function() {
//                            $(".select_searchable").select2({
//                            });
//                             $.tablesorter.addParser({
//                                    id: "surnames",
//                                    is: function (s) {return false;},
//                                    format: function (s, table, cell){
//                                        let surname = cell.querySelector("#dozent_surname")?.textContent;
//                                        return surname !== undefined ? surname : 0;
//                                    },
//                                    type : "text"
//                                });
//
//                                // Initialize tablesorter on your table
//                                $("#sortableTable").tablesorter({
//                                    theme: "default",
//                                    headers: {
//                                        0: { sorter: "text" },
//                                        1: { sorter: "text" },
//                                        2: { sorter: "text" },
//                                    },
//                                    sortList: [[1, 1]], // Default sort column and direction
//                                    initialized: function(table) {
//                                        updateHeaders(table);
//                                    }
//                                }).bind("sortEnd", function() {
//                                    updateHeaders(this);
//                                });
//
//                                // Function to update sorting indicators
//                                function updateHeaders(table) {
//                                    $(table).find("th").removeClass("sorted-asc sorted-desc");
//                                    $(table).find("th").each(function() {
//                                        if ($(this).hasClass("tablesorter-headerAsc")) {
//                                            $(this).addClass("sorted-asc");
//                                        } else if ($(this).hasClass("tablesorter-headerDesc")) {
//                                            $(this).addClass("sorted-desc");
//                                        }
//                                    });
//                                }
//                                updateHiddenInput();
//                                handleMultipleLA($("input[type=checkbox]:checked").length);
//                             $("#toggle-fields").click(function(){
//                                    let anyChecked = $("input[type=checkbox]:checked").length > 0;
//                                    $("input[type=checkbox]").prop("checked", !anyChecked);
//                                    updateHiddenInput();
//                                    handleMultipleLA($("input[type=checkbox]:checked").length);
//                                })
//                        });
//                       function handleMultipleLA(anyChecked){
//                           let $span =  $("#check-icon");
//                           if(anyChecked > 0){
//                                $span.removeClass("glyphicon-unchecked").addClass("glyphicon-check");
//                                $("form.form-horizontal.multiple").css("display", "inline-block")
//                           } else{
//                                $span.removeClass("glyphicon-check").addClass("glyphicon-unchecked");
//                                  $("form.form-horizontal.multiple").css("display", "none")
//                           }
//                       }
//                       function updateHiddenInput(){
//                            let selectedValues = $("input[type=checkbox]:checked").map(function(){
//                                return this.value;
//                                }).get();
//                            $("input[name=\'la_ids\']").val(selectedValues.join(","));
//                            handleMultipleLA(selectedValues.length);
//                       }
//                       $("input[type=checkbox]").change(function(){updateHiddenInput();});
//                    </script>';
//
//
//    require_once($url_ftp.'templates/top.php');
//
//    echo content(47);
//
//    echo '<p class="pull-right">';
//    echo '<p style="clear:both;"></p>';
//
//
//    function printSelect($options, $id, $urlparam, $size, $allowAll = null, $add_classes = ''): void
//    {
//        global $request;
//
//        echo '<div class="col-sm-'.$size.'">';
//        echo '<select id="'.$id.'" name="'.$id.'" class="form-control form-select input-sm'.$add_classes.'" onchange="window.location.href=\'?'.$urlparam.'=\' + this.options[this.selectedIndex].value">';
//        if ($allowAll) {
//            echo '<option value="0">'.$allowAll.'</option>';
//        }
//        foreach ($options as $key => $title) {
//            if (!$allowAll || $key != 0) {
//                echo '<option value="'.$key.'"';
//                if ($key == $request['sess']['view_'.$urlparam]) {
//                    echo ' selected';
//                }
//                echo '>'.$title.'</option>';
//            }
//        }
//        echo '</select>';
//        echo '</div>';
//    }
//
//    echo '<div style="display: flex; align-items: center; justify-content: center; padding: 10px; gap:10px;">';
//    echo '<label for="r" class="control-label"">'.vars('display_round').':</label>';
//    printSelect($round, 'round', 'rd', 3);
//    echo '</div>';
//
//    # FILTERING
//    echo '<div class="card">';
//    echo '<div class="card-header">Filter</div>';
//    echo '<div class="card-body">';
//    echo '<form class="form-horizontal" method="get">';
//
//    echo '<div class="row" style="margin-bottom: 10px;">';
//    printSelect($la_status, 'status', 'status', 4);
//    printSelect($study_type, 'study', 'st', 4, vars('all_studiengänge'));
//    printSelect($department, 'department', 'dp', 4);
//    echo '</div>'; // End of first line
//
//    echo '<div class="row">';
//    printSelect($chair, 'chair', 'c', 4, null, ' select_searchable');
//    printSelect($dozent, 'dozent', 'dz', 4, null, ' select_searchable');
//    printSelect($applicant, 'applicant', 'app', 4, null, ' select_searchable');
//    echo '</div>';
//
//    echo '</form>';
//    echo '</div>';
//    echo '</div>';
//
//    $view_status = $request['sess']['view_status'];
//    $no_la = '';
//
//    switch ($view_status) {
//
//        case -1:
//            echo '<h2>' . vars('rejected') . '</h2>';
//            $add_req = ' AND d.genehmigt=-1';
//            break;
//        case 0:
//            echo '<h2>'. vars('handed_in') . '</h2>';
//            $add_req = ' AND NOT d.completed AND NOT d.genehmigt AND NOT d.formal_approved AND NOT d.sc_approved';
//            break;
//        case 1:
//            echo '<h2>'. vars('upcoming') . '</h2>';
//            $add_req = ' AND d.completed AND NOT d.genehmigt AND NOT d.formal_approved AND NOT d.sc_approved';
//            break;
//        case 2:
//            echo '<h2>'. vars('formal_approve') . '</h2>';
//            $add_req = ' AND d.completed AND d.genehmigt=0 AND d.formal_approved=1 AND d.sc_approved=0';
//            break;
//        case 3:
//            echo '<h2>'. vars('sc_approve') . '</h2>';
//            $add_req = ' AND d.completed AND NOT d.genehmigt AND d.formal_approved AND d.sc_approved';
//            break;
//        case 4:
//            echo '<h2>'. vars('approved_2') . '</h2>';
//            $add_req = ' AND d.completed AND d.genehmigt = 1';
//            break;
//
//            // Verlaengerung
//        case 5:
//            echo '<h2>'. vars('renewed_upcoming') . '</h2>';
//            $add_req = ' AND d.completed AND d.genehmigt AND NOT v.genehmigt AND NOT v.formal_approved AND NOT v.sc_approved';
//            break;
//        case 6:
//            echo '<h2>'. vars('renewed_formal') . '</h2>';
//            $add_req = ' AND d.completed AND d.genehmigt AND NOT v.genehmigt AND v.formal_approved AND NOT v.sc_approved';
//            break;
//        case 7:
//            echo '<h2>'. vars('renewed_sc') . '</h2>';
//            $add_req = ' AND d.completed AND d.genehmigt AND NOT v.genehmigt AND v.formal_approved AND v.sc_approved';
//            break;
//        case 8:
//            echo '<h2>'. vars('renewed_approved_2') . '</h2>';
//            $add_req = ' AND d.genehmigt=1 AND v.genehmigt=1';
//            break;
//        case 9:
//            echo '<h2>'. vars('renewed_rejected') . '</h2>';
//            $add_req = ' AND v.genehmigt=-1';
//            break;
//        default:
//            $add_req = ''; // Default case if none of the above
//            break;
//    }
//
//    $no_la = vars('no_la');
//
//    function createButton($url, $id, $type, $textKey, $icon = ''): string
//    {
//        $iconHtml = $icon ? '<span class="glyphicon glyphicon-' . $icon . '" aria-hidden="true"></span> ' : '';
//        return '<a href="' . $url . $id . '" class="btn btn-' . $type . ' table-btn w-100">' . $iconHtml . vars($textKey) . '</a>';
//    }
//
//    function renderButtons($view_status, $url_lang, $file_url, $data_id, $extra_data = []): string
//    {
//        $buttons = '<p>' . createButton($url_lang . $file_url . '?details=', $data_id, 'info', 'detail', 'info-sign') . '</p>';
//
//        switch ($view_status) {
//            case 0:
//            case -1:
//                $buttons .= '<p>' . createButton($url_lang . $file_url . '?edit=', $data_id . '&mode=dozent', 'primary', '', 'glyphicon glyphicon-edit') . '</p>';
//                break;
//            case 5:
//                $buttons = '<p>' . createButton($url_lang . $file_url . '?details_vlg=', $data_id, 'info', 'detail', 'info-sign') . '</p>';
//                $buttons .= '<p class="btn-group-vertical">' . createButton($url_lang . $file_url . '?edit=', $data_id, 'primary', '', 'glyphicon glyphicon-edit');
//                $buttons .= '</p><p class="btn-group-vertical">' . createButton($url_lang . $file_url . 'confirm_extension/', $data_id . '/?mode=formal_approve', 'success', 'continue', 'triangle-right');
//                $buttons .= createButton($url_lang . $file_url . 'confirm_extension/', $data_id . '/?mode=delete', 'danger', 'reject', 'remove');
//                break;
//            case 1:
//                $buttons .= '<p class="btn-group-vertical">' . createButton($url_lang . $file_url . '?edit=', $data_id . '&mode=dozent', 'primary', '', 'glyphicon glyphicon-edit');
//                $buttons .= createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=reset', 'secondary', '', 'triangle-left');
//                $buttons .= '</p><p class="btn-group-vertical">' . createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=formal_approve', 'success', 'continue', 'triangle-right');
//                $buttons .= createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=delete', 'danger', 'reject', 'remove');
//                break;
//            case 6:
//                $buttons = '<p>' . createButton($url_lang . $file_url . '?details_vlg=', $data_id, 'info', 'detail', 'info-sign') . '</p>';
//                $buttons .= '<p class="btn-group-vertical">' . createButton($url_lang . $file_url . '?edit=', $data_id, 'primary', '', 'glyphicon glyphicon-edit');
//                $buttons .= createButton($url_lang . $file_url . 'confirm_extension/', $data_id . '/?mode=reset_formal', 'secondary', '', 'triangle-left');
//                $buttons .= '</p><p class="btn-group-vertical">' . createButton($url_lang . $file_url . 'confirm_extension/', $data_id . '/?mode=sc_approve', 'success', 'continue', 'triangle-right');
//                $buttons .= createButton($url_lang . $file_url . 'confirm_extension/', $data_id . '/?mode=delete', 'danger', 'reject', 'remove');
//                break;
//            case 2:
//                $buttons .= '<p class="btn-group-vertical">' . createButton($url_lang . $file_url . '?edit=', $data_id, 'primary', '', 'glyphicon glyphicon-edit');
//                $buttons .= createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=reset_formal', 'secondary', '', 'triangle-left');
//                $buttons .= '</p><p class="btn-group-vertical">' . createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=sc_approve', 'success', 'continue', 'triangle-right');
//                $buttons .= createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=delete', 'danger', 'reject', 'remove');
//                break;
//            case 7:
//                $buttons = '<p>' . createButton($url_lang . $file_url . '?details_vlg=', $data_id, 'info', 'detail', 'info-sign') . '</p>';
//                $buttons .= '<p class="btn-group-vertical">' . createButton($url_lang . $file_url . '?edit=', $data_id, 'primary', '', 'glyphicon glyphicon-edit');
//                $buttons .= createButton($url_lang . $file_url . 'confirm_extension/', $data_id . '/?mode=reset_sc', 'secondary', '', 'triangle-left');
//                $buttons .= '</p><p class="btn-group-vertical">' . createButton($url_lang . $file_url . 'confirm_extension/', $data_id . '/?mode=approve', 'success', 'genehmigen', 'thumbs-up');
//                $buttons .= createButton($url_lang . $file_url . 'confirm_extension/', $data_id . '/?mode=delete', 'danger', 'reject', 'remove');
//                break;
//            case 3:
//                $buttons .= '<p class="btn-group-vertical">' . createButton($url_lang . $file_url . '?edit=', $data_id . '&mode=dozent', 'primary', '', 'glyphicon glyphicon-edit');
//                $buttons .= createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=reset_sc', 'secondary', '', 'triangle-left');
//                $buttons .= '</p><p class="btn-group-vertical">' . createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=approve', 'success', 'genehmigen', 'thumbs-up');
//                $buttons .= createButton($url_lang . $file_url . 'confirm/', $data_id . '/?mode=delete', 'danger', 'reject', 'remove');
//                break;
//            case 4:
//                $buttons .= '<p>' . createButton($url_lang . $file_url . '?edit=', $data_id . '&mode=dozent', 'primary', '', 'glyphicon glyphicon-edit') . '</p>';
//                $buttons .= '<p>' . createButton($url_lang . $file_url . '?del=', $data_id, 'danger', 'delete', 'trash') . '</p>';
//                break;
//
//                // Verlaengerung
//            case 8:
//            case 9:
//                $buttons = '<p>' . createButton($url_lang . $file_url . '?details=', $extra_data['id'] ?? $data_id, 'info', 'detail', 'info-sign') . '</p>';
//                $buttons .= '<p>' . createButton($url_lang . $file_url . '?del_vlg=', $extra_data['vlg_id'] ?? $data_id, 'danger', 'delete', 'trash') . '</p>';
//                break;
//        }
//
//        if ($buttons != '') {
//            $buttons = '<td><div class="btn-group">' . $buttons . '</div></td>';
//        } else {
//            $buttons = '<td></td>'; // If there are no buttons, return an empty cell.
//        }
//
//        return $buttons;
//    }
//
//    $view_status_btnMode_map = [
//        1 => ['reset','formal_approve', 'delete'],
//        2 => ['reset_formal', 'sc_approve', 'delete'],
//        3 => ['reset_sc', 'approve', 'delete'],
//        5 => ['reset','formal_approve', 'delete'],
//        6 => ['reset_formal', 'sc_approve', 'delete'],
//        7 => ['reset_sc', 'approve', 'delete']
//    ];
//
//    function display_forms_for_several_LA($view_status, $view_status_btnMode_map, $url_lang, $file_url): void
//    {
//        if (key_exists($view_status, $view_status_btnMode_map)) {
//            echo '<div class = "form-group">';
//            echo '<button type="button" class="btn btn-primary" id="toggle-fields">
//                        <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span>
//                   </button>';
//            echo '<div style="display: inline-block; margin-left: 10px;">';// class = "col-sm-offset-3 col-sm-10"">';
//            foreach ($view_status_btnMode_map[$view_status] as $mode) {
//
//                $action_url = ($view_status > 4 && $view_status <= 7)
//                    ? 'confirm_extension/-1/'
//                    : 'confirm/-1/';
//
//                echo '<form style="display:none;" class="form-horizontal multiple" action="' . $url_lang . $file_url . $action_url . '?mode=' . $mode . '" method="post" name="actionToSeveral">';
//                echo '<input type="hidden" name="la_ids" value="">';
//                switch (true) {
//                    case str_contains((string) $mode, 'reset'):
//                        $btn_action = vars('reset_in_bunch');
//                        $type = 'default';
//                        $icon = 'triangle-left';
//                        break;
//                    case str_contains((string) $mode, 'approve'):
//                        $btn_action = vars('next_in_bunch');
//                        $type = 'success';
//                        $icon = 'triangle-right';
//                        break;
//                    case str_contains((string) $mode, 'delete'):
//                        $btn_action = vars('reject_in_bunch');
//                        $type = 'danger';
//                        $icon = 'remove';
//                        break;
//                    default:
//                        $btn_action = '';
//                        $type = '';
//                        $icon = null;
//                        break;
//                }
//                $iconHtml = $icon ? '<span class="glyphicon glyphicon-' . $icon . '" aria-hidden="true"></span> ' : '';
//                echo '<button type="submit" class="btn btn-' . $type . '" style="margin-right: 1.25em;">' . $iconHtml . $btn_action . '</button>';
//                echo '</form>';
//            }
//            echo '</div>';
//            echo '</div>';
//        }
//    }
//
//    if ($view_status < 4 && $view_status > -1) {
//        display_forms_for_several_LA($view_status, $view_status_btnMode_map, $url_lang, $file_url);
//        echo '<table class="table table-striped" id="sortableTable">';
//
//        $data_req = $db->query("SELECT d.id, s.name as studiengang, d.extention_active, d.bsc_msc, d.veranstaltung, d.type, d.art, d.dauer_h, d.besoldet, d.fachsemester, d.semester, d.block, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, l.name as lehrstuhl, u.lastname, u.firstname, u.username
//                                        FROM lehrauftrag__dozenten as d
//                                        JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
//                                        JOIN studiengang as s ON d.studiengang_id=s.id
//                                        JOIN user as u ON d.edit=u.id
//                                        WHERE d.active
//                                        $add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app$selected_round ORDER BY d.timestamp DESC");
//        echo '<thead><tr>';
//        if ($view_status != 0) {
//            echo '<th>#</th>';
//        }
//        echo '<th class="sortable">' . vars('dozent') . '</th><th class="sortable">' . vars('veranstaltung') . '</th><th class="sortable">' . vars('lehrstuhl') . '</th><th class="sortable">' . vars('antragsteller') . '</th><th class="col-sm-3">' . vars('action') . '</th></tr></thead>';
//        echo '<tbody>';
//        while ($data = $data_req->fetch_assoc()) {
//            echo '<tr>';
//            if ($view_status != 0) {
//                echo '<td><input type="checkbox" value="' . $data['id'] . '"></td>';
//            }
//            echo '<td><a href="' . $url_lang . $file_url.'?details=' . $data['id'] . '"><strong>'  . htmlspecialchars_decode((string) $data['dozent_name']) .', <span id="dozent_surname">' . htmlspecialchars_decode((string) $data['dozent_vorname']) . '</span></strong></a></td>';
//            echo '<td>'.htmlspecialchars_decode((string) $data['veranstaltung']).'</td>';
//            echo '<td>'.htmlspecialchars_decode((string) $data['lehrstuhl']).'</td>';
//            echo '<td><a href="mailto:' . $data['username'] . '@mytum.de"><span id="dozent_surname">' . htmlspecialchars_decode((string) $data['lastname']) . '</span>, ' . htmlspecialchars_decode((string) $data['firstname']) . '</a></td>';
//            echo renderButtons($view_status, $url_lang, $file_url, $data['id']);
//        }
//    } elseif ($view_status <= 7 && $view_status > 4) {
//
//        display_forms_for_several_LA($view_status, $view_status_btnMode_map, $url_lang, $file_url);
//
//        echo '<table class="table table-striped" id="sortableTable">';
//
//        $data_req = $db->query("SELECT d.id, s.name as studiengang, d.bsc_msc, d.veranstaltung, d.type, d.art, d.dauer_h, d.besoldet, d.fachsemester, d.semester, d.block, d.dozent_titel, d.dozent_name,
//                                            d.dozent_vorname, d.dozent_mail, l.name as lehrstuhl, u.lastname, u.firstname, u.username, u2.firstname as firstname_vlg, u2.lastname as lastname_vlg, u2.contact_mail as email_vlg, v.round_id, v.genehmigt, v.sc_approved, v.formal_approved,v.id as vlg_id
//                                        FROM lehrauftrag__dozenten as d
//                                        JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
//                                        JOIN studiengang as s ON d.studiengang_id=s.id
//                                        JOIN user as u ON d.edit=u.id
//                                        JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id
//                                        JOIN user as u2 ON v.edit=u2.id
//                                        WHERE d.active AND v.active $selected_round_renewal
//                                        $add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app");
//
//        echo '<thead><tr><th>#</th><th class="sortable">' . vars('dozent') . '</th><th class="sortable">' . vars('veranstaltung') . '</th><th class="sortable">' . vars('lehrstuhl') . '<th class="sortable">' . vars('antragsteller') . '</th><th class="col-sm-3">' . vars('action') . '</th></tr></thead>';
//        echo '<tbody>';
//        while ($data = $data_req->fetch_assoc()) {
//            echo '<tr>
//             <td><input type="checkbox" value="' . $data['vlg_id'] . '"></td>
//            <td><a href="' . $url_lang . $file_url . $data['id'] . '"><strong>'  . htmlspecialchars_decode((string) $data['dozent_name']) .', <span id="dozent_surname">' . htmlspecialchars_decode((string) $data['dozent_vorname']) . '</span></strong></a></td>';
//            echo '<td>'.htmlspecialchars_decode((string) $data['veranstaltung']).'</td>';
//            echo '<td>'.htmlspecialchars_decode((string) $data['lehrstuhl']).'</td>';
//            echo '<td><a href="mailto:' . $data['email_vlg'] . '"><span id="dozent_surname">' . htmlspecialchars_decode((string) $data['lastname_vlg']) . '</span>, ' . htmlspecialchars_decode((string) $data['firstname_vlg']) . '</a></td>';
//            echo renderButtons($view_status, $url_lang, $file_url, $data['vlg_id'], [
//                'id' => $data['id'],
//                'vlg_id' => $data['vlg_id']
//            ]);
//        }
//    } elseif ($view_status == -1 or $view_status == 4) {
//
//        echo '<table class="table table-striped" id="sortableTable">';
//
//        $data_req = $db->query("SELECT DISTINCT d.id, s.name as studiengang, d.extention_active,d.bsc_msc, d.veranstaltung, d.type, d.art, d.dauer_h, d.besoldet, d.fachsemester,
//                                               d.semester, d.block, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, l.name as lehrstuhl,
//                                               u.lastname, u.firstname, u.username
//                                        FROM lehrauftrag__dozenten as d
//                                        JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
//                                        JOIN studiengang as s ON d.studiengang_id=s.id
//                                        JOIN user as u ON d.edit=u.id
//                                        WHERE d.active $add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app$selected_round");
//
//        echo '<thead><tr>';
//        echo'<th class="sortable">' . vars('dozent') . '</th><th class="sortable">' . vars('veranstaltung') . '</th><th class="sortable">' . vars('lehrstuhl') . '<th class="sortable">' . vars('antragsteller') . '</th><th class="col-sm-3">' . vars('action') . '</th></tr></thead>';
//        echo '<tbody>';
//        while ($data = $data_req->fetch_assoc()) {
//            echo '<tr>';
//            echo '<td><a href="' . $url_lang . $file_url . $data['id'] . '"><strong>'  . htmlspecialchars_decode((string) $data['dozent_name']) .', <span id="dozent_surname">' . htmlspecialchars_decode((string) $data['dozent_vorname']) . '</span></strong></a></td>';
//            echo '<td>'.htmlspecialchars_decode((string) $data['veranstaltung']).'</td>';
//            echo '<td>'.htmlspecialchars_decode((string) $data['lehrstuhl']).'</td>';
//            echo '<td><a href="mailto:' . $data['username'] . '@mytum.de"><span id="dozent_surname">' . htmlspecialchars_decode((string) $data['lastname']) . '</span>, ' . htmlspecialchars_decode((string) $data['firstname']).'</a></td><td>';
//            if ($view_status == 4) {
//                $extention_status = (($data['extention_active'] == 1) ? 'deactivate_teaching_assignment' : 'activate_teaching_assignment');
//                $extention_status_icon = (($data['extention_active'] == 1) ? 'minus-sign' : 'plus-sign');
//                echo '<div class="btn-group">
//                    <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
//                      <span class="caret"></span>
//                      <span class="dropdown-toggle-text">' . vars('aktion') . '</span>
//                    </button>
//                    <ul class="dropdown-menu">
//
//                      <li><a class="dropdown-item" href="' . $url_lang . $file_url . '?edit=' . $data['id'] . '&mode=dozent"><span class="glyphicon glyphicon-edit"></span> ' . vars('edit') . '</a></li>
//                       <li><a class="dropdown-item" href="' . $url_lang . $file_url . '?deactive=' . $data['id'] . '"><span class="glyphicon glyphicon-'.$extention_status_icon.'"></span> ' . vars($extention_status). '</a></li>
//                      <li><a class="dropdown-item" href=
//                      "' . $url_lang . $file_url . '?del=' . $data['id'] . '"><span class="glyphicon glyphicon-trash"></span> ' . vars('delete') . '</a></li>
//                      </ul>
//                      ' . createButton($url_lang . $file_url . '?details=', $data['id'], 'info', 'detail', 'info-sign') . '
//                  </div>';
//
//            } else {
//                echo renderButtons($view_status, $url_lang, $file_url, $data['id']);
//            }
//            echo '</td>';
//        }
//    } elseif ($view_status == 8 || $view_status == 9) {
//
//        echo '<table class="table table-striped" id="sortableTable">';
//
//        $data_req = $db->query("SELECT v.id as vlg_id, d.id, s.name as studiengang, d.bsc_msc, d.veranstaltung, d.type, d.art, d.dauer_h, d.besoldet, d.fachsemester, d.semester, d.block, d.dozent_titel, d.dozent_name, d.dozent_vorname, d.dozent_mail, l.name as lehrstuhl, u.lastname, u.firstname, u.username,v.round_id, v.genehmigt, v.sc_approved, v.formal_approved
//                                FROM lehrauftrag__dozenten as d
//                                JOIN lehrstuhl as l ON d.lehrstuhl_id=l.id
//                                JOIN studiengang as s ON d.studiengang_id=s.id
//                                JOIN user as u ON d.edit=u.id
//                                JOIN lehrauftrag__verlaengerung as v ON d.id=v.dozent_id
//                                WHERE d.active AND v.active $selected_round_renewal
//                                $add_req$selected_studytype$selected_chair$selected_department$selected_dozent$selected_app");
//
//        echo '<thead><tr>';
//        echo'<th class="sortable">' . vars('dozent') . '</th><th class="sortable">' . vars('veranstaltung') . '</th><th class="sortable">' . vars('lehrstuhl') . '<th class="sortable">' . vars('antragsteller') . '</th><th class="col-sm-3">' . vars('action') . '</th></tr></thead>';
//        echo '<tbody>';
//        while ($data = $data_req->fetch_assoc()) {
//            echo '<tr>';
//            echo '<td><a href="' . $url_lang . $file_url . $data['id'] . '"><strong>'  . htmlspecialchars_decode((string) $data['dozent_name']) .', <span id="dozent_surname">' . htmlspecialchars_decode((string) $data['dozent_vorname']) . '</span></strong></a></td>';
//            echo '<td>'.htmlspecialchars_decode((string) $data['veranstaltung']).'</td>';
//            echo '<td>'.htmlspecialchars_decode((string) $data['lehrstuhl']).'</td>';
//            echo '<td><a href="mailto:' . $data['username'] . '@mytum.de"><span id="dozent_surname">' . htmlspecialchars_decode((string) $data['lastname']) . '</span>, ' . htmlspecialchars_decode((string) $data['firstname']) . '</a></td>';
//            echo renderButtons($view_status, $url_lang, $file_url, $data['vlg_id'], [
//                'id' => $data['id'],
//                'vlg_id' => $data['vlg_id']
//            ]);
//        }
//    }
//
//    echo '</tbody></table>';
//    require_once($url_ftp.'templates/bottom.php');
//}
