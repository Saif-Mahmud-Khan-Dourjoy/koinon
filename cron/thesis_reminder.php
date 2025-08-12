<?php
global $db, $config, $url_ftp;
global $studiengang, $chair, $date_beginn, $date_final, $ab, $ab_type_def,$request;
if (!defined('koinon_cms')) {
    die('no access!');
}

$ab_type = [1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
$study_req = $db->query("SELECT a.id, s.id as studiengangid, s.name, s.kennzahl, a.type, a.abschlussid, a.type_duration, a.duration_unit, a.meldung, a.zulassung, a.presentation_req, a.graded_presentation, a.questionnaire, a.central_upload, a.sperrvermerk, a.two_examiners, a.double_title, a.initial_language, a.anschrift, a.ansprechpartner, a.ansprechpartner_mail, a.extension_mail, a.mandatory_expose FROM lehre__abschlussarbeiten_studiengang a JOIN studiengang s ON a.studiengang=s.id WHERE s.active AND a.active ORDER BY a.studiengang, a.type");
$study_type_select[0] = vars('preselect_option');
while ($study_tmp = $study_req->fetch_assoc()) {
    $addon_erasmus = $study_tmp['abschlussid'] == 98 ? ' (Exchange)' : '';
    $ab_type_def[$study_tmp['id']] = $ab_type[$study_tmp['type']] . $addon_erasmus;
    $studiengang[$study_tmp['id']] = $study_tmp['name'];
}

// Fetch thesis records where status is 1 or 2, and active = 1, with deadlines within the next month
$ab_req = $db->query("SELECT * FROM lehre__abschlussarbeiten WHERE (status = 1 OR status = 2)
                                         AND (grade = null OR grade_tumonline = null)
                                         AND thesis_version = 0
                                         AND active = 1
                                         AND (COALESCE(verlaengerung_final, date_end) BETWEEN CURDATE() AND CURDATE() + INTERVAL 1 MONTH);");

if ($ab_req->num_rows > 0) {

    // Fetch Lehrstuhl records once outside the loop
    $chair_req = $db->query("SELECT l.id, l.name FROM lehrstuhl l WHERE l.active");
    while ($chairtmp = $chair_req->fetch_assoc()) {
        $chair[$chairtmp['id']] = $chairtmp['name'];
    }

    // Reminder intervals to check for: 6 days and 30 days
    $reminder_days = [6, 30];

    while ($ab = $ab_req->fetch_assoc()) {
        $date_now = new DateTime();
        $date_beginn = new DateTime($ab['date_beginn']);

        // Handle date parsing for verlängerung_final or fallback to date_end
        try {
            $date_final = new DateTime($ab['verlaengerung_final'] ?? $ab['date_end']);
        } catch (Exception $e) {
            cronWarn('Invalid date format for thesis ID: ' . $ab['id']);
            continue;  // Skip this entry if date is invalid
        }

        // Calculate the difference between now and the final date
        $reminder_interval = $date_now->diff($date_final);
        $days_difference = $reminder_interval->days;
        $is_future = $reminder_interval->invert == 0;

        // Loop through the reminder days (6 and 30)
        foreach ($reminder_days as $days) {
            if ($days_difference == $days && $is_future) {
                $msg = require ($url_ftp. 'content/thesis_reminder_deadline.php');
                $msg_title = $config['school'] . '-Portal | Reminder(' . $days . ' days to End Date)/Erinnerung(' . $days . ' Tage vor dem Enddatum): Deadline Enddatum Thesis am ' . $date_final->format('d.m.Y');

                // Send the email
                $mail = new MyMailer($msg, $msg_title, $ab['student_mail']);
                if (!$mail->sendMyMail()) {
                    cronWarn('Failed to send mail for thesis ID: ' . $ab['id']);
                }
            }
        }
    }
} else {
    echo 'No thesis found to process';
}