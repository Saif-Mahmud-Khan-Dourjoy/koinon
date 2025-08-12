<?php

/*$msg = '
<h1>Änderung der Bearbeitungszeit für ' . $ab['lastname'] . ', '.$ab['firstname'].'</h1>
<table class="table table-bordered">
    <tr><th>' . vars('name') . '</th><td>' . $ab['lastname'] . ', '.$ab['firstname'] . '</td></tr>
    <tr><th>' . vars('matrikel') . '</th><td>' . $ab['matrikel'] . '</td></tr>
    <tr><th>' . vars('title_temp') . '</th><td>' . $ab['title_temp'] . '</td></tr>
    <tr><th>' . vars('type') . '</th><td>' . $study_type_select[$ab['type']] . '</td></tr>
    <tr><th>' . vars('betreuer_arbeit') . '</th><td>' . $ab['betreuer'] . '</td></tr>
    <tr><th>' . vars('verlaengerung_begruendung_gradeoffice') . '</th><td>' . $request['db']['verlaengerung_begruendung_gradeoffice'] . '</td></tr> //additional explanation
    <tr><th>' . vars('verlaengerung_final') . '</th><td>' . $verlaengerung_final->format('d.m.Y') . '</td></tr>
</table>';

return $msg;*/

$date_beginn = new DateTime($ab['date_beginn']);
$date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $ab_type_duration[$ab['type']], $ab_duration_unit[$ab['type']]);
if ($ab['verlaengerung_final'] != null) {
    $date_end = new DateTIme($ab['verlaengerung_final']);
}
$msg = '
<h1>Der Antrag auf Verlängerung der Abschlussarbeit wurde genehmigt.</h1>
<h1>The request for a thesis extension was approved.</h1>

<table class="table table-bordered">
    <tr><td>Nachname/Family Name</td><td>' . $ab['lastname'] . '</td></tr>
    <tr><td>Vorname/Given Name</td><td>' . $ab['firstname'] . '</td></tr>
    <tr><td>Matrikelnummer/Student ID</td><td>' . $ab['matrikel'] . '</td></tr>
    <tr><td>Art/Type </td><td>' . $ab_type_def[$ab['type']] . '</td></tr>
    <tr><td>Studiengang/Study Program</td><td>' . $study_type_email[$ab['type']] . '</td></tr>
    <tr><td>Vorläufiger Titel/Temporary Title</td><td>' . $ab['title_temp']  . '</td></tr>
    <tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($ab['pruefer_1']);
if ($ab['pruefer_2'] === $ab['pruefer_1']) {
    $ab['pruefer_2'] = null;
} elseif ($ab['pruefer_2'] !== $ab['pruefer_1'] && $ab['pruefer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($ab['pruefer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($ab['betreuer']);
if ($ab['betreuer_2'] === $ab['betreuer']) {
    $ab['betreuer_2'] = null;
} elseif ($ab['betreuer_2'] !== $ab['betreuer'] && $ab['betreuer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']);
}
$msg .= '</td></tr>
    <tr><td>Ergänzende Begründung/Additional Explanation </td><td>' . $request['db']['verlaengerung_begruendung_gradeoffice'] . '</td></tr>
    <tr><td>Beginn der Arbeit/Begin of Thesis </td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>
    <tr><td>Genehmigtes Neues Abgabefrist/Approved New Deadline </td><td>' . $verlaengerung_final->format('d.m.Y') . '</td></tr>';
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
