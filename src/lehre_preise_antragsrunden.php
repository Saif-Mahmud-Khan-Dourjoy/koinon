<?php

global $url_lang, $db,$request;
const koinon_cms = true;

$access	= 4;
$rights = 9;
$module = 9;
require_once('includes/global.php');

$filename	=	'lehre_preise_antragsrunden';
$dir		=	'lehre_general';
$subdir     =   'lehre_preise';
$file_url	=	'Lehrverwaltung/Studienpreise/Semester/';

require_once('models/studienpreise/StudienpreiseAntragsrundenModel.php');
require_once('views/studienpreise/StudienpreiseAntragsrundenView.php');
require_once('controllers/studienpreise/StudienpreiseAntragsrundenController.php');


$view = new StudienpreiseAntragsrundenView();
$model = new StudienpreiseAntragsrundenModel($db);
$controller = new StudienpreiseAntragsrundenController($model, $view, $request);

$controller->handleRequest($request);
