<?php

global $url_ftp;
const koinon_cms = true;

$access	= 1;
$rights = 0;

require_once(__DIR__ . '/../includes/global.php');

$filename	= 'time_tracking_info';
$dir		= 'time_tracking';
$file_url	= 'Zeiterfassung/';

$config['box_right'] = content(408);

require_once($url_ftp . 'templates/top.php');

echo content(404);

require_once($url_ftp . 'templates/bottom.php');
