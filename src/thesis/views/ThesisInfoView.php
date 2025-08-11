<?php

class ThesisInfoView
{
    public function renderThesisMgmt(): void
    {
        global $url_ftp,$url_lang,$subdir,$filename;
        $filename	=	'thesis_mgmt_options';
        $subdir = 'thesis_management';

        require_once($url_ftp.'templates/top.php');
        echo content(707);

        echo '<div class="row">';
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('rotation_overview').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('thesis_overview_content').'</p>
                    <p><a href="'.$url_lang.'Theses/Verwaltung" role="button" class="btn btn-primary">'.vars('to_thesis_overview').'</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('thesis_config').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('thesis_config_content').'</p>
                    <p><a href="'.$url_lang.'Theses/Config" role="button" class="btn btn-primary">'.vars('to_thesis_config').'</a></p>
                    </div>
                    </div>';
        echo '</div></div>';
        echo '<div class="row"><div class="col-sm-6">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('deputat_export').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('thesis_export_content').'</p>
                    <p><a href="'.$url_lang.'Theses/Verwaltung/Export" role="button" class="btn btn-primary">'.vars('to_thesis_export').'</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' .menu('lehre_questionnaire_mgmt').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('lehre_questionnaire_mgmt_content').'</p>
                    <p><a href="'.$url_lang.'Theses/Verwaltung/AoL/Fragen" role="button" class="btn btn-primary">'.vars('to_lehre_questionnaire_mgmt').'</a></p>
                    </div>
                    </div>';

        echo '</div><div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' .menu('lehre_questionnaire_results').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('lehre_questionnaire_results_content').'</p>
                    <p><a href="'.$url_lang.'Theses/Verwaltung/AoL/Results/" role="button" class="btn btn-primary">'.vars('to_lehre_questionnaire_results').'</a></p>
                    </div>
                    </div>';
        echo '</div></div>';
        echo '</div></div>';


        require_once($url_ftp.'templates/bottom.php');
    }

    public function renderThesisInfo(): void
    {
        global $url_ftp,$config;
        $config['box_right'] = content(715);
        require_once($url_ftp.'templates/top.php');
        echo content(701);
        require_once($url_ftp.'templates/bottom.php');
    }
}
