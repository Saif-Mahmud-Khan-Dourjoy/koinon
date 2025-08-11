<?php

/*
$msg = '
<address style="margin-top: 60px; font-size: 1.1em">' . $study_type_contact[$thesis_db['type']] . '</address>
<h1 style="margin-top: 50px;">Antrag auf R&uuml;ckgabe einer Abschlussarbeit</h1>
<h2>' . $ab_type_def[$thesis_db['type']] . ' im Studiengang ' . $study_type[$thesis_db['type']] . '</h2>
<h3>Student</h3>
<table class="table table-bordered">
<tr><td class="col-xs-3">' . vars('lastname', 'de') . '</td><td>' . $thesis_db['lastname'] . '</td></tr>
<tr><td>' . vars('firstname', 'de') . '</td><td>' . $thesis_db['firstname'] . '</td></tr>
<tr><td>' . vars('matrikel', 'de') . '</td><td>' . $thesis_db['matrikel'] . '</td></tr>
</table>
<h3>Arbeit</h3>
<table class="table table-bordered">
<tr><td class="col-xs-3">' . vars('title_temp', 'de') . '</td><td>' . $thesis_db['title_temp'] . '</td></tr>
<tr><td>' . vars('lehrstuhl', 'de') . '</td><td>' . $thesis->printChair() . '</td></tr>
<tr><td>' . vars('betreuer_arbeit', 'de') . '</td><td>' . $thesis->printExaminer() . '</td></tr>';
$date_beginn = new DateTime($thesis_db['date_beginn']);
$msg.= '<tr><td>' . vars('date_beginn') . '</td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>
</table>';


$msg.= '
<address style="margin-top: 60px; font-size: 1.1em">' . $study_type_contact[$thesis_db['type']] . '</address>
<h1 style="margin-top: 50px;">Request to return a thesis</h1>
<h2>' . $ab_type_def[$thesis_db['type']] . ' in the study programme ' . $study_type[$thesis_db['type']] . '</h2>
<h3>Student</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('lastname', 'en') . '</td><td>' . $thesis_db['lastname'] . '</td></tr>
    <tr><td>' . vars('firstname', 'en') . '</td><td>' . $thesis_db['firstname'] . '</td></tr>
    <tr><td>' . vars('matrikel', 'en') . '</td><td>' . $thesis_db['matrikel'] . '</td></tr>
</table>
<h3>'.vars('work').'</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('title_temp', 'en') . '</td><td>' . $thesis_db['title_temp'] . '</td></tr>
    <tr><td>' . vars('lehrstuhl', 'en') . '</td><td>' . $thesis->printChair() . '</td></tr>
    <tr><td>' . vars('betreuer_arbeit', 'en') . '</td><td>' . $thesis->printExaminer() . '</td></tr>
    <tr><td>' . vars('date_beginn', 'en') . '</td><td>' . $date_beginn->format('d.m.Y') . '</td></tr>
</table>';

return $msg;
*/
// ISSUE 41: Thesis: Email - After the student requests to cancel the thesis
$msg = '

<h1> Für folgende Abschlussarbeit liegt ein Antrag auf Abbruch der Arbeit vor: </h1>
<table class="table table-bordered">
    <tr><td> </td></tr>
    <tr><td><b> Nachname/Family Name: </b>' . '</td><td>' . $thesis_db['lastname'] . '</td></tr>
    <tr><td><b> Vorname/Given Name: </b>' . '</td><td>'. $thesis_db['firstname'] . '</td></tr>
    <tr><td><b> Matrikelnummer/Student ID: </b>'. '</td><td>' . $thesis_db['matrikel'] . '</td></tr>
    <tr><td><b> Art/Type: </b>' . '</td><td>'. $this->ab_type_def[$thesis_db['type']] . '</td></tr>
    <tr><td><b> Studiengang/Study Program: </b>' . '</td><td>'. $this->study_type[$thesis_db['type']] . '</td></tr>
    <tr><td><b>Vorläufiger Titel/Temporary Title: </b>' . '</td><td>'. $thesis_db['title_temp'] . '</td></tr>
    <tr><td><b>Lehrstuhl/Chair: </b>' . '</td><td>'. $thesis->printChair() . '</td></tr>
    <tr><td><b> Prüfer*in/Examiner(s): </b>' . '</td><td>'. getFullNameByUsername($thesis_db['pruefer_1']) ;
if ($thesis_db['pruefer_2'] ===  $thesis_db['pruefer_1']) {
    $thesis_db['pruefer_2'] = null;
} elseif ($thesis_db['pruefer_2'] !==  $thesis_db['pruefer_1'] &&  $thesis_db['pruefer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['pruefer_2']);
}
$msg .= '
	</td></tr>
	<tr><td> <b>Betreuer*in/Supervisor(s): </b>' . '</td><td>'. $thesis_db['betreuer_name'];
if (!empty($thesis_db['betreuer_2'])) {
    $msg .= '; ' . getFullNameByUsername($thesis_db['betreuer_2']);
}
$msg .= '
    </td></tr>';
$date_beginn = new DateTime($thesis_db['date_beginn']);
$date_end = new DateTime($thesis_db['date_end']);
$msg .= ' 
     <tr><td> <b>Beginn der Arbeit/Begin of Thesis: </b>' . '</td><td>'. $date_beginn->format('d.m.Y') . '</td></tr>
     <tr><td> <b>Abgabefrist/Due date: </b>' . '</td><td>'. $date_end->format('d.m.Y') . '</td></tr>
     <tr><td> <b>Datum der Antragstellung/Date of request: </b>' . '</td><td>'. date("d.m.Y") . '</td></tr>';
if ($thesis_db['cooperative'] == 1) {
    $msg .= '<tr><td>Kooperation (Unternehmen)/Cooperation (Company) </td><td>' . $thesis_db['company_name'] . '</td></tr>';

    if (!empty($thesis_db['comp_sup_name'])) {
        $msg .= '<tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' . $thesis_db['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($thesis_db['comp_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' .$thesis_db['comp_sup_mail'] . '</td></tr>';
    }
}
if ($thesis_db['external_uni'] == 1) {
    $msg .= '<tr><td>Kooperation (Externe Universität)/Cooperation (external University) </td><td>' .$thesis_db['ext_uni_name'] . '</td></tr>
           <tr><td>Externe*r Betreuer*in /External Supervisor </td><td>' .$thesis_db['ext_sup_name'] . '</td></tr>';
    if (!empty($thesis_db['ext_sup_mail'])) {
        $msg .= '<tr><td> Betreuer*in Email /External Supervisor Email</td><td>' . $thesis_db['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '</table> 
';
return $msg;
