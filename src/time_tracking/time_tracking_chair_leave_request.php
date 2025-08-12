<?php

global $db, $userrights, $url, $userright_cat;

const koinon_cms = true;
$access	= 2;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');
require_once(__DIR__ . '/helpers/TimeTrackingHelper.php');

if (!isUserSupervisor() && !in_array(20, $userrights)) {
    $_SESSION['error'] = 'Für einen Zugriff auf diese Seite benötigen Sie die Berechtigung für den Bereich <strong>'.$userright_cat[20].'</strong>!<br />Fordern Sie diese ggf. bei der Administration an.';
    redirect($url);
}

$filename   = 'time_tracking_chair_leave_request';
$dir        = 'time_tracking';
$subdir     = 'time_tracking';
$file_url	= 'Zeiterfassung/Lehrstuhlüberblick/Abwesenheiten';

use koinon\time_tracking\controllers\ChairLeaveRequestController;
use koinon\time_tracking\models\TimeTrackingContractLeaveRequestsModel;
use koinon\time_tracking\views\ChairLeaveRequestView;

$controller = new ChairLeaveRequestController(new ChairLeaveRequestView(), new TimeTrackingContractLeaveRequestsModel($db));
try {
    $controller->handleRequest();
} catch (\PHPMailer\PHPMailer\Exception|Exception $e) {
    $_SESSION['error'] = sprintf(vars('time_tracking_module_error_message'), $e->getMessage());
    redirect($url . 'Zeiterfassung');
}
