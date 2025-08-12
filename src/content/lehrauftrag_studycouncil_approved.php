<?php

// Decide prefix based on whether this is a renewal/extension
$isVlg = empty($la_data['official_id']);
$number = $isVlg ? (int)($la_data['id'] ?? 0) : (int)$la_data['official_id'];
$prefix = $isVlg ? 'VLG' : 'LA';

$fullId = $prefix . '-' . $number;

$msg = '
<h1>Der Lehrauftrag für ' . $la_data['dozent_personal_name'] . ' ' . $la_data['dozent_family_name'] . ' (' . $fullId . ') wurde durch den School Council genehmigt.</h1>

<ul>
      <li>Der Lehrauftrag wird nun an die Personalabteilung (ZA2) weitergeleitet und dort bearbeitet.<br>
      Sobald dies erfolgt ist erhalten Sie eine weitere Nachricht.</li>
</ul>

<p><b>' . vars('lehrveranstaltung') . ':</b> ' . $la_data['la_title'] . '</br>
<b>' . vars('dozent') . ':</b> ' . $la_data['dozent_personal_name'] . ' ' . $la_data['dozent_family_name'] . ', ' . $la_data['private_email'] . '</p>';
$msg .= '<p>Lehrauftrag und Status online einsehen: <a href="' . $this->url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $this->request['db']['id'] . '">' . $fullId . '</a></p>';
$msg .= '<br>________</br>';

$msg .= '<h1>The teaching assignment for ' . $la_data['dozent_personal_name'] . ' ' . $la_data['dozent_family_name'] . ' (' . $fullId . ') has been approved by the School Council.</h1>
<ul>
      <li>The teaching assignment is now forwarded to the HR department (ZA2) for further processing.<br>
      As soon as this is done, you will receive another message.</li>
</ul>

<p><b>' . vars('lehrveranstaltung') . ':</b> ' . $la_data['la_title'] . '</br>
<b>' . vars('dozent') . ':</b> ' . $la_data['dozent_personal_name'] . ' ' . $la_data['dozent_family_name'] . ', ' . $la_data['private_email'] . '</p>';
$msg .= '<p>View teaching assignment and status online: <a href="' . $this->url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $this->request['db']['id'] . '">' . $fullId . '</a></p>';

return $msg;
