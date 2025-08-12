<?php

use koinon\core_infrastructure\controllers\AbschlussController;
use koinon\models\common\user\UserType;

const koinon_cms = true;

$access = 4;
$rights = 0;
require_once(__DIR__.'/../includes/global.php');


global $user_type, $url_lang, $current_user_type;
$current_user_type = UserType::from_db($user_type);

global $base_url, $url_lang, $request;

$filename = 'abschluss';
$dir = 'index';
$subdir = 'administration';
$file_url = 'Administration/Abschluss/';
$base_url = $url_lang . $file_url;

$controller = new AbschlussController();
$controller->index($request['db']['action']);
