<?php

global $url_ftp;
const koinon_cms = true;

$access	= 1;
$rights = 0;
$module = 3;
require_once(__DIR__. '/../includes/global.php');

$filename	=	'lehrdeputat_info';
$dir		=	'lst_deputat';
$file_url	=	'Lehrdeputate/';
$config['box_right'] = content(65);

use koinon\lehrdeputat\view\LehrdeputatInfoView;
use koinon\lehrdeputat\controller\LehrdeputatInfoController;

$view = new LehrdeputatInfoView();
$controller = new LehrdeputatInfoController($view);

$controller->handleRequest();
