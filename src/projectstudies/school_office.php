<?php

const koinon_cms = true;
$access = 4;
$rights = 22;

include_once "../includes/global.php";

use koinon\models\common\user\UserType;
use koinon\projectstudies\controllers\ProjectstudiesSchoolOfficeController;

global $user_type, $url_lang, $current_user_type, $base_url, $request;

$filename = 'lehre_projectstudies_mgmt';
$dir = 'project_studies';
$subdir = 'project_mgmt';
$file_url = 'Projectstudies/Verwaltung/';
$base_url = $url_lang . $file_url;

$current_user_type = UserType::from_db($user_type);

$controller = new ProjectstudiesSchoolOfficeController();
$controller->index($request['db']['action']);
