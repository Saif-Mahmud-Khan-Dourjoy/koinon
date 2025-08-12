<?php

global $db, $url_ftp, $url_lang, $request;
const koinon_cms = true;

$access = 2;
$rights = 19;
$module = 19;
require_once('includes/global.php');

$filename   =   'praktikum_export';
$dir        =   'lehre_general';
$subdir     =   'prak';
$file_url   =   'Praktikum/Export/';

require_once 'models/praktikum/PraktikumExportModel.php';
require_once 'views/praktikum/PraktikumExportView.php';
require_once 'controllers/praktikum/PraktikumExportController.php';

$internship_status = [0 => vars('ongoing_internship'), 1 => vars('completed_internship')];

$model = new PraktikumExportModel($db);
$view = new PraktikumExportView();
$controller = new PraktikumExportController($model, $view);

$controller->index($request);
