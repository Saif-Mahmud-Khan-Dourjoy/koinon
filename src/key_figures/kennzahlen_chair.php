<?php

global $db, $userdata, $url_ftp, $url_lang, $request, $userrights, $user_type;

use koinon\key_figures\Controllers\KPIsChairController;
use koinon\key_figures\models\KPIsChairModel;
use koinon\key_figures\views\KPIsChairView;

const koinon_cms = true;
$access	= 2;
$rights = 0;
$module = 14;

require_once(__DIR__.'/../includes/global.php');


$filename = 'kennzahlen_chair';
$dir = 'kennzahlen';
$subdir = 'overview';
$file_url   = 'Kennzahlen/Lehrstuhlueberblick/';

if (!checkKennzahlenSetLehrstuhl()) {
    $_SESSION['error'] = vars('no_kennzahlen_required');
    redirect($url_lang.'Kennzahlen');
}

$model = new KPIsChairModel($db);
$view = new KPIsChairView();
$controller = new KPIsChairController($model, $view, $url_ftp, $url_lang, $file_url, $userdata, $request);

$controller->index();
