<?php

use App\controllers\thesis\ThesisStudentController;

/** @var mixed[] $thesis_db
 * @var ThesisStudentController $controller
 * @var mixed[] $config
 * @var DateTime $date_submission
 * @var String $SnSLink
 */

$adjusted_due_date = empty($thesis_db['verlaengerung_final']) ? new DateTime($thesis_db['date_end']) : new DateTime($thesis_db['verlaengerung_final']);
$adjusted_due_date2 = $adjusted_due_date->format('d.m.Y');
$begin_date = new DateTime($thesis_db['date_beginn']);
$begin_date2 = $begin_date->format('d.m.Y');
$date_submission2 = new DateTime($date_submission);
$date_submission_final = $date_submission2->format('d.m.Y');
$ab_lang = [0 => vars('not_defined'), 1 => vars('german'), 2 => vars('english')];
//$thesis_db['additional_data_link']

$msg = '<h2>Folgende Abschlussarbeit wurde im ' .$config['title']. ' hochgeladen und damit abgegeben. Bitte tragen Sie die Bewertung <a href = '.$controller->url_lang.$controller->file_url.'>hier</a> ein</h2>
        <h2>The following thesis has been submitted by uploading the written report in  ' .$config['title']. '. Please enter the assessment <a href = '.$controller->url_lang.$controller->file_url.'>here</a></h2>
    <table class="table table-bordered">
    <tr><td>Nachname/Family Name</td><td>' . $thesis_db['lastname'] . '</td></tr>
    <tr><td>Vorname/Given Name</td><td>' . $thesis_db['firstname'] . '</td></tr>
    <tr><td>Matrikelnummer/Student ID</td><td>' . $thesis_db['matrikel'] . '</td></tr>
    <tr><td>Art/Type </td><td>' . $controller->ab_type_def[$thesis_db['type']] . '</td></tr>
    <tr><td>Studiengang/Study Program</td><td>' . $controller->study_type[$thesis_db['type']] . '</td></tr>
    <tr><td>Titel Deutsch/Title German</td><td>' . $thesis_db['title_de']  . '</td></tr>
    <tr><td>Titel Englisch/Title English</td><td>' . $thesis_db['title_en']  . '</td></tr>
    <tr><td>Sprache/Language</td><td>' . $ab_lang[$thesis_db['language']]. '</td></tr>
    <tr><td>Sync+Share URL (Optional)</td><td>' . ($SnSLink). '</td></tr>
    <tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($thesis_db['pruefer_1']);
if ($thesis_db['pruefer_2'] === $thesis_db['pruefer_1']) {
    $thesis_db['pruefer_2'] = null;
} elseif ($thesis_db['pruefer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['pruefer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($thesis_db['betreuer']);
if ($thesis_db['betreuer_2'] === $thesis_db['betreuer']) {
    $thesis_db['betreuer_2'] = null;
} elseif ($thesis_db['betreuer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['betreuer_2']);
}

$msg .= '</td></tr>';
$msg .= '<tr><td>Beginn der Arbeit/Begin of Thesis</td><td>' . $begin_date2  . '</td></tr>
        <tr><td>Abgabefrist/Due Date</td><td>' . $adjusted_due_date2 . '</td></tr>
        <tr><td>Abgabedatum/Submission Date</td><td>' . $date_submission_final . '</td></tr>';

if ($thesis_db['cooperative'] == 1) {
    $msg .= '<tr><td>Kooperation (Unternehmen)/Cooperation (Company) </td><td>' . $thesis_db['company_name'] . '</td></tr>';

    if (!empty($thesis_db['comp_sup_name'])) {
        $msg .= '<tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $thesis_db['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($thesis_db['comp_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' .$thesis_db['comp_sup_mail'] . '</td></tr>';
    }
}
if ($thesis_db['external_uni'] == 1) {
    $msg .= '<tr><td>Kooperation (Externe Universität)/Cooperation (external University) </td><td>' .$thesis_db['ext_uni_name'] . '</td></tr>
           <tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' .$thesis_db['ext_sup_name'] . '</td></tr>';
    if (!empty($thesis_db['ext_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $thesis_db['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '</table>';
return $msg;
