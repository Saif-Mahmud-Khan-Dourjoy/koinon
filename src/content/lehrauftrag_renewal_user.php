<?php

global $config, $url_lang;
$msg = '
<h1>Sie haben im ' . $config['title'] . ' die Verlängerung von einem Lehrauftrag beantragt</h1>
<p><b>' . vars('lehrveranstaltung') . ':</b> ' . $la_av[$key]['la_title'] . '</br>
<b>' . vars('dozent') . ':</b> ' . $la_av[$key]['dozent_personal_name'] . ' ' . $la_av[$key]['dozent_family_name'] . '</p>

<h3>Die folgenden Personaldokumente müssen nun im Original nachgereicht werden:</h3>
<ul>
    <li>Formular Personaldaten</li>
</ul>
<p>Bitte nutzen Sie dafür die aktuellen Vorlagen, die <a href="https://portal.mytum.de/archiv/form_personal/form_personal_20030303_144850">hier</a> heruntergeladen werden können.</p>
<h3>Bitte schicken Sie diese Dokumente bis zur im ' . $config['title'] . ' angezeigten <a href="' . $url_lang . 'Startseite">Frist</a> an die folgende Adresse:</h3>






<p>' . $config['school_name'] . '</br>' .
    content(57) .
    '<p><a href="' . $url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $key . '">Lehrauftrag online ansehen</a></p>';

$msg .= '<br>
--------------------
    ';

$msg .= '
<h1>You have applied for the renewal of a teaching assignment in the  ' . $config['title'] . '</h1>
<p><b>' . vars('lehrveranstaltung') . ':</b> ' . $la_av[$key]['la_title'] . '</br>
<b>' . vars('dozent') . ':</b> ' . $la_av[$key]['dozent_titel'] . ' ' . $la_av[$key]['dozent_personal_name'] . ', ' . $la_av[$key]['dozent_family_name'] . '</p>

<h3>The following printed and signed original personal documents must now be submitted by post:</h3>
<ul>
    <li>Form Personal Data</li>
</ul>
<p>Please use the current templates, which can be downloaded <a href="https://portal.mytum.de/archiv/form_personal/form_personal_20030303_144850">here</a></p>
<h3>Please send these documents to the following address by the <a href="' . $url_lang . 'Startseite">Deadline</a>shown in the ' . $config['title'] . '</h3>




<p>' . $config['school_name'] . '</br>' .
    content(57) .
    '<p><a href="' . $url_lang . 'Lehrauftraege/Genehmigung/Ansicht/' . $key . '">Lehrauftrag online ansehen</a></p>';

return $msg;
