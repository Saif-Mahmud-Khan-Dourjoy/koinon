<?php

//PR- 710 , id = 733
$msg_f = content(733, "de");

$msg_f .= '<p>--- english version ---</p>';

$msg_f .= content(733, "en");

return $msg_f;
