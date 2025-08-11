<?php

namespace koinon\projectstudies\views\school_office;

use koinon\projectstudies\models\Projectstudy;
use PolyForm;
use TextArea;

class ProjectstudySchoolOfficeRejectView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Zulassung/nein/' . $projectstudy->id);
        echo '<h1>' . vars('deny_ps') . '</h1>';
        echo '<h2>' . vars('students') . '</h2>';
        $projectstudy->showStudentData($form);
        echo '<h2>' . vars('ps_info') . '</h2>';
        $projectstudy->showGeneralData($form);

        $validate_denial_reason = function ($data) {
            if (strlen((string)$data) > 255) {
                return vars('too_long_max_255');
            }
            return 0;
        };
        echo '<hr/>';
        $form->add((new TextArea('denial_reason'))->setValidation($validate_denial_reason)
            ->setRequired(false)->setHelpText(vars('optional')));
        $form->transact(vars('submit'), $base_url);
        return $form;
    }
}
