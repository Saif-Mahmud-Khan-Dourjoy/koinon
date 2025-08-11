<?php

global $recipient, $deletedOfferTitle;
$msg_d2 = '';
$msg_d2 .= content(162);
$recipient != null ?
    $msg_d2 .= '<p>Sehr geehrte:r '.$recipient['firstname'].' '.$recipient['lastname'].',</p>'
    : $msg_d2 .= '<p>Sehr geehrte Damen und Herren,</p>';

$msg_d2 .= '<p>Wir möchten Sie darüber informieren, dass Ihr Angebot für das Studienarbeit
 mit dem Titel "' . $deletedOfferTitle . '" wurde gelöscht.</p>

<p>Mit freundlichen Grüßen</p>
<p>Ihr Team der Studienfachberatung</p>';

$msg_d2 .= '<p>--- english version ---</p>';


$recipient != null ?
    $msg_d2 .= '<p>Dear '.$recipient['firstname'].' '.$recipient['lastname'].',</p>'
    : $msg_d2 .= '<p>Dear Sir or Madam,</p>';
$msg_d2 .= '<p>We would like to inform you that your offer for the study project with the title
 "' . $deletedOfferTitle. '" has just been deleted.</p>
<p>With kind regards</p>
<p>Your team of the Student Advisory Service</p>';

return $msg_d2;
