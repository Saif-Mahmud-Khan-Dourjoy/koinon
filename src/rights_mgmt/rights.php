<?php

global $db, $request, $userdata, $url_lang, $url_ftp;

use koinon\rights_mgmt\controller\RightsChairOverviewController;
use koinon\rights_mgmt\model\RightsChairOverviewModel;
use koinon\rights_mgmt\view\RightsChairOverviewView;

const koinon_cms = true;

$access	= 2;
$rights = 0;
require_once(__DIR__."../../includes/global.php");

$filename	=	'rights';
$dir		=	'-';
$subdir     =   'rights';
$file_url	=	'Verwaltung/Rollen/';


$view = new RightsChairOverviewView();
$model = new RightsChairOverviewModel($db);
$controller = new RightsChairOverviewController($view, $model, $request, $url_lang, $file_url, $url_ftp, $userdata);

$controller->handleRequest($request);
