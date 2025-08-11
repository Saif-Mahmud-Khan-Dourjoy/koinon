<?php /** @noinspection PhpUnhandledExceptionInspection */
global $db, $version, $config, $url_lang, $url_ftp;
require_once $url_ftp . 'thesis/models/ThesisModel.php';
require_once $url_ftp . 'thesis/controllers/ThesisStudentController.php';
require_once $url_ftp . 'thesis/views/ThesisStudentView.php';

use App\thesis\controllers\ThesisStudentController;
use App\thesis\models\ThesisModel;
use App\thesis\views\ThesisStudentView;

if (!defined('koinon_cms')) {
    die('no access!');
}

#565 - resend mail if final upload == 1, status still -3/-4 and current date  passed two months from submission date

$today = new DateTime('now');
$today->modify('-60 days');
$max = $today->format('Y-m-d');
$today->modify('-2 days');
$min = $today->format('Y-m-d');

$get_thesis_query = $db->execute_query("SELECT a.*, concat(sup.firstname, ' ', sup.lastname) AS betreuer_name, l.shortname
            FROM lehre__abschlussarbeiten a
            LEFT JOIN user sup ON a.betreuer=sup.username
            JOIN lehrstuhl l ON l.id = a.lehrstuhl
            WHERE
                a.date_abgabe IS NOT NULL AND
                a.date_abgabe > ? AND
                a.date_abgabe < ? AND
                ((a.status<3 AND (a.grade>0 OR a.grade_tumonline>0)) OR  -- status = -3
                 (a.status<3 AND thesis_version=1)) AND -- status = -4
                a.thesis_version = 1
", [$min, $max]);

$file_url = 'Theses/';
$controller = new ThesisStudentController(new ThesisStudentView($url_lang, $file_url), new ThesisModel($db), $url_lang, $file_url);

while ($thesis_db = $get_thesis_query->fetch_assoc()) {
    $date_submission = $thesis_db['date_abgabe'];
    $content = require($url_ftp . 'content/upload_thesis_final.php');
    $msg_title = 'Abschlussarbeit zu bewerten/Thesis to be graded: ' . $controller->ab_type_def[$thesis_db['type']] . ' für ' . $thesis_db['lastname'] . ', ' . $thesis_db['firstname'];
    $mail = new MyMailer($content, $msg_title, $thesis_db['betreuer'] . '@mytum.de');
    //mail other supervisor and all examiners
    if (!empty($thesis_db['betreuer_2'])) {
        $mail->AddAddress($thesis_db['betreuer_2'] . '@mytum.de');
    }
    $mail->AddAddress($thesis_db['pruefer_1'] . '@mytum.de');
    if (!empty($thesis_db['pruefer_2']) && $thesis_db['pruefer_2'] != $thesis_db['pruefer_1']) {
        $mail->AddAddress($thesis_db['pruefer_2'] . '@mytum.de');
    }
    $mail->addCC($thesis_db['student_mail']); // student
    $mail->addCC($controller->ansprechpartner_mail[$thesis_db['type']]); // school office
    $mailSuccess = $mail->sendMyMail();
}
