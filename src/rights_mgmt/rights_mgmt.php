<?php

global $db, $url_lang, $url_ftp,$userdata,$request;


use koinon\rights_mgmt\model\RightsMgmtModel;
use koinon\rights_mgmt\controller\RightsMgmtController;
use koinon\rights_mgmt\view\RightsMgmtView;

const koinon_cms = true;

$access	= 4;
$rights = 17;
require_once(__DIR__.'../../includes/global.php');

$filename	=	'rights_mgmt';
$dir		=	'-';
$subdir     =   'rights_management';
$file_url	=	'Verwaltung/Rollen/Mgmt/';

$config['tinyMCE']	=	1;


$model = new RightsMgmtModel();
$view = new RightsMgmtView();
$controller = new RightsMgmtController($view, $model, $request, $url_lang, $file_url, $url_ftp);

$controller->handleRequest($request);
