<?php

global $url_lang, $db, $userdata, $url_ftp, $user_lang, $user_type, $userrights, $request, $filename, $dir, $subdir;

const koinon_cms = true;
$access  = 2;
$rights = 0;
$module = 14;
require_once(__DIR__.'/../includes/global.php');

$filename = 'kennzahlen_info';
$dir = 'kennzahlen';
$subdir = 'info';
$file_url = 'Kennzahlen/';

$config['box_right'] = content(714);
require_once($url_ftp . 'templates/top.php');
echo content(704);
require_once($url_ftp . 'templates/bottom.php');
