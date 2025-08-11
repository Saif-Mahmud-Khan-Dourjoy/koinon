<?php

$msg = '
<h1>Der Lehrauftrag wurde abgelehnt. </h1>
<p><b>' . vars('lehrveranstaltung') . ':</b> ' . $la_data['la_title'] . '</br>
<b>' . vars('dozent') . ':</b> ' . $la_data['dozent_personal_name'] . ' ' . $la_data['dozent_family_name'] . ', ' . $la_data['dozent_email'] . '</p>
<h2>Bitte setzen Sie sich mit der im '.$this->config['title'].' angegebenen Kontaktperson in Verbindung.</h2>';
$msg .= '<p>Lehrauftrag online ansehen: <a href="' . $this->url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $this->request['db']['id'] . '">' . $id . '</a></p>';

$msg .= '<br>


________


</br>';

$msg .= '<h1>The teaching assignment was rejected.</h1>
<p><b>' . vars('lehrveranstaltung') . ':</b> ' . $la_data['la_title'] . '</br>
<b>' . vars('dozent') . ':</b> ' . $la_data['dozent_personal_name'] . ' ' . $la_data['dozent_family_name'] . ', ' . $la_data['dozent_email'] . '</p>
<h2>Please reach out to the contact person indicated in the '.$this->config['title'].'.</h2>';
$msg .= '<p>View teaching assignment online: <a href="' . $this->url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $this->request['db']['id'] . '">' . $id . '</a></p>';

return $msg;
