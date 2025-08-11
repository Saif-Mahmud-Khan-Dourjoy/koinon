<?php

global $db, $userdata, $time, $url_lang;
const koinon_cms = true;

$access	= 2;
$rights = 0;
$module = 11;
require_once('includes/global.php');

$filename	=	'rotation_overview';
$dir		=	'lehre_general';
$subdir     =   'lehre_rotation';
$file_url   =   'Lehrverwaltung/Rotationslisten/Uebersicht/';

$config['box_right'] = content(68);

require_once('models/rotation/RotationOverviewModel.php');
require_once('views/rotation/RotationOverviewView.php');
require_once('controllers/rotation/RotationOverviewController.php');

$model = new RotationOverviewModel($db);
$view = new RotationOverviewView();
$controller = new RotationOverviewController($model, $view, $url_lang, $file_url);

$controller->handleRequest();
