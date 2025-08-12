<?php

class ThesisConfigView
{
    public function renderEdit($url_lang, $file_url, $thesis_data_array, $request, $ab_type, $abschlussid_sel, $deputat_link, $studiengang, $select_type_duration, $select_yesno, $select_three, $location_options): void
    {
        $edit_conf = new PolyForm();
        echo '<h1>' . vars('thesis_settings') . '</h1>';
        $edit_conf->initialize($url_lang . $file_url . '?edit=' . $request['db']['edit'], 'submit');
        $edit_conf->add(
            (new Select('studiengang', $studiengang))->setDefaultValue($thesis_data_array['db']['studiengang'] ?? '')->setRequired(true)
                ->setValidation(function ($value) {
                    if ($value == 0) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );
        $edit_conf->add(
            (new Select('abschlussid', $abschlussid_sel))->setDefaultValue($thesis_data_array['db']['abschlussid'] ?? '')->setRequired(true)
                ->setValidation(function ($value) {
                    if ($value == 0) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );
        $edit_conf->add(
            (new Select('type', $ab_type))->setDefaultValue($thesis_data_array['db']['type'] ?? '')->setRequired(true)
                ->setValidation(function ($value) {
                    if ($value < 1) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );
        $edit_conf->add((new Select('type_deputat', $deputat_link))->setDefaultValue($thesis_data_array['db']['type_deputat'] ?? '')->setRequired(true));
        $edit_conf->add(
            (new Select('duration_unit', $select_type_duration))->setDefaultValue($thesis_data_array['db']['duration_unit'] ?? '')->setRequired(true)
                ->setValidation(function ($value) {
                    if ($value == 0) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );
        $edit_conf->add(
            (new FormField('type_duration'))->setDefaultValue($thesis_data_array['db']['type_duration'] ?? '')
                ->setValidation(function ($value) {
                    if ($value == 0 or !is_numeric($value)) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );

        $edit_conf->add((new Select('location', $location_options))->setDefaultValue($thesis_data_array['db']['location'] ?? ''));
        $edit_conf->add((new FormField('ansprechpartner'))->setDefaultValue($thesis_data_array['db']['ansprechpartner'] ?? ''));
        $edit_conf->add((new FormField('ansprechpartner_mail'))->setDefaultValue($thesis_data_array['db']['ansprechpartner_mail'] ?? ''));
        $edit_conf->add((new FormField('extension_mail'))->setDefaultValue($thesis_data_array['db']['extension_mail'] ?? ''));
        $edit_conf->add((new FormField('anschrift'))->setDefaultValue($thesis_data_array['db']['anschrift'] ?? ''));

        $edit_conf->add((new Radio('mandatory_expose', $select_yesno))->setDefaultValue($thesis_data_array['db']['mandatory_expose'] ?? 0));
        $edit_conf->add((new Radio('zulassung', $select_yesno))->setDefaultValue($thesis_data_array['db']['zulassung'] ?? 0));
        $edit_conf->add((new Radio('meldung', $select_yesno))->setDefaultValue($thesis_data_array['db']['meldung'] ?? 0));
        $edit_conf->add((new Radio('central_upload', $select_yesno))->setDefaultValue($thesis_data_array['db']['central_upload'] ?? 0));
        $edit_conf->add((new Radio('questionnaire', $select_yesno))->setDefaultValue($thesis_data_array['db']['questionnaire'] ?? 0));
        $edit_conf->add((new Radio('presentation_req', $select_yesno))->setDefaultValue($thesis_data_array['db']['presentation_req'] ?? 0));
        $edit_conf->add((new Radio('graded_presentation', $select_yesno))->setDefaultValue($thesis_data_array['db']['graded_presentation'] ?? 0));
        $edit_conf->add((new Radio('ft_ranking', $select_yesno))->setDefaultValue($thesis_data_array['db']['ft_ranking'] ?? 0));
        $edit_conf->add((new Radio('double_title', $select_yesno))->setDefaultValue($thesis_data_array['db']['double_title'] ?? 0));
        $edit_conf->add((new Radio('sperrvermerk', $select_yesno))->setDefaultValue($thesis_data_array['db']['sperrvermerk'] ?? 0));
        $edit_conf->add((new Radio('initial_language', $select_yesno))->setDefaultValue($thesis_data_array['db']['initial_language'] ?? 0));
        $edit_conf->add((new Radio('two_examiners', $select_three))->setDefaultValue($thesis_data_array['db']['two_examiners'] ?? 2));
        $edit_conf->add(
            (new Radio('sdg_question', $select_yesno))->setDefaultValue($thesis_data_array['db']['sdg_question'] ?? 0)->setRequired(true)
                ->setValidation(function ($value) {
                    if (!in_array($value, [0, 1])) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );
        $edit_conf->transact(vars('save'), $url_lang . $file_url);
    }
    public function renderDelete($url_lang, $file_url, $request, $delete_data): Polyform
    {
        $del_conf = new PolyForm();
        echo '<h1>' . vars('thesis_settings') . '</h1>';
        echo '<h2>' . vars('delete') . '</h2>';

        $del_conf->initialize($url_lang . $file_url . '?del=' . $request['db']['del']);
        $del_conf->input_fixed(vars('studiengang'), $delete_data['studiengang']);
        $del_conf->input_fixed(vars('kennzahl_tumonline'), $delete_data['kennzahl']);
        $del_conf->input_fixed(vars('ansprechpartner'), $delete_data['ansprechpartner']);
        $del_conf->transact(vars('delete'), $url_lang . $file_url);

        return $del_conf;
    }
    public function renderOverview($url_lang, $file_url, $url_ftp, $studiengangs, $ab_type): void
    {
        require_once($url_ftp . 'templates/top.php');
        echo content(94);

        echo '<div><a href="' . $url_lang . 'Administration/Abschluss" class="btn btn-primary"><span class="glyphicon glyphicon-cog" aria-hidden="true"></span> ' . vars('abschluss_mgmt') . '</a> <a href="' . $url_lang . 'Administration/Studiengang" class="btn btn-primary"><span class="glyphicon glyphicon-education" aria-hidden="true"></span> ' . vars('studiengang') . '</a></div>';

        echo '<h3>' . vars('thesis_settings') . '</h3>';

        echo '<div><a href="' . $url_lang . $file_url . '?edit" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_new') . '</a></div>';
        echo '<br>';
        echo '<table class="table table-standard">';
        echo '<thead><tr><th>' . vars('study_type') . '</th><th>' . vars('art') . '</th><th>' . vars('dauer') . '</th><th>' . vars('ansprechpartner') . '</th><th>' . vars('actions') . '</th></tr></thead>';
        foreach ($studiengangs as $studiengang) {
            echo '<tr>';
            echo '<td>' . $studiengang['short'] . ' (' . $studiengang['kennzahl'] . ')</td>';
            echo '<td>' . $ab_type[$studiengang['type']] . ' (' . $studiengang['abschlussid'] . ')</td>';
            echo '<td>' . $studiengang['type_duration'] . ' ' . vars($studiengang['duration_unit']) . ' </td>';
            echo '<td>' . $studiengang['ansprechpartner_mail'] . '</td>';
            echo '<td><a href="' . $url_lang . $file_url . '?edit=' . $studiengang['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> <a href="' . $url_lang . $file_url . '?del=' . $studiengang['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
            echo '</tr>';
        }
        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');
    }

    public function sessionErrorRedirect($url_lang, $file_url, $vars, $additional_link = null): void
    {
        $_SESSION['error'] = $vars;
        redirect($url_lang . $file_url.$additional_link);
    }
    public function sessionSuccessRedirect($url_lang, $file_url, $vars, $additional_link = null): void
    {
        $_SESSION['success'] = $vars;
        redirect($url_lang . $file_url.$additional_link);
    }
}
