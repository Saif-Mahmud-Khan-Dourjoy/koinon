<?php

global $url_ftp;
const koinon_cms = true;
$access	= 0;
$rights = 0;
require_once('includes/global.php');

$filename	=	'imprint';

require_once($url_ftp.'templates/top.php');

echo content(4);

require_once($url_ftp.'templates/bottom.php');
