<?php

global $user_type, $db, $url_lang, $userdata, $url_ftp, $request;
const koinon_cms = true;

$access    =    2;
$rights =   19;
$module = 19;
require_once('includes/global.php');

$filename    =    'praktikum_field';
$dir        =    'lehre_general';
$subdir     =   'prak';
$file_url   =   'Praktikum/Field';

require_once 'models/praktikum/PraktikumFieldModel.php';
require_once 'views/praktikum/PraktikumFieldView.php';
require_once 'controllers/praktikum/PraktikumFieldController.php';

$model = new PraktikumFieldModel($db);
$view = new PraktikumFieldView();
$controller = new PraktikumFieldController($model, $view);

$baseUrl = $controller->getBaseUrl();


$controller->index($request);
