<?php

global $url_ftp,$db,$userdata,$request,$config;

use koinon\lehrevalution\controllers\LehrevalutionInfoController;
use koinon\lehrevalution\views\LehrevalutionInfoView;

const koinon_cms = true;

$access	=	2;
$rights = 0;
$module = 5;
require_once(__DIR__.'/../includes/global.php');

$filename	=	'lehrevaluation_info';
$dir		=	'evaluation';
$file_url   =   'Lehrevaluation/info';




$view = new LehrevalutionInfoView();
$controller = new LehrevalutionInfoController($view);

$controller->handleRequest($request);
