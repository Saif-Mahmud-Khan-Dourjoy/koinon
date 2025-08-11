<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireObjective;
use PolyForm;

class QuestionnaireObjectiveDeleteView
{
    public static function render(QuestionnaireObjective $objective): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Zielsetzungen/Loeschen/' . $objective->id);
        echo '<h2>' . vars('del_learninggoal') . '</h2>';
        $form->input_fixed('objective', $objective->name);
        $form->transact(vars('delete'), $base_url . 'Zielsetzungen');
        return $form;
    }
}
