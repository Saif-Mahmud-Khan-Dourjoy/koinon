<?php

global $db, $url_ftp, $url_lang, $time, $user_type, $userdata;
const koinon_cms = true;

$access	= 0;
$rights = 0;
$module = 8;
require_once('includes/global.php');

$filename	=	'lehre_bimaster';
$dir		=	'lehre_general';
$subdir     =   'lehre_bimaster';
$file_url   =   'Lehrverwaltung/Master-Vertiefung-BI/';

$config['box_right'] = content(74);

require_once('models/specialization/SpecializationModel.php');
require_once('views/specialization/SpecializationChairView.php');
require_once('controllers/specialization/SpecializationChairController.php');

use App\controllers\specialization\SpecializationChairController;
use App\models\specialization\SpecializationModel;
use App\views\specialization\SpecializationChairView;

$controller = new SpecializationChairController(new SpecializationChairView($url_lang, $file_url), new SpecializationModel($db), $url_lang, $file_url);
$controller->handleRequest();
