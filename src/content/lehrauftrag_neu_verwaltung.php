<?php

$msg = '
<h1>neuer Lehrauftrag zur Genehmigung eingetragen</h1>
<h3>'.vars('dozent').'</h3>
<table class="std">
<tr><td><strong>' . vars('title') . '</strong></td><td colspan="2">' . $this->request['db']['titel'] . '</td></tr>
<tr><td><strong>' . vars('nachname') . '</strong></td><td colspan="2">' . $this->request['db']['nachname'] . '</td></tr>
<tr><td><strong>' . vars('vorname') . '</strong></td><td colspan="2">' . $this->request['db']['vorname'] . '</td></tr>
<tr><td><strong>' . vars('email') . '</strong></td><td colspan="2">' . $this->request['db']['email'] . '</td></tr>
</table>
<p>Lehrauftrag online ansehen: <a href="' . $this->url_lang . 'Lehrauftraege/Verwaltung/Uebersicht/' . $id . '">' . $formatted_id . '</a></p>';

return $msg;
