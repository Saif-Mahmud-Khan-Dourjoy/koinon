<?php


$date_beginn = new DateTime($data['date_beginn']);
$date_now = new DateTime();
$date_end = new DateTime($data['date_beginn']);
$date_end = modify_date_regulations($date_end, $ab_type_duration[$data['type']], $ab_duration_unit[$data['type']]);

if (!empty($data['verlaengerung_final'])) {
    $current_valid_deadline = new DateTime($data['verlaengerung_final']);
} else {
    $current_valid_deadline = $date_end;
}

$requested_weeks = $request['db']['verlaengerung_req'];


if ($requested_weeks > 0) {
    $requested_deadline = clone $current_valid_deadline;
    $requested_deadline->modify("+{$requested_weeks} weeks");


    $data['requested_deadline'] = $requested_deadline->format('Y-m-d');
}

$msg = '<h1>Antrag auf Verlängerung der Bearbeitungszeit der Abschlussarbeit wegen anderer Gründe</h1>';

$msg .= '<table class="table table-bordered">';


$msg .= '<tr><td>Nachname/Family Name</td><td>' . $data['lastname'] . '</td></tr>';
$msg .= '<tr><td>Vorname/Given Name</td><td>' . $data['firstname'] . '</td></tr>';
$msg .= '<tr><td>Matrikelnummer/Student ID</td><td>' . $student_url . '</td></tr>';
$msg .= '<tr><td>Art/Type </td><td>' . $ab_type_def[$data['type']] . '</td></tr>';
$msg .=
    '<tr><td>Studiengang/Study Program </td><td>' . $study_type[$data['type']] . '</td></tr>' .
    '<tr><td>Vorläufiger Titel/Temporary Title </td><td>' . $data['title_temp'] . '</td></tr>' .
    '<tr><td>Prüfer*in/Examiner(s) </td><td>' . getFullNameByUsername($data['pruefer_1']);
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
$msg .= '</td></tr>';

$msg .= '<tr><td>Beginn der Arbeit/Begin of Thesis: </td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>';
$msg .= '<tr><td>Ursprüngliche Abgabefrist/Original Deadline:: </td><td>' . $date_end->format('d.m.Y') . '</td></tr>';

$msg .= '<tr><td>Beantragte Abgabefrist/Requested Deadline: </td><td>'.
    (isset($data['requested_deadline']) ? (new DateTime($data['requested_deadline']))->format('d.m.Y') : '').'</td></tr>';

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
$msg .= '<tr><td>Antrag ansehen:</td><td>' . '<a href="' . $url_lang . 'Theses/Verwaltung/Details/' . $data['id'] . '">Details</a>' . '</td></tr></table>';


return $msg;
