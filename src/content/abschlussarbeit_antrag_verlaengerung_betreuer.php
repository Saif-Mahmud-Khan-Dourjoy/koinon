<?php

$date_beginn = new DateTime($data['date_beginn']);
$date_end = new DateTime($data['date_beginn']);
$date_end = modify_date_regulations($date_end, $this->ab_type_duration[$data['type']], $this->ab_duration_unit[$data['type']]);

$msg = '
<h1>Antrag auf Verlängerung der Bearbeitungszeit der Abschlussarbeit</h1>
<h1>Request for an extension of Deadline of the thesis</h1>
<table class="table table-bordered">
    <tr><td>Nachname/Family Name</td><td>' . $data['lastname'] . '</td></tr>
    <tr><td>Vorname/Given Name</td><td>' . $data['firstname'] . '</td></tr>
    <tr><td>Matrikelnummer/Student ID</td><td>' . $student_url . '</td></tr>
    <tr><td>Art/Type </td><td>' . $this->ab_type_def[$data['type']] . '</td></tr>
    <tr><td>Studiengang/Study Program</td><td>' . $this->study_type[$data['type']] . '</td></tr>
    <tr><td>Vorläufiger Titel/Temporary Title</td><td>' . $data['title_temp']  . '</td></tr>
    <tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($data['pruefer_1']);
if ($data['pruefer_2'] === $data['pruefer_1']) {
    $data['pruefer_2'] = null;
} elseif ($data['pruefer_2'] !== $data['pruefer_1'] && $data['pruefer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($data['pruefer_2']);
}
$msg .= '</td></tr>';
$msg .= '<tr><td>Betreuer*in/Supervisor(s) </td><td>' . getFullNameByUsername($data['betreuer']);
if ($data['betreuer_2'] === $data['betreuer']) {
    $data['betreuer_2'] = null;
} elseif ($data['betreuer_2'] !== $data['betreuer'] && $data['betreuer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($data['betreuer_2']);
}
$msg .= '</td></tr>
    <tr><td>Beginn der Arbeit/Begin of Thesis</td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>
    <tr><td>Abgabefrist/Due date</td><td>' . $date_end->format('d.m.Y') . '</td></tr>';
if ($data['cooperative'] == 1) {
    $msg .= '<tr><td>Kooperation (Unternehmen)/Cooperation (Company) </td><td>' . $data['company_name'] . '</td></tr>';

    if (!empty($data['comp_sup_name'])) {
        $msg .= '<tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $data['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($data['comp_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $data['comp_sup_mail'] . '</td></tr>';
    }
}
if ($data['external_uni'] == 1) {
    $msg .= '<tr><td>Kooperation (Externe Universität)/Cooperation (external University) </td><td>' . $data['ext_uni_name'] . '</td></tr>
           <tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $data['ext_sup_name'] . '</td></tr>';
    if (!empty($data['ext_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $data['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '</table>
<p>Bitte geben Sie nach Rücksprache mit allen Betreuenden und Prüfenden einen einzigen, einheitlichen Kommentar im Namen alle zu diesem Antrag ab. <a href="'.$this->url_lang.'Theses/'.'">Sie können die Details hier einsehen und kommentieren</a></p>
<p>After consultation with all supervisors and examiners, please provide a single, unified comment on behalf of all on this application.  <a href="'.$this->url_lang.'Theses/'.'">You can view and comment on the details here</a></p>
';

return $msg;
