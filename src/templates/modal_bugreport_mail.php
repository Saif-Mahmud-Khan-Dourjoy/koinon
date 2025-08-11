<?php

global $request, $user_type, $config, $date_today, $db;
const koinon_cms = true;

$access	= 0;
$rights = 0;
require_once('../includes/global.php');
if (!isset($userdata) && !valid_email($request['db']['contact_mail'])) {
    echo '{"success" : false, "message" : "Bitte gültige Mailadresse angeben!"}';
} elseif (!isset($request['db']['message'])) {
    echo '{"success" : false, "message" : "Bitte geben Sie an, wo/wie der Fehler / das Problem aufgetreten ist!"}';
} elseif (strlen((string) $request['db']['message']) < 10) {
    echo '{"success" : false, "message" : "Meldung muss min. 10 Zeichen lang sein"}';
} else {
    $err_text = str_replace('\n', '<br />', $request['db']['message']);
    $msg = '<strong>Aufgerufene Seite:</strong> '.$request['db']['referer'].'<br /><strong>Browser:</strong> '.strip_tags((string) $_SERVER['HTTP_USER_AGENT']).'<br />';
    if (isset($userdata)) {
        $msg .= '<strong>LRZ-Kennung:</strong> '.$userdata['username'].'<br />
		<strong>Name:</strong> '.$userdata['firstname'].' '.$userdata['lastname'].'<br />';
    } else {
        $msg .= '<strong>Mail:</strong> '.$request['db']['contact_mail'].'<br />';
    }
    $msg .= '<strong>Benutzerstatus:</strong> '.$user_type. '<br /><br />'.$err_text;

    $support_email_req = getSchoolContactEmail('Support');
    $report_per_day = $db->query("SELECT COUNT(*) FROM bugreport_logs WHERE date ='".$date_today."' GROUP BY date")->fetch_column();
    if ($report_per_day > 24) {
        echo '{"success": false, "message" : "'.vars('max_25_bugs').'"}';
        return;
    }
    $_SESSION['bugreport'] ??= 0;
    if ((int)$_SESSION['bugreport'] >= 5) {
        echo '{"success": false, "message" : "'.vars('max_5_bugs').'"}';
        return;
    }
    $_SESSION['bugreport']++;
    if ($support_email_req) {
        $mailSubject = 'Bugreport';
        $support_email = $support_email_req['email'];

        $mail = new MyMailer($msg, $mailSubject, $support_email_req['email']);
        $mail->AddReplyTo(isset($userdata) ? $userdata['username'].'@mytum.de' : $request['db']['contact_mail']);
        $bad_res = attach_file('bug_pdf', $mail);
        if ($bad_res) {
            echo $bad_res;
            return;
        }
        $mailSuccess = $mail->sendMyMail();

        if (!$mailSuccess) {
            echo '{"success" : false, "message" : "'.str_replace('"', '\"', MyMailer::$errorqueue).'"}';
        } else {
            $stmt = $db->prepare('INSERT INTO bugreport_logs(message, username, date) VALUES(?,?,?)');
            $stmt->bind_param('sss', $err_text, $userdata['username'], $date_today);
            $stmt->execute();
            $stmt->close();
            echo '{"success": true, "message" : "<b>Vielen Dank</b><br>Wir werden Sie informieren, wenn der Fehler behoben wurde!"}';
        }
    } else {
        echo '{"success": false, "message" : "Die E-Mail kann nicht gesendet werden, da die Schule keine E-Mail-Adresse im Kontaktmanagement bereitstellt für: Support"}';
    }
}
function attach_file($file, $mail) // will check file and attach to email
{
    if (isset($_FILES[$file]) && $_FILES[$file]['error'] == UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES[$file]['tmp_name'];
        $fileName = $_FILES[$file]['name'];
        $fileSize = $_FILES[$file]['size'];
        $fileType = $_FILES[$file]['type'];
        $contents = file_get_contents($fileTmpPath);
        if (preg_match('/\/JavaScript|\/JS|\/AA|\/OpenAction|\/RichMedia/i', $contents)) {
            return '{"success": false, "message": "Die PDF-Datei enthält schädliche Inhalte."}';
        }
        // max size 10MB
        if (($fileType == 'application/pdf' ||
            $fileType == 'image/png' ||
            $fileType == 'image/jpeg' ||
            $fileType == 'image/jpg') && $fileSize <= 8388608) {
            $mail->AddAttachment($fileTmpPath, $fileName);
        } else {
            return '{"success": false, "message": "Die PDF-Datei/Image darf maximal 8 MB groß sein."}';
        }
    }
}
