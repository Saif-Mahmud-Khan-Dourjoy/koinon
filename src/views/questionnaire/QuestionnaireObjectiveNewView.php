<?php

namespace koinon\views\questionnaire;

use FormField;
use koinon\models\common\questionnaire\QuestionnaireGoal;
use PolyForm;
use Select;

class QuestionnaireObjectiveNewView
{
    /**
     * @param QuestionnaireGoal[] $goals
     * @return PolyForm
     */
    public static function render(array $goals): PolyForm
    {
        global $base_url;
        $validate_objective = function ($data) {
            if (strlen((string)$data) < 10 || strlen((string)$data) > 250) {
                return vars('obj_mehrweniger');
            }
            return 0;
        };

        $form = new PolyForm();
        $form->initialize($base_url . '/Zielsetzungen/Neu');
        echo '<h2>' . vars('add_objective') . '</h2>';

        $form->add((new FormField('objective'))->setValidation($validate_objective));

        $form->add((new Select('goal', array_map(fn (QuestionnaireGoal $goal) => $goal->name, $goals), true)));

        $form->transact(vars('add_objective'), $base_url . '/Zielsetzungen');
        return $form;
    }
}
