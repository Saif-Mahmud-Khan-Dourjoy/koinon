<?php

global $db, $url_lang, $url_ftp, $userdata, $time, $request;
const koinon_cms = true;
$access	= 1;
$rights = 0;
require_once(__DIR__.'/../includes/global.php');

// Initialize MVC components

use koinon\core_infrastructure\controllers\AccountController;
use koinon\core_infrastructure\models\AccountModel;
use koinon\core_infrastructure\views\AccountView;

// Set page metadata
$filename = 'account';
$dir = 'index';
$file_url = 'Mein-Account/';

// Create model and pass dependencies
$model = new AccountModel($db, $userdata);

// Create view and pass dependencies
$view = new AccountView($url_ftp);

// Create controller and pass dependencies
$controller = new AccountController($model, $view, $url_lang, $userdata);

// Process the request
$controller->processRequest($request, $time);
