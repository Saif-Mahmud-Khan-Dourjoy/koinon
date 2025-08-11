<?php


/** @var array $thesis_db */
/** @var array $ab_type_def */
/** @var array $study_type_email */
/** @var array<string, string> $ab_lang */

$msg = '<h2>Folgende Abschlussarbeit wurde auf Antrag der/des Studierenden vorzeitig abgebrochen.</h2>';
$msg .= '<h2>The following thesis has been cancelled upon request of the student before completion.</h2>';

$msg .= '<table class="table table-bordered">
    <tr><td>Nachname/Family Name</td><td>' . $thesis_db['lastname'] . '</td></tr>
    <tr><td>Vorname/Given Name</td><td>' . $thesis_db['firstname'] . '</td></tr>
    <tr><td>Matrikelnummer/Student ID</td><td>' . $thesis_db['matrikel'] . '</td></tr>
    <tr><td>Art/Type </td><td>' . $ab_type_def[$thesis_db['type']] . '</td></tr>
    <tr><td>Studiengang/Study Program </td><td>' . $study_type_email[$thesis_db['type']] . '</td></tr>
    <tr><td>Vorläufiger Titel/Temporary Title </td><td>' . $thesis_db['title_temp'] . '</td></tr>
    <tr><td>Sprache/Language</td><td>' . $ab_lang[$thesis_db['language']] . '</td></tr>
    <tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($thesis_db['pruefer_1']);

if (!empty($thesis_db['pruefer_2']) && $thesis_db['pruefer_2'] !== $thesis_db['pruefer_1']) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['pruefer_2']);
}
$msg .= '</td></tr>';

$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($thesis_db['betreuer']);
if (!empty($thesis_db['betreuer_2']) && $thesis_db['betreuer_2'] !== $thesis_db['betreuer']) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['betreuer_2']);
}
$msg .= '</td></tr></table>';

return $msg;
