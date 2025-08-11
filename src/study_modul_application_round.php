<?php

// src/study_modul_application_round.php

global $url_lang, $db;
const koinon_cms = true;

use controllers\ApplicationRoundController;

$access = 4;
$rights = 12;
$module = 12;
require_once('includes/global.php');
require_once('controllers/ApplicationRoundController.php');
$filename	=	'study_modul_application_round';
$subdir		=	'study_modul_admin';
$dir		=	'study_modul';
$file_url	=	'Module-Management/Application-Rounds/';
// Initialize controller
$controller = new ApplicationRoundController($db);

// Basic routing based on GET parameters
$action = isset($request['get']['add']) ? 'add' :
    (isset($request['get']['edit']) ? 'edit' :
        (isset($request['get']['del']) ? 'delete' : 'index'));

// Route to appropriate controller method

/** @var array<string, mixed> $request */
match ($action) {
    'add' => $controller->add(),
    'edit' => $controller->edit($request['get']['edit']),
    'delete' => $controller->delete($request['get']['del']),
    default => $controller->index(),
};
