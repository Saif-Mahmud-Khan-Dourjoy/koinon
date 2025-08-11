<?php

global  $file_url;

use koinon\core_infrastructure\views\AdminDashboard;

const koinon_cms = true;

$access = 0;
$rights = 0;
require_once(__DIR__.'/../includes/global.php');

$filename	= 'portal_mgmt_options';
$dir		= 'index';
$subdir     = 'administration';
$file_url	= 'Administration/Dashboard';


$view = new AdminDashboard();

$view->renderView();
