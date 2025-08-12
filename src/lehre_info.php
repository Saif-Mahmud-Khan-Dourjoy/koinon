<?php

global $url_ftp;
const koinon_cms = true;

$access	= 0;
$rights = 0;
require_once('includes/global.php');

$filename	=	'lehre_info';
$dir		=	'lehre_general';
$file_url   =   'Lehrverwaltung/';


require_once($url_ftp.'templates/top.php');
echo content(69);
require_once($url_ftp.'templates/bottom.php');
