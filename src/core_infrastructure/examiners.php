<?php

global $db, $url_ftp,$userdata,$request;
const koinon_cms = true;

$access	= 4;
$rights = 13;
require_once(__DIR__.'/../includes/global.php');


$filename	= 'examiners';
$dir		= 'index';
$subdir     = 'administration';
$file_url	= 'Administration/Examiners/';

use koinon\core_infrastructure\controllers\ExaminersController;
use koinon\core_infrastructure\models\ExaminersModel;
use koinon\core_infrastructure\views\ExaminersView;

$model = new ExaminersModel($db);
$view = new ExaminersView();
$controller = new ExaminersController($model, $view, $request);

$controller->overview();
