<?php

/**
 * This file generates an email message for grade confirmation by the examiner.
 * It is intended to be included by another script and expects variables from that scope.
 *
 * @var array<string, mixed>      $ab             The thesis data array.
 * @var string|null               $date_abgabe_db The submission date as a 'Y-m-d' string.
 * @var array<string, mixed>      $request        The request data array, containing the final title and grade.
 * @var string                    $url            The application's base URL.
 * @var string                    $file_url       The relative URL for the current file context.
 * @var array<int, string>        $ab_lang        Language definitions (e.g., [1 => 'german', 2 => 'english']).
 * @var array<int|string, string> $ab_type_def    Thesis type definitions.
 * @var array<int|string, string> $study_type     Study program definitions.
 */

//global $ab_lang, $url, $file_url, $ab_type_def, $study_type, $request;
$grading_link = $url.$file_url.'?confirm_grade='.$ab['id'];
$date_beginn = "";
$date_abgabe_formatted = 'N/A';
try {
    $date_beginn = new DateTime($ab['date_beginn']);
} catch (Exception) {
}
if ($date_abgabe_db !== null) {
    try {
        $date_abgabe_formatted = (new DateTime($date_abgabe_db))->format('d.m.Y');
    } catch (Exception) {
    }
}

$msg = '<h2>Für die folgende Abschlussarbeit wurde eine Note eingetragen. Bitte überprüfen und bestätigen Sie die Note und den endgültigen Titel <a href= '.  $grading_link . '>hier</a></h2>';
$msg .= '<h2>A grade has been entered for the following thesis. Please review and confirm the grade and final title<a href= '.  $grading_link . '>here</a></h2>';

$msg .= '<table class="table table-bordered">';

$msg .= '<tr><td>Nachname/Family Name</td><td>'.$ab['lastname'].'</td></tr>';
$msg .= '<tr><td>Vorname/Given Name</td><td>'.$ab['firstname'].'</td></tr>';
$student_url = getStudentTUMOnlineURLViaThesis($ab['matrikel'], $ab['id']);
$msg .= '<tr><td>Matrikelnummer/Student ID</td><td>'.$student_url.'</td></tr>';
$msg .= '<tr><td>Art/Type </td><td>' .$ab_type_def[$ab['type']]. '</td></tr>'.
    '<tr><td>Studiengang/Study Program </td><td>'. $study_type[$ab['type']]. '</td></tr>'.
    '<tr><td>Titel Deutsch/Title German </td><td>'. $request['db']['title_de']. '</td></tr>'.
    '<tr><td>Titel Englisch/Title English </td><td>'.$request['db']['title_en'] . '</td></tr>'.
    '<tr><td>Sprache/Language</td><td>' . $ab_lang[$request['db']['language_thesis']] . '</td></tr>'.
    '<tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($ab['pruefer_1']);
if ($ab['pruefer_2'] === $ab['pruefer_1']) {
    $ab['pruefer_2'] = null;
} elseif ($ab['pruefer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($ab['pruefer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($ab['betreuer']);
if ($ab['betreuer_2'] === $ab['betreuer']) {
    $ab['betreuer_2'] = null;
} elseif ($ab['betreuer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']);
}
$date_beginn_formatted = 'N/A'; // Provide a default value
if ($date_beginn instanceof DateTime) {
    $date_beginn_formatted = $date_beginn->format('d.m.Y');
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Note/Grade </td><td>'.grade($request['db']['grade']).'</td></tr>
        <tr><td>Beginn der Arbeit/Begin of Thesis</td><td>' . $date_beginn_formatted . '</td></tr>
        <tr><td>Abgabedatum/Submission Date</td><td>' . $date_abgabe_formatted . '</td></tr>';
$msg .= '</table>';

return $msg;
