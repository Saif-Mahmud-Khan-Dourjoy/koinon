<?php

$msg = '
<h1>Sie haben im '.$this->user_title.' einen neuen Lehrauftrag zur Genehmigung beantragt.</h1>
<p><b>'.vars('lehrveranstaltung').':</b> '.$this->request['db']['lehrveranstaltung'].'</br>
<b>'.vars('dozent').':</b> '.$this->request['db']['vorname'].' '.$this->request['post']['nachname'].', ' . $this->request['db']['email'] . '</p>';

$msg .= '<p>Lehrauftrag online ansehen: <a href="' . $this->url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $id . '">' . $formatted_id . '</a></p>';
$msg .= content(51, 'de');

$msg .= '<br>
    ---------------
    ';


$msg .= '
<h1>You have applied for a new teaching assignment in the  '.$this->user_title.'</h1>
<p><b>'.vars('lehrveranstaltung').':</b> '.$this->request['db']['lehrveranstaltung'].'</br>
<b>'.vars('dozent').':</b> '.$this->request['db']['vorname'].' '.$this->request['db']['nachname'].', ' . $this->request['db']['email'] . '</p>';

$msg .= '<p>View teaching assignment online: <a href="' . $this->url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $id . '">' . $formatted_id . '</a></p>';
$msg .= content(51, 'en');

return $msg;
