<?php
global $db;
require_once (__DIR__."/cron-utils.php");
if (!defined('koinon_cms')) {
    die('no access!');
}

$school = $argv[1] ?? 'default'; // Optional variable school

$school_hr = ["mgt" => "hr_mgt@mytum.de", "eng" => "hr_eng@mytum.de", "default" => "hr@mytum.de"];

// Notify contract end
$expire_in_30_req = $db->query("SELECT * FROM time_tracking_contracts WHERE contract_end_date = DATE_ADD(CURDATE(), INTERVAL 30 DAY);");

if ($expire_in_30_req->num_rows > 0) {
    $contracts = [];
    while ($row = $expire_in_30_req->fetch_assoc()) {
        $contracts[] = $row;
    }

    $msg_title = "[Action Required] Your Hiwi Contract";
    $msg = "Hello from HiWi HR Team";


    foreach ($contracts as $contract) {
        $msg_recipient = $contract['email'];
        try {
            $mail = new MyMailer($msg, $msg_title, $msg_recipient);
            $mail->addCC(getEmailByUserId($contract['responsible_person_user_id']));
            if(isset($contract['responsible_person_user_id_2'])) {
                $mail->addCC(getEmailByUserId($contract['responsible_person_user_id_2']));
            }
            //$mail->addCC($school_hr[$school]); // HR based on school

            if (!$mail->sendMyMail()) {
                cronError("Folgende Nachrichten konnten nicht versandt werden <p> Mailer Error: " . $mail->ErrorInfo . "<br>");
            }
            $mail->ClearAddresses();
            $mail->SmtpClose();
        } catch (\PHPMailer\PHPMailer\Exception|Exception) {

        }
    }
}
