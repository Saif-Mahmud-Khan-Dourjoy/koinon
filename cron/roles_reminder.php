<?php
global $time, $db;
if (!defined('koinon_cms')) {
    die('no access!');
}

echo "\n" . date('Y-m-d H:i', $time) . ": Roles Reminder ";

// Check if it is monday
if (date('w') == 1) {
    $reminder_req = $db->query("SELECT u1.username as leitung, u2.username as manager FROM lehrstuhl l JOIN user u1 ON l.leitung_id=u1.id LEFT JOIN user u2 ON l.manager=u2.id JOIN rights__requests r ON r.chair=l.id WHERE NOT r.approved AND r.active;");
    if ($reminder_req->num_rows > 0) {
        $tumids = [];
        while ($reminders = $reminder_req->fetch_assoc()) {
            if (isset($reminders['manager']) and strlen((string) $reminders['manager']) == 7) {
                $tumids[] = $reminders['manager'];
            } else {
                $tumids[] = $reminders['leitung'];
            }
        }

        $tumids_unique = array_unique($tumids);


        $msg = content(133, 'de');
        $msg .= '<p>-----</p>';
        $msg .= content(133, 'en');

        $msg_title = vars('role_approval', 'de') . ' // ' . vars('role_approval', 'en');

        foreach ($tumids_unique as $tid) {
            $msg_recipient = $tid . '@mytum.de';

            $mail = new MyMailer($msg, $msg_title, $msg_recipient);

            if (!$mail->sendMyMail()) {
                if (empty($errorqueue)) {
                    $errorqueue = "Folgende Nachrichten konnten nicht versandt werden <p>";
                }
                $errorqueue .= "Mailer Error: " . $mail->ErrorInfo . "<br>";
                $request['sess']['error'] = $errorqueue;
                unset($request['post']['apply']);
            }
            $mail->ClearAddresses();
            $mail->SmtpClose();
        }
    }
    echo '\n role reminder: ' . $reminder_req->num_rows . ' sent';
}

if (date('w') == 2) {
    # MAIL TO RIGHT APPROVAL TEAM
    $reminder_approval_req = $db->query("SELECT o.contact_mail FROM rights__overview o JOIN rights__requests r ON r.right_id=o.id WHERE r.approved AND r.active AND r.status=1;");
    if ($reminder_approval_req->num_rows > 0) {
        $mailaddresses = [];
        while ($reminders_approval = $reminder_approval_req->fetch_assoc()) {
            $mailaddresses[] = $reminders_approval['contact_mail'];
        }

        $mailaddresses = array_unique($mailaddresses);

        $msg = content(134, 'de');
        $msg .= '<p>-----</p>';
        $msg .= content(134, 'en');

        $msg_title = vars('role_approval', 'de') . ' // ' . vars('role_approval', 'en');

        foreach ($mailaddresses as $tid) {
            $msg_recipient = $tid;

            $mail = new MyMailer($msg, $msg_title, $msg_recipient);

            if (!$mail->sendMyMail()) {
                if (empty($errorqueue)) {
                    $errorqueue = "Folgende Nachrichten konnten nicht versandt werden <p>";
                }
                $errorqueue .= "Mailer Error: " . $mail->ErrorInfo . "<br>";
                $request['sess']['error'] = $errorqueue;
                unset($request['post']['apply']);
            }
            $mail->ClearAddresses();
            $mail->SmtpClose();
        }
    }
    echo ' approval reminder: '.$reminder_approval_req->num_rows.' sent';
}
