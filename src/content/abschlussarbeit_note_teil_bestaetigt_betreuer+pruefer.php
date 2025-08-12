<?php

global $ab_lang, $url,$file_url;

$grading_link = $url.$file_url.'?confirm_grade='.$request['db']['confirm_grade'];

$msg = '<h2>Für die folgende Abschlussarbeit wurde eine neue Note eingetragen. Bitte überprüfen und bestätigen Sie die neue Note und den endgültigen Titel <a href= '.  $grading_link . '>hier</a></h2>';
$msg .= '<h2>A new grade has been entered for the following thesis. Please review and confirm the new grade and final title  <a href= '.  $grading_link . '>here</a></h2>';

$msg .= '<table class="table table-bordered">';


$msg .= '<tr><td>Nachname/Family Name</td><td>'.$thesis_db['lastname'].'</td></tr>';
$msg .= '<tr><td>Vorname/Given Name</td><td>'.$thesis_db['firstname'].'</td></tr>';
$student_url = getStudentTUMOnlineURLViaThesis($thesis_db['matrikel'], $thesis_db['id']);
$msg .= '<tr><td>Matrikelnummer/Student ID</td><td>'.$student_url.'</td></tr>';
$msg .= '<tr><td>Art/Type </td><td>' .$ab_type_def[$thesis_db['type']]. '</td></tr>';
$msg .=
    '<tr><td>Studiengang/Study Program </td><td>'. $study_type[$thesis_db['type']]. '</td></tr>'.
    '<tr><td>Titel Deutsch/Title German </td><td>'.$thesis_db['title_de'] . '</td></tr>'.
    '<tr><td>Titel Englisch/Title English </td><td>'.$thesis_db['title_en'] . '</td></tr>'.
    '<tr><td>Sprache/Language</td><td>' . $ab_lang[$thesis_db['language']]  . '</td></tr>'.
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

$msg .= '<tr><td>Neue Note/ New Grade</td>'.'<td><b>'.grade($new_grade).'</b></td>'.'</tr>';
$msg .= '</table>';

return $msg;
