<?php

global $msg_recipient, $date_msg_de,$thesis,$date_msg_eng;
$msg_d2 = '<p>Sehr geehrte:r ' . $msg_recipient['firstname'] . ' ' . $msg_recipient['lastname'] . ',</p>
<p>Dies ist eine Erinnerung: '.$date_msg_de.' für die Abschlussarbeit mit dem Titel "'. $thesis['title'] .'" ist für morgen geplant.</p>

<p>Mit freundlichen Grüßen</p>
<p>Ihr Team der Studienfachberatung</p>';

$msg_d2 .= '<p>--- english version ---</p>';


$msg_d2 .= '<p>Dear ' . $msg_recipient['firstname'] . ' ' . $msg_recipient['lastname'] . ',</p>
<p>This is a reminder: '.$date_msg_eng.' for the thesis entitled "'. $thesis['title'] .'" is planned for tomorrow.</p>

<p>With kind regards</p>
<p>Your team of the Student Advisory Service</p>';

return $msg_d2;
