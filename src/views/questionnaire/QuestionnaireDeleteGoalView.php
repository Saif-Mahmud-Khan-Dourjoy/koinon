<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireGoal;
use PolyForm;

class QuestionnaireDeleteGoalView
{
    public static function render(QuestionnaireGoal $goal): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Ziele/Loeschen/' . $goal->id);
        echo '<h2>' . vars('del_learninggoal') . '</h2>';
        $form->input_fixed('goal', $goal->name);
        $form->transact(vars('delete'), $base_url . 'Ziele');
        return $form;
    }
}
