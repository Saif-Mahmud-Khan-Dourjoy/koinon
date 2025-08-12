<?php

global $db, $url_lang, $url_ftp, $config,$url, $user_type, $userdata, $request;
const koinon_cms = true;

$access = 4;
$rights = 16;
require_once(__DIR__.'/../includes/global.php');

$filename   = 'admin_modules';
$dir		= 'index';
$subdir     = 'administration';
$file_url   = 'Administration/Module/';


use koinon\core_infrastructure\controllers\SystemModulesController;
use koinon\core_infrastructure\models\SystemModulesModel;
use koinon\core_infrastructure\views\SystemModulesView;

$controller = new SystemModulesController(new SystemModulesView($url_ftp), new SystemModulesModel($db, $userdata['id']), $url_lang, $file_url, $user_type);
$controller->handleRequest($request);
