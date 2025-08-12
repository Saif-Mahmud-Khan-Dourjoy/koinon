<?php

global $db, $url_ftp, $url_lang, $time, $user_type, $userdata;
const koinon_cms = true;

$access	= 0;
$rights = 0;
$module = 19;
require_once('includes/global.php');

$filename	=	'praktikum_confirmation';
$dir		=	'praktikum';
$subdir     =   'prak';
$file_url   =   'Praktikum/';

//$config['box_right'] = content();


if (isset($request['get']['confirm'])) {
    $fields = ['token'];
    foreach ($fields as $field) {
        $request['db'][$field] ??= '';
    }
    $prak_conf = new PolyForm();
    echo '<h1>'. vars('prak_confirm').'</h1>';
    echo '<br>';
    $prak_conf->initialize($url_lang . $file_url . '?confirm=' . $request['db']['confirm']);
    $prak_conf->add((new FormField('token'))->setDefaultValue($request['db']['token'])->setRequired(true));
    $prak_conf->transact(vars('submit'), $url_lang . $file_url);
    if ($prak_conf->isFilled()) {
        $token = $db->real_escape_string($request['db']['token']);

        $check_query = "SELECT id FROM internship WHERE token = '$token'";
        $result = $db->query($check_query);

        if ($result && $result->num_rows > 0) {
            $_SESSION['success'] = vars('valid_token');
            redirect($url_lang . '/Praktikum/Confirmation/token/' . urlencode((string) $token));
        } else {
            $_SESSION['error'] = vars('invalid_token');
            redirect($url_lang . $file_url);
        }
    }
}

if (isset($request['get']['token'])) {
    $token = $db->real_escape_string($request['get']['token']);

    $query = "SELECT * FROM internship WHERE active = 1 AND token = '$token' AND (status = 0 OR status = 3)";
    $praktikum_req = $db->query($query);

    require_once($url_ftp . 'templates/top.php');
    echo '<h1>'. vars('prak_confirm').'</h1>';

    echo '<table class="table table-standard">';
    echo '<thead><tr><th>' . vars('student') . '</th><th>' . vars('Praktikumstelle') . '</th><th>' . vars('Dauer') . '</th><th>' . vars('startdatum') . '</th><th>' . vars('enddatum') . '</th><th>' . vars('betreuername') . '</th><th>' . vars('actions') . '</th></tr></thead>';
    while ($praktikum = $praktikum_req->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $praktikum['vorname'] . ' ' . $praktikum['name'] . ' (' . $praktikum['matrikelnummer'] . ')</td>';
        echo '<td>' . $praktikum['name_stelle'] . ' </td>';
        echo '<td>' . $praktikum['woche'] . '</td>';
        echo '<td>' . $praktikum['startdatum'] . '</td>';
        echo '<td>' . $praktikum['enddatum'] . '</td>';
        echo '<td>' . $praktikum['betreuername'] . '</td>';
        echo '<td>';
        if ($praktikum['status'] == 0) {
            echo '<a class="btn btn-success" href="' . $url_lang . $file_url . '?approve_start=' . $db->real_escape_string($praktikum['id']) . '"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span></a> ';
            echo '<a class="btn btn-danger" href="' . $url_lang . $file_url . '?reject_start=' . $db->real_escape_string($praktikum['id']) . '"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span></a>';
        }
        if ($praktikum['status'] == 3) {
            echo '<a class="btn btn-success" href="' . $url_lang . $file_url . '?approve_complete=' . $db->real_escape_string($praktikum['id']) . '"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span></a> ';
            echo '<a class="btn btn-danger" href="' . $url_lang . $file_url . '?reject_complete=' . $db->real_escape_string($praktikum['id']) . '"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span></a>';
        }
        echo '</td>';
        echo '</tr>';
    }
    echo '</table>';
    require_once($url_ftp .'templates/bottom.php');
}

if (isset($request['get']['approve_start'])) {
    if ((int)$request['db']['approve_start'] > 0) {
        $praktikum_req = $db->query("SELECT * FROM internship  WHERE active AND id='" . $db->real_escape_string($request['db']['approve_start']) . "'");
        if ($praktikum_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }
        $praktikum = $praktikum_req->fetch_assoc();
    }

    if (isset($request['db']['submit'])) {
        $praktikum_req = $db->query("SELECT * FROM internship WHERE active AND id='" . $db->real_escape_string($request['db']['approve_start']) . "'");
        if ($praktikum_req->num_rows == 1) {
            $praktikum = $praktikum_req->fetch_assoc();

            if ($praktikum['status'] == 0) {
                $upd = "UPDATE internship SET status = 1 WHERE active AND id='" . $db->real_escape_string($request['db']['approve_start']) . "'";

                $msg = require __DIR__ . '/content/praktikum_confirm_by_institution.php';
                $msg_title = 'Confirmed by Internship Office';
                $msg_recipient = $db->real_escape_string($praktikum['tum_email']);

                // fetching email from db
                /*$email_row = getSchoolContactEmail('Internship');
                // checking if query returned a result and if the 'email' field is set in the result
                if ($email_row && isset($email_row['email'])) {
                    // if both conditions are true assigning the email to the variable $msg_recipient2
                    $msg_recipient2 = $email_row['email'];
                } else {
                    $_SESSION['error'] = vars('contact_mail_not_exist');
                    redirect($url_lang . '/Praktikum');
                }*/
                $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                //$mail->AddCC($msg_recipient2);

                if (!$mail->sendMyMail()) {
                    $request['sess']['error'] = MyMailer::$errorqueue;
                    unset($request['post']['submit']);
                }
                $_SESSION['success'] = vars('success_sendmail');
                $db->query($upd);
                $_SESSION['success'] .= '' . vars('success_editedinternship');
            } else {
                $_SESSION['error'] = vars('not_found');
            }
            redirect($url_lang . $file_url);
        }
    }

    if (!isset($request['db']['submit'])) {
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('approve_start') . '</h1>';

        echo '<h2>' . vars('details') . '</h2>';

        $confirm = new Form();
        $confirm->initialize($url_lang . $file_url . '?approve_start=' . $request['db']['approve_start'], 'submit');
        $confirm->input_fixed(vars('vorname'), $praktikum['vorname']);
        $confirm->input_fixed(vars('name'), $praktikum['name']);
        $confirm->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $confirm->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $confirm->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $confirm->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $confirm->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $confirm->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        $confirm->transact(vars('confirm'), $url_lang . $file_url . 'Confirmation');

        require_once($url_ftp . 'templates/bottom.php');
    }
}

if (isset($request['get']['reject_start'])) {
    if ((int)$request['db']['reject_start'] > 0) {
        $praktikum_req = $db->query("SELECT * FROM internship  WHERE active AND id='" . $db->real_escape_string($request['db']['reject_start']) . "'");
        if ($praktikum_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }
    }

    $praktikum = $praktikum_req->fetch_assoc();

    if (isset($request['db']['submit'])) {
        $praktikum_req = $db->query("SELECT * FROM internship WHERE active AND id='" . $db->real_escape_string($request['db']['reject_start']) . "'");
        if ($praktikum_req->num_rows == 1) {
            $praktikum = $praktikum_req->fetch_assoc();
            $msg_recipient2 = $db->real_escape_string($praktikum['betreuer_email']);

            if ($praktikum['status'] == 0) {
                $upd = "UPDATE internship SET status = 6 WHERE active AND id='" . $db->real_escape_string($request['db']['reject_start']) . "'";
                $msg = require __DIR__ . '/content/praktikum_reject_c.php';

                $msg_title = 'Start of your internship is not possible, it was rejected by Internship Supervisor';
                $msg_recipient = $db->real_escape_string($praktikum['tum_email']);
                $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                $mail->AddCC($msg_recipient2);

                if (!$mail->sendMyMail()) {
                    $request['sess']['error'] = MyMailer::$errorqueue;
                    unset($request['post']['apply']);
                }
                $_SESSION['success'] = vars('success_sendmail');

                $db->query($upd);
                $_SESSION['success'] .= '' . vars('success_editedinternship');
            } else {
                $_SESSION['error'] = vars('not_found');
            }
            redirect($url_lang . $file_url);
        }
    }

    if (!isset($request['db']['submit'])) {
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('reject_start') . '</h1>';

        echo '<h2>' . vars('details') . '</h2>';

        $confirm = new Form();
        $confirm->initialize($db->real_escape_string($url_lang . $file_url . '?reject_start=' . $request['db']['reject_start']), 'submit');
        $confirm->input_fixed(vars('vorname'), $praktikum['vorname']);
        $confirm->input_fixed(vars('name'), $praktikum['name']);
        $confirm->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $confirm->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $confirm->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $confirm->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $confirm->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $confirm->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        $confirm->transact(vars('reject'), $url_lang . $file_url .'Confirmation');

        require_once($url_ftp . 'templates/bottom.php');
    }
}

if (isset($request['get']['approve_complete'])) {
    if ((int)$request['db']['approve_complete'] > 0) {
        $praktikum_req = $db->query("SELECT * FROM internship  WHERE active AND id='" . $db->real_escape_string($request['db']['approve_complete']) . "'");
        if ($praktikum_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }
        $praktikum = $praktikum_req->fetch_assoc();
    }

    if (isset($request['db']['submit'])) {
        $praktikum_req = $db->query("SELECT * FROM internship WHERE active = 1 AND id = '" . $db->real_escape_string($request['get']['approve_complete']) . "' AND status = 3");

        if ($praktikum_req->num_rows == 1) {
            $praktikum = $praktikum_req->fetch_assoc();

            $upd = "UPDATE internship SET status = 4 WHERE active = 1 AND id = '" . $db->real_escape_string($request['get']['approve_complete']) . "' AND status = 3";

            if ($db->query($upd)) {
                $msg = require __DIR__ . '/content/praktikum_complete_confirm_by_institution.php';
                $msg_title = 'Confirmation of the completion of your internship by internship supervisor';
                $msg_recipient = $db->real_escape_string($praktikum['tum_email']);

                $email_row = getSchoolContactEmail('Internship');

                if ($email_row && isset($email_row['email'])) {
                    $msg_recipient2 = $email_row['email'];

                    $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                    //$mail->AddCC($msg_recipient2);

                    if (!$mail->sendMyMail()) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                    } else {
                        $_SESSION['success'] = vars('success_sendmail');
                    }
                } else {
                    $_SESSION['error'] = vars('contact_mail_not_exist');
                }

                $_SESSION['success'] .= vars('success_editedinternship');
            } else {
                $_SESSION['error'] = vars('update_failed');
            }
            redirect($url_lang . $file_url);
        } else {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }
    }

    if (!isset($request['db']['submit'])) {
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('approve_complete') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';

        $confirm = new Form();
        $confirm->initialize($url_lang . $file_url . '?approve_complete=' . $request['get']['approve_complete'], 'submit');
        $confirm->input_fixed(vars('vorname'), $praktikum['vorname']);
        $confirm->input_fixed(vars('name'), $praktikum['name']);
        $confirm->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $confirm->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $confirm->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $confirm->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $confirm->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $confirm->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        $confirm->transact(vars('confirm'), $url_lang . $file_url);

        require_once($url_ftp . 'templates/bottom.php');
    }
}

if (isset($request['get']['reject_complete'])) {
    if ((int)$request['get']['reject_complete'] > 0) {
        $praktikum_req = $db->query("SELECT * FROM internship WHERE active = 1 AND id = '" . $db->real_escape_string($request['get']['reject_complete']) . "' AND status = 3");

        if ($praktikum_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($url_lang . $file_url);
        }

        $praktikum = $praktikum_req->fetch_assoc();
    }

    if (isset($request['db']['submit'])) {
        $praktikum_req = $db->query("SELECT * FROM internship WHERE active = 1 AND id = '" . $db->real_escape_string($request['get']['reject_complete']) . "' AND status = 3");

        if ($praktikum_req->num_rows == 1) {
            $praktikum = $praktikum_req->fetch_assoc();
            $msg_recipient2 = $db->real_escape_string($praktikum['betreuer_email']);

            if ($praktikum['status'] == 3) {
                $upd = "UPDATE internship SET status = 6 WHERE active = 1 AND id = '" . $db->real_escape_string($request['get']['reject_complete']) . "' AND status = 3";

                $msg = require __DIR__ . '/content/praktikum_reject_c.php';
                $msg_title = 'Confirmation of the completion of your internship by the internship supervisor was refused';
                $msg_recipient = $db->real_escape_string($praktikum['tum_email']);

                $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                $mail->AddCC($msg_recipient2);

                if (!$mail->sendMyMail()) {
                    $request['sess']['error'] = MyMailer::$errorqueue;
                    unset($request['post']['apply']);
                } else {
                    $_SESSION['success'] = vars('success_sendmail');
                }

                if ($db->query($upd)) {
                    $_SESSION['success'] .= vars('success_editedinternship');
                } else {
                    $_SESSION['error'] = vars('update_failed');
                }
            } else {
                $_SESSION['error'] = vars('not_found');
            }
            redirect($url_lang . $file_url);
        }
    }

    if (!isset($request['db']['submit'])) {
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('reject_complete') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';

        $confirm = new Form();
        $confirm->initialize($url_lang . $file_url . '?reject_complete=' . $request['get']['reject_complete'], 'submit');
        $confirm->input_fixed(vars('vorname'), $praktikum['vorname']);
        $confirm->input_fixed(vars('name'), $praktikum['name']);
        $confirm->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $confirm->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $confirm->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $confirm->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $confirm->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $confirm->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        $confirm->transact(vars('reject'), $url_lang . $file_url . 'Confirmation');

        require_once($url_ftp . 'templates/bottom.php');
    }
}

if (!isset($request['get']['confirm']) && !isset($request['get']['token']) && !isset($request['get']['approve_start']) && !isset($request['get']['reject_start']) && !isset($request['get']['approve_complete']) && !isset($request['get']['reject_complete'])) {
    require_once($url_ftp.'templates/top.php');

    echo '<h1>'. vars('prak_confirm').'</h1>';
    echo '<p>'.vars('prak_confirm_text').'</p>';


    echo '<a href="' . $url_lang . $file_url . 'Confirmation" role="button" class="btn btn-primary">' . vars('bestaetigung') . '</a>';


    require_once($url_ftp.'templates/bottom.php');

}
