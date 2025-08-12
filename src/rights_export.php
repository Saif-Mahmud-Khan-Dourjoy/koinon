<?php

global $url_ftp, $url_lang;
const koinon_cms = true;

$access	= 1;
$rights = 0;
$module =  17;
require_once('includes/global.php');

$filename	=	'rights_export';
$dir		=	'-';
$subdir     =   'rights_management';
$file_url   =   'Verwaltung/Rollen/Verwaltung/Export';


require_once($url_ftp.'templates/top.php');
echo "Coming Soon";
require_once($url_ftp.'templates/bottom.php');
