<?php

global $config, $url_ftp, $request, $url_lang, $db, $url, $time, $request;



const koinon_cms = true;

$access	= 4;
$rights = 6;
require_once(__DIR__.'/../includes/global.php');

use koinon\core_infrastructure\controllers\FileManagerController;
use koinon\core_infrastructure\models\FileManagerModel;
use koinon\core_infrastructure\views\FileManagerView;
use koinon\includes\Filesystem;

$filename	=	'mgmt_filemanager';
$dir		=	'index';
$file_url   =   'Verwaltung/Dateimanager/';

$filerights = [0 => 'frei zugänglich', 1 => 'Angemeldet', 2 => 'Mitarbeiter', 4 => 'Verwaltung'];


$Filesys = new Filesystem($config['upload_dir']);


/** @param array<int|string, string> $filerights */
$model = new FileManagerModel($db, $Filesys, $config, $time, $filerights);
$view = new FileManagerView();
$controller = new FileManagerController($model, $view, $url_lang, $url, $Filesys);

$controller->handleRequest($request);
