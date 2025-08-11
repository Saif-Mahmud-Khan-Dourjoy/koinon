<?php

global $recipient, $theses;
$msg_d2 = '';
$msg_d2 .= content(163);
$recipient != null ?
    $msg_d2 .= '<p>Sehr geehrte:r '.$recipient['firstname'].' '.$recipient['lastname'].',</p>'
    : $msg_d2 .= '<p>Sehr geehrte Damen und Herren,</p>';

$msg_d2 .= '<p>Wir möchten Sie darüber informieren, dass Ihre Bewerbung für das Studienarbeit
 mit dem Titel "' . $theses['title'] . '" wurde genehmigt.</p>

<p>Mit freundlichen Grüßen</p>
<p>Ihr Team der Studienfachberatung</p>';

$msg_d2 .= '<p>--- english version ---</p>';

$recipient != null ?
    $msg_d2 .= '<p>Dear '.$recipient['firstname'].' '.$recipient['lastname'].',</p>'
    : $msg_d2 .= '<p>Dear Sir or Madam,</p>';

$msg_d2 .= '<p>We would like to inform you that your application for the study project with the title
 "' . $theses['title'] . '" has just been approved.</p>
<p>With kind regards</p>
<p>Your team of the Student Advisory Service</p>';

return $msg_d2;
