<?php

namespace koinon\projectstudies\views\chair;

use koinon\projectstudies\models\Projectstudy;
use PolyForm;

class ProjectstudyExposeConfirmationView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        echo '<h1>Expose</h1>';
        echo content(173);
        $projectstudy->showStudentData($form);
        $projectstudy->showGeneralData($form);
        $form->initialize($base_url . 'Expose/' . $projectstudy->id);
        $form->transact(vars('confirm'), $base_url);
        return $form;
    }
}
