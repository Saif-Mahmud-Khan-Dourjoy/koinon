<?php

global $db, $url_lang, $url_ftp,$request;
const koinon_cms = true;

$access = 5;
$rights = 0;
require_once(__DIR__.'/../includes/global.php');

$filename   = 'studiengang_mgmt';
$dir		= 'index';
$subdir     = 'administration';
$file_url   = 'Administration/Studiengang/';

use koinon\core_infrastructure\controllers\StudyprogramsController;
use koinon\core_infrastructure\models\StudyprogramsModel;
use koinon\core_infrastructure\views\StudyprogramsView;

$model = new StudyprogramsModel($db);
$view = new StudyprogramsView();
$controller = new StudyprogramsController($model, $view, $request);

$controller->handleRequest($request);
