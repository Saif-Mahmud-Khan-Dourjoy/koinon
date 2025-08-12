<?php

global $db, $url_lang, $userdata, $url_ftp, $time;
const koinon_cms = true;

$access	=	1;
$rights = 0;
require_once('includes/global.php');

$filename	=	'cip_reservations';
$dir		=	'mgmt';
$subdir 	=	'cip';
$file_url   =   'Lehrverwaltung/CIP/';

$config['box_right'] = content(105);
$status = [1 => "eingegangen", 2 => "in process", -1 => "abgelehnt", 3 => "aktiv"];
$lang_options = [1 => "de", 2 => "en"];


if (isset($request['get']['del'])) {
    $edit_lp = $db->query("SELECT * FROM cip__reservations WHERE active AND genid='" . $request['db']['del'] . "' AND user_id='".$userdata['id']."'");
    if ($edit_lp->num_rows != 1) {
        $_SESSION['error'] = vars('not_found');
        redirect($url_lang . $file_url);
    } else {
        if (isset($request['post']['deleted'])) {
            $db->query("UPDATE cip__reservations SET active=0 WHERE genid='".$request['get']['del']."' AND user_id='".$userdata['id']."'");
            $_SESSION['success']	=	vars('deleted');
            redirect($url_lang.$file_url);
        }
        if (!isset($request['post']['deleted'])) {
            $this_lp = $edit_lp->fetch_assoc();
            require_once(__DIR__ . '/templates/top.php');
            echo '<h2>'.vars('delete_entry').'</h2>';
            echo '<p>'.vars('entry').' '.vars('really').' '.vars('delete').'? '.vars('zeitraum').': '.$this_lp['request_start'].' - '.$this_lp['request_end'].'</p>';
            $sqk_del = new Form();
            $sqk_del->initialize($url_lang.$file_url.'/loeschen/'.$request['get']['del'], 'deleted');
            $sqk_del->transact(vars('delete'), $url_lang.$file_url);
            require_once(__DIR__ . '/templates/bottom.php');
        }
    }
}

if (isset($request['get']['reservation'])) {
    $fields = ['reason', 'lang_req', 'request_start', 'request_end', 'request_duration'];
    foreach ($fields as $tmp_arr) {
        $request['db'][$tmp_arr] ??= '';
        $repair[$tmp_arr] = false;
    }
    if (isset($request['post']['submitted'])) {
        $error = 0;
        if (empty($request['db']['reason']) or strlen((string) $request['db']['reason']) < 10) {
            $error++;
            $repair['reason'] = true;
        }
        /*if (empty($request['db']['request_start'])) {
            $error++;
            $repair['request_start'] = true;
        }
        if (empty($request['db']['request_end'])) {
            $error++;
            $repair['request_end'] = true;
        }*/
        if (empty($request['db']['lang_req']) or !array_key_exists($request['db']['lang_req'], $lang_options)) {
            $error++;
            $repair['lang_req'] = true;
        }

        if ($error > 0) {
            unset($request['post']['submitted']);
            $request['sess']['error'] = vars('correct_entries');
        } else {
            $ext_id = gen_code(10);
            $mystatus = 1;
            # DATE FORMATTING
            $begin = new DateTime();
            $begin->modify('next monday');
            $begin_ts = $begin->format('Y-m-d');
            //$end_DT = valid_date($request['db']['request_end']);
            $end_DT = clone $begin;
            $end_ts = $end_DT->modify('+ '.$request['db']['request_duration'].' week')->format('Y-m-d');

            $statement = $db->prepare("INSERT INTO cip__reservations(genid, user_id, lang_req, reason, request_start, request_end, status) VALUES(?,?,?,?,?,?,?)");
            $statement->bind_param('siisssi', $ext_id, $userdata['id'], $request['db']['lang_req'], $request['db']['reason'], $begin_ts, $end_ts, $mystatus);
            $statement->execute();

            $_SESSION['success'] = vars('res_success');
            redirect($url_lang.$file_url);
        }
    }
    if (!isset($request['post']['submitted'])) {
        require_once($url_ftp . 'templates/top.php');

        $cip_form = new Form();
        $cip_form->initialize($url_lang . $file_url . 'Reservation/', 'submitted');
        echo '<h3>'.vars('personal_data').'</h3>';
        $cip_form->input_fixed(vars('nachname'), $userdata['lastname']);
        $cip_form->input_fixed(vars('vorname'), $userdata['firstname']);
        $cip_form->input_fixed(vars('email'), $userdata['contact_mail']);
        $cip_form->input_fixed(vars('username'), $userdata['username']);

        echo '<h3>'.vars('data').'</h3>';
        $cip_form->textarea('reason', $request['db']['reason'], $repair['reason'], null, 6, null, vars('cip_reason_help'));
        $cip_form->select('lang_req', $lang_options, $request['db']['lang_req'], $repair['lang_req'], 'col-sm-2', vars('cip_lang_help'));
        //$cip_form->input_date('request_start', $request['db']['request_start'], $repair['request_start']);
        //$cip_form->input_date('request_end', $request['db']['request_end'], $repair['request_end'],NULL,NULL,vars('cip_date_help'));
        $sel_dur = [1 => '1 Woche', 2 => '2 Wochen', 3 => '3 Wochen', 4 => '4 Wochen'];
        $cip_form->select('request_duration', $sel_dur, $request['db']['request_duration'], $repair['request_duration']);

        $cip_form->transact(vars('submit'), $url_lang.$file_url);

        require_once($url_ftp . 'templates/bottom.php');
    }
}
if (!isset($request['get']['reservation']) and !isset($request['get']['del'])) {
    $req_res = $db->query("SELECT * FROM cip__reservations r LEFT JOIN cip__bookings b ON r.id=b.res_id LEFT JOIN cip__computers c ON b.pc_id=c.id WHERE r.user_id='".$userdata['id']."' AND r.active ORDER BY r.request_start ASC");

    require_once($url_ftp.'templates/top.php');
    echo content(104);

    echo '<p></p>';
    echo '<h2>'.vars('booking').'</h2>';
    echo '<p><a href="'.$url_lang.$file_url.'Reservation" role="button" class="btn btn-primary">'.vars('request_booking').'</a></p>';

    echo '<table class="table table-bordered">';
    echo '<thead><tr><th>#</th><th>'.vars('request_start').'</th><th>Status</th><th>'.vars('comment').'</th><th>'.vars('action').'</th></tr></thead>';
    if ($req_res->num_rows == 0) {
        echo '<tr><td colspan="6">'.vars('no_bookings').'</td></tr>';
    }
    while ($res = $req_res->fetch_assoc()) {
        echo '<tr><td>'.$res['genid'].'</td><td>'.date('d.m.Y', strtotime((string) $res['request_start'])).'-'.date('d.m.Y', strtotime((string) $res['request_end'])).'</td><td>'.$status[$res['status']].'</td><td>'.$res['comment'].'</td><td>';
        if ($res['status'] == 1) {
            echo '<a href="'.$url_lang.$file_url.'loeschen/'.$res['genid'].'" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a>';
        }
        if ($res['status'] == 3 and (strtotime((string) $res['request_end']) > $time)) {
            echo 'PC: '.$res['url'];
        }
        echo '</td></tr>';
    }
    echo '</table>';
    require_once($url_ftp.'templates/bottom.php');
}
