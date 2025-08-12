<?php

/**
 * This file is a template for generating an email message about a rejected thesis extension.
 * It expects a set of variables to be defined in its scope.
 *
 * @var array<string, mixed>      $ab The main thesis data array, fetched from the database.
 * @var array<int|string, string> $ab_type_def Array of thesis type definitions.
 * @var array<int|string, int>    $ab_type_duration Array mapping thesis type to its duration.
 * @var array<int|string, string> $ab_duration_unit Array mapping thesis type to its duration unit (e.g., 'month').
 * @var array<int|string, string> $study_type_email Array of study program email names.
 */

$date_beginn = new DateTime($ab['date_beginn']);
// Assuming modify_date_regulations returns a DateTime object
$date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);
if ($ab['verlaengerung_final'] != null) {
    $date_end = new DateTIme($ab['verlaengerung_final']);
}
$msg = content(152) . ' 
<table class="table table-bordered">
    <tr><td>Nachname/Family Name</td><td>' . $ab['lastname'] . '</td></tr>
    <tr><td>Vorname/Given Name</td><td>' . $ab['firstname'] . '</td></tr>
    <tr><td>Matrikelnummer/Student ID</td><td>' . $ab['matrikel'] . '</td></tr>
    <tr><td>Art/Type </td><td>' . $ab_type_def[$ab['type']] . '</td></tr>
    <tr><td>Studiengang/Study Program</td><td>' . $study_type_email[$ab['type']] . '</td></tr>
    <tr><td>Vorläufiger Titel/Temporary Title</td><td>' . $ab['title_temp'] . '</td></tr>
    <tr><td>Prüfer*in/Examiner(s)</td><td>' . getFullNameByUsername($ab['pruefer_1']);

if (!empty($ab['pruefer_2']) && $ab['pruefer_2'] !== $ab['pruefer_1']) {
    $msg .= '; ' . getFullNameByUsername($ab['pruefer_2']);
}
$msg .= '</td></tr>';

$msg .= '<tr><td>Betreuer*in/Supervisor(s)</td><td>' . getFullNameByUsername($ab['betreuer']);
if (!empty($ab['betreuer_2']) && $ab['betreuer_2'] !== $ab['betreuer']) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']);
}
$msg .= '</td></tr>
    <tr><td>Beginn der Arbeit/Begin of Thesis</td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>
    <tr><td>Abgabefrist/Due date</td><td>' . $date_end->format('d.m.Y') . '</td></tr>';
if ($ab['cooperative'] == 1) {
    $msg .= '<tr><td>Kooperation (Unternehmen)/Cooperation (Company) </td><td>' . $ab['company_name'] . '</td></tr>';

    if (!empty($ab['comp_sup_name'])) {
        $msg .= '<tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $ab['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($ab['comp_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $ab['comp_sup_mail'] . '</td></tr>';
    }
}
if ($ab['external_uni'] == 1) {
    $msg .= '<tr><td>Kooperation (Externe Universität)/Cooperation (external University) </td><td>' . $ab['ext_uni_name'] . '</td></tr>
           <tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $ab['ext_sup_name'] . '</td></tr>';
    if (!empty($ab['ext_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $ab['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '</table>';

return $msg;
