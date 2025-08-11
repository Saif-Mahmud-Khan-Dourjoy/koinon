<?php

global $user_type, $db, $url_lang, $userdata, $url_ftp,$request;

use Random\RandomException;

const koinon_cms = true;

$access	=	1;
$rights =   0;
$module = 19;
require_once('includes/global.php');

$filename	=	'praktikum_student';
$dir		=	'lehre_general';
$subdir     =   'prak';
$file_url   =   'Praktikum/Student/';

require_once 'models/praktikum/PraktikumStudentModel.php';
require_once 'views/praktikum/PraktikumStudentView.php';
require_once 'controllers/praktikum/PraktikumStudentController.php';

$model = new PraktikumStudentModel($db);
$view = new PraktikumStudentView();
$controller = new PraktikumStudentController($model, $view);

$program = $model->getPrograms();
$semester = $model->getSemester();
$field = $model->getFields();
$seminarOptions = $model->getSeminarOptions();

if (isset($_GET['action']) && $_GET['action'] === 'fetchInternshipFields') {
    $controller->fetchInternshipFields();
}

try {
    $controller->index($request);
} catch (RandomException|Exception) {
}
