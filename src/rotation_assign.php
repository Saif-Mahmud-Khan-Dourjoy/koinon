<?php

global $db, $time, $url_lang, $request, $url_ftp;
const koinon_cms = true;

$access	= 4;
$rights = 11;
$module = 11;
require_once('includes/global.php');

$filename	=	'rotation_assign';
$dir		=	'lehre_general';
$subdir     =   'lehre_rotation';
$file_url   =   'Lehrverwaltung/Rotationslisten/Zuteilung/';

require_once('models/rotation/RotationAssignModel.php');
require_once('views/rotation/RotationAssignView.php');
require_once('controllers/rotation/RotationAssignController.php');

$model = new RotationAssignModel($db);
$view = new RotationAssignView();
$controller = new RotationAssignController($model, $view, $url_lang, $file_url, $url_ftp);

$controller->handleRequest($request);
