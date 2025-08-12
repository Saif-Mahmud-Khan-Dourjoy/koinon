<?php

if (!defined('koinon_cms')) {
    die('no access!');
}

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__.'/../..', '.env');
$dotenv->safeLoad(); # do not throw an exception if the file does not exist

/* DEBUG */
define("DEBUG", isset($_ENV['DEBUG']) && $_ENV['DEBUG'] == 'true');

/* SYSTEM INIT */
$time	    = time();
$date_today = $heute = date("Y-m-d");
$load_start	= microtime(true);
$ip     	= $_SERVER['REMOTE_ADDR'] ?? '';
$sql_qrys   = '';
$filename	= '';
$default_lang	= 'de';
$dir	    = '';
$subdir     = '';

/* URLs */

$url = $_ENV['URL'];
$url_Oauth = $url;
$url_active	= $url;
$config['baseurl'] = dirname(getcwd(), 2).'/'; #the folder where the source code is. Should end with /.
$config['publicurl'] = $_ENV['BASEFOLDER'];
$url_ftp = $config['publicurl'].'src/';

/* FILES */
$config['url'] = $url;
$config['url_Oauth'] = $url_Oauth;
$config['tinyMCE'] = 0;
$config['highslide'] = false;
$config['use_accordion'] = false;
$config['title'] = $_ENV['APP_NAME'];
$config['school'] = $_ENV['SCHOOL_ACRONYM'];
$config['school_name'] = $_ENV['SCHOOL_NAME'];
$config['mail'] = $_ENV['MAIL_ADDRESS'];
$config['box_right'] = false;

$config['mime_pdf'] = ["application/pdf", "application/x-pdf", "application/acrobat", "applications/vnd.pdf", "text/pdf", "text/x-pdf", "application/force-download", "application/x-force-download"];
$config['mime_csv'] = ["text/comma-separated-values", "text/csv", "application/csv", "application/excel", "application/vnd.ms-excel", "application/vnd.msexcel", "text/anytext"];
$config['max_filesize'] = 67108864;
$config['allowed_extensions'] = ["pdf"];

$config['error_log'] = $config['baseurl'] . "logs/error.log";
$config['upload_dir'] = $config['baseurl'] . 'uploads/';
$config['thesis_dir'] = $config['baseurl'] . 'thesis/';
$config['projectstudy_dir'] = $config['baseurl'] . 'projectstudies/';
$config['lehrauftrag_dir'] = $config['baseurl'] . 'lehrauftrag/';
$config['studienpreise_dir'] = $config['baseurl'] . 'studienpreise/';
$config['praktikum_dir'] = $config['baseurl'] . 'praktikum/';

$config['js'] = '';

/* RIGHTS */

#$userright_cat[1] = 'SQK-Mitglieder';
#$userright_cat[2] = 'SQK-Verwaltung';
$userright_cat[3] = 'Lehrdeputate';
$userright_cat[4] = 'Lehraufträge';
$userright_cat[5] = 'Lehrevaluation';
$userright_cat[6] = 'Dateisystem';
$userright_cat[7] = 'Texte';
$userright_cat[8] = 'Vertiefung';
$userright_cat[9] = 'Lehrpreise';
// $userright_cat[10] = 'Stundenplanverwaltung';
$userright_cat[11] = 'Rotationslisten';
$userright_cat[12] = 'Modulmanagement';
$userright_cat[13] = 'Abschlussarbeiten';
$userright_cat[14] = 'Kennzahlen';
#$userright_cat[15] = 'CIP';
// $userright_cat[16] = 'User & Orgverwaltung';
$userright_cat[17] = 'Rollenvergabe';
$userright_cat[18] = 'Drittmittel';
$userright_cat[19] = 'Praktikum';
$userright_cat[20] = 'Hiwiverwaltung';
$userright_cat[21] = 'Abschlussarbeit - Verlängerung';
$userright_cat[22] = 'Projektarbeiten';

/*Secrets*/
$config['encryption_key'] = $_ENV['ENCRYPTION_KEY'];
global $config;
