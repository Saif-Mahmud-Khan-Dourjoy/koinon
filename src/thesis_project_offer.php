<?php

global $db, $url_ftp, $url_lang, $user_type, $userrights, $userdata,$file_url,$config, $request;

use koinon\project_study_offer\controller\ProjectOfferController;
use koinon\project_study_offer\model\ProjectOfferModels;
use koinon\project_study_offer\view\ProjectOfferView;

const koinon_cms = true;

$access = 1;
$rights = 0;
$module = 13;
require_once('includes/global.php');

$filename = 'thesis_project_offer';
$dir	  = 'project_studies';
$file_url = 'Theses/Projects/';

addConfigfiles();

require_once('project_study_offer/model/ProjectOfferModels.php');
require_once('project_study_offer/view/ProjectOfferView.php');
require_once('project_study_offer/controller/ProjectOfferController.php');

$model = new ProjectOfferModels($db);
$view = new ProjectOfferView();
$controller = new ProjectOfferController($model, $view, $url_lang, $file_url);

try {
    $controller->handleRequest($request);
} catch (\PHPMailer\PHPMailer\Exception) {
}
