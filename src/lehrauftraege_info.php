<?php

global $url_ftp, $request, $url_lang;
const koinon_cms = true;

$access	= 0;
$rights = 0;
$module = 4;
require_once('includes/global.php');

$filename	=	'lehrauftraege';
$dir		=	'lst_extla';
$file_url	= 'Lehrauftraege/';

/*if (isset($request['get']['lt_mgmt'])) {
    $filename	=	'lehrauftraege_mgmt_options';
    $subdir = 'lehrauftraege_mgmt';
    require_once($url_ftp.'templates/top.php');
    echo content(706);

    echo '<div class="row">';
    echo '<div class="col-sm-6 mb-3">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('lehrauftraege_mgmt').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('lehrauftraege_mgmt_content').'</p>
                    <p><a href="'.$url_lang.'Lehrauftraege/Verwaltung/Uebersicht" role="button" class="btn btn-primary">'.vars('to_lehrauftraege_mgmt').'</a></p>
                    </div>
                    </div>';
    echo '</div><div class="col-sm-6">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('lehrauftraege_export').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('lehrauftraege_export_content').'</p>
                    <p><a href="'.$url_lang.'Lehrauftraege/Verwaltung/Export" role="button" class="btn btn-primary">'.vars('to_lehrauftraege_export').'</a></p>
                    </div>
                    </div>';
    echo '</div></div>';
    echo '<div class="row"><div class="col-sm-6">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('lehrauftraege_antragsrunden').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('lehrauftraege_antragsrunden_content').'</p>
                    <p><a href="'.$url_lang.'Lehrauftraege/Antragsrunden" role="button" class="btn btn-primary">'.vars('to_lehrauftraege_antragsrunden').'</a></p>
                    </div>
                    </div>';
    echo '</div><div class="col-sm-6 mb-3">';
    echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' .menu('lehrauftraege_config').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('lehrauftraege_config_content').'</p>
                    <p><a href="'.$url_lang.'Lehrauftraege/Verwaltung/Config/" role="button" class="btn btn-primary">'.vars('to_lehrauftraege_config').'</a></p>
                    </div>
                    </div>';
    echo '</div></div>';

    echo '</div></div>';
    require_once($url_ftp.'templates/bottom.php');
} else {
    $config['box_right'] = content(67);
    require_once($url_ftp.'templates/top.php');
    echo content(85);
    require_once($url_ftp.'templates/bottom.php');
}*/
