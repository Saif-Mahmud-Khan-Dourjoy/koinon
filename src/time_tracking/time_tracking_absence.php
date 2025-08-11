<?php

global $user_type, $userrights, $url_lang, $db, $url;
const koinon_cms = true;

$access	= 1;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');
require_once(__DIR__ . '/helpers/TimeTrackingHelper.php');

$filename   = 'time_tracking_absence';
$dir        = 'time_tracking';
$subdir     = 'time_tracking';
$file_url	= 'Zeiterfassung/Abwesenheiten/';

if ($user_type > 1 && in_array(20, $userrights)) {
    redirect($url_lang .'Zeiterfassung/Lehrstuhlüberblick/Abwesenheiten');
}

use koinon\time_tracking\controllers\TimeTrackingLeaveRequestsController;
use koinon\time_tracking\models\TimeTrackingContractLeaveRequestsModel;
use koinon\time_tracking\views\TimeTrackingLeaveRequestsView;

$controller = new TimeTrackingLeaveRequestsController(new TimeTrackingLeaveRequestsView(), new TimeTrackingContractLeaveRequestsModel($db));
try {
    $controller->handleRequest();
} catch (Exception $e) {
    $_SESSION['error'] = sprintf(vars('time_tracking_module_error_message'), $e->getMessage());
    redirect($url . 'Zeiterfassung');
}
