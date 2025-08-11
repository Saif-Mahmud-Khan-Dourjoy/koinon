<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireObjective;
use koinon\models\common\questionnaire\QuestionnaireQuestion;
use PolyForm;
use Select;
use TextArea;

class QuestionnaireQuestionsEditView
{
    /**
     * @param QuestionnaireQuestion $question
     * @param QuestionnaireObjective[] $objectives
     * @return PolyForm
     */
    public static function render(QuestionnaireQuestion $question, array $objectives): PolyForm
    {
        global $base_url;
        $validate_length = function ($data) {
            $min = 20;
            $max = 150;
            if (strlen((string)$data) < $min) {
                return vars('die_frage') . $min . vars('less_than') . $max . vars('zeichen_umf');
            }
            return 0;
        };

        $form = new PolyForm();
        $form->initialize($base_url . 'Fragen/Bearbeiten/' . $question->id);

        echo '<h2>' . vars('answer_update') . '</h2>';
        $form->add((new TextArea('question'))->setDefaultValue($question->name)->setValidation($validate_length));
        $form->add((new TextArea('option0'))->setDefaultValue($question->answers[0])->setValidation($validate_length));
        $form->add((new TextArea('option1'))->setDefaultValue($question->answers[1])->setValidation($validate_length));
        $form->add((new TextArea('option2'))->setDefaultValue($question->answers[2])->setValidation($validate_length));
        $form->add((new TextArea('option3'))->setDefaultValue($question->answers[3])->setValidation($validate_length));
        $form->add((new TextArea('option4'))->setDefaultValue($question->answers[4])->setValidation($validate_length));

        echo '<div style="font-size: 1.1em; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #ccc; padding-bottom: 5px;">' . vars('assigned') . " " . vars("objective") . '</div>';

        $dropdown = (new Select("objective", array_map(fn (QuestionnaireObjective $objective) => $objective->name, $objectives)))->setDefaultValue(
            array_find(QuestionnaireObjective::all(), fn (QuestionnaireObjective $objective) => array_search($question, $objective->questions) != null)?->id
        )->setTitle("Objective");
        $form->add($dropdown);
        $form->transact(vars('update'), $base_url . 'Fragen');
        return $form;
    }
}
