<?php
global $db;
// Send email to worker & supvervisoir

$school = $argv[1] ?? 'default'; // Optional variable school

// Dummy data
$school_hr = ["mgt" => "hr_mgt@mytum.de", "eng" => "hr_eng@mytum.de", "default" => "hr@mytum.de"];

// Notify contract start
$start_tomorrow_req = $db->query("SELECT * FROM time_tracking_contracts WHERE contract_start_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY);");

if ($start_tomorrow_req->num_rows > 0) {
    $contracts = [];

    while ($row = $start_tomorrow_req->fetch_assoc()) {
        $contracts[] = $row;
    }

    $msg_title = "[Kind Reminder] Welcome new HiWi";

    foreach ($contracts as $contract) {
        $msg = "Welcome " . $contract['firstname'] . " " . $contracts['lastname'] . " to the team !";
        $msg_recipient = $contract['email'];
        
        $mail = new MyMailer($msg, $msg_title, $msg_recipient);
        $mail->addCC(getEmailByUserId($contract['responsible_person_user_id']));
        if(isset($contract['responsible_person_user_id_2'])) {
            $mail->addCC(getEmailByUserId($contract['responsible_person_user_id_2']));
        }

        if (!$mail->sendMyMail()) {
            cronError("Folgende Nachrichten konnten nicht versandt werden <p> Mailer Error: " . $mail->ErrorInfo . "<br>");
        }

        $mail->ClearAddresses();
        $mail->SmtpClose();
    }
}
