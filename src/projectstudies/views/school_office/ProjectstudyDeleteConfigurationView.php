<?php

namespace koinon\projectstudies\views\school_office;

use koinon\projectstudies\models\ProjectstudyConfiguration;
use PolyForm;

class ProjectstudyDeleteConfigurationView
{
    public static function render(ProjectstudyConfiguration $configuration): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Loeschen/' . $configuration->id);
        echo '<h1>' . vars('thesis_settings') . '</h1>';
        echo '<h2>' . vars('delete') . '</h2>';

        $form->input_fixed(vars('studiengang'), $configuration->studiengang->name);
        $form->input_fixed(vars('kennzahl'), $configuration->studiengang->kennzahl);
        $form->input_fixed(vars('ansprechpartner'), $configuration->ansprechpartner);
        $form->transact(vars('delete'), $base_url);
        return $form;
    }
}
