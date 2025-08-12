<?php

namespace koinon\projectstudies\views\chair;

use koinon\projectstudies\models\Projectstudy;
use PolyForm;

class ProjectstudySendReminderView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Erinnerung/' . $projectstudy->id);
        echo '<h2>' . vars('ps_reminder_q') . '</h2>';

        foreach ($projectstudy->students as $student) {
            if (!$student->type->student_approval_required || $student->student_approved) {
                continue;
            }
            $form->input_fixed('student', $student->lastname . ',' . $student->firstname);
        }
        $form->transact(vars('reminder'), $base_url);
        return $form;
    }
}
