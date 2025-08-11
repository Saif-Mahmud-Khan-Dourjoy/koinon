<?php

global $db, $url_lang, $userdata, $url_ftp, $config,$request;

use koinon\lehrevalution\controllers\LehrevalutionMgmtController;
use koinon\lehrevalution\models\LehrevalutionMgmtModel;
use koinon\lehrevalution\views\LehrevalutionMgmtView;

const koinon_cms = true;

$access	=	3;
$rights = 5;
$module = 5;
require_once(__DIR__.'/../includes/global.php');

$filename	= 'lehrevaluation_mgmt';
$subdir     = 'LE_mgmt';
$dir		= 'evaluation';
$file_url   = 'Lehrevaluation/Verwaltung/';




$view = new LehrevalutionMgmtView();
$model = new LehrevalutionMgmtModel($db);
$controller = new LehrevalutionMgmtController($model, $view, $userdata);

$controller->handleRequest($request, $config);
