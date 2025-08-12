<?php

global $url_ftp, $url_lang, $request;
const koinon_cms = true;

$access	= 1;
$rights = 0;
$module = 13;

require_once(__DIR__ . '/includes/global.php');
$filename	=	'thesis_info';
$dir		=	'thesis';
$file_url   =   'Theses/info';

require_once($url_ftp .'thesis/models/ThesisInfoModel.php');
require_once($url_ftp .'thesis/controllers/ThesisInfoController.php');
require_once($url_ftp .'thesis/views/ThesisInfoView.php');

$controller = new ThesisInfoController();
$controller->handleRequest($request);
