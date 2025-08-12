<?php

global $user_type, $db, $url_lang, $userdata, $url_ftp, $js_optional_section, $config, $url, $request;

use Random\RandomException;

const koinon_cms = true;

$access    =    2;
$rights =   19;
$module = 19;
require_once('includes/global.php');

$filename    =    'praktikum_admin';
$dir        =    'lehre_general';
$subdir     =   'prak';
$file_url   =   'Praktikum/Admin';

require_once 'models/praktikum/PraktikumModel.php';
require_once 'views/praktikum/PraktikumView.php';
require_once 'controllers/praktikum/PraktikumController.php';

$model = new PraktikumModel($db);
$view = new PraktikumView();
$controller = new PraktikumController($model, $view);

$program = $model->getPrograms();
$semester = $model->getSemesters();
$field = $model->getInternshipFields();
$seminar_options = $model->getSeminarOptions();
$otherFieldId = $model->getOtherFieldId();

if (isset($_GET['action']) && $_GET['action'] === 'fetchInternshipFields') {
    $controller->fetchInternshipFields();
}

try {
    $controller->index($request);
} catch (RandomException|\PHPMailer\PHPMailer\Exception) {
}
