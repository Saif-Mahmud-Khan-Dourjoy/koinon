<?php

use koinon\models\common\user\UserType;
use koinon\projectstudies\controllers\ProjectstudiesChairController;
use koinon\projectstudies\controllers\ProjectstudiesStudentController;

const koinon_cms = true;

$access = 1;
$rights = 0;
include_once "../includes/global.php";

global $user_type, $current_user_type;
$current_user_type = UserType::from_db($user_type);

global $base_url, $url_lang, $filename, $dir, $config;

global $request;
if ($current_user_type == UserType::Student) {
    $filename = 'lehre_projectstudies';
    $dir = 'project_studies';
    $file_url = 'Projectstudies/';
    $base_url = $url_lang . $file_url;

    $config['box_right'] = content(138);
    $controller = new ProjectstudiesStudentController();
    $controller->index($request['db']['action']);
} elseif ($current_user_type->value >= UserType::Employee->value) {
    $filename = 'lehre_projectstudies';
    $dir = 'project_studies';
    $file_url = 'Projectstudies/';
    $base_url = $url_lang . $file_url;

    $config['box_right'] = content(138);
    $controller = new ProjectstudiesChairController();
    $controller->index($request['db']['action']);
} else {
    $_SESSION['error'] = vars('no_access');
    redirect($url_lang);
}
