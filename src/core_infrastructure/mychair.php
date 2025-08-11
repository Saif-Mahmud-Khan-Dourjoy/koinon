<?php


global $url_ftp, $time, $db, $userdata,$url_ftp;


use koinon\core_infrastructure\controllers\ChairController;
use koinon\core_infrastructure\models\ChairModel;
use koinon\core_infrastructure\views\ChairView;

const koinon_cms = true;

$access = 2;
$rights = 0;
require_once(__DIR__.'/../includes/global.php');

$filename	=	'mychair';
$dir		=   'index';
$file_url   =   'Meine-Organisation/';



$model = new ChairModel($db);
$view = new ChairView();
$controller = new ChairController($model, $view);

$controller->index($userdata);
