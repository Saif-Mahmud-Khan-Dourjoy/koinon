<?php

namespace koinon\projectstudies\views\school_office;

use koinon\projectstudies\models\Projectstudy;
use PolyForm;

class ProjectstudyTumonlineView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Tumonline/' . $projectstudy->id);
        echo '<h1>' . vars('ps_tumonline') . '</h1><h2>' . vars('students') . '</h2>';
        $projectstudy->showStudentData($form);
        echo '<h2>' . vars('work') . '</h2>';
        $projectstudy->showGeneralData($form);
        $form->transact(
            vars('submit_data_to_tum'),
            $base_url,
            button_alt: 'finalize_data_without_sending_to_tum',
            button_alt_vars: vars("finalize_data_without_sending_totum")
        );
        return $form;
    }
}
