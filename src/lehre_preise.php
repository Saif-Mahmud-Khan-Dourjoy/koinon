<?php

global $db, $time, $userdata, $url_lang, $url_ftp, $request;
const koinon_cms = true;

$access	= 2;
$rights = 0;
$module = 9;
require_once('includes/global.php');

$filename	=	'lehre_preise';
$dir		=	'lehre_general';
$subdir     =   'lehre_preise';
$file_url   =   'Lehrverwaltung/Studienpreise/';

$config['box_right'] = content(78);

require_once('models/studienpreise/StudienPreiseModel.php');
require_once('views/studienpreise/StudienPreiseView.php');
require_once('controllers/studienpreise/StudienPreiseController.php');

use App\controllers\studienpreise\StudienPreiseController;
use App\models\studienpreise\StudienPreiseModel;
use App\views\studienpreise\StudienPreiseView;

$model = new StudienPreiseModel($db);

$controller = new StudienPreiseController(new StudienPreiseView(), $model, $url_lang, $file_url);
$controller->handleRequest($request);
