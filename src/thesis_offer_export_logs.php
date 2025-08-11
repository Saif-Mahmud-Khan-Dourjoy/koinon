<?php


global $db, $url_ftp, $url_lang, $userdata, $user_type, $request;

use koinon\thesis_offer\controller\ThesisOfferExportLogController;
use koinon\thesis_offer\model\ThesisOfferExportLogModel;
use koinon\thesis_offer\view\ThesisOfferExportLogView;

const koinon_cms = true;

$access = 2;
$rights = 4;
$module = 13;
require_once('includes/global.php');

$filename = 'thesis_offer_export_logs';
$dir	  =	'thesis';
$file_url = 'Theses/Offer/export_logs/';

require_once('thesis_offer/model/ThesisOfferExportLogModel.php');
require_once('thesis_offer/view/ThesisOfferExportLogView.php');
require_once('thesis_offer/controller/ThesisOfferExportLogController.php');

$model = new ThesisOfferExportLogModel($db);
$view = new ThesisOfferExportLogView();
$controller = new ThesisOfferExportLogController($model, $view, $url_lang, $file_url);

$controller->handleRequest($request);
