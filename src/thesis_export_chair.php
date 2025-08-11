<?php

global $db, $url_lang;
const koinon_cms = true;

$access	= 2;
$rights = 0;
$module = 13;
require_once('includes/global.php');

$filename	=	'thesis_chair_export';
$dir		=	'thesis';
$file_url   =   'Theses/Export';

require_once('thesis/views/ThesisExportView.php');
require_once('thesis/models/ThesisExportModel.php');
require_once('thesis/controllers/ThesisExportController.php');

use App\thesis\models\ThesisExportModel;

$model = new ThesisExportModel($db);
$view = new ThesisExportView();
$controller = new ThesisExportController($view, $model, $url_lang, $file_url);
$controller->handleRequest('chair_export');
