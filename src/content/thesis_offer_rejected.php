<?php

global $recipient, $theses;
$msg_d2 = '';
$msg_d2 .= content(158);
$recipient != null ?
    $msg_d2 .= '<p>Sehr geehrte:r '.$recipient['firstname'].' '.$recipient['lastname'].',</p>'
    : $msg_d2 .= '<p>Sehr geehrte Damen und Herren,</p>';
//error_log("*************TEMPLATE called from:***************** " . debug_backtrace()[0]['file']);
//error_log("TEMPLATE `thesis_offer_rejected.php` - Type of \$theses:----------->>> " . gettype($theses));
//error_log("TEMPLATE `thesis_offer_rejected.php` - Content of \$theses:----------->>> " . print_r($theses, true));
$msg_d2 .= '<p>Wir möchten Sie darüber informieren, dass Ihre Bewerbung für das Abschlussarbeit
 mit dem Titel "' . $theses['title'] . '" wurde abgesagt.</p>

<p>Mit freundlichen Grüßen</p>
<p>Ihr Team der Studienfachberatung</p>';

$msg_d2 .= '<p>--- english version ---</p>';

$recipient != null ?
    $msg_d2 .= '<p>Dear '.$recipient['firstname'].' '.$recipient['lastname'].',</p>'
    : $msg_d2 .= '<p>Dear Sir or Madam,</p>';

$msg_d2 .= '<p>We would like to inform you that your application for the thesis with the title
 "' . $theses['title']. '" has just been rejected.</p>
<p>With kind regards</p>
<p>Your team of the Student Advisory Service</p>';

return $msg_d2;
