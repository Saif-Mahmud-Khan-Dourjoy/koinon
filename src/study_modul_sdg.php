<?php

const koinon_cms = true;

$access = 4;
$rights = 12;
$module = 12;
require_once('includes/global.php');
require_once('study_modul/controllers/sdg_controller.php');
require_once('study_modul/models/sdg_model.php');
require_once('study_modul/views/sdg_view.php');

$filename = 'module_sdg';
$dir = 'study_modul';
$subdir = 'study_modul_admin';
$file_url = 'Module-Management/study_modul_admin/sdg';

global $user_type, $db, $url_ftp, $url_lang, $request;

$view = new SDGView();
$model = new SDGModel($db);
$controller = new SDGController($view, $model, $url_lang, $file_url, $db);

$controller->handleRequest();
