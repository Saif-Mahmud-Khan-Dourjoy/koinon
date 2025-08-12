<?php

global $url_ftp, $url_lang,$request;

use koinon\rights_mgmt\controller\RightsInfoController;
use koinon\rights_mgmt\view\RightsInfoView;

const koinon_cms = true;

$access	= 1;
$rights = 0;
require_once(__DIR__.'../../includes/global.php');

$filename	=	'rights_info';
$dir		=	'-';
$subdir     =   'rights';
$file_url   =   'Verwaltung/Rollen/Informationen';

$view = new RightsInfoView();
$controller = new RightsInfoController($view);

$controller->handleRequest($request);
