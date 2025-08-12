<?php

/**
 * This file generates an email message for a comment on a thesis extension request.
 * It is intended to be included by another script and expects variables from that scope.
 *
 * @var array<string, mixed>      $ab               The main thesis data array.
 * @var array<string, mixed>      $userdata         The data for the user writing the comment.
 * @var array<string, mixed>      $request          The request data array, containing the comment.
 * @var string                    $url_lang         The language-specific base URL.
 * @var array<int|string, int>    $ab_type_duration Array mapping thesis type to its duration.
 * @var array<int|string, string> $ab_duration_unit Array mapping thesis type to its duration unit.
 * @var array<int|string, string> $ab_type_def      Array of thesis type definitions.
 * @var array<int|string, string> $study_type       Array of study program definitions.
 */

//global $userdata, $request, $url_lang, $ab_type_duration, $ab_duration_unit, $ab_type_def, $study_type;
$date_beginn = "";
$date_end = "";
$date_beginn_formatted = 'N/A';
$date_end_formatted = 'N/A';
try {
    $date_beginn = new DateTime($ab['date_beginn']);
    $date_beginn_obj = new DateTime($ab['date_beginn']);
    $date_beginn_formatted = $date_beginn_obj->format('d.m.Y');
} catch (Exception) {
}
//$date_end = modify_date_regulations($date_beginn, $this->ab_type_duration[$ab['type']], $this->ab_duration_unit[$ab['type']]);
$date_end = modify_date_regulations($date_beginn, $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);

$student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id']);
$msg = '<h1>Kommentar auf Antrag auf Verlängerung der Bearbeitungszeit</h1>
<table class="table table-bordered">
    <tr><td>Kommentar von/Comment From: </td><td>' . $userdata['lastname'] . ', ' . $userdata['firstname'] . '</td></tr>
    <tr><td>Kommentar/Comment: </td><td>' . $request['db']['comment'] . '</td></tr>
    <tr><td>Nachname/Family Name: </td><td>' . $ab['lastname'] . '</td></tr>
    <tr><td>Vorname/Given Name: </td><td>' . $ab['firstname'] . '</td></tr>
    <tr><td>Matrikelnummer/Student ID: </td><td>' . $student_url . '</td></tr>
    <tr><td>Kommentar/Comment: </td><td>' . $ab['verlaengerung_begruendung'] . '</td></tr>
    <tr><td>Art/Type: </td><td>' . $ab_type_def[$ab['type']] . '</td></tr>
    <tr><td>Studiengang/Study Program: </td><td>' . $study_type[$ab['type']] . '</td></tr>
    <tr><td>Vorläufiger Titel/Temporary Title: </td><td>' . $ab['title_temp'] . '</td></tr>
    <tr><td>Prüfer*in/Examiner(s): </td><td>' . getFullNameByUsername($ab['pruefer_1']);

if (!empty($ab['pruefer_2']) && $ab['pruefer_2'] !== $ab['pruefer_1']) {
    $msg .= '; ' . getFullNameByUsername($ab['pruefer_2']);
}

$msg .= '</td></tr>
    <tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($ab['betreuer']);

if (!empty($ab['betreuer_2']) && $ab['betreuer_2'] !== $ab['betreuer']) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']);
}

$msg .= '</td></tr>
    <tr><td>Beginn der Arbeit/Begin of Thesis: </td><td>' . $date_beginn_formatted . '</td></tr>
    <tr><td>Abgabefrist/Due date: </td><td>' . $date_end->format('d.m.Y') . '</td></tr>';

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
$msg .= '<tr><td>Antrag ansehen: :</td><td><a href="' . $url_lang . 'Theses/Verwaltung/Details/' . $ab['id'] . '">Details</a></td></tr>
</table>';

return $msg;
