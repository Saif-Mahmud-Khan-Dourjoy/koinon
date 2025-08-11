<?php

global $db, $config, $userdata, $url_lang, $url_ftp, $userrights, $user_type,$request;
const koinon_cms = true;

$access = 2;
$rights = 14;
$module = 14;
require_once(__DIR__.'/../includes/global.php');
use koinon\key_figures\Controllers\KPIsTeachingController;
use koinon\key_figures\models\KPIsTeachingModel;
use koinon\key_figures\views\KPIsTeachingView;

$filename = 'kennzahlen_lehre';
$dir = 'kennzahlen';
$subdir = 'mgmt';
$file_url = 'Kennzahlen/Verwaltung/Lehre/';



$view = new KPIsTeachingView();
$model = new KPIsTeachingModel($db);
$controller = new KPIsTeachingController($view, $model, $request);
$controller->handlerequest($request);
