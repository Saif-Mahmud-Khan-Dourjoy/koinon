<?php

global $url, $userdata, $db, $url_ftp, $url_lang, $request;

use koinon\study_modul\controllers\ModuleManagementAdminController;
use koinon\study_modul\models\ModuleManagementAdminModel;
use koinon\study_modul\views\ModuleView;

const koinon_cms = true;

$access    = 4;
$rights = 12;
$module = 12;
require_once('includes/global.php');

$filename    =    'study_modul_admin';
$dir        =    'study_modul'; // Menu: Module Management -> Administration
$subdir        =    'study_modul_admin';
$file_url   =   'Module-Management/study_modul_admin/';

$config['js'] = '<link href="' . $url . '/css/select2.min.css" rel="stylesheet" />
        <script src="' . $url . 'js/select2.min.js"></script>
        <link href="' . $url . 'css/select2.css" rel="stylesheet">
        <link href="' . $url . 'css/select2-bootstrap.css" rel="stylesheet">
        <script> $(document).ready(function() {
            $("#chair").select2();
            theme: "bootstrap"
        });</script>
        <script> $(document).ready(function() {
            $("#modulnr").select2();
            theme: "bootstrap4"
        });</script>';


// Default page
require_once('study_modul/models/ModuleManagementAdminModel.php');
require_once('study_modul/views/ModuleManagementAdminView.php');
require_once('study_modul/controllers/ModuleManagementAdminController.php');

$model = new ModuleManagementAdminModel($db);
$view = new ModuleView();
$controller = new ModuleManagementAdminController($view, $model);
$controller->handleRequest($request);
