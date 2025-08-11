<?php

global $ab,$ab_type_def,$ab_lang,$study_type_email, $date_end;
/** @var ThesisGradingController $this */

$date_beginn = null;
$date_beginn = new DateTime($ab['date_beginn']);
$date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($ab['date_beginn'], $this->ab_type_duration[$ab['type']], $this->ab_duration_unit[$ab['type']]);

$msg = '<h2>Die Anmeldung folgender Abschlussarbeit wurde vom zuständigen Prüfungsausschuss genehmigt. </h2>
<h2>The application for the following thesis has been approved by the responsible examination board.</h2>
' . content(151);

$msg .= '
<table class="table table-bordered">
<tr><td>Nachname/Family Name </td><td>'. $ab['lastname'] . '</td></tr>'.
'<tr><td>Vorname/Given Name </td><td>' . $ab['firstname'] . '</td></tr>'.
'<tr><td>Matrikelnummer/Student ID </td><td> '.$ab['matrikel'] . '</td></tr>'.
'<tr><td>Art/Type </td><td>' .$ab_type_def[$ab['type']]. '</td></tr>'.
'<tr><td>Studiengang/Study Program </td><td>'. $study_type_email[$ab['type']]. '</td></tr>'.
'<tr><td>Vorläufiger Titel/Temporary Titel </td><td>'.$ab['title_temp'] . '</td></tr>'.
'<tr><td>Sprache/Language </td><td>'.$ab_lang[$ab['language']] . '</td></tr>'.
'<tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($ab['pruefer_1']);
if ($ab['pruefer_2'] === $ab['pruefer_1']) {
    $ab['pruefer_2'] = null;
} elseif (!empty($ab['pruefer_2'])) {
    $msg .= '; ' . getFullNameByUsername($ab['pruefer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($ab['betreuer']);
if ($ab['betreuer_2'] === $ab['betreuer']) {
    $ab['betreuer_2'] = null;
} elseif (!empty($ab['betreuer_2'])) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Beginn der Arbeit/Begin of Thesis </td><td>' .$date_beginn->format('d.m.Y').'</td></tr>'.
        '<tr><td>Abgabefrist/Due date </td><td>' .$date_end->format('d.m.Y'). '</td></tr>';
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
//$msg.= ' <p>Automatisch generierte Nachricht/Automatically generated message |'. $config['title'].'</p>';

return $msg;
