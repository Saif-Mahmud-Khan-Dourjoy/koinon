<?php


global $db, $url_ftp, $url_lang, $userdata, $user_type, $request;
const koinon_cms = true;
use koinon\project_study_offer\controller\ProjectOfferExportLogController;
use koinon\project_study_offer\model\ProjectOfferExportLogModel;
use koinon\project_study_offer\view\ProjectOfferExportLogView;

$access = 2;
$rights = 4;
$module = 13;
require_once('includes/global.php');

$filename = 'thesis_project_offer_export_logs';
$dir	  =	'thesis';
$file_url = 'Theses/Projects/export_logs/';

require_once('project_study_offer/model/ProjectOfferExportLogModel.php');
require_once('project_study_offer/view/ProjectOfferExportLogView.php');
require_once('project_study_offer/controller/ProjectOfferExportLogController.php');

$model = new ProjectOfferExportLogModel($db);
$view = new ProjectOfferExportLogView();
$controller = new ProjectOfferExportLogController($model, $view, $url_lang, $file_url);

$controller->handleRequest($request);
