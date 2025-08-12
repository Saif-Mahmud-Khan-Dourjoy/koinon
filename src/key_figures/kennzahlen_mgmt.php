<?php

global $url_lang, $url_ftp, $userdata, $userrights, $request, $filename, $dir, $subdir, $file_url;
const koinon_cms = true;

$access  = 2;
$rights = 14;
$module = 14;
require_once(__DIR__.'/../includes/global.php');

use koinon\key_figures\Controllers\KPIsManagmentInfo;

$filename = 'kennzahlen_mgmt';
$dir = 'kennzahlen';
$subdir = 'mgmt';
$file_url = 'Kennzahlen/Verwaltung/';



$controller = new KPIsManagmentInfo();

$controller->overview();
