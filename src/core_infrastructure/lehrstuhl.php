<?php

global $db, $url_lang, $userdata,$url, $js_optional_section, $config, $request;

use koinon\core_infrastructure\controllers\LehrstuehleController;
use koinon\core_infrastructure\models\LehrstuehleModel;
use koinon\core_infrastructure\views\LehrstuehleView;

const koinon_cms = true;

$access	=	4;
$rights =   16;
require_once(__DIR__.'/../includes/global.php');

$filename	= 'lehrstuhl';
$dir		= 'index';
$subdir     = 'administration';
$file_url   = 'Administration/Lehrstuehle/';

addConfigfiles();


$model = new LehrstuehleModel($db);
$view = new LehrstuehleView();
$controller = new LehrstuehleController($model, $view);

$controller->handleRequest($request);
