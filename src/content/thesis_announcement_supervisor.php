<?php

/**
 * This file is a template for generating an email message.
 * It expects a set of variables to be defined in its scope.
 *
 * @var DateTimeZone|null    $tz The timezone object.
 * @var array<string, mixed> $request The request data array (e.g., ['db' => [...], 'post' => [...] ]).
 * @var array<string, string> $userdata The user data of the logged-in supervisor/admin (e.g., ['org_name' => '...']).
 * @var array<int|string, string> $ab_type_def Array of thesis type definitions.
 * @var array<int|string, string> $study_type Array of study program names.
 * @var array<string, string> $student_found The data array for the student (e.g., ['lastname' => '...', 'firstname' => '...']).
 * @var array<string, mixed> $supervisor_data Data for the primary supervisor (e.g., ['id' => '...']).
 * @var array<string, mixed>|null $supervisor_data_2 Data for the secondary supervisor.
 * @var array<int, string>   $ab_lang Array of language names, indexed by number.
 * @var string               $student_url The student's profile URL.
 * @var string               $date_beginn The start date of the thesis (e.g., 'Y-m-d').
 * @var string               $date_end The due date of the thesis (e.g., 'Y-m-d').
 * @var bool|int             $external_uni Flag for external university cooperation.
 * @var string|null          $request_pruefer_2 The name of the second examiner.
 * @var bool|int             $cooperative Flag for company cooperation.
 * @var string|null          $log_data_comp_sup_name Name of the company supervisor.
 * @var string|null          $log_data_comp_sup_mail Email of the company supervisor.
 * @var string|null          $log_data_ext_sup_mail Email of the external university supervisor.
 */

$date_end_DT = new DateTime($date_end);
$date_begin = new DateTime($date_beginn);
$language = $request['post']['language'] ?? 0;


$msg = '<h2>Die folgende Abschlussarbeit wurde mit Ihnen als Betreuer und/oder Prüfer angemeldet.</h2>
    <h2>The following thesis has been registered with you as supervisor and/or examiner.</h2>'
;
$msg .= content(150);

$msg .= '<table class="table table-bordered">
        <tr><td class="col-xs-3">Nachname/Family Name</td><td>' . $student_found['lastname'] . '</td></tr>
        <tr><td class="col-xs-3">Vorname/Given Name</td><td>' . $student_found['firstname'] . '</td></tr>
        <tr><td class="col-xs-3">Matrikelnummer/Student ID</td><td>' . $student_url . '</td></tr>
        <tr><td class="col-xs-3">Art/Type</td><td>' . $ab_type_def[$request['db']['type']] . '</td></tr>
        <tr><td class="col-xs-3">Studiengang/Study Program</td><td>' . $study_type[$request['db']['type']] . '</td></tr>
        <tr><td class="col-xs-3">Vorläufiger Titel/Temporary Title</td><td>' . $request['db']['title_temp'] . '</td></tr>
        <tr><td class="col-xs-3">Sprache/Language</td><td>' . $ab_lang[$language]. '</td></tr>
        <tr><td class="col-xs-3">Lehrstuhl/Chair</td><td>' . $userdata['org_name'] . '</td></tr>
        <tr><td>Betreuer*in/Supervisor(s)</td><td>' .($supervisor_data ? getFullNameByUsername($supervisor_data['id']) : getFullNameByUsername($userdata['username']));
if ($supervisor_data_2) {
    $msg .= '; ' . getFullNameByUsername($supervisor_data_2['id']);
}
$msg .= '
        </td></tr>
	    <tr><td>Prüfer*in/Examiner(s)</td><td>'.getFullNameByUsername($request['db']['pruefer_1']);
if (!empty($request_pruefer_2)) {
    $msg .= '; '.getFullNameByUsername($request_pruefer_2);
}
$msg .= '</td></tr>
	    <tr><td>Beginn der Arbeit/Begin of Thesis</td><td>' . $date_begin->format('d.m.Y') . '</td></tr>
	    <tr><td>Abgabefrist/Due Date </td><td>' . $date_end_DT->format('d.m.Y') . '</td></tr>';
if ($cooperative == 1) {
    $msg .= '<tr><td>Kooperation (Unternehmen)/Cooperation (Company) </td><td>' . $request['db']['comp_name'] . '</td></tr>';

    if (!empty($log_data_comp_sup_name)) {
        $msg .= '<tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $request['db']['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($log_data_comp_sup_mail)) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $request['db']['comp_sup_mail'] . '</td></tr>';
    }
}
if ($external_uni == 1) {
    $msg .= '<tr><td>Kooperation (Externe Universität)/Cooperation (external University) </td><td>' . $request['db']['ext_uni_name'] . '</td></tr>
           <tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $request['db']['ext_sup_name'] . '</td></tr>';
    if (!empty($log_data_ext_sup_mail)) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $request['db']['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '</table>';

return $msg;
