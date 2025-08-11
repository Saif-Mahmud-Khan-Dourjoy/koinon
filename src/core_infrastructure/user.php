<?php

global $db, $user_type, $url, $url_lang, $userright_cat, $userdata, $js_optional_section, $request, $url_ftp;
const koinon_cms = true;

$access	=	4;
$rights = 16;
require_once(__DIR__.'/../includes/global.php');

$filename	= 'user';
$dir		= 'index';
$subdir     = 'administration';
$file_url	= 'Administration/User/';


use koinon\core_infrastructure\controllers\UserManagementController;
use koinon\core_infrastructure\models\UserManagementModel;
use koinon\core_infrastructure\views\UserManagementView;

$controller = new UserManagementController(new UserManagementView($url_lang, $file_url, $user_type), new UserManagementModel($db, $user_type, $userdata['id']), $url_lang, $file_url);
$controller->handleRequest($request);
