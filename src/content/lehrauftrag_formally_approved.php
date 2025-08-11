<?php

$msg = '
<h1>Der Lehrauftrag für '.$la_data['dozent_personal_name'].' '.$la_data['dozent_family_name'].' wurde durch das School Office formal geprüft.</h1>
<ul>
      <li>Alle erforderlichen Unterlagen liegen dem School Office vor.</li>
      <li>Der Lehrauftrag muss nun durch den School Council genehmigt werden.<br>
      Sobald dies erfolgt ist erhalten Sie eine weitere Nachricht.</li>
</ul>

<p><b>'.vars('lehrveranstaltung').':</b> '.$la_data['la_title'].'</br>
<b>'.vars('dozent').':</b> '.$la_data['dozent_personal_name'].' '.$la_data['dozent_family_name'].', ' . $la_data['dozent_email'] . '</p>';
$msg .= '<p>Lehrauftrag und Status online einsehen: <a href="' . $this->url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $this->request['db']['id'] . '">' . $id . '</a></p>';
$msg .= '<br>


________


</br>';

$msg .= '<h1>The teaching assignment for '.$la_data['dozent_personal_name'].' '.$la_data['dozent_family_name'].' has been formally checked by the School Office.</h1>
<ul>
      <li>All necessary documents have been submitted to the School Office.</li>
      <li>The teaching assignment must now be approved by the School Council.<br>
      You will receive another message upon approval.</li>
</ul>

<p><b>'.vars('lehrveranstaltung').':</b> '.$la_data['la_title'].'</br>
<b>'.vars('dozent').':</b> '.$la_data['dozent_personal_name'].' '.$la_data['dozent_family_name'].', ' . $la_data['dozent_email'] . '</p>';
$msg .= '<p>View teaching assignment and status online: <a href="' . $this->url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $this->request['db']['id'] . '">' . $id . '</a></p>';

return $msg;
