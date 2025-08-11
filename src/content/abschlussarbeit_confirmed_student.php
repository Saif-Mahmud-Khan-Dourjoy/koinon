<?php


/*
$msg = '
<address style="margin-top: 60px; font-size: 1.1em">' . $study_type_contact[$stud_ab['type']] . '</address>
<h1 style="margin-top: 50px;">Meldung einer Abschlussarbeit</h1>
<h2>' . $ab_type_def[$stud_ab['type']] . ' im Studiengang ' . $study_type[$stud_ab['type']] . '</h2>
<h3>'.vars('student','de').'</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('lastname', 'de') . '</td><td>' . $stud_ab['lastname'] . '</td></tr>
    <tr><td>' . vars('firstname', 'de') . '</td><td>' . $stud_ab['firstname'] . '</td></tr>
    <tr><td>' . vars('matrikel', 'de') . '</td><td>' . $stud_ab['matrikel'] . '</td></tr>
</table>
<h3>'.vars('work', 'de').'</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('title_temp','de') . '</td><td>' . $stud_ab['title_temp'] . '</td></tr>
    <tr><td class="col-xs-3">' . vars('sperrvermerk','de') . '</td><td>' . $yesno[$stud_ab['sperrvermerk']] . '</td></tr>
    <tr><td>' . vars('lehrstuhl','de') . '</td><td>' . $stud_ab['lsname'] . '</td></tr>
    <tr><td>' . vars('betreuer_arbeit','de') . '</td><td>' . $stud_ab['betreuer_name'];
    if (!empty($stud_ab['betreuer_2'])) {
        $msg.= '; ' . getFullNameByUsername($stud_ab['betreuer_2']);
    }
    $msg.= '</td></tr>';
    $date_beginn = new DateTime($stud_ab['date_beginn']);
    $msg.= '<tr><td>' . vars('date_beginn','de') . '</td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>' .
'</table>' .
content(95,'de') .
'<p>Bestätigt von '.$userdata['lastname'].', '.$userdata['firstname'].' am '.date("d.m.Y").'</p>' .


'<address style="margin-top: 60px; font-size: 1.1em">' . $study_type_contact[$stud_ab['type']] . '</address>' .
'<h1 style="margin-top: 50px;">Reporting a thesis</h1>' .
'<h2>' . $ab_type_def[$stud_ab['type']] . ' in the study programme ' . $study_type[$stud_ab['type']] . '</h2>' .
'<h3>'.vars('student','en').'</h3>' .
'<table class="table table-bordered">' .
    '<tr><td class="col-xs-3">' . vars('lastname', 'en') . '</td><td>' . $stud_ab['lastname'] . '</td></tr>' .
    '<tr><td>' . vars('firstname', 'en') . '</td><td>' . $stud_ab['firstname'] . '</td></tr>' .
    '<tr><td>' . vars('matrikel', 'en') . '</td><td>' . $stud_ab['matrikel'] . '</td></tr>' .
'</table>' .
'<h3>'.vars('work','en').'</h3>' .
'<table class="table table-bordered">' .
    '<tr><td class="col-xs-3">' . vars('title_temp', 'en') . '</td><td>' . $stud_ab['title_temp'] . '</td></tr>' .
    '<tr><td class="col-xs-3">' . vars('sperrvermerk','en') . '</td><td>' . $yesno[$stud_ab['sperrvermerk']] . '</td></tr>' .
    '<tr><td>' . vars('lehrstuhl', 'en') . '</td><td>' . $stud_ab['lsname'] . '</td></tr>' .
    '<tr><td>' . vars('betreuer_arbeit', 'en') . '</td><td>' . $stud_ab['betreuer_name'];
    if (!empty($stud_ab['betreuer_2'])) {
        $msg.= '; ' . getFullNameByUsername($stud_ab['betreuer_2']);
    }
    $msg.= '</td></tr>';
    $date_beginn = new DateTime($stud_ab['date_beginn']);
    $msg.= '<tr><td>' . vars('date_beginn', 'en') . '</td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>';
$msg.= '</table>';
$msg.= content(95, 'en');
$msg.= '<p>Confirmed by '.$userdata['lastname'].', '.$userdata['firstname'].' on '.date("d.m.Y").'</p>';

return $msg;
*/
global $ab_lang, $config, $url_lang;
$student_url = getStudentTUMOnlineURLViaThesis($stud_ab['matrikel'], $stud_ab['id']);

// ISSUE 38: Thesis: Email - After the student confirmed the registration of the thesis
$msg = '<h1>Folgende Abschlussarbeit wurde im ' . $config['title'] . '-Portal angelegt und von der/dem Studierenden am ' . date("d.m.Y") . ' bestätigt.</h1>
<table class="table table-bordered">
    <tr><td> </td></tr>
    <tr><td>Nachname/Family Name: </td><td>' . $stud_ab['lastname'] . '</td></tr>
    <tr><td>Vorname/Given Name: </td><td>' . $stud_ab['firstname'] . '</td></tr>
    <tr><td>Matrikelnummer/Student ID: </td><td>' . $student_url . '</td></tr>
    <tr><td>Art/Type: </td><td>' . $ab_type_def[$stud_ab['type']] . '</td></tr>
    <tr><td>Studiengang/Study Program: </td><td>' . $study_type[$stud_ab['type']] . '</td></tr>
    <tr><td>Vorläufiger Titel/Temporary Title: </td><td>' . $stud_ab['title_temp'] . '</td></tr>
    <tr><td>Sprache/Language</td><td>' .  $ab_lang[$stud_ab['language']] . '</td></tr>
    <tr><td>Lehrstuhl/Chair: </td><td>' . $stud_ab['lsname'] . '</td></tr>
    <tr><td>Prüfer*in/Examiner(s): </td><td>' . getFullNameByUsername($stud_ab['pruefer_1']);

if ($stud_ab['pruefer_2'] !== $stud_ab['pruefer_1'] && !empty($stud_ab['pruefer_2'])) {
    $msg .= '; ' . getFullNameByUsername($stud_ab['pruefer_2']);
}

$msg .= '</td></tr>
    <tr><td>Betreuer*in/Supervisor(s): </td><td>' . $stud_ab['betreuer_name'];

if (!empty($stud_ab['betreuer_2'])) {
    $msg .= '; ' . getFullNameByUsername($stud_ab['betreuer_2']);
}

$msg .= '</td></tr>';

$date_beginn = new DateTime($stud_ab['date_beginn']);
$date_end = new DateTime($stud_ab['date_end']);

$msg .= '
      <tr><td>Beginn der Arbeit/Begin of Thesis: </td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>
      <tr><td>Abgabefrist/Due date: </td><td>' . $date_end->format('d.m.Y') . '</td></tr>';
if ($stud_ab['cooperative'] == 1) {
    $msg .= '<tr><td>Kooperation (Unternehmen)/Cooperation (Company) </td><td>' . $stud_ab['company_name'] . '</td></tr>';

    if (!empty($stud_ab['comp_sup_name'])) {
        $msg .= '<tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $stud_ab['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($stud_ab['comp_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $stud_ab['comp_sup_mail'] . '</td></tr>';
    }
}
if ($stud_ab['external_uni'] == 1) {
    $msg .= '<tr><td>Kooperation (Externe Universität)/Cooperation (external University) </td><td>' . $stud_ab['ext_uni_name'] . '</td></tr>
           <tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $stud_ab['ext_sup_name'] . '</td></tr>';
    if (!empty($stud_ab['ext_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $stud_ab['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '<tr><td>Sperrvermerk/Disclosure Notice: </td><td>' . $yesno[$stud_ab['sperrvermerk']] . '</td></tr>
      <tr><td>Link To Thesis: </td><td><a href="' . $url_lang . 'Theses/Verwaltung/Details/' . $stud_ab['id'] . '">Link</a></td></tr>
    </table>
    ';
return $msg;
