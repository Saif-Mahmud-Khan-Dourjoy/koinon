<?php

namespace koinon\projectstudies\views\chair;

use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyStudent;
use PolyForm;

class ProjectstudyRemoveStudentView
{
    public static function render(Projectstudy $projectstudy, ProjectstudyStudent $student): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Entfernen/' . $projectstudy->id . '/' . $student->id);
        echo '<h1>' . vars('ps_remove_student') . '</h1>';
        $form->input_fixed('lastname', $student->lastname);
        $form->input_fixed('firstname', $student->firstname);
        $form->input_fixed('matrikel', $student->matrikel);
        $form->transact(vars('delete'), $base_url);
        return $form;
    }
}
