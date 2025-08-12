<?php

global $db, $url_ftp, $url_lang, $request;

use koinon\thesis_offer\controller\ThesisOfferExportController;
use koinon\thesis_offer\model\ThesisOfferExportModel;
use koinon\thesis_offer\view\ThesisOfferExportView;

const koinon_cms = true;

$access = 2;
$rights = 4;
$module = 13;
require_once('includes/global.php');

$filename = 'thesis_offer_export';
$dir	  =	'thesis';
$file_url = 'Theses/Offer/Export/';

require_once('thesis_offer/model/ThesisOfferExportModel.php');
require_once('thesis_offer/view/ThesisOfferExportView.php');
require_once('thesis_offer/controller/ThesisOfferExportController.php');

$model = new ThesisOfferExportModel($db);
$view = new ThesisOfferExportView();
$controller = new ThesisOfferExportController($model, $view, $url_lang, $file_url);

$controller->handleRequest($request);
