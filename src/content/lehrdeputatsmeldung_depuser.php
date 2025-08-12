<?php

global $config,$url_lang;

$msg = '
Sehr geehrte(r) '.$usr['firstname'].' '.$usr['lastname'].'<br /><br />
Ihr Lehrdeputat für das Semester "'.$round[$usr['round_id']].'" wurde im '.$config['title'].' eingetragen. Bitte bestätigen Sie die angegebenen Daten zeitnah an die Verwaltung unter:<br />
<a href="'.$url_lang.'Lehrdeputate/Freigabe/Bestaetigung?r='.$usr['round_id'].'">'.$url_lang.'Lehrdeputate/Freigabe/Bestaetigung?r='.$usr['round_id'].'</a>
<br /><br />Vielen Dank<br />Ihre School-Verwaltung<br /><br />
';

return $msg;
