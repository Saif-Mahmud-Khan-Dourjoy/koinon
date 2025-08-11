<?php

namespace koinon\lehrevalution\views;

class LehrevalutionInfoView
{
    /**
     * @param string $url_lang
     * @return void
     */
    public function render(string $url_lang): void
    {


        $filename = 'le_mgmt_options';
        $subdir = 'LE_mgmt';

        echo content(709);

        echo '<div class="row">';
        echo '<div class="col-sm-6 mb-3">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('rotation_overview') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('lehrevaluation_overview_content') . '</p>
                    <p><a href="' . $url_lang . 'Lehrevaluation/Evaluationsrunden/" role="button" class="btn btn-primary">' . vars('to_lehrevaluation_overview') . '</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('lehrevaluation_antragsrunden') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('lehrevaluation_antragsrunden_content') . '</p>
                    <p><a href="' . $url_lang . 'Lehrevaluation/Antragsrunden" role="button" class="btn btn-primary">' . vars('to_lehrevaluation_antragsrunden') . '</a></p>
                    </div>
                    </div>';
        echo '</div></div>';
        echo '<div class="row"><div class="col-sm-6">';
        echo '<div class="card">
                      <div class="card-header">
                        <h3 class="card-title">' . menu('import_export') . '</h3>
                      </div>
                      <div class="card-body">
                    <p>' . vars('import_export_content') . '</p>
                    <p><a href="' . $url_lang . 'Lehrevaluation/Verwaltung/" role="button" class="btn btn-primary">' . vars('to_import_export') . '</a></p>
                    </div>
                    </div>';
        echo '</div><div class="col-sm-6 mb-3">';


        echo '</div></div>';


    }

    public function renderInfo(): void
    {
        echo content(703);
    }
}
