<?php

/*$msg = '
<h1 style="margin-top: 50px;">Meldung einer Abschlussarbeiten</h1>
<h3>Student</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('lastname', 'de') . '</td><td>' . $ab['lastname'] . '</td></tr>
    <tr><td>' . vars('firstname', 'de') . '</td><td>' . $ab['firstname'] . '</td></tr>
    <tr><td>' . vars('matrikel', 'de') . '</td><td>' . $ab['matrikel'] . '</td></tr>
</table>
<h3>Arbeit</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('title_temp', 'de') . '</td><td>' . $ab['title_temp'] . '</td></tr>
    <tr><td>' . vars('date_beginn', 'de') . '</td><td>' . $date_beginn_DT->format('d.m.Y') . '</td></tr>
</table>
' . content(95, 'de') . '
<h2><a href="' . $url_lang . $file_url . '">Bitte hier bestätigen</a></h2>
<h1 style="margin-top: 50px;">Reporting a Thesis</h1>
<h3>Student</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('lastname', 'en') . '</td><td>' . $ab['lastname'] . '</td></tr>
    <tr><td>' . vars('firstname', 'en') . '</td><td>' . $ab['firstname'] . '</td></tr>
    <tr><td>' . vars('matrikel', 'en') . '</td><td>' . $ab['matrikel'] . '</td></tr>
</table>
<h3>' . vars('work', 'en') . '</h3>
<table class="table table-bordered">
    <tr><td class="col-xs-3">' . vars('title_temp', 'en') . '</td><td>' . $ab['title_temp'] . '</td></tr>
    <tr><td>' . vars('date_beginn', 'en') . '</td><td>' . $date_beginn_DT->format('d.m.Y') . '</td></tr>
</table>
' . content(95, 'en') . '
<h2><a href="' . $url_lang . $file_url . '">Please confirm here</a></h2>
';
return $msg;*/
global $url_lang, $file_url;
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
<h1 style="margin-top: 50px;">Meldung einer Abschlussarbeit</h1>
<h2>' . $ab_type_def[$ab['type']] . ' im Studiengang ' . $study_type[$ab['type']] . '</h2>
<table class="table table-bordered">
	<tr><td class="col-xs-3">' . vars('lastname', 'de') . '</td><td>' . $ab['lastname'] . '</td></tr>
	<tr><td>' . vars('firstname', 'de') . '</td><td>' . $ab['firstname'] . '</td></tr>
	<tr><td>' . vars('matrikel', 'de') . '</td><td>' . $ab['matrikel'] . '</td></tr>
	<tr><td class="col-xs-3">' . vars('title_temp', 'de') . '</td><td>' . $ab['title_temp'] . '</td></tr>
	<tr><td class="col-xs-3">Sprache </td><td>' . $language_de . '</td></tr>
	<tr><td class="col-xs-3">' . vars('examiner', 'de') . '</td><td>' . getFullNameByUsername($ab['pruefer_1']);
if ($ab['pruefer_2'] === $ab['pruefer_1']) {
    $ab['pruefer_2'] = null;
} elseif ($ab['pruefer_2'] !== $ab['pruefer_1'] && $ab['pruefer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($ab['pruefer_2']);
}
$msg .= '
	</td></tr>
	<tr><td>' . vars('betreuer_arbeit', 'de') . '</td><td>' . getFullNameByUsername($ab['betreuer']);
if ($ab['betreuer_2'] === $ab['betreuer']) {
    $ab['betreuer_2'] = null;
} elseif ($ab['betreuer_2'] !== $ab['betreuer'] && $ab['betreuer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']);
}
$msg .= '</td></tr>
	<tr><td>' . vars('date_beginn', 'de') . '</td><td>' . $date_beginn_DT->format('d.m.Y') . '</td></tr>
	<tr><td>' . vars('date_due', 'de') . '</td><td>' . $date_due_DT->format('d.m.Y') . '</td></tr>';
if ($ab['cooperative'] == 1) {
    $msg .= '<tr><td>' . vars('coop_p', 'de') . '</td><td>' . $ab['company_name'] . '</td></tr>';

    if (!empty($ab['comp_sup_name'])) {
        $msg .= '<tr><td>' . vars('comp_sup_name', 'de') . '</td><td>' . $ab['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($ab['comp_sup_mail'])) {
        $msg .= '<tr><td>' . vars('comp_sup_mail', 'de') . '</td><td>' .$ab['comp_sup_mail'] . '</td></tr>';
    }
}
if ($ab['external_uni'] == 1) {
    $msg .= '<tr><td>' . vars('comp_sup_name', 'de') . '</td><td>' . $ab['ext_uni_name'] . '</td></tr>
           <tr><td>' . vars('ext_sup_name', 'de') . ' </td><td>' .$ab['ext_sup_name'] . '</td></tr>';
    if (!empty($ab['ext_sup_mail'])) {
        $msg .= '<tr><td>' . vars('ext_sup_mail', 'de') . '</td><td>' . $ab['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '</table>
' . content(95, 'de') . ' 
<h2><a href="'.$url_lang . $file_url.'">Bitte hier bestätigen</a></h2>

<hr>
<h1 style="margin-top: 50px;">Reporting a Thesis</h1>
<h2>' . $ab_type_def[$ab['type']] . ' in the study program ' . $study_type[$ab['type']] . '</h2>
<table class="table table-bordered">
	<tr><td class="col-xs-3">' . vars('lastname', 'en') . '</td><td>' . $ab['lastname'] . '</td></tr>
	<tr><td>' . vars('firstname', 'en') . '</td><td>' . $ab['firstname'] . '</td></tr>
	<tr><td>' . vars('matrikel', 'en') . '</td><td>' . $ab['matrikel'] . '</td></tr>
	<tr><td class="col-xs-3">' . vars('title_temp', 'en') . '</td><td>' . $ab['title_temp'] . '</td></tr>
	<tr><td class="col-xs-3">Language </td><td>' . $language_en . '</td></tr>
	<tr><td class="col-xs-3">' . vars('examiner', 'en') . '</td><td>' .  getFullNameByUsername($ab['pruefer_1']);
if ($ab['pruefer_2'] === $ab['pruefer_1']) {
    $ab['pruefer_2'] = null;
} elseif ($ab['pruefer_2'] !== $ab['pruefer_1'] && $ab['pruefer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($ab['pruefer_2']);
}
$msg .= '
	</td></tr>
    <tr><td>' . vars('betreuer_arbeit', 'en') . '</td><td>' . getFullNameByUsername($ab['betreuer']);
if ($ab['betreuer_2'] === $ab['betreuer']) {
    $ab['betreuer_2'] = null;
} elseif ($ab['betreuer_2'] !== $ab['betreuer'] && $ab['betreuer_2'] != null) {
    $msg .= '; ' . getFullNameByUsername($ab['betreuer_2']);
}
$msg .= '</td></tr>
	<tr><td>' . vars('date_beginn', 'en') . '</td><td>' . $date_beginn_DT->format('d.m.Y') . '</td></tr>
	<tr><td>' . vars('date_due', 'en') . '</td><td>' . $date_due_DT->format('d.m.Y') . '</td></tr>';
if ($ab['cooperative'] == 1) {
    $msg .= '<tr><td>' . vars('coop_p', 'en') . '</td><td>' . $ab['company_name'] . '</td></tr>';

    if (!empty($ab['comp_sup_name'])) {
        $msg .= '<tr><td>' . vars('comp_sup_name', 'en') . '</td><td>' . $ab['comp_sup_name'] . '</td></tr>';
    }
    if (!empty($ab['comp_sup_mail'])) {
        $msg .= '<tr><td>' . vars('comp_sup_mail', 'en') . '</td><td>' .$ab['comp_sup_mail'] . '</td></tr>';
    }
}
if ($ab['external_uni'] == 1) {
    $msg .= '<tr><td>' . vars('comp_sup_name', 'en') . '</td><td>' . $ab['ext_uni_name'] . '</td></tr>
           <tr><td>' . vars('ext_sup_name', 'en') . ' </td><td>' .$ab['ext_sup_name'] . '</td></tr>';
    if (!empty($ab['ext_sup_mail'])) {
        $msg .= '<tr><td>' . vars('ext_sup_mail', 'en') . '</td><td>' . $ab['ext_sup_mail'] . '</td></tr>';
    }
}
$msg .= '</table>
' . content(95, 'en') . '
<h2><a href="'.$url_lang . $file_url.'">Please confirm here</a></h2>

';

return $msg;
