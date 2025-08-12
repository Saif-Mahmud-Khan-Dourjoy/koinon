<?php

global $db, $url_lang, $url_ftp, $config, $request, $user_type, $userdata;

use koinon\core_infrastructure\controllers\ContactManagementController;
use koinon\core_infrastructure\models\ContactManagementModel;
use koinon\core_infrastructure\views\ContactManagementView;

const koinon_cms = true;

$access = 4;
$rights = 16;
require_once(__DIR__.'/../includes/global.php');


$filename   = 'admin_contact';
$dir		= 'index';
$subdir     = 'administration';
$file_url   = 'Administration/Contact/';


$model = new ContactManagementModel($db);
$view = new ContactManagementView();
$controller = new ContactManagementController($model, $view);

if (isset($request['get']['edit']) || isset($request['get']['add'])) {
    $controller->addAndEdit($request);
} else {
    $controller->index($request);
}
