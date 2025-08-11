<?php

global $ab_lang;

$msg = '<h2> Ihre Abschlussarbeit wurde benotet.</h2>
<h2>Your thesis has been graded.</h2>';

$msg .= content(154);

$msg .= '<table class="table table-bordered">';

$msg .= '<tr><td>Nachname/Family Name</td><td>'.$thesis_db['lastname'].'</td></tr>';
$msg .= '<tr><td>Vorname/Given Name</td><td>'.$thesis_db['firstname'].'</td></tr>';
$student_url = getStudentTUMOnlineURLViaThesis($thesis_db['matrikel'], $thesis_db['id']);
$msg .= '<tr><td>Matrikelnummer/Student ID</td><td>'.$student_url.'</td></tr>';
$msg .= '<tr><td>Art/Type </td><td>' .$ab_type_def[$thesis_db['type']]. '</td></tr>'.
    '<tr><td>Studiengang/Study Program </td><td>'. $study_type[$thesis_db['type']]. '</td></tr>'.
    '<tr><td>Titel Deutsch/Title German </td><td>'. $thesis_db['title_de']. '</td></tr>'.
    '<tr><td>Titel Englisch/Title English </td><td>'.$thesis_db['title_en'] . '</td></tr>'.
    '<tr><td>Sprache/Language</td><td>' . $ab_lang[$thesis_db['language']] . '</td></tr>'.
    '<tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($thesis_db['pruefer_1']);
if ($thesis_db['pruefer_2'] === $thesis_db['pruefer_1']) {
    $thesis_db['pruefer_2'] = null;
} elseif ($thesis_db['pruefer_2'] !== $thesis_db['pruefer_1'] && $thesis_db['pruefer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['pruefer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($thesis_db['betreuer']);
if ($thesis_db['betreuer_2'] === $thesis_db['betreuer']) {
    $thesis_db['betreuer_2'] = null;
} elseif ($thesis_db['betreuer_2'] !== $thesis_db['betreuer'] && $thesis_db['betreuer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['betreuer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Beginn der Arbeit/Begin of Thesis</td><td>' . $thesis_db['date_beginn']  . '</td></tr>
        <tr><td>Abgabedatum/Submission Date</td><td>' . $thesis_db['date_abgabe']  . '</td></tr>';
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
$grade_db_check = (isset($thesis_db['grade']) && $thesis_db['grade'] > 0) ? $thesis_db['grade'] : grade($thesis_db['grade_tumonline']);
$grade_presentation_db_check = (isset($thesis_db['grade_presentation']) && $thesis_db['grade_presentation'] > 0) ? $thesis_db['grade_presentation'] : grade($thesis_db['grade_presentation_tumonline']);
$msg .= '<tr><td>Note/Grade </td><td>'.$grade_db_check.'</td></tr>';

if (($graded_presentation[$thesis_db['type']])) {
    $msg .= '<tr><td>Note Präsentation / Presentation Grade </td><td>'.$grade_presentation_db_check.'</td></tr>';
}
$msg .= '</table>';

return $msg;
