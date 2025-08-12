<?php

//PR - 6, id = 728
$msg_f = content(728, "de");

$msg_f .= '<p>--- english version ---</p>';

$msg_f .= content(728, "en");

return $msg_f;
