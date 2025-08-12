<?php

namespace koinon\rights_mgmt\view;

class RightsInfoView
{
    public string $url_lang;
    public string $url_ftp;

    public function __construct()
    {
        global $url_lang, $url_ftp;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
    }

    /**
     * @return void
     */
    public function info(): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(718);
        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * @return void
     */
    public function managementInfo(): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(719);
        echo '<div class="row">';
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('rights_overview').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('rights_overview_content').'</p>
                    <p><a href="'.$this->url_lang.'Verwaltung/Rollen/Approval" role="button" class="btn btn-primary">'.vars('to_rights_overview').'</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('rights_config').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('rights_config_content').'</p>
                    <p><a href="'.$this->url_lang.'Verwaltung/Rollen/Mgmt" role="button" class="btn btn-primary">'.vars('to_rights_config').'</a></p>
                    </div>
                    </div>';
        echo '</div></div>';
        echo '<div class="row"><div class="col-sm-6">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">'.menu('rights_export').'</h3>
                      </div>
                      <div class="card-body">
                    <p>'.vars('rights_export_content').'</p>
                    <p><a href="'.$this->url_lang.'Verwaltung/Rollen/Verwaltung/Export" role="button" class="btn btn-primary">'.vars('to_rights_export').'</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6 mb-3">';

        echo '</div></div>';
        echo '</div></div>';


        require_once($this->url_ftp . 'templates/bottom.php');
    }
}
