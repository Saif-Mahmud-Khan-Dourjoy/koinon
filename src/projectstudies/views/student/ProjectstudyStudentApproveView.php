<?php

namespace koinon\projectstudies\views\student;

use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyStudent;
use PolyForm;

class ProjectstudyStudentApproveView
{
    public static function render(Projectstudy $projectstudy, ProjectstudyStudent $student): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        echo content(135);

        echo '<h2>' . vars('approve_project_study') . '</h2>';

        $form->initialize($base_url . 'Student-approve/' . $projectstudy->id, 'submit');

        echo '<h3>' . vars('stu_data') . '</h3>';
        $form->input_fixed(vars('lastname'), $student->lastname);
        $form->input_fixed(vars('firstname'), $student->firstname);
        $form->input_fixed(vars('matrikel'), $student->matrikel);

        echo '<h3>' . vars('projectstudy') . '</h3>';
        $projectstudy->showGeneralData($form);
        echo content(137);
        $form->transact(vars('confirm'), $base_url);
        return $form;
    }
}
