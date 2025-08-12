<?php

global $db;
if (!defined('koinon_cms')) {
    die('no access!');
}

$emails_queue = $db->query("SELECT * FROM email_queue WHERE send_date <= CURRENT_DATE() AND NOT sent");
$ids = [];
while ($email = $emails_queue->fetch_assoc()) {
    $mailer = new MyMailer($email['message'], $email['title'], $email['recipient']);
    $success = $mailer->sendMyMail(true);
    if ($success) {
        $ids[] = $email['id'];
    }
}

if (!empty($ids)) {
    $ids = implode(",", $ids);
    $db->query('UPDATE email_queue SET sent = 1 WHERE id IN (' . $ids . ')');
}
