<?php

namespace koinon\projectstudies\views\school_office;

use koinon\projectstudies\models\ProjectstudyConfiguration;

class ProjectstudyConfigurationOverview
{
    /**
     * @param ProjectstudyConfiguration[] $configurations
     * @return void
     */
    public static function render(array $configurations): void
    {
        global $url_ftp, $url_lang, $base_url;

        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('pstudy_settings') . '</h1>';

        echo '<div class="d-flex justify-content-between">
        <a href="' . $base_url . 'Neu-Anlegen" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_new') . '</a>
        <div>
            <a href="' . $url_lang . 'Administration/Abschluss" class="btn btn-primary"><span class="glyphicon glyphicon-cog" aria-hidden="true"></span> ' . vars('abschluss_mgmt') . '</a>
            <a href="' . $url_lang . 'Administration/Studiengang" class="btn btn-primary"><span class="glyphicon glyphicon-education" aria-hidden="true"></span> ' . vars('studiengang') . '</a>
        </div>
        </div>';

        echo '<table class="table table-standard">';
        echo '<thead><tr><th>' . vars('study_type') . '</th><th>' . vars('art') . '</th><th title="' . vars('zulassung_notwendig') . '">' . vars('zl') . '</th><th title="' . vars('meldung_notwendig') . '">' . vars('m') . '</th>';
        if (module_active('aol')) {
            echo '<th title="' . vars('questionnaire') . '">' . vars('q') . '</th>';
        }
        echo '<th>' . vars('ansprechpartner') . '</th><th>' . vars('actions') . '</th></tr></thead>';
        foreach ($configurations as $configuration) {
            echo '<tr><td>' . $configuration->studiengang->short . '</td>';
            echo '<td>' . $configuration->toString() . '</td>';
            echo '<td>';
            if ($configuration->school_office_approval_required) {
                echo '<span class="glyphicon glyphicon-ok" aria-hidden="true"></span>';
            }
            echo '</td>';
            echo '<td>';
            if ($configuration->student_approval_required) {
                echo '<span class="glyphicon glyphicon-ok" aria-hidden="true"></span>';
            }
            echo '</td>';
            if (module_active('aol')) {
                echo '<td>';
                if ($configuration->questionnaire_required) {
                    echo '<span class="glyphicon glyphicon-ok" aria-hidden="true"></span>';
                }
                echo '</td>';
            }
            echo '<td>' . $configuration->ansprechpartner_mail . '</td>';
            echo '<td>
                <div class="gap-2 d-md-flex">
                    <a href="' . $base_url . 'Bearbeiten/' . $configuration->id . '" class="btn flex-grow-1 btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>
                    <a href="' . $base_url . 'Loeschen/' . $configuration->id . '" class="btn flex-grow-1 btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>
                </div>
            </td>';
            echo '</tr>';
        }
        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');
    }
}
