<?php

namespace koinon\projectstudies\views\school_office;

use koinon\projectstudies\models\Projectstudy;
use PolyForm;
use TextArea;

class ProjectstudyManualCommentView
{
    public static function render(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize("{$base_url}Comment/$projectstudy->id", in_iframe: true);
        echo '<style>html {background-color: var(--bs-body-bg) !important;}</style>';
        echo '<h3>' . vars('comment') . '</h3>';
        $form->add((new TextArea('comment'))->setHelpText(vars('add_comment')));
        $form->transact(vars('submit_comment'));
        return $form;
    }
}
