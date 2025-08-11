<?php

global $db, $url_lang, $url_ftp,$userdata, $request;
const koinon_cms = true;

$access = 4;
$rights = 9;
$module = 9;
require_once('includes/global.php');

$filename = 'lehre_preise_mgmt';
$dir = 'lehre_general';
$subdir = 'lehre_preise';
$file_url = 'Lehrverwaltung/Studienpreise/Verwaltung/';



require_once('models/studienpreise/StudienpreiseMgmtModel.php');
require_once('views/studienpreise/StudienpreiseMgmtView.php');
require_once('controllers/studienpreise/StudienpreiseMgmtController.php');


$view = new StudienpreiseMgmtView();
$model = new StudienpreiseMgmtModel($db);
$controller = new StudienpreiseMgmtController($model, $view, $userdata, $request);

$controller->handleRequest($request);
