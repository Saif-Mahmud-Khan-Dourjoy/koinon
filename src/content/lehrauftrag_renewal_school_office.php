<?php

$msg = '
<h1>neuer Lehrauftrag zur Genehmigung eingetragen</h1>
<h3>' . vars('dozent') . '</h3>
<table class="std">
<tr><td><strong>' . vars('title') . '</strong></td><td colspan="2">' . ($la_av[$key]['dozent_titel'] ?? '') . '</td></tr>
<tr><td><strong>' . vars('nachname') . '</strong></td><td colspan="2">' . ($la_av[$key]['dozent_name'] ?? '') . '</td></tr>
<tr><td><strong>' . vars('vorname') . '</strong></td><td colspan="2">' . ($la_av[$key]['dozent_vorname'] ?? '') . '</td></tr>
<tr><td><strong>' . vars('email') . '</strong></td><td colspan="2">' . ($la_av[$key]['dozent_mail'] ?? '') . '</td></tr>
</table>
<p>Lehrauftrag online ansehen: <a href="' . $url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $key . '"></p>';

return $msg;
