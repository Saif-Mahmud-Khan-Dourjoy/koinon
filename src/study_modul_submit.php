<?php

global $db, $url_ftp, $url_lang, $time, $userdata, $request;
const koinon_cms = true;

$access = 2;
$rights = 0;
$module = 12;
require_once('includes/global.php');


require_once('study_modul/models/ModuleSubmitModel.php');
require_once('study_modul/views/ModuleSubmitView.php');
require_once('study_modul/controllers/ModuleSubmitController.php');

$filename   = 'study_modul_submit_module';
$file_url   = 'Module-Management/Submit-Module/';
$dir		= 'study_modul';


$mm_required = $db->query("SELECT * FROM lehrstuhl JOIN user__org ON lehrstuhl.id = user__org.org WHERE lehrstuhl.modulemanagement AND lehrstuhl.active AND user__org.active AND user__org.last_used AND user__org.user_id='".$userdata['id']."'");
if ($mm_required->num_rows != 1) {
    $_SESSION['error'] = vars("no_mm_required");
    redirect($url_lang.'Module-Management');
}

// Initialize MVC components
$model = new ModuleSubmitModel($db, $userdata);
$view = new ModuleSubmitView();
$controller = new ModuleSubmitController($model, $view, $userdata);
$controller->handleRequest($request);
