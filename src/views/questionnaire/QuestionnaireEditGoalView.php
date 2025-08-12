<?php

namespace koinon\views\questionnaire;

use FormField;
use koinon\models\common\questionnaire\QuestionnaireGoal;
use PolyForm;
use Select;

class QuestionnaireEditGoalView
{
    public static function render(QuestionnaireGoal $goal): PolyForm
    {
        global $base_url;
        $validate_goal_name = function ($data) {
            if (strlen((string)$data) < 5 || strlen((string)$data) > 150) {
                return vars('lernziel_mehrweniger');
            }
            return 0;
        };
        $add_go = new PolyForm();
        $add_go->initialize($base_url . 'Ziele/Bearbeiten/' . $goal->id);

        echo '<h2>' . vars('edit') . '</h2>';

        $add_go->add((new FormField('goal'))->setValidation($validate_goal_name)->setDefaultValue($goal->name));

        echo '<div style="font-size: 1.1em; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #ccc; padding-bottom: 5px;">' . vars('corrs_obj') . '</div>';

        if (count($goal->objectives) > 0) {
            $add_go->input_fixed('<strong>' . vars('objective') . '</strong>', '<strong>' . vars('edit') . ' ' . vars('assignment') . '</strong>');

            foreach ($goal->objectives as $objective) {
                $field_name = "objective_" . $objective->id;

                $dropdown = (new Select($field_name, array_map(fn (QuestionnaireGoal $goal) => $goal->name, QuestionnaireGoal::all())))->setDefaultValue($goal->id)->setTitle($objective->name);

                $add_go->add($dropdown);
            }
        } else {
            echo '<p>' . vars('no_data') . '</p>';
        }

        $add_go->transact(vars('update'), $base_url . 'Ziele');
        return $add_go;
    }
}
