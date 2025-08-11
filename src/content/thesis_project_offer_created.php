<?php

global $url_lang, $offerId,$recipient,$request;

$file_url = 'Theses/Projects/';
$baseURL = $url_lang . $file_url . 'details/'. $offerId;
$msg_d2 = "";
$msg_d2 .= content(161);
$recipient != null ?
    $msg_d2 .= '<p>Sehr geehrte:r '.$recipient['firstname'].' '.$recipient['lastname'].',</p>'
    : $msg_d2 .= '<p>Sehr geehrte Damen und Herren,</p>';

$msg_d2 .= '<p>Wir möchten Sie darüber informieren, dass soeben ein neues Angebot für ein Studienarbeit
 mit dem Titel "'.$request['post']['title'].'" erstellt wurde. Für weitere Details können Sie diesem <a href="'.$baseURL.'" style="color: green; text-decoration: underline;">link</a> folgen.</p>

<p>Mit freundlichen Grüßen</p>
<p>Ihr Team der Studienfachberatung</p>';

$msg_d2 .= '<p>--- english version ---</p>';

$recipient != null ?
            $msg_d2 .= '<p>Dear '.$recipient['firstname'].' '.$recipient['lastname'].',</p>'
            : $msg_d2 .= '<p>Dear Sir or Madam,</p>';

$msg_d2 .= '<p>We would like to inform you that a new offer for a study project with the title "'.$request['post']['title'].'" has just been created.
 For more details you can follow this <a href="'.$baseURL.'" style="color: green; text-decoration: underline;">link</a>.</p>
<p>With kind regards</p>
<p>Your team of the Student Advisory Service</p>';

return $msg_d2;
