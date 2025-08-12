<?php

global $db, $config, $url_lang, $url_ftp, $userrights, $request;
const koinon_cms = true;

$access = 2;
$rights = 14;
$module = 14;

require_once(__DIR__.'/../includes/global.php');
use koinon\key_figures\Controllers\KPIsResearchController;
use koinon\key_figures\models\KPIsResearchModel;
use koinon\key_figures\views\KPIsResearchView;

$filename = 'kennzahlen_forschung';
$dir = 'kennzahlen';
$subdir = 'mgmt';
$file_url = 'Kennzahlen/Verwaltung/Forschung/';

$view = new KPIsResearchView();
$model = new KPIsResearchModel($db);
$controller = new KPIsResearchController($view, $model, $request);

$controller->handleRequest($request);
