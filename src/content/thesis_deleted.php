<?php

/** @var array{title_temp: string} $ab */

$msg = '<p>
Hallo<br/>';

$msg .= '<br/>
Die Abschlussarbeit: <b>"' . $ab['title_temp'] . '"</b>  wurde vom School Office gelöscht.<br/>';


$msg .= 'Hello <br/>';
$msg .= '<br/>
The thesis: <b>"' . $ab['title_temp'] . '"</b> has been deleted by the School Office.<br/>';


return $msg;
