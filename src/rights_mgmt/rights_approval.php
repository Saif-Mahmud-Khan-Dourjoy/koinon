<?php

global $db, $url_lang, $userdata, $url_ftp, $request;

use koinon\rights_mgmt\controller\RightsOverviewController;
use koinon\rights_mgmt\model\RightsOverviewModel;
use koinon\rights_mgmt\view\RightsOverviewView;

const koinon_cms = true;

$access	= 4;
$rights = 17;
require_once(__DIR__.'../../includes/global.php');

$filename	=	'rights_approval';
$dir		=	'-';
$subdir     =   'rights_management';
$file_url	=	'Verwaltung/Rollen/Approval/';

$view = new RightsOverviewView();
$model = new RightsOverviewModel($db);
$controller = new RightsOverviewController($view, $model, $request, $url_lang, $file_url, $url_ftp, $userdata);

$controller->handleRequest($request);

$to_base_url = 'https://campus.tum.de/tumonline/pl/ui/$ctx/wbfunktionen.listefunkpers?pOrgNr=';
addConfigfiles();
$categories[0] = vars('all_categories');
$right_select[0] = vars('all_roles');
