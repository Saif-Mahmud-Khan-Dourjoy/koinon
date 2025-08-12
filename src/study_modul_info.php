<?php

global $url_ftp, $userdata, $userright_cat, $file_url;
const koinon_cms = true;

$access  = 2;
$rights = 0;
$module = 12;
require_once('includes/global.php');

$filename  =  'study_modul_info';
$dir    =  'study_modul';
$file_url  =  'Module-Management/'; // Prevent from resetting the route when switching de/en


//$config['box_right'] = content(144);

/** @var array<int, int> $userrights
 *  @var string $url
 *  @var string $url_lang
*/
if (isset($request['get']['mm_mgmt'])) {
    if ($userdata['user_type'] < 5 && !in_array(12, $userrights)) {
        $_SESSION['error'] = 'Für einen Zugriff auf diese Seite benötigen Sie die Berechtigung für den Bereich <strong>'.$userright_cat[12].'</strong>!<br />Fordern Sie diese ggf. bei der Administration an.';
        redirect($url);
    }

    $filename  =  'mm_mgmt_options';
    $subdir = 'study_modul_admin';
    require_once($url_ftp . 'templates/top.php');

    echo content(710);

    echo '<div class="row">';
    echo '<div class="col-sm-6 mb-3">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('rotation_overview') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('modulemanagement_overview_content') . '</p>
                    <p><a href="' . $url_lang . 'Module-Management/study_modul_admin" role="button" class="btn btn-primary">' . vars('to_modulemanagement_overview') . '</a></p>
                    </div>
                    </div>';
    echo '</div><div class="col-sm-6">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('deputat_export') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('modulemanagement_export_content') . '</p>
                    <p><a href="' . $url_lang . 'Module-Management/study_modul_admin/export" role="button" class="btn btn-primary">' . vars('to_modulemanagement_export') . '</a></p>
                    </div>
                    </div>';
    echo '</div></div>';
    echo '<div class="row"><div class="col-sm-6">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('study_modul_application_round') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('study_modul_application_round_content') . '</p>
                    <p><a href="' . $url_lang . 'Module-Management/Application-Rounds" role="button" class="btn btn-primary">' . vars('to_study_modul_application_round') . '</a></p>
                    </div>
                    </div>';
    echo '</div><div class="col-sm-6 mb-3">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('study_modul_questionnaire_aol') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('study_modul_questionnaire_aol_content') . '</p>
                    <p><a href="' . $url_lang . 'Module-Management/Questionnaire-AoL" role="button" class="btn btn-primary">' . vars('to_study_modul_questionnaire_aol') . '</a></p>
                    </div>
                    </div>';

    echo '</div><div class="col-sm-6 mb-3">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('study_modul_aol_results') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('study_modul_aol_results_content') . '</p>
                    <p><a href="' . $url_lang . 'Module-Management/AoL_results" role="button" class="btn btn-primary">' . vars('to_study_modul_aol_results') . '</a></p>
                    </div>
                    </div>';
    echo '</div><div class="col-sm-6 mb-3">';
    echo '<div class="card">
                    <div class="card-header">
                     <h3 class="card-title">' . menu('study_modul_configuration') . '</h3>
                      </div>
                     <div class="card-body">
                    <p>' . vars('study_modul_configuration_content') . '</p>
                     <p><a href="' . $url_lang . 'Module-Management/study_modul_admin/Einstellungen" role="button" class="btn btn-primary">' . vars('to_study_modul_to_configuration') . '</a></p>
                      </div>
                      </div>';




    echo '</div></div>';




    require_once($url_ftp . 'templates/bottom.php');
} else {
    $config['box_right'] = content(713);
    require_once($url_ftp . 'templates/top.php');
    echo content(3000);
    require_once($url_ftp . 'templates/bottom.php');
}
