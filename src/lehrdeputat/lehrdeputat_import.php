<?php

global $db, $url_ftp, $config, $url_lang, $userdata, $time, $url,$request;

const koinon_cms = true;

$access	=	2;
$rights = 3;
$module = 3;
require_once(__DIR__. '/../includes/global.php');

$filename	=	'lehrdeputat_import';
$dir		=	'lst_deputat';
$subdir		=	'mgmt_deputat';
$file_url	=	'Lehrdeputate/Verwaltung/Import';


use koinon\lehrdeputat\view\LehrdeputatImportView;
use koinon\lehrdeputat\model\LehrdeputatImportModel;
use koinon\lehrdeputat\controller\LehrdeputatImportController;

$view = new LehrdeputatImportView();
$model = new LehrdeputatImportModel($db);
$controller = new LehrdeputatImportController($model, $view, $request);

$controller->handleRequest($request);
