<?php

global $db, $url_lang, $url_ftp, $config, $js_optional_section, $request;
const koinon_cms = true;

$access	= 4;
$rights = 12;
$module = 12;
require_once('includes/global.php');
require_once('study_modul/controllers/QuestionnaireAolController.php');
require_once('study_modul/models/QuestionnaireAolModel.php');
require_once('study_modul/views/QuestionnaireAolView.php');

/* This questionnaire AoL uses no tables: lehre__questionnaire_goals & lehre__questionnaire_questions */
/* Used tables: modules__questionnaire & modules__questionnaire_questions */
/* Terms: questions=objectives */
$filename	=	'study_modul_questionnaire_aol';
$dir		=	'study_modul';
$subdir		=	'study_modul_admin';
$file_url	=	'Module-Management/Questionnaire-AoL/';

##
# Global variable declaration
##


$controller = new QuestionnaireAolController(new QuestionnaireAolView(), new QuestionnaireAolModel($db), $url_lang, $file_url, $db, $url_ftp);
$controller->handleRequest($request);
