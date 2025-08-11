<?php

//
//$msg = '<h2>Der Antrag des Studierenden, diese Abschlussarbeit vor der Fertigstellung abzubrechen, wurde abgelehnt.</h2>';
//$msg .= '<h2>The student\'s request to cancel this thesis before completion was denied.</h2>';
//$msg .= content(153);
//$msg .= '<table class="table table-bordered">
//    <tr><td>Nachname/Family Name</td><td>' . $thesis_db['lastname'] . '</td></tr>
//    <tr><td>Vorname/Given Name</td><td>' . $thesis_db['firstname'] . '</td></tr>
//    <tr><td>Matrikelnummer/Student ID</td><td>' . $thesis_db['matrikel'] . '</td></tr>
//    <tr><td>Art/Type </td><td>' . $ab_type_def[$thesis_db['type']] . '</td></tr>
//    <tr><td>Studiengang/Study Program </td><td>' . $study_type_email[$thesis_db['type']] . '</td></tr>
//    <tr><td>Vorläufiger Titel/Temporary Title </td><td>' . $thesis_db['title_temp'] . '</td></tr>
//    <tr><td>Sprache/Language</td><td>' . $ab_lang[$thesis_db['language']] . '</td></tr>
//    <tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($thesis_db['pruefer_1']);
//
//if (!empty($thesis_db['pruefer_2']) && $thesis_db['pruefer_2'] !== $thesis_db['pruefer_1']) {
//    $msg .= '; ' . getFullNameByUsername($thesis_db['pruefer_2']);
//}
//$msg .= '</td></tr>';
//
//$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($thesis_db['betreuer']);
//if (!empty($thesis_db['betreuer_2']) && $thesis_db['betreuer_2'] !== $thesis_db['betreuer']) {
//    $msg .= '; ' . getFullNameByUsername($thesis_db['betreuer_2']);
//}
//$msg .= '</td></tr></table>';
//
//return $msg;
global $thesis_db, $ab_type_def, $study_type_email, $ab_lang;

if (!isset($thesis_db) || !is_array($thesis_db)) {
    return 'No thesis data';
}


$msg = '<h2>Der Antrag des Studierenden, diese Abschlussarbeit vor der Fertigstellung abzubrechen, wurde abgelehnt.</h2>';
$msg .= '<h2>The student\'s request to cancel this thesis before completion was denied.</h2>';
$msg .= content(153);
$msg .= '<table class="table table-bordered">

    <tr><td>Nachname/Family Name</td><td>' . ($thesis_db['lastname'] ?? '') . '</td></tr>
    <tr><td>Vorname/Given Name</td><td>' . ($thesis_db['firstname'] ?? '') . '</td></tr>
    <tr><td>Matrikelnummer/Student ID</td><td>' . ($thesis_db['matrikel'] ?? '') . '</td></tr>
    <tr><td>Art/Type </td><td>' . ($ab_type_def[$thesis_db['type']] ?? '') . '</td></tr>
    <tr><td>Studiengang/Study Program </td><td>' . ($study_type_email[$thesis_db['type']] ?? '') . '</td></tr>
    <tr><td>Vorläufiger Titel/Temporary Title </td><td>' . ($thesis_db['title_temp'] ?? '') . '</td></tr>
    <tr><td>Sprache/Language</td><td>' . ($ab_lang[$thesis_db['language']] ?? '') . '</td></tr>
    <tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($thesis_db['pruefer_1'] ?? '');

if (!empty($thesis_db['pruefer_2']) && $thesis_db['pruefer_2'] !== $thesis_db['pruefer_1']) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['pruefer_2']);
}
$msg .= '</td></tr>';

$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($thesis_db['betreuer'] ?? '');
if (!empty($thesis_db['betreuer_2']) && $thesis_db['betreuer_2'] !== $thesis_db['betreuer']) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['betreuer_2']);
}
$msg .= '</td></tr></table>';

return $msg;

/*
 * Folgende Abschlussarbeit wurde auf Antrag der/des Studierenden vorzeitig abgebrochen.
The following thesis has been cancelled upon request of the student before completion.
Nachname/Family Name XY
Vorname/Given Name XY
Matrikelnummer/Student ID XY
Art/Type XY --> = Master/Bachelor's Thesis
Studiengang/Study Program XY
Vorläufiger Titel/Temporary Title XY
Prüfer*in/Examiner(s) XY
Betreuer*in/Supervisor(s) XY
 */
