<?php

global $db, $url;
const koinon_cms = true;
$access	= 1;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');
require_once(__DIR__ . '/helpers/TimeTrackingHelper.php');

$filename   = 'time_tracking_calendar_view';
$dir        = 'time_tracking';
$subdir     = 'time_tracking';
$file_url	=	'Zeiterfassung/Anwesenheiten/history';

use koinon\time_tracking\controllers\TimeTrackingCalendarViewController;
use koinon\time_tracking\models\TimeTrackingCalendarModel;
use koinon\time_tracking\views\TimeTrackingCalendarView;

$controller = new TimeTrackingCalendarViewController(new TimeTrackingCalendarView(), new TimeTrackingCalendarModel($db));
try {
    $controller->handleRequest();
} catch (Exception $e) {
    $_SESSION['error'] = sprintf(vars('time_tracking_module_error_message'), $e->getMessage());
    redirect($url . 'Zeiterfassung');
}
