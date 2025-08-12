<?php

class BugReportController
{
    public mixed $url;
    private readonly array $config;
    public string $date_today;
    private $user_type;


    public function __construct(private readonly BugReportModel $model, private readonly BugReportView $view)
    {
        global $url, $config, $user_type, $date_today;

        $this->config = $config;
        $this->url = $url;
        // $this->userdata = $userdata;
        $this->user_type = $user_type;
        $this->date_today = $date_today;
    }

    public function index($userdata): void
    {
        $current_file = $_SERVER['REQUEST_URI'] ?? '';
        $current_file = strip_tags((string) $current_file);
        $useragent = strip_tags((string) $_SERVER['HTTP_USER_AGENT']);

        $report_per_day = $this->model->getNumTodayBugReport($this->date_today);
        $this->view->render($current_file, $useragent, $report_per_day, $this->user_type, $this->config, $this->url, $userdata);
    }

    public function submit($request, $userdata): void
    {
        global $userdata;

        if (!isset($userdata) && (!isset($request['db']['contact_mail']) || !valid_email($request['db']['contact_mail']))) {
            echo '{"success" : false, "message" : "Bitte gültige Mailadresse angeben!" }';
        } elseif (!isset($request['db']['message'])) {
            //            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            //                echo '{"success" : false, "message" : "Bitte geben Sie an, wo/wie der Fehler / das Problem aufgetreten ist!"}';
            //                exit;
            //            }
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
            $msg .= '<strong>Benutzerstatus:</strong> '.$this->user_type. '<br /><br />'.$err_text;

            $support_email_req = $this->model->getSupportEmail();
            $report_per_day = $this->model->getNumTodayBugReport($this->date_today);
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

                $mail = new MyMailer($msg, $mailSubject, $support_email_req['email']);
                $mail->AddReplyTo(isset($userdata) ? $userdata['username'].'@mytum.de' : $request['db']['contact_mail']);
                $bad_res = $this->attach_file('bug_pdf', $mail);
                if ($bad_res) {
                    echo $bad_res;
                    return;
                }
                $mailSuccess = $mail->sendMyMail();

                if (!$mailSuccess) {
                    echo '{"success" : false, "message" : "'.str_replace('"', '\"', MyMailer::$errorqueue).'"}';
                } else {
                    $this->model->addBugReport(err_text: $err_text, username: $userdata['username'], date_today: $this->date_today);
                    echo '{"success": true, "message" : "<b>Vielen Dank</b><br>Wir werden Sie informieren, wenn der Fehler behoben wurde!"}';
                }
            } else {
                echo '{"success": false, "message" : "Die E-Mail kann nicht gesendet werden, da die Schule keine E-Mail-Adresse im Kontaktmanagement bereitstellt für: Support"}';
            }
        }
    }

    public function attach_file($file, $mail) // will check file and attach to email
    {
        if (!isset($_FILES[$file])) {
            return '{"success": false, "message": "Datei size is more than 8mb!"}';
        }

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
}
