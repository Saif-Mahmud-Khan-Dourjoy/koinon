<?php

global $db, $url_lang, $url_ftp, $request;
const koinon_cms = true;

$access	=	4;
$rights = 15;
require_once('includes/global.php');

$filename	=	'cip_bookings';
$dir		=	'mgmt';
$subdir 	=	'cip';
$file_url   =   'Lehrverwaltung/CIP/Mgmt/';

//$config['box_right'] = content(105);
$status = [1 => "eingegangen", 2 => "in process", -1 => "abgelehnt", 3 => "aktiv"];
$lang_options = [1 => "de", 2 => "en"];

$my_views = ["overview", "zuweisung", "closed"];
$request['get']['v'] ??= '';
if (in_array($request['get']['v'], $my_views)) {
    $selected_view  = $request['db']['v'];
    $_SESSION['cip_viewselect'] = $selected_view;
} elseif (isset($request['sess']['cip_viewselect'])) {
    $selected_view = $request['sess']['cip_viewselect'];
} else {
    $selected_view  = "overview";
}




if (isset($request['get']['create'])) {
    $req_res = $db->query("SELECT u.username, u.firstname, u.lastname, u.contact_mail, r.id, r.genid, r.lang_req, r.request_end, c.pcname, c.url FROM cip__reservations r JOIN user u ON r.user_id=u.id JOIN cip__bookings b ON r.id=b.res_id JOIN cip__computers c ON b.pc_id=c.id WHERE r.active AND r.status=2 AND r.id='".$request['db']['create']."'");

    if ($req_res->num_rows != 1) {
        unset($request['get']['create']);
        $request['sess']['error'] = vars('not_found');
    } else {
        $reservation = $req_res->fetch_assoc();
        $res_end = DateTime::createFromFormat('Y-m-d', $reservation['request_end']);

        if (isset($request['post']['submitted'])) {
            $db->query("UPDATE cip__reservations SET status=3 WHERE id='" . $reservation['id'] . "'");

            # send infomail to student
            $contact_mail = $reservation['contact_mail'];
            $betreff = 'CIP Reservation #' . $reservation['genid'];
            $msg = ''.vars('dear_sir').' ' . $reservation['firstname'] . ' ' . $reservation['lastname'] . '<br><br>'.vars('CIP_accept').'<br>';
            $msg .= ''.vars('pc_available').' <strong>' . $res_end->format('d.m.Y') . '</strong> '.vars('available').'.<br>';
            $msg .= ''.vars('cisco_connect').' (Username: ADS\go42tum (go42tum '.vars('replace_ID').')): ' . $reservation['url'] . '<br><br>';
            if (!empty($request['post']['comment'])) {
                $msg .= ''.vars('comment').': ' . $request['post']['comment'] . '<br><br>';
            }
            $msg .= 'Details '.vars('and').' '.vars('more').' '.vars('bookings').': <a href="' . $url_lang . 'Lehrverwaltung/CIP">' . $url_lang . ''.vars('teach_admin').'/CIP</a>';
            $msg .= '<br />'.vars('pls_contact').' servicedesk.rbg.bgu@tum.de';
            $msg .= '<br /><br />'.vars('regards').'<br />'.vars('your').' RBG BGU';
            $mail = new MyMailer();
            $mail->setContent($msg, $betreff);
            $mail->AddAddress($contact_mail);
            $mail->AddReplyTo('servicedesk.rbg.bgu@tum.de');

            if (!$mail->sendMyMail()) {
                $_SESSION['error'] = MyMailer::$errorqueue;
            }
            // soft reset to prevent mailout-error
            $mail->smtpReset();
            $_SESSION['success'] = 'Bestätigung versendet.';
            redirect($url_lang.$file_url);
        }
        if (!isset($request['post']['submitted'])) {
            require_once($url_ftp . 'templates/top.php');

            $cip_form = new Form();
            $cip_form->initialize($url_lang . $file_url . '?create=' . $reservation['id'], 'submitted');
            echo '<h3>'.vars('personal_data').'</h3>';
            $cip_form->input_fixed(vars('nachname'), $reservation['lastname']);
            $cip_form->input_fixed(vars('vorname'), $reservation['firstname']);
            $cip_form->input_fixed(vars('username'), $reservation['username']);

            echo '<h3>'.vars('data').'</h3>';
            $cip_form->input_fixed('lang_req', $lang_options[$reservation['lang_req']]);
            $cip_form->input_fixed('request_end', $res_end->format('d.m.Y'));
            $cip_form->input_fixed('pc_selection', $reservation['pcname']);
            $cip_form->input_fixed('url', $reservation['url']);

            $cip_form->transact(vars('eingetragen'), $url_lang . $file_url);

            require_once($url_ftp . 'templates/bottom.php');
        }
    }
}

if (isset($request['get']['decision'])) {
    $req_res = $db->query("SELECT u.username, u.firstname, u.lastname, u.contact_mail, r.id, r.lang_req, r.reason, r.request_start, r.request_end, r.status, r.genid, DATEDIFF(r.request_end,r.request_start) as days FROM cip__reservations r JOIN user u ON r.user_id=u.id WHERE r.active AND r.id='".$request['db']['decision']."'");

    $status_select = [0 => "---", -1 => "abgelehnt", 2 => "genehmigt"];
    if ($req_res->num_rows != 1) {
        unset($request['get']['decision']);
        $request['sess']['error'] = vars('not_found');
    } else {
        $reservation = $req_res->fetch_assoc();
        $res_start = DateTime::createFromFormat('Y-m-d', $reservation['request_start']);
        $res_end = DateTime::createFromFormat('Y-m-d', $reservation['request_end']);
        $pc_req = $db->query("SELECT c.id, c.pcname, b.res_id, r.request_start, r.request_end FROM (`cip__computers` c LEFT JOIN cip__bookings b ON c.id=b.pc_id) LEFT JOIN cip__reservations r ON b.res_id=r.id WHERE c.lang='".$reservation['lang_req']."' AND c.active");
        $pc_avail = [];
        while ($pc_avail_tmp = $pc_req->fetch_assoc()) {
            $this_start = DateTime::createFromFormat('Y-m-d', $pc_avail_tmp['request_start']);
            $this_end = DateTime::createFromFormat('Y-m-d', $pc_avail_tmp['request_end']);
            if ($this_end < $res_start) {
                $pc_avail[$pc_avail_tmp['id']] = $pc_avail_tmp['pcname'];
            }
        }
        $fields = ['request_start', 'request_end', 'status', 'comment', 'pc_selection'];
        foreach ($fields as $tmp_arr) {
            $request['db'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = false;
        }

        if (isset($request['post']['submitted'])) {

            $error = 0;
            if (empty($request['db']['request_start'])) {
                $error++;
                $repair['request_start'] = true;
            }
            if (empty($request['db']['request_end'])) {
                $error++;
                $repair['request_end'] = true;
            }
            if (empty($request['db']['status']) or ($request['db']['status'] != -1 and $request['db']['status'] != 2)) {
                $error++;
                $repair['status'] = true;
            }
            if (empty($request['db']['pc_selection']) or (!array_key_exists($request['db']['pc_selection'], $pc_avail) and $request['db']['status'] == 2)) {
                $error++;
                $repair['pc_selection'] = true;
            }

            if ($error > 0) {
                unset($request['post']['submitted']);
                $request['sess']['error'] = vars('correct_entries');
            } else {
                # DATE FORMATTING
                $begin_DT = valid_date($request['db']['request_start']);
                $begin_ts = $begin_DT->format('Y-m-d');
                $end_DT = valid_date($request['db']['request_end']);
                $end_ts = $end_DT->format('Y-m-d');

                $db->query("UPDATE cip__reservations SET request_start='" . $begin_ts . "', request_end='" . $end_ts . "', comment='" . $request['db']['comment'] . "', status='" . $request['db']['status'] . "' WHERE id='" . $reservation['id'] . "'");
                if ($request['post']['status'] == 2) {
                    $db->query("INSERT INTO cip__bookings(pc_id,res_id) VALUES('" . $request['db']['pc_selection'] . "','" . $reservation['id'] . "')");
                }
                if ($request['post']['status'] == -1) {
                    # send infomail to student
                    $contact_mail = $reservation['contact_mail'];
                    $betreff = 'CIP Reservation #' . $reservation['genid'];
                    $msg = ''.vars('dear_sir').' ' . $reservation['firstname'] . ' ' . $reservation['lastname'] . '<br><br>'.vars('CIP_reject').'<br />';
                    $msg .= ''.vars('reason').': ' . $request['post']['comment'] . '<br /><br />';
                    $msg .= ''.vars('under').' <a href="' . $url_lang . 'Lehrverwaltung/CIP">' . $url_lang . ''.vars('teach_admin').'/CIP</a> '.vars('new_app');
                    $msg .= '<br /><br />'.vars('regards').'<br />'.vars('your').' RBG BGU';

                    $msgtitle = $betreff;
                    $msg_recipient = $contact_mail;
                    $mailSuccess = MyMailer::simpleSendMail($msg, $msgtitle, $msg_recipient);

                    // soft reset to prevent mailout-error
                    $mail->smtpReset();
                }
                $_SESSION['success'] = 'Reservierung erfolgreich bearbeitet.';
                if ($request['post']['status'] == -1) {
                    $_SESSION['success'] .= "Mail sent";
                }
                redirect($url_lang.$file_url);
            }
        }
        if (!isset($request['post']['submitted'])) {
            require_once($url_ftp . 'templates/top.php');

            $cip_form = new Form();
            $cip_form->initialize($url_lang . $file_url . '?decision='.$reservation['id'], 'submitted');
            echo '<h3>'.vars('personal_data').'</h3>';
            $cip_form->input_fixed(vars('nachname'), $reservation['lastname']);
            $cip_form->input_fixed(vars('vorname'), $reservation['firstname']);
            $cip_form->input_fixed(vars('username'), $reservation['username']);

            echo '<h3>'.vars('data').'</h3>';
            $cip_form->input_fixed('reason', $reservation['reason']);
            $cip_form->input_fixed('lang_req', $lang_options[$reservation['lang_req']]);
            $cip_form->input_date('request_start', $res_start->format('d.m.Y'), $repair['request_start']);
            $cip_form->input_date('request_end', $res_end->format('d.m.Y'), $repair['request_end'], null, null, vars('cip_date_help'));

            echo '<h3>'.vars('approval').'</h3>';
            $cip_form->select('status', $status_select, $request['db']['status'], $repair['status']);
            $cip_form->select('pc_selection', $pc_avail, $request['db']['pc_selection'], $repair['pc_selection']);
            $cip_form->textarea('comment', $request['db']['comment'], $repair['comment']);

            $cip_form->transact(vars('submit'), $url_lang.$file_url);

            require_once($url_ftp . 'templates/bottom.php');
        }
    }
}



if (!isset($request['get']['decision']) and !isset($request['get']['create'])) {
    require_once($url_ftp.'templates/top.php');

    echo '<p></p>';
    echo '<h2>'.vars('booking').'</h2>';

    echo '<ul class="nav nav-tabs" role="tablist">';
    echo '<li class="nav-item"><a class="nav-link';
    if ($selected_view == 'overview') {
        echo ' active';
    }
    echo '" href="'.$url_lang.$file_url.'?v=overview">'.vars('overview').'</a></li>';
    echo '<li class="nav-item"><a class="nav-link';
    if ($selected_view == 'zuweisung') {
        echo ' active';
        echo ' class="active"';
    }
    echo '" href="'.$url_lang.$file_url.'?v=zuweisung">'.vars('assignment').'</a></li>';
    echo '<li class="nav-item"><a class="nav-link';
    if ($selected_view == 'closed') {
        echo ' active';
    }
    echo '" href="'.$url_lang.$file_url.'?v=closed">'.vars('completed').'</a></li>';
    echo '</ul>';
    echo '<p></p>';


    if ($selected_view == 'overview') {
        $req_res = $db->query("SELECT u.username, u.firstname, u.lastname, r.id, r.lang_req, r.reason, r.request_start, r.request_end, r.status, r.genid, DATEDIFF(r.request_end,r.request_start) as days FROM cip__reservations r JOIN user u ON r.user_id=u.id WHERE r.active AND r.status=1 ORDER BY r.request_start, days");

        echo '<p>' . $req_res->num_rows . ' '.vars('book_avail').'</p>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>#</th><th>' . vars('request_start') . '</th><th>'.vars('days').'</th><th>'.vars('language').'</th><th>'.vars('identifier').'</th><th>Student</th><th>'.vars('reason').'</th><th>Status</th><th>' . vars('action') . '</th></tr></thead>';
        if ($req_res->num_rows == 0) {
            echo '<tr><td colspan="10">'.vars('no_bookings').'</td></tr>';
        }
        while ($res = $req_res->fetch_assoc()) {
            echo '<tr><td>' . $res['genid'] . '</td><td>' . date('d.m.Y', strtotime((string) $res['request_start'])) . '-' . date('d.m.Y', strtotime((string) $res['request_end'])) . '</td><td>' . $res['days'] . '</td><td>' . $lang_options[$res['lang_req']] . '</td><td>' . $res['username'] . '</td><td>' . $res['lastname'] . ', ' . $res['firstname'] . '</td><td>' . $res['reason'] . '</td><td>' . $status[$res['status']] . '</td>';
            echo '<td><a href="?decision='.$res['id'].'" class="btn btn-primary">'.vars('decision').'</a></td></tr>';
        }
        echo '</table>';
    }


    if ($selected_view == 'zuweisung') {
        $req_res = $db->query("SELECT u.username, u.firstname, u.lastname, r.id, r.lang_req, r.request_start, r.request_end, r.genid, r.status, c.pcname, c.url FROM cip__reservations r JOIN user u ON r.user_id=u.id JOIN cip__bookings b ON r.id=b.res_id JOIN cip__computers c ON b.pc_id=c.id WHERE r.active AND c.active AND r.status=2 ORDER BY c.pcname ASC");

        echo '<p>' . $req_res->num_rows . ' '.vars('book_avail').'</p>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>#</th><th>' . vars('request_end') . '</th><th>PC</th><th>'.vars('identifier').'</th><th>Student</th><th>' . vars('action') . '</th></tr></thead>';
        if ($req_res->num_rows == 0) {
            echo '<tr><td colspan="10">'.vars('no_bookings').'</td></tr>';
        }
        while ($res = $req_res->fetch_assoc()) {
            echo '<tr><td>' . $res['genid'] . '</td><td>' . date('d.m.Y', strtotime((string) $res['request_end'])) . '</td><td>' . $res['pcname'] . '</td><td>' . $res['username'] . '</td><td>' . $res['lastname'] . ', ' . $res['firstname'] . '</td>';
            echo '<td><a href="?create='.$res['id'].'" class="btn btn-primary">'.vars('submit').'</a></td></tr>';
        }
        echo '</table>';
    }

    if ($selected_view == 'closed') {
        $req_res = $db->query("SELECT u.username, u.firstname, u.lastname, r.id, r.lang_req, r.request_start, r.request_end, r.genid, c.pcname, c.url FROM cip__reservations r JOIN user u ON r.user_id=u.id JOIN cip__bookings b ON r.id=b.res_id JOIN cip__computers c ON b.pc_id=c.id WHERE r.active AND r.status=3 AND r.request_end>=CURRENT_DATE ORDER BY c.pcname");

        echo '<h3>'.vars('current_bookings').'</h3>';
        echo '<p>' . $req_res->num_rows . ' '.vars('book_avail').'</p>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>#</th><th>' . vars('request_end') . '</th><th>PC</th><th>'.vars('identifier').'</th><th>Student</th></tr></thead>';
        if ($req_res->num_rows == 0) {
            echo '<tr><td colspan="10">'.vars('no_bookings').'</td></tr>';
        }
        while ($res = $req_res->fetch_assoc()) {
            echo '<tr><td>' . $res['genid'] . '</td><td>' . date('d.m.Y', strtotime((string) $res['request_end'])) . '</td><td>' . $res['pcname'] . '</td><td>' . $res['username'] . '</td><td>' . $res['lastname'] . ', ' . $res['firstname'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';

        $req_res_old = $db->query("SELECT u.username, u.firstname, u.lastname, r.id, r.lang_req, r.request_start, r.request_end, r.genid, c.pcname, c.url FROM cip__reservations r JOIN user u ON r.user_id=u.id JOIN cip__bookings b ON r.id=b.res_id JOIN cip__computers c ON b.pc_id=c.id WHERE r.active AND r.status=3 AND r.request_end<CURRENT_DATE ORDER BY c.pcname ASC");

        echo '<h3>'.vars('current_bookings').'</h3>';
        echo '<p>' . $req_res_old->num_rows . ' '.vars('book_avail').'</p>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>#</th><th>' . vars('request_end') . '</th><th>PC</th><th>'.vars('identifier').'</th><th>Student</th></tr></thead>';
        if ($req_res_old->num_rows == 0) {
            echo '<tr><td colspan="10">'.vars('no_bookings').'</td></tr>';
        }
        while ($res = $req_res_old->fetch_assoc()) {
            echo '<tr><td>' . $res['genid'] . '</td><td>' . date('d.m.Y', strtotime((string) $res['request_start'])) . '-' . date('d.m.Y', strtotime((string) $res['request_end'])) . '</td><td>' . $res['pcname'] . '</td><td>' . $res['username'] . '</td><td>' . $res['lastname'] . ', ' . $res['firstname'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';


        $req2_res = $db->query("SELECT u.username, u.firstname, u.lastname, r.id, r.lang_req, r.request_start, r.request_end, r.genid FROM cip__reservations r JOIN user u ON r.user_id=u.id WHERE r.active AND r.status=-1 ORDER BY r.request_start");

        echo '<h3>'.vars('rej_bookings').'</h3>';
        echo '<p>' . $req2_res->num_rows . ' '.vars('book_avail').'</p>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>#</th><th>' . vars('request_end') . '</th><th>'.vars('identifier').'</th><th>Student</th></tr></thead>';
        if ($req2_res->num_rows == 0) {
            echo '<tr><td colspan="10">'.vars('no_bookings').'</td></tr>';
        }
        while ($res2 = $req2_res->fetch_assoc()) {
            echo '<tr><td>' . $res2['genid'] . '</td><td>' . date('d.m.Y', strtotime((string) $res2['request_start'])) . '-' . date('d.m.Y', strtotime((string) $res2['request_end'])) . '</td><td>' . $res2['username'] . '</td><td>' . $res2['lastname'] . ', ' . $res2['firstname'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }


    require_once($url_ftp.'templates/bottom.php');
}
