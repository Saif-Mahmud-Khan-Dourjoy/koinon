<?php

global $db, $url_lang;
const koinon_cms = true;

$access	= 4;
$rights = 8;
$module = 8;
require_once('includes/global.php');

$filename	=	'lehre_bimaster_antragsrunden';
$dir		=	'lehre_general';
$subdir     =   'lehre_bimaster';
$file_url	=	'Lehrverwaltung/Master-Vertiefung-BI/Verwaltung/';

require_once('models/specialization/SpecializationModel.php');
require_once('views/specialization/SpecializationMgmtView.php');
require_once('controllers/specialization/SpecializationMgmtController.php');

use App\controllers\specialization\SpecializationMgmtController;
use App\models\specialization\SpecializationModel;
use App\views\specialization\SpecializationMgmtView;

$controller = new SpecializationMgmtController(new SpecializationMgmtView($url_lang, $file_url), new SpecializationModel($db), $url_lang, $file_url);
$controller->handleRequest();
