<?php

global $db,$userdata,$url_ftp,$url_lang,$config, $request, $url;
const koinon_cms = true;
$access	= 1;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');
require_once(__DIR__ . '/helpers/TimeTrackingHelper.php');

$filename   = 'time_tracking_contract_overview';
$dir        = 'time_tracking';
$subdir     = 'time_tracking';
$file_url	= 'Zeiterfassung/Vertrag/';

// check if user is current or past student assistants
$query = 'select * from time_tracking_contracts where username = ?';
$result = $db->execute_query($query, [$userdata['username']]);
if ($result->num_rows == 0) {
    $_SESSION['error'] = vars('user_not_found');
    redirect($url_lang . "Zeiterfassung/Anwesenheiten");
}

use koinon\time_tracking\controllers\TimeTrackingContractOverviewController;
use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\TimeTrackingContractOverview;

$controller = new TimeTrackingContractOverviewController(new TimeTrackingContractOverview(), new TimeTrackingContractModel($db));
try {
    $controller->handleRequest();
} catch (Exception $e) {
    $_SESSION['error'] = sprintf(vars('time_tracking_module_error_message'), $e->getMessage());
    redirect($url . 'Zeiterfassung');
}
