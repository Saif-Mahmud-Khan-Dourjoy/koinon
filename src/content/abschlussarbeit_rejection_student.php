<?php

/*
$msg_signature = '<p>' . $request['sess']['contact_name'] . '</p>';
$msg_signature.= content(98);
$msg_signature.= 'Tel: ' . $userdata['contact_phone'] . '<br />';

$msg = '<p>Sehr geehrte/r Frau/Herr ' . $ab['lastname'] . ',</p>';
$msg .= '<p>wir haben die Anmeldung für Ihre Abschlussarbeit an der '.$config['school_name'].' erhalten.</p>';
$msg .= '<p>Arbeit: '.$ab['title_temp'].'</p>';
$msg .= '<p>Betreuer: '.getFullNameByUsername($ab['betreuer']).'</p>';
$msg .= '<p>Da Sie die Zulassungsvoraussetzung gemäß FPSO § 46 Abs. 2 nicht erfüllen, können wir diese leider nicht berücksichtigen.</p>';
$msg .= $msg_signature;
$msg .= '<p>--- english version ---</p>';
$msg .= '<p>Dear Ms/Mr. ' . $ab['lastname'] . ',</p>';
$msg .= '<p>we received your registration for a thesis at '.$config['school_name'].'.</p>';
$msg .= '<p>Title: '.$ab['title_temp'].'</p>';
$msg .= '<p>Supervisor: '.getFullNameByUsername($ab['betreuer']).'</p>';
$msg .= '<p>Unfortunately, we cannot accept it as you do not fulfill the requirements according to FPSO § 46 Abs. 2.</p>';
$msg .= $msg_signature;

return $msg;
*/
global $ab_lang;

$date_beginn = new DateTime($ab['date_beginn']);
$date_end = new DateTime($ab['date_end']);
$msg = content(169);
/*$msg = "<h2>Die Anmeldung folgender Abschlussarbeit konnte vom zuständigen Prüfungsausschuss nicht genehmigt werden, da die Zulassungsvoraussetzungen nicht erfüllt sind. Bitte wenden Sie sich an die Kontaktperson Ihres Studiengangs.</h2>
<h2>The registration of the following thesis could not be approved by the responsible examination board, because the admission requirements are not met. Please contact the contact person of your degree </h2>";*/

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
$msg .= '</td></tr>';
$msg .= '<tr><td>Beginn der Arbeit/Begin of Thesis </td><td>' .$date_beginn->format('d.m.Y').'</td></tr>';
$msg .= '<tr><td>Abgabefrist/Due date </td><td>' .$date_end->format('d.m.Y'). '</td></tr>';
if ($ab['cooperative'] == 1) {
    $msg .= '<tr><td>Kooperation (Unternehmen)/Cooperation (Company) </td><td>' . $ab['company_name'] . '</td></tr>';

    if (!empty($ab['comp_sup_name'])) {
        $msg .= '<tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $ab['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($ab['comp_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' .$ab['comp_sup_mail'] . '</td></tr>';
    }
}
if ($ab['external_uni'] == 1) {
    $msg .= '<tr><td>Kooperation (Externe Universität)/Cooperation (external University) </td><td>' .$ab['ext_uni_name'] . '</td></tr>
           <tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' .$ab['ext_sup_name'] . '</td></tr>';
    if (!empty($ab['ext_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $ab['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '<tr><td>Grund für die Ablehnung/Reason for Denial </td><td>' . ($request['post']['denial_reason']);
$msg .= '</table>';

return $msg;
