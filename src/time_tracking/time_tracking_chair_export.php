<?php

global $userrights, $db, $url, $userright_cat, $config;
const koinon_cms = true;

$access	= 2;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');
require_once(__DIR__ . '/helpers/TimeTrackingHelper.php');

$filename	= 'time_tracking_chair_export';
$dir		= 'time_tracking';
$subdir		= 'time_tracking';
$file_url	= 'Zeiterfassung/Lehrstuhlüberblick/Export';

if (!isUserSupervisor() && !in_array(20, $userrights)) {
    $_SESSION['error'] = 'Für einen Zugriff auf diese Seite benötigen Sie die Berechtigung für den Bereich <strong>'.$userright_cat[20].'</strong>!<br />Fordern Sie diese ggf. bei der Administration an.';
    redirect($url);
}

$config['js'] .= '<link href="'.$url.'/css/select2.min.css" rel="stylesheet" />
                    <script src="'.$url.'js/select2.min.js"></script>
                    <link href="'.$url.'css/select2.css" rel="stylesheet">
                    <link href="'.$url. 'css/select2-bootstrap.css" rel="stylesheet">
                    <script> $(document).ready(function() {
                        $("#export_student").select2();
                    });
</script>';

use koinon\time_tracking\controllers\ChairExportController;
use koinon\time_tracking\models\TimeTrackingContractModel;
use koinon\time_tracking\views\ChairExportView;

$controller = new ChairExportController(new ChairExportView(), new TimeTrackingContractModel($db));
try {
    $controller->handleRequest();
} catch (Exception $e) {
    $_SESSION['error'] = sprintf(vars('time_tracking_module_error_message'), $e->getMessage());
    redirect($url . 'Zeiterfassung');
}
