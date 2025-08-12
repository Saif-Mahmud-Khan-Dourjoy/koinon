<?php

namespace koinon\projectstudies\views\chair;

use koinon\projectstudies\models\Projectstudy;
use PolyForm;

class ProjectstudyDeleteView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Loeschen/' . $projectstudy->id);
        echo '<h1>' . vars('ps_delete_q') . '</h1>';
        echo '<h2>' . vars('students') . '</h2>';
        $projectstudy->showStudentData($form);
        echo '<h2>' . vars('work') . '</h2>';
        $projectstudy->showGeneralData($form);
        $form->transact(vars('delete'), $base_url);
        return $form;
    }
}
