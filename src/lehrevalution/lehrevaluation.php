<?php

global $db, $userdata, $time, $url_lang, $url_ftp,$request;

use koinon\lehrevalution\controllers\LehrevalutionController;
use koinon\lehrevalution\models\LehrevalutionModel;
use koinon\lehrevalution\views\LehrevalutionView;

const koinon_cms = true;

$access	=	2;
$rights = 0;
$module = 5;
require_once(__DIR__.'/../includes/global.php');

$filename	=	'lehrevaluation';
$dir		=	'evaluation';
$file_url   =   'Lehrevaluation/';
$config['box_right'] = content(66);

$view = new LehrevalutionView();
$model = new LehrevalutionModel($db);
$controller = new LehrevalutionController($model, $view, $userdata, $time, $request);

$controller->handleRequest();
