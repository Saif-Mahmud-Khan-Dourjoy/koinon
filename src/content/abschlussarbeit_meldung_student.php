<?php

$language = $request['post']['language'] ?? 0;
$date_end_DT = new DateTime($date_end);
$date_begin = new DateTime($date_beginn);

// ISSUE 37:Thesis: Email - After the chair registered the thesis in Koinon

#$date_end_DT = new DateTime($log_data['date_end']);
#$date_end_DT->format('d.m.Y');
$msg = '
<p><i> {English Version Below} </i></p>
<h1 style="margin-top: 50px;">Meldung einer Abschlussarbeit</h1>
<h2>' . $ab_type_def[$request['db']['type']] . ' im Studiengang ' . $study_type[$request['db']['type']] . '</h2>
<table class="table table-bordered">
	<tr><td class="col-xs-3">' . vars('lastname', 'de') . '</td><td>' . $student_found['lastname'] . '</td></tr>
	<tr><td>' . vars('firstname', 'de') . '</td><td>' . $student_found['firstname'] . '</td></tr>
	<tr><td>' . vars('matrikel', 'de') . '</td><td>' . $student_found['matrikel'] . '</td></tr>
	<tr><td class="col-xs-3">' . vars('title_temp', 'de') . '</td><td>' . $request['db']['title_temp'] . '</td></tr>
	<tr><td class="col-xs-3">Sprache </td><td>' . $ab_lang[$language] . '</td></tr>
	<tr><td class="col-xs-3">' . vars('examiner', 'de') . '</td><td>' . getFullNameByUsername($request['db']['pruefer_1']);
if ($request_pruefer_2 !== $request['db']['pruefer_1'] && $request_pruefer_2 != null) {
    $msg .= '; ' . getFullNameByUsername($request_pruefer_2);
}
$msg .= '
	</td></tr>
	<tr><td>' . vars('betreuer_arbeit', 'de') . '</td><td>' .($supervisor_data ? getFullNameByUsername($supervisor_data['id']) : getFullNameByUsername($userdata['username']));
if ($supervisor_data_2) {
    $msg .= '; ' . getFullNameByUsername($supervisor_data_2['id']);
}

$msg .= '
	</td></tr>
	<tr><td>' . vars('date_beginn', 'de') . '</td><td>' . $date_begin->format('d.m.Y') . '</td></tr>
	<tr><td>' . vars('date_due', 'de') . '</td><td>' . $date_end_DT->format('d.m.Y'). '</td></tr>';
if ($cooperative == 1) {
    $msg .= '<tr><td>' . vars('coop_p', 'de') . '</td><td>' . $request['db']['comp_name'] . '</td></tr>';

    if (!empty($log_data_comp_sup_name)) {
        $msg .= '<tr><td>' . vars('comp_sup_name', 'de') . '</td><td>' . $request['db']['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($log_data_comp_sup_mail)) {
        $msg .= '<tr><td>' . vars('comp_sup_mail', 'de') . '</td><td>' .$request['db']['comp_sup_mail'] . '</td></tr>';
    }
}
if ($external_uni == 1) {
    $msg .= '<tr><td>' . vars('comp_sup_name', 'de') . '</td><td>' . $request['db']['ext_uni_name'] . '</td></tr>
           <tr><td>' . vars('ext_sup_name', 'de') . ' </td><td>' .$request['db']['ext_sup_name'] . '</td></tr>';
    if (!empty($log_data_ext_sup_mail)) {
        $msg .= '<tr><td>' . vars('ext_sup_mail', 'de') . '</td><td>' . $request['db']['ext_sup_mail'] . '</td></tr>';
    }
}

$msg .= '</table>
' . content(95, 'de') . '
<h2><a href="'.$url_lang . 'Theses/">Bitte hier bestätigen</a></h2>

<hr>
<h1 style="margin-top: 50px;">Reporting a Thesis</h1>
<h2>' . $ab_type_def[$request['db']['type']] . ' in the study program ' . $study_type[$request['db']['type']] . '</h2>
<table class="table table-bordered">
	<tr><td class="col-xs-3">' . vars('lastname', 'en') . '</td><td>' . $student_found['lastname'] . '</td></tr>
	<tr><td>' . vars('firstname', 'en') . '</td><td>' . $student_found['firstname'] . '</td></tr>
	<tr><td>' . vars('matrikel', 'en') . '</td><td>' . $student_found['matrikel'] . '</td></tr>
	<tr><td class="col-xs-3">' . vars('title_temp', 'en') . '</td><td>' . $request['db']['title_temp'] . '</td></tr>
	<tr><td class="col-xs-3">Language </td><td>' . $ab_lang[$language] . '</td></tr>
	<tr><td class="col-xs-3">' . vars('examiner', 'en') . '</td><td>' .  getFullNameByUsername($request['db']['pruefer_1']);
if ($request_pruefer_2 !== $request['db']['pruefer_1'] && $request_pruefer_2 != null) {
    $msg .= '; ' . getFullNameByUsername($request_pruefer_2);
}
$msg .= '
	</td></tr>
    <tr><td>' . vars('betreuer_arbeit', 'en') . '</td><td>' .($supervisor_data ? getFullNameByUsername($supervisor_data['id']) : getFullNameByUsername($userdata['username']));
if ($supervisor_data_2) {
    $msg .= '; ' . getFullNameByUsername($supervisor_data_2['id']);
}
$msg .= '
	</td></tr>
	<tr><td>' . vars('date_beginn', 'en') . '</td><td>' . $date_begin->format('d.m.Y') . '</td></tr>
	<tr><td>' . vars('date_due', 'en') . '</td><td>' .  $date_end_DT->format('d.m.Y'). '</td></tr>';

if ($cooperative == 1) {
    $msg .= '<tr><td>' . vars('coop_p', 'en') . '</td><td>' . $request['db']['comp_name'] . '</td></tr>';

    if (!empty($log_data_comp_sup_name)) {
        $msg .= '<tr><td>' . vars('comp_sup_name', 'en') . '</td><td>' . $request['db']['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($log_data_comp_sup_mail)) {
        $msg .= '<tr><td>' . vars('comp_sup_mail', 'en') . '</td><td>' .$request['db']['comp_sup_mail'] . '</td></tr>';
    }
}
if ($external_uni == 1) {
    $msg .= '<tr><td>' . vars('comp_sup_name', 'en') . '</td><td>' . $request['db']['ext_uni_name'] . '</td></tr>
           <tr><td>' . vars('ext_sup_name', 'en') . ' </td><td>' .$request['db']['ext_sup_name'] . '</td></tr>';
    if (!is_null($log_data_ext_sup_mail)) {
        $msg .= '<tr><td>' . vars('ext_sup_mail', 'en') . '</td><td>' . $request['db']['ext_sup_mail'] . '</td></tr>';
    }
}


$msg .= '</table>
' . content(95, 'en') . '
<h2><a href="'.$url_lang.'Theses/">Please confirm here</a></h2>

';

return $msg;
