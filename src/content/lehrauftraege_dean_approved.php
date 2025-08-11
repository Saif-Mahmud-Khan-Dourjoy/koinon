<?php

$msg = '<h1>Die Personalabteilung hat den Lehrauftrag genehmigt -- The HR Department has approved the teaching assignment. </h1>';

$msg .= '<h3>' . vars('dozent') . '</h3>
<table class="std">
<tr><td><strong>' . vars('title') . '</strong></td><td colspan="2">' . $la_data['dozent_titel'] . '</td></tr>
<tr><td><strong>' . vars('nachname') . '</strong></td><td colspan="2">' . $la_data['dozent_personal_name'] . '</td></tr>
<tr><td><strong>' . vars('vorname') . '</strong></td><td colspan="2">' . $la_data['dozent_family_name'] . '</td></tr>
<tr><td><strong>' . vars('lehrveranstaltung') . '</strong></td><td colspan="2">' . $la_data['la_title'] . '</td></tr></table>
<p><a href="' . $this->url_lang . 'Lehrauftraege/Verlaengerung/">' . vars('contracts_next_semester') . '</a></p>';
return $msg;
