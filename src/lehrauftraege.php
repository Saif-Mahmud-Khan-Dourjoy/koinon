<?php

use koinon\lehrauftraege\controllers\LehrauftraegeAntragsrundenController;
use koinon\lehrauftraege\controllers\LehrauftraegeLehrbeauftragteuebersichtController;
use koinon\lehrauftraege\controllers\LehrauftraegeVerwaltungController;
use koinon\lehrauftraege\controllers\LehrauftraegeVerlaengerungController;
use koinon\lehrauftraege\controllers\LehrauftraegeGenehmigungController;
use koinon\lehrauftraege\controllers\LehrauftraegeInfoController;
use koinon\lehrauftraege\controllers\LehrauftraegeExportController;
use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\views\LehrauftraegeAntragsrundenView;
use koinon\lehrauftraege\views\LehrauftraegeExportView;
use koinon\lehrauftraege\views\LehrauftraegeLehrbeauftragteuebersichtView;
use koinon\lehrauftraege\views\LehrauftraegeVerwaltungView;
use koinon\lehrauftraege\views\LehrauftraegeVerlaengerungView;
use koinon\lehrauftraege\views\LehrauftraegeGenehmigungView;
use koinon\lehrauftraege\views\LehrauftraegeInfoView;
use koinon\lehrauftraege\views\LehrauftraegeConfigView;
use koinon\lehrauftraege\controllers\LehrauftraegeConfigController;

global $db, $userdata, $file_url, $user_type, $url_lang, $url_ftp, $time, $ip, $request, $userrights, $config, $url, $date_today, $js_optional_section;
const koinon_cms = true;

$access = 2;
$rights = 0;
$module = 4;

require_once(__DIR__.'/includes/global.php');

// --- Routing Logic ---
$action = $request['db']['action'] ?? 'info';
$id     = (int)($request['db']['id'] ?? 0);
$model  = new LehrauftraegeModel($db);
//var_dump($action);
//var_dump($request);die;
// --- Controller Instantiation and Action Handling ---
switch ($action) {
    case 'info':
    case 'verwaltung_mgmt':
        $access	= 0;
        $rights = 0;
        if (isset($request['get']['lt_mgmt'])) {
            $filename	=	'lehrauftraege_mgmt_options';
            $subdir = 'lehrauftraege_mgmt';
        } else {
            $filename = 'lehrauftraege';
        }
        $dir		=	'lst_extla';
        $file_url	= 'Lehrauftraege/';
        $view       = new LehrauftraegeInfoView(
            url_lang: $url_lang,
            url_ftp:  $url_ftp
        );
        $controller = new LehrauftraegeInfoController(
            request: $request,
            view   : $view
        );
        $controller->main();
        break;
    case 'lehrauftraege_lehrbeauftragteuebersicht':
    case "lehrauftraege_lehrbeauftragteuebersicht_edit_profile":
    case "lehrauftraege_lehrbeauftragteuebersicht_edit_semester_data":
    case 'lehrauftraege_lehrbeauftragteuebersicht_Ansicht':
        $access = 0;
        $rights = 0;
        $filename = 'lehrauftraege_lehrbeauftragteuebersicht';
        $dir		=	'lst_extla';
        $file_url   = 'Lehrauftraege/Lehrbeauftragteuebersicht/';
        $view       = new LehrauftraegeLehrbeauftragteuebersichtView(
            url_lang: $url_lang,
            file_url: $file_url,
            url_ftp: $url_ftp,
            request: $request,
            config: $config,
            url: $url
        );
        $controller = new LehrauftraegeLehrbeauftragteuebersichtController(
            view: $view,
            model: $model,
            request: $request,
            url_lang: $url_lang,
            file_url: $file_url,
            url_ftp: $url_ftp,
            userdata: $userdata,
            config: $config,
        );
        $controller->handleRequest($action, $id);
        break;
    case 'genehmigung':
    case 'genehmigung_neu':
    case 'genehmigung_bearbeiten':
    case 'genehmigung_loeschen':
    case 'genehmigung_loeschen_vlg':
    case 'genehmigung_ansicht':
    case 'genehmigung_ansicht_vlg':
    case 'genehmigung_check_dozent_email':
        $access	=	2;
        $rights = 0;
        $config['box_right'] = content(67);
        $filename	=	'lehrauftraege_genehmigung';
        $subdir    =	'la_genehmigung';
        $dir		=	'lst_extla';
        $file_url   = 'Lehrauftraege/Genehmigung/';
        $view       = new LehrauftraegeGenehmigungView(
            url_lang: $url_lang,
            config: $config,
            file_url: $file_url,
            url_ftp : $url_ftp,
            url     : $url
        );
        $controller = new LehrauftraegeGenehmigungController(
            model              : $model,
            view               : $view,
            userdata           : $userdata,
            time               : $time,
            request            : $request,
            ip                 : $ip,
            url_lang           : $url_lang,
            file_url           : $file_url,
            la_dir             : $config['lehrauftrag_dir'],
            school_short       : $config['school'],
            js_optional_section: $js_optional_section
        );
        $controller->handleRequest($action, $id);
        break;
    case 'verlaengerung':
    case 'verlaengerung_verlaengern':
    case 'verlaengerung_loeschen':
        $access	= 2;
        $rights = 0;
        $config['box_right'] = content(67);
        $filename	=	'lehrauftraege_renewal';
        $subdir    =	'la_genehmigung';
        $dir		=	'lst_extla';
        $file_url   = 'Lehrauftraege/Verlaengerung/';
        $view       = new LehrauftraegeVerlaengerungView(
            url_lang: $url_lang,
            file_url: $file_url,
            config: $config
        );
        $controller = new LehrauftraegeVerlaengerungController(
            model   : $model,
            view    : $view,
            file_url: $file_url,
            url_lang: $url_lang,
            ip      : $ip,
            time    : $time,
            config  : $config,
            url_ftp : $url_ftp,
            userdata: $userdata
        );
        try {
            $controller->index($request);
        } catch (\PHPMailer\PHPMailer\Exception) {
        }
        break;
    case 'verwaltung':
    case 'verwaltung_uebersicht':
    case 'verwaltung_switch':
    case 'verwaltung_delete':
    case 'verwaltung_delete_ext':
    case 'verwaltung_details':
    case 'verwaltung_details_vlg':
    case 'verwaltung_edit':
    case 'verwaltung_confirm':
    case 'verwaltung_confirm_extension':
    case 'save_search':
    case 'apply_search':
    case 'edit_search':
    case 'delete_search':
        $access	=	2;
        $rights = 4;
        $filename   = 'lehrauftraege_mgmt';
        $dir        = 'lst_extla';
        $subdir     = 'lehrauftraege_mgmt';
        $file_url   = 'Lehrauftraege/Verwaltung/Uebersicht/';
        $view       = new LehrauftraegeVerwaltungView(
            url_lang: $url_lang,
            file_url: $file_url,
            url_ftp : $url_ftp,
            url     : $url,
            request: $request
        );
        $controller = new LehrauftraegeVerwaltungController(
            model     : $model,
            view      : $view,
            url_lang  : $url_lang,
            file_url  : $file_url,
            url_ftp:    $url_ftp,
            config    : $config,
            request   : $request,
            userdata  : $userdata,
            ip        : $ip,
        );
        try {
            $controller->handleRequest($action, $id);
        } catch (\PHPMailer\PHPMailer\Exception) {
        }
        break;
    case 'verwaltung_config':
        $access	=	2;
        $rights = 4;
        $config['box_right'] = content(67);
        $filename	=	'lehrauftraege_config';
        $dir		=	'lst_extla';
        $subdir     =   'lehrauftraege_mgmt';
        $file_url   = 'Lehrauftraege/Verwaltung/Config/';
        $view       = new LehrauftraegeConfigView(
            url_lang: $url_lang,
            file_url: $file_url
        );
        $controller = new LehrauftraegeConfigController(
            model   : $model,
            view    : $view,
            url_lang: $url_lang,
            file_url: $file_url
        );
        $model      = new LehrauftraegeModel($db);
        $controller->main($request);
        break;
    case 'verwaltung_export':
        $access	=	2;
        $rights = 4;
        $filename   = 'lehrauftraege_export';
        $dir        = 'lst_extla';
        $subdir     = 'lehrauftraege_mgmt';
        $file_url   = 'Lehrauftraege/Verwaltung/Export/';
        $view       = new LehrauftraegeExportView(
            url_ftp : $url_ftp,
            url_lang: $url_lang,
            file_url: $file_url,
            url     : $url
        );
        $controller = new LehrauftraegeExportController(
            view    : $view,
            model   : $model,
            url_lang: $url_lang,
            file_url: $file_url,
            request: $request,
            config: $config
        );
        $controller->handleRequest();
        break;
    case 'antragsrunden':
    case 'antragsrunden_add':
    case 'antragsrunden_edit':
    case 'antragsrunden_del':
        $access	= 2;
        $rights = 4;
        $filename		=	'lehrauftraege_antragsrunden';
        $dir			=	'lst_extla';
        $subdir         =   'lehrauftraege_mgmt';
        $file_url   = 'Lehrauftraege/Antragsrunden/';
        $view       = new LehrauftraegeAntragsrundenView(
            url_lang: $url_lang,
            file_url: $file_url
        );
        $model      = new LehrauftraegeModel($db);
        try {
            $controller = new LehrauftraegeAntragsrundenController(
                view: $view,
                model: $model,
                request: $request,
                url_lang: $url_lang,
                file_url: $file_url,
                userdata: $userdata,
                user_type: $user_type
            );
            $controller->index($request);
        } catch (DateMalformedStringException $e) {
            $SESSION['error'] = $e->getMessage();
            redirect($url_lang . $file_url);
            exit();
        }

        break;
    default:
        break;
}
