<?php

namespace koinon\views\questionnaire;

use FormField;
use koinon\models\common\questionnaire\QuestionnaireGoal;
use koinon\models\common\questionnaire\QuestionnaireObjective;
use PolyForm;
use Select;

class QuestionnaireObjectiveEditView
{
    /**
     * @param QuestionnaireObjective $objective
     * @return PolyForm
     */
    public static function render(QuestionnaireObjective $objective): PolyForm
    {
        global $base_url;
        $validate_objective = function ($data) {
            if (strlen((string)$data) < 10 || strlen((string)$data) > 250) {
                return vars('obj_mehrweniger');
            }
            return 0;
        };

        $form = new PolyForm();
        $form->initialize($base_url . 'Zielsetzungen/Bearbeiten/' . $objective->id);
        echo '<h2>' . vars('edit') . '</h2>';

        $form->add((new FormField('objective'))->setDefaultValue($objective->name)->setValidation($validate_objective));

        echo '<div style="font-size: 1.1em; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #ccc; padding-bottom: 5px;">' . vars('assigned') . " " . vars('goal') . '</div>';

        $form->add((new Select('goal', array_map(fn (QuestionnaireGoal $goal) => $goal->name, QuestionnaireGoal::all())))->setDefaultValue(array_find(QuestionnaireGoal::all(), fn (QuestionnaireGoal $goal) => array_search($objective, $goal->objectives) != null)?->id)->setTitle(vars("goal")));


        echo '<div style="font-size: 1.1em; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #ccc; padding-bottom: 5px;">' . vars('corresp_traits') . '</div>';

        if (count($objective->questions) > 0) {
            # Related question(trait) can be assigned to different objective
            $form->input_fixed('<strong>' . vars('traits') . '</strong>', '<strong>' . vars('edit') . ' ' . vars('assignment') . '</strong>');
            foreach ($objective->questions as $question) {
                $objective_id = $objective->id;
                $form->add((new Select("question_" . $question->id, array_map(fn (QuestionnaireObjective $objective) => $objective->name, QuestionnaireObjective::all())))->setDefaultValue($objective_id)->setTitle($question->name));

            }
        } else {
            echo '<p>' . vars('no_traits') . '</p>';
        }

        $form->transact(vars('update'), $base_url . 'Zielsetzungen');
        return $form;
    }
}
