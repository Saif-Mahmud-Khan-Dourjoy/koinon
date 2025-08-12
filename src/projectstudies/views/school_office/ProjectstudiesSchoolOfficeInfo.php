<?php

namespace koinon\projectstudies\views\school_office;

class ProjectstudiesSchoolOfficeInfo
{
    public static function render(): void
    {
        global $url_ftp, $url_lang;

        require_once($url_ftp . 'templates/top.php');
        echo content(708);

        echo '<div class="row">';
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('rotation_overview') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('projectstudies_overview_content') . '</p>
                    <p><a href="' . $url_lang . 'Projectstudies/Verwaltung/" role="button" class="btn btn-primary">' . vars('to_projectstudies_overview') . '</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('thesis_config') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('projectstudies_config_content') . '</p>
                    <p><a href="' . $url_lang . 'Projectstudies/Verwaltung/Einstellungen" role="button" class="btn btn-primary">' . vars('to_projectstudies_config') . '</a></p>
                    </div>
                    </div>';
        echo '</div></div>';
        echo '<div class="row"><div class="col-sm-6">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('deputat_export') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('projectstudies_export_content') . '</p>
                    <p><a href="' . $url_lang . 'Projectstudies/Verwaltung/Export" role="button" class="btn btn-primary">' . vars('to_projectstudies_export') . '</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6 mb-3">';
        if (module_active('aol')) {
            echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('lehre_questionnaire_ps_mgmt') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('lehre_questionnaire_mgmt_ps_content') . '</p>
                    <p><a href="' . $url_lang . 'Projectstudies/Verwaltung/AoL/Fragen" role="button" class="btn btn-primary">' . vars('to_lehre_questionnaire_ps_mgmt') . '</a></p>
                    </div>
                    </div>';

            echo '</div><div class="col-sm-6 mb-3">';
            echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('lehre_questionnaire_ps_results') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('lehre_questionnaire_results_ps_content') . '</p>
                    <p><a href="' . $url_lang . 'Projectstudies/Verwaltung/AoL/Results" role="button" class="btn btn-primary">' . vars('to_lehre_questionnaire_ps_results') . '</a></p>
                    </div>
                    </div>';
            echo '</div></div>';
        }
        echo '</div></div>';

        require_once($url_ftp . 'templates/bottom.php');
    }
}
