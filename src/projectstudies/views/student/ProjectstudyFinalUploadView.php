<?php

namespace koinon\projectstudies\views\student;

use koinon\projectstudies\models\Projectstudy;
use PolyForm;

class ProjectstudyFinalUploadView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . "Upload-final/" . $projectstudy->id);
        echo vars('final_upload_disclaimer');
        $form->transact(vars('mark_upload_final'), $base_url, abort_pre: vars('upload_not_final'));
        return $form;
    }
}
