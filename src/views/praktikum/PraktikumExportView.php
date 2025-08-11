<?php

class PraktikumExportView
{
    public function renderExportView(string $url_ftp, array $internship_status, string $url_lang, string $js): void
    {
        global $config, $url, $userdata;
        require_once($url_ftp . 'templates/top.php');

        echo content(149);

        $nps_export = new Form();
        $nps_export->initialize('', 'export');
        $nps_export->radio('internship_status', $internship_status);
        $nps_export->input_hidden('export_fields', "");

        echo '<div class="card my-3 px-0">';
        echo '<div class="card-header d-flex align-items-center gap-3">';
        echo content(29);
        echo '<button class="btn btn-primary w-auto" type="button" id="toggle-fields">
                <span id="check-icon" class="glyphicon glyphicon-unchecked" aria-hidden="true"></span>
              </button>';
        echo '</div>';
        echo '<div class="card-body bg-light">';
        echo '<div class="d-flex flex-wrap gap-3 py-2 justify-content-center" id="fields-container">';

        $fields = [
            vars('student_data') => [
                'matrikelnummer'     => vars('matrikelnummer'),
                'vorname'            => vars('vorname'),
                'name'               => vars('name'),
                'studiengang_name'   => vars('studiengang'),
                'semester_name'      => vars('semester'),
                'tum_email'          => vars('tum_email')
            ],
            vars('internship_data') => [
                'woche'              => vars('woche'),
                'bereich'            => vars('bereich'),
                'arbeitszeit'        => vars('arbeitszeit'),
                'status'             => vars('status'),
                'praktikumseminar'   => vars('praktikumseminar'),
                'begruendung'        => vars('begruendung'),
                'taetigkeiten'       => vars('taetigkeiten'),
                'name_stelle'        => vars('name_stelle'),
                'anschrift'          => vars('anschrift'),
                'website'            => vars('website'),
                'betreuername'       => vars('betreuername'),
                'betreuer_email'     => vars('betreuer_email'),
                'startdatum'         => vars('startdatum'),
                'enddatum'           => vars('enddatum')
            ]
        ];

        foreach ($fields as $groupName => $groupFields) {
            echo '<div class="flex-column p-2 col-sm-2 bg-white border border-dark rounded-1">';
            echo '<div class="form-check form-switch py-2 border-bottom border-dark">';
            echo '<input class="form-check-input" name="group_switch" type="checkbox" checked data-group="' . $groupName . '">';
            echo '<label class="form-check-label">' . $groupName . '</label>';
            echo '</div>';
            foreach ($groupFields as $key => $label) {
                echo '<div class="form-check">
                <input name="fields[]" type="checkbox" class="form-check-input" data-group="' . $groupName . '" checked value="' . $key . '">
                <label class="form-check-label">' . $label . '</label>
              </div>';
            }
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';
        echo '</div>';

        $config['js'] .= $js;

        $nps_export->transact(vars('Export'), $url_lang . 'Praktikum/Admin');

        require_once($url_ftp . 'templates/bottom.php');
    }
}
