<?php

global $user_type, $db, $url_lang, $userrights, $url;
const koinon_cms = true;

$access	= 1;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');
require_once(__DIR__ . '/helpers/TimeTrackingHelper.php');

$filename   = 'time_tracking_attendance';
$dir        = 'time_tracking';
$subdir     = 'time_tracking';
$file_url	=	'Zeiterfassung/Anwesenheiten/';

if ($user_type > 1 && (in_array(20, $userrights) || isUserSupervisor())) {
    redirect($url_lang .'Zeiterfassung/Lehrstuhlüberblick');
}

use koinon\time_tracking\controllers\TimeTrackingAttendanceController;
use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\TimeTrackingAttendanceView;

$controller = new TimeTrackingAttendanceController(new TimeTrackingAttendanceView(), new TimeTrackingContractModel($db));
try {
    $controller->handleRequest();
} catch (Exception $e) {
    $_SESSION['error'] = sprintf(vars('time_tracking_module_error_message'), $e->getMessage());
    redirect($url . 'Zeiterfassung');
}
