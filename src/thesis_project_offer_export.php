<?php

global $db, $url_ftp, $url_lang, $request;
const koinon_cms = true;

use koinon\project_study_offer\controller\ProjectOfferExportController;
use koinon\project_study_offer\model\ProjectOfferExportModel;
use koinon\project_study_offer\view\ProjectOfferExportView;

$access = 2;
$rights = 4;
$module = 13;
require_once('includes/global.php');

$filename = 'thesis_project_offer_export';
$dir	  = 'thesis';
$file_url = 'Theses/Projects/export/';

require_once('project_study_offer/model/ProjectOfferExportModel.php');
require_once('project_study_offer/view/ProjectOfferExportView.php');
require_once('project_study_offer/controller/ProjectOfferExportController.php');

$model = new ProjectOfferExportModel($db);
$view = new ProjectOfferExportView();
$controller = new ProjectOfferExportController($model, $view, $url_lang, $file_url);

$controller->handleRequest($request);
