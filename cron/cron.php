<?php
global $db;

global $config;
global $current_error;
const koinon_cms = true;

// our own autoloader for koinon classes
function autoload(string $className): void
{
    if (str_starts_with($className, 'koinon\\')) {
        $name = str_replace('koinon\\', '', $className);
        // all koinon instances should use '/' as a folder delimiter
        $name = str_replace('\\', '/', $name);
        global $url_ftp;
        require_once $url_ftp . $name . '.php';
    }
}

spl_autoload_register("autoload");

require_once __DIR__.'/'.'../vendor/autoload.php';
require_once ('../src/includes/config.php');
require_once ('../src/includes/access.php');
require_once ('../src/includes/db_connection.php');
require_once ('../src/includes/system_config.php');
require_once ('../src/includes/functions.php');
require_once ('../src/includes/mailer.php');
require_once ('../src/includes/lang.php');

$tasks = [
    'Update semesters (old)' => 'semester.php',
    'Fetch examiners from TUMonline (webservice)' => 'examiners.php',
    'Fetch persons (webservice)' => 'source_persons.php',
    'Fetch courses (webservice)' => 'source_courses.php',
    'Fetch students for courses (webservice)' => 'source_courses_students.php',
    'Import data for LD' => 'lehrdeputat_application_round_start.php',
    'Send email queue' => 'email_queue.php',
    'Send reminders for role requests' => 'roles_reminder.php',
    'Send thesis reminders' => 'thesis_reminder.php',
    'Send thesis final upload reminders' => 'thesis_final_upload_reminder.php',
    'Update holidays' => 'holiday_update.php',
    'Fetch semesters' => 'source_semester_api.php',
    'Fetch study years' => 'source_year_api.php',
    'Fetch exam courses' => 'source_exam_courses.php',
    'Fetch exams' => 'exam_api.php',
    'Fetch organisations' => 'org_api.php',
    'Fetch roles' => 'auth_api.php',
    // 'Fetch Organisation data' => 'auth_org_api.php', // takes a LONG time and this data currently is not in use
    'Fetch Degree Programs' => 'studiengang_api.php',
    'Fetch Subjects' => 'subjects_api.php',
    'Fetch Intended Degree' => 'intended_degrees_api.php',
    'Fetch course classifications' => 'course_classifications_api.php',
    'Fetch course category coursesUid' => 'course_category_service_api.php',
    'Fetch course lectureship functions' => 'course_lectureship_functions_api.php',
    'Fetch course type' => 'course_types_api.php',
    'Fetch courses groups lectureship data' => 'course_api.php',
//     'Fetch curriculum' => 'curriculum_element_service.php',
//     'Fetch curriculum module handbook node description' => 'curriculum_node_descriptions.php',
//     'Fetch curriculum module handbook assigned persons' => 'curriculum_assigned_persons.php',
//     'Fetch curriculum module handbook node templates' => 'curriculum_node_templates.php',
    'Contract Start Reminder' => 'time_tracking_contract_start_reminder.php',
    'Contract Expiration Reminder' => 'time_tracking_contract_expiration_reminder.php',
    'Apply Scheduled Work Configurations To Contracts' => 'time_tracking_contract_scheduled_edit.php',
    'Delete older contracts' => 'time_tracking_delete_older_contracts.php',
    'manage leave hours of old contracts' => 'time_tracking_leave_carryover.php',
    'fetch source country using api' => 'source_country_api.php'
//'Export Final Thesis to D3 System' => 'thesis_archive.php'
];

$report = [];
$logs = [];
$failed = false;

set_error_handler('cronErrorHandler', E_ALL);

function cronErrorHandler(int $code, string $message): void
{
    global $current_error;

    $backtrace = debug_backtrace();

    //Set message/log info
    $subject = 'Error ' . $code . ' - ' . date("F j, Y, g:i a");
    $body = "Stack trace:\n";

    foreach ($backtrace as $stackframe) {
        $body .= 'at ' . ($stackframe['file'] ?? '?') . ':' . ($stackframe['line'] ?? '?') . ' ' . ($stackframe['class'] ?? '') . '.' . $stackframe['function'] . "\n";
    }
    $current_error .= $subject . "\n" . $message . "\n" . $body;
}

register_shutdown_function(function () {
    global $current_error;
    $error = error_get_last();
    $current_error .= 'error type: ' . ($error['type'] ?? '?') . "\nerror message:" . ($error['message'] ?? '?');
});

foreach ($tasks as $task => $source_file) {
    $current_error = "";
    try {
        echo 'starting working on task "' . $task . '"... ';
        ob_start();
        include $source_file;
    } catch (Throwable $e) {
        $current_error .= 'Encountered an exception: ' . $e->getMessage() . ' with code ' . $e->getCode() . "\nStacktrace: " . $e->getTraceAsString();
    }
    $logs[$task] = ob_get_clean();
    if (strlen($current_error) > 0) {
        $failed = true;
        $report[$task] = "Encountered an error:<br/>" . str_replace("\n", '<br/>', $current_error);
        echo "failed\n";
        $db->execute_query("REPLACE INTO cron_status (job_name, status, output) VALUES (?, ?, ?)", [substr($source_file, 0, -4), $report[$task], $logs[$task]]);
    } else {
        $report[$task] = 'Succeeded without errors';
        $db->execute_query("REPLACE INTO cron_status (job_name, status, output) VALUES (?, 'succeeded', ?)", [substr($source_file, 0, -4), $logs[$task]]);
        echo "succeeded\n";
    }
}

if ($failed) {
    // at least one job has failed, so send out an email with a more detailed report
    $title = ' Cron-job failed for ' . $config['school_name'];
    $content = '<p>At least one of the tasks for the Cron-Jobs has failed. Here is a detailed breakdown of the actions and their resulting statuses:</p>';
    $content .= '<table>';
    $content .= '<tr><th>Job</th><th>Message</th></tr>';
    foreach ($report as $job => $message) {
        $content .= '<tr><td>' . $job . '</td><td>' . $message . '</td></tr>';
        $content .= '<tr><td colspan="2" style="height: 1px;"><hr/></td></tr>';
    }
    $content .= '</table>';

    echo 'sending mail.... ';
    $mail = new MyMailer($content, $title, 'koinon@it.tum.de');
    foreach ($logs as $job => $message) {
        if ($message) {
            try {
                $mail->addStringAttachment($message, $tasks[$job] . '-report.txt', type: 'text/plain');
            } catch (\PHPMailer\PHPMailer\Exception) {
                echo 'could not add the attachment!';
            }
        }
    }
    try {
        // not using the my mailer send here because I want to force the message to be sent, even on debugging systems.
        $mail->Send();
        $mail->ClearAddresses();
        $mail->SmtpClose();
        echo " done\n";
    } catch (\PHPMailer\PHPMailer\Exception) {
        echo " failed\n";
    }
}
