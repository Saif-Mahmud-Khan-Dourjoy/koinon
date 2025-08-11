<?php

global $db, $userdata, $user_type, $url_ftp, $url_lang, $userrights,$config,$url,$js_optional_section,$config, $request;



use koinon\thesis_offer\controller\ThesisOfferStudentController;
use koinon\thesis_offer\model\ThesisOfferModel;
use koinon\thesis_offer\view\ThesisOfferStudentView;
use koinon\thesis_offer\controller\ThesisOfferChairController;
use koinon\thesis_offer\view\ThesisOfferChairView;

const koinon_cms = true;

$access = 1;
$rights = 0;
$module = 13;
require_once('includes/global.php');

$filename   = 'thesis_offer';
$dir	    = 'thesis';
$file_url   = 'Theses/Offer/';

addConfigfiles();
/*
use koinon\thesis_offer\controller\ThesisOfferController;
use koinon\thesis_offer\model\ThesisOfferModel;
use koinon\thesis_offer\view\ThesisOfferView;

require_once('thesis_offer/model/ThesisOfferModel.php');
require_once('thesis_offer/view/ThesisOfferView.php');
require_once('thesis_offer/controller/ThesisOfferController.php');

$model = new ThesisOfferModel($db);
$view = new ThesisOfferView();
$controller = new ThesisOfferController($model, $view, $url_lang, $file_url);

try {
    $controller->handleRequest($request);
} catch (\PHPMailer\PHPMailer\Exception) {
}*/

if ($user_type > 1) {
    require_once('thesis_offer/model/ThesisOfferModel.php');
    require_once('thesis_offer/view/ThesisOfferChairView.php');
    require_once('thesis_offer/controller/ThesisOfferChairController.php');

    $model = new ThesisOfferModel($db);
    $chairview = new ThesisOfferChairView();
    $chaircontroller = new ThesisOfferChairController($model, $chairview, $url_lang, $file_url);

    try {
        $chaircontroller->handleRequest($request);
    } catch (\PHPMailer\PHPMailer\Exception) {
    }
}
if ($user_type == 1) {
    require_once('thesis_offer/model/ThesisOfferModel.php');
    require_once('thesis_offer/view/ThesisOfferStudentView.php');
    require_once('thesis_offer/controller/ThesisOfferStudentController.php');

    $model = new ThesisOfferModel($db);
    $studentview = new ThesisOfferStudentView();
    $studentcontroller = new ThesisOfferStudentController($model, $studentview, $url_lang, $file_url);

    try {
        $studentcontroller->handleRequest($request);
    } catch (\PHPMailer\PHPMailer\Exception) {
    }
}
