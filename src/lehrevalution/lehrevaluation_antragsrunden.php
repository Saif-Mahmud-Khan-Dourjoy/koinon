<?php

global $url_ftp,$db, $url_lang, $url,$userdata,$request;

use koinon\lehrevalution\controllers\LehrevalutionAntragsrundenController;
use koinon\lehrevalution\models\LehrevalutionAntragsrundenModel;
use koinon\lehrevalution\views\LehrevalutionAntragsrundenView;

const koinon_cms = true;

$access	= 2;
$rights = 5;
$module = 5;
require_once(__DIR__.'/../includes/global.php');

$filename	= 'lehrevaluation_antragsrunden';
$subdir     = 'LE_mgmt';
$dir		= 'evaluation';
$file_url   = 'Lehrevaluation/Antragsrunden/';

require_once($url_ftp.'lehrevalution/models/LehrevalutionAntragsrundenModel.php');
require_once($url_ftp.'lehrevalution/views/LehrevalutionAntragsrundenView.php');
require_once($url_ftp.'lehrevalution/controllers/LehrevalutionAntragsrundenController.php');


$view = new LehrevalutionAntragsrundenView();
$model = new LehrevalutionAntragsrundenModel($db);
$controller = new LehrevalutionAntragsrundenController($model, $view, $userdata);

$controller->handleRequest($request);
