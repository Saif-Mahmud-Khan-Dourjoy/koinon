<?php

/**
 * This file generates an email message to remind students of an approaching thesis deadline.
 * It is intended to be included by another script and expects variables from that scope.
 *
 * @var array<string, mixed>      $ab          The main thesis data array.
 * @var array<int|string, string> $studiengang Array of study program definitions.
 * @var array<int|string, string> $chair       Array of chair definitions.
 * @var DateTime                  $date_beginn The start date of the thesis.
 * @var DateTime                  $date_final  The final due date of the thesis.
 * @var array<int|string, string> $ab_type_def Array of thesis type definitions.
 * @var array<string, mixed>|null $request     The request data array (only needed for cooperative theses).
 */

//global $studiengang, $chair, $date_beginn, $date_final, $ab, $ab_type_def;
$language_de = '';
$language_en = '';
if ($ab['language'] == 1) {
    $language_de = 'Deutsch';
    $language_en = 'German';
} elseif ($ab['language'] == 2) {
    $language_de =  'Englisch';
    $language_en =  'English';
} elseif ($ab['language'] == 0) {
    $language_de = 'Noch nicht definiert';
    $language_en = 'Not yet defined';
}

$msg = '
<p><i> {English Version Below} </i></p>
<h1 style="margin-top: 50px;">Für die folgende Abschlussarbeit rückt der Abgabetermin immer näher: </h1>
<h3>Student</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('lastname', 'de') . '</td><td><b>' . $ab['lastname'] . '</td></tr>
    <tr><td>' . vars('firstname', 'de') . '</td><td><b>' . $ab['firstname'] . '</td></tr>
    <tr><td>' . vars('matrikel', 'de') . '</td><td><b>' . $ab['matrikel'] . '</td></tr>
</table>
<h3>Arbeit</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('title_temp', 'de') . '</td><td><b>' . $ab['title_temp'] . '</td></tr>
    <tr><td class="col-xs-3">Sprache </td><td>' . $language_de . '</td></tr>
    <tr><td>' . vars('type', 'de') . '</td><td><b>' . $ab_type_def[$ab['type']] . '</td></tr>
    <tr><td>' . vars('studiengang', 'de') . '</td><td><b>' . $studiengang[$ab['type']] . '</td></tr>
    <tr><td>' . vars('chair', 'de') . '</td><td><b>' . htmlspecialchars_decode((string) $chair[$ab['lehrstuhl']]) . '</td></tr>
    <tr><td>' . vars('betreuer_arbeit', 'de') . '</td><td><b>' . getFullNameByUsername($ab['betreuer']);
if (!empty($ab['betreuer_2'])) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>'. vars('examiner', 'de') . '</td><td><b>' .getFullNameByUsername($ab['pruefer_1']);
if (!empty($ab['pruefer_2'])) {
    $msg .= '; '.getFullNameByUsername($ab['pruefer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>' . vars('date_beginn', 'de') . '</td><td><b>' . $date_beginn->format('d.m.Y') . '</td></tr>
            <tr><td>' . vars('date_due', 'de') . '</td><td><b>' . $date_final->format('d.m.Y') . '</td></tr>';
if ($ab['cooperative'] == 1 && isset($request['db'])) {
    $msg .= '<tr><td>' . vars('coop_p', 'de') . '</td><td>' . $request['db']['company_name'] . '</td></tr>';

    if (!empty($ab['comp_sup_name'])) {
        $msg .= '<tr><td>' . vars('comp_sup_name', 'de') . '</td><td>' . $request['db']['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($ab['comp_sup_mail'])) {
        $msg .= '<tr><td>' . vars('comp_sup_mail', 'de') . '</td><td>' .$request['db']['comp_sup_mail'] . '</td></tr>';
    }
}
if ($ab['external_uni'] == 1 && isset($request['db'])) {
    $msg .= '<tr><td>' . vars('comp_sup_name', 'de') . '</td><td>' . $request['db']['ext_uni_name'] . '</td></tr>
           <tr><td>' . vars('ext_sup_name', 'de') . ' </td><td>' .$request['db']['ext_sup_name'] . '</td></tr>';
    if (!empty($ab['ext_sup_mail'])) {
        $msg .= '<tr><td>' . vars('ext_sup_mail', 'de') . '</td><td>' . $request['db']['ext_sup_mail'] . '</td></tr>';
    }
}

$msg .= '</table>
<h1 style="margin-top: 50px;">For the following thesis, the Deadline is approaching: </h1>
<h3>Student</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('lastname', 'en') . ':</td><td><b>' . $ab['lastname'] . '</td></tr>
    <tr><td>' . vars('firstname', 'en') . '</td><td><b>' . $ab['firstname'] . '</td></tr>
    <tr><td>' . vars('matrikel', 'en') . '</td><td><b>' . $ab['matrikel'] . '</td></tr>
</table>
<h3>' . vars('work', 'en') . '</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('title_temp', 'en') . '</td><td><b>' . $ab['title_temp'] . '</td></tr>
    <tr><td class="col-xs-3">Language </td><td>' . $language_en . '</td></tr>
    <tr><td>' . vars('type', 'en') . '</td><td><b>' . $ab_type_def[$ab['type']] . '</td></tr>
    <tr><td>' . vars('studiengang', 'en') . '</td><td><b>' . $studiengang[$ab['type']] . '</td></tr>
    <tr><td>' . vars('chair', 'en') . '</td><td><b>' . htmlspecialchars_decode((string) $chair[$ab['lehrstuhl']]) . '</td></tr>
    <tr><td>' . vars('betreuer_arbeit', 'en') . '</td><td><b>' . getFullNameByUsername($ab['betreuer']);
if (!empty($ab['betreuer_2'])) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']) . '</tr>';
}
$msg .= '</td></tr>';
$msg .= '<tr><td>' . vars('examiner', 'en') . '</td><td><b>' . getFullNameByUsername($ab['pruefer_1']);
if (!empty($ab['pruefer_2'])) {
    $msg .= '; '.getFullNameByUsername($ab['pruefer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>' . vars('date_beginn', 'en') . '</td><td><b>' . $date_beginn->format('d.m.Y') . '</td></tr>
        <tr><td>' . vars('date_due', 'en') . '</td><td><b>' . $date_final->format('d.m.Y') . '</td></tr>';
if ($ab['cooperative'] == 1 && isset($request['db'])) {
    $msg .= '<tr><td>' . vars('coop_p', 'en') . '</td><td>' . $request['db']['company_name'] . '</td></tr>';

    if (!empty($ab['comp_sup_name'])) {
        $msg .= '<tr><td>' . vars('comp_sup_name', 'en') . '</td><td>' . $request['db']['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($ab['comp_sup_mail'])) {
        $msg .= '<tr><td>' . vars('comp_sup_mail', 'en') . '</td><td>' .$request['db']['comp_sup_mail'] . '</td></tr>';
    }
}
if ($ab['external_uni'] == 1 && isset($request['db'])) {
    $msg .= '<tr><td>' . vars('comp_sup_name', 'en') . '</td><td>' . $request['db']['ext_uni_name'] . '</td></tr>
           <tr><td>' . vars('ext_sup_name', 'en') . ' </td><td>' .$request['db']['ext_sup_name'] . '</td></tr>';
    if (!empty($ab['ext_sup_mail'])) {
        $msg .= '<tr><td>' . vars('ext_sup_mail', 'en') . '</td><td>' . $request['db']['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '</table>';

return $msg;
