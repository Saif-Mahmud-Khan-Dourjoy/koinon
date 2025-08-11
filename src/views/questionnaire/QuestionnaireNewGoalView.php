<?php

namespace koinon\views\questionnaire;

use FormField;
use PolyForm;

class QuestionnaireNewGoalView
{
    public static function render(): PolyForm
    {
        global $base_url;
        $validate_goal_name = function ($data) {
            if (strlen((string)$data) < 5 || strlen((string)$data) > 150) {
                return vars('lernziel_mehrweniger');
            }
            return 0;
        };
        $add_go = new PolyForm();
        $add_go->initialize($base_url . 'Ziele/Neu');

        echo '<h2>' . vars('add_goal') . '</h2>';

        $add_go->add((new FormField('goal'))->setValidation($validate_goal_name));

        $add_go->transact(vars('add_goal'), $base_url . 'Ziele');
        return $add_go;
    }
}
