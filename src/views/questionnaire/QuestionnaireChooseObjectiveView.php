<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireGoal;

class QuestionnaireChooseObjectiveView
{
    public static function render(QuestionnaireGoal $goal): void
    {
        echo '<div class="mt-2">';
        echo '<div class="form-group row mb-3">';
        echo '<label for="objective" class="col-md-3 text-end col-form-label text-end">'.vars('obj_ch').'</label>';
        echo '<div class="col-md-5 ps-1">';
        echo '<select id="objective" name="objective" class="form-select">';
        foreach ($goal->objectives as $key => $objective) {
            echo '<option value="' . $key . '">' . $objective->name . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</div>';

    }
}
