<?php

global $url_ftp;
const koinon_cms = true;

unset($_SESSION['user_id']);
unset($_SESSION['uniq_session']);
$access	=	0;
$rights = 0;
require_once('includes/global.php');

$filename	=	'error';

$c	= $request['db']['c'] ?? '';

require_once($url_ftp.'templates/top.php');

switch ($c) {
    case '403': echo content(18);
        break;

    case '500': echo content(19);
        break;

    case '404':
    default:
        echo content(17);
        break;
}

require_once($url_ftp.'templates/bottom.php');
