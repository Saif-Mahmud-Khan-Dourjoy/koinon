<?php

if (!defined('koinon_cms')) {
    die("no access!");
}
global $db;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MyMailer extends PHPMailer
{
    /* common operations inherited from PHPMailer:
        $this->AddAddress(...), $this->addCC(...), $this->AddReplyTo(...);

        There are three ways of sending an email:
        -   $mail = new MyMailer(); $mail->setContent($content,$title); $mail->AddAddress($a); $success = $mail->sendMyMail();
            if(!$success){ $_SESSION['error'] = MyMailer::$errorqueue; <do error handling> }
        -   $mail = new MyMailer($content,$title,$a);                                          $success = $mail->sendMyMail();
            if(!$success){ $_SESSION['error'] = MyMailer::$errorqueue; <do error handling> }
        -   $success = MyMailer::simpleSendMail($content,$title,$a);
            if(!$success){ <do error handling> }
    */
    public static $errorqueue;
    private string $msg_text;
    private string $msg_title;
    public function __construct(string $msg_text = null, string $msg_title = null, string $msg_recipient = null, bool $send_now = true)
    {
        parent::__construct();
        global $config;
        # SETUP
        $this->IsSMTP();
        $this->Host     = MAIL_HOST;
        $this->SMTPAuth = true;
        $this->Port     = MAIL_PORT;
        if (!isset($_ENV['DOCKER']) || !$_ENV['DOCKER']) {
            $this->SMTPSecure = 'tls';
        }
        $this->Username = MAIL_USER;
        $this->Password = MAIL_PWD;
        $this->SMTPKeepAlive = true;
        $this->CharSet = 'utf-8';
        $this->SetLanguage("de");

        $this->From     = $config['mail'];
        $this->addBCC($config['mail']);
        $this->FromName = $config['title'];

        $this->WordWrap = 50;
        $this->IsHTML(true);
        $this->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];

        if ($msg_text or $msg_title) {
            $this->setContent($msg_text, $msg_title);
        }
        if ($msg_recipient) {
            $this->AddAddress($msg_recipient);
        }
    }

    public function setContent(string $msg_text, string $msg_title, $automatic_mail = true)
    {
        // Set $automatic_mail to False to disable the "Automatisch generierte Nachricht"
        global $config;
        $this->msg_text = $msg_text;
        $this->msg_title = $msg_title;
        $msg = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"><html><head>';
        $msg .= '<title>['.$config['title'].'] | '.$msg_title.'</title>';
        $msg .= '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">' .
                '<link rel="stylesheet" href="' . $config['url'] . 'css/print.css" />' .
                '</head><body>';

        $msg .= $msg_text;

        if ($automatic_mail) {
            $msg .= '<p>Automatisch generierte Nachricht/Automatically generated message | ' . $config['title'] . '</p>';
        }
        $msg .= '</body></html>';

        $msg_no_html = preg_replace('/\<br(\s*)?\/?\>/i', "\n", $msg);
        $msg_no_html = strip_tags((string) $msg_no_html);

        $this->AltBody = $msg_no_html;
        $this->MsgHTML($msg);
        $this->Subject = '['.$config['title'].'] | '.$msg_title;
        return $this;
    }

    public function smtpReset(): void
    {
        if ($this->smtp !== null and $this->smtp->connected()) {
            $this->smtp->reset();
        }
    }

    /**
     * @throws Exception
     */
    public function sendMyMail(bool $send_now = false, DateTime $send_date = null)
    {
        global $db;
        $recipients = array_slice(array_keys($this->all_recipients), 1);
        $in = str_repeat('?,', count($recipients) - 1) . '?';
        $stmt = $db->prepare("SELECT contact_mail FROM user WHERE instant_email = 0 AND contact_mail IN ($in)");
        $stmt->bind_param(str_repeat('s', count($recipients)), ...$recipients);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0 && !$send_now) {
            $query = "INSERT INTO email_queue(recipient, title, message, sent, send_date) VALUES";
            $values = [];
            while ($email = $result->fetch_column()) {
                $query .= "(?,?,?,?,?)";
                $values[] = $email;
                $values[] = $this->msg_title;
                $values[] = $this->msg_text;
                $values[] = 0; // is not sent
                $values[] = $send_date == null ? (new DateTime("next monday"))->format("Y-m-d") : $send_date;
                $key = array_search($email, $recipients);
                unset($recipients[$key]); // remove email from list and not send them email after the loop
            }
            $query = rtrim($query, ',');
            $stmt = $db->prepare($query);
            $return_status = $stmt->execute($values);
            $this->clearAddresses();
        }
        $stmt->close();
        if (count($recipients) == 0) {
            return $return_status;
        }
        foreach ($recipients as $recipient) {
            $this->addAddress($recipient);
        }
        if (DEBUG and (!isset($_ENV['DOCKER']) || !$_ENV['DOCKER'])) {
            $_SESSION['info'] = 'This message would have been sent on a non-debug system:<br />'.$this->AltBody;
            $return_status = true;
        } else {
            $return_status = $this->Send();
            $this->handleErrorQueue($return_status);
        }
        $this->ClearAddresses();
        $this->SmtpClose();
        return $return_status;
    }

    /**
     * @throws Exception
     */
    public static function simpleSendMail($msg_text, $msg_title, $recipient): bool
    {
        $mail = new MyMailer($msg_text, $msg_title, $recipient);

        $mailSuccess = $mail->sendMyMail();
        if (!$mailSuccess) {
            $_SESSION['error'] = MyMailer::$errorqueue;
        }
        return $mailSuccess;
    }
    private function handleErrorQueue($return_status): void
    {
        if (!$return_status) {
            if (empty(MyMailer::$errorqueue)) {
                MyMailer::$errorqueue = "Folgende Nachrichten konnten nicht versandt werden / The following messages could not be sent <p>";
            }
            MyMailer::$errorqueue .= "Mailer Error: " . $this->ErrorInfo . "<br />";
        }
    }
}
