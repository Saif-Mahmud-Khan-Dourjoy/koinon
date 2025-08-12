<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireQuestion;
use PolyForm;

class QuestionnaireQuestionsDeleteView
{
    public static function render(QuestionnaireQuestion $question): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Fragen/Loeschen/' . $question->id);
        echo '<h2>' . vars('del_trait') . '</h2>';
        $form->input_fixed('question', $question->name);
        $form->transact(vars('delete'), $base_url . 'Fragen');
        return $form;
    }
}
