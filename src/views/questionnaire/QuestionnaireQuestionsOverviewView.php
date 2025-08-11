<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireGoal;
use koinon\models\common\questionnaire\QuestionnaireObjective;
use koinon\models\common\questionnaire\QuestionnaireQuestion;

class QuestionnaireQuestionsOverviewView
{
    /**
     * @param String[] $configurations
     * @param int|null $current_configuration
     * @param String[] $goals
     * @param QuestionnaireGoal|null $current_goal
     * @param String[] $objectives
     * @param QuestionnaireObjective|null $current_objective
     * @param QuestionnaireQuestion[] $questions
     * @return void
     */
    public static function render(array $configurations, ?int $current_configuration, array $goals, ?QuestionnaireGoal $current_goal, array $objectives, ?QuestionnaireObjective $current_objective, array $questions): void
    {
        global $url_ftp, $base_url;
        require_once($url_ftp . 'templates/top.php');
        echo content(114);

        echo '<br />';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' .          $base_url . 'Zuweisung">' . vars('assign_traits') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link active amenu" href="' .   $base_url . 'Fragen">' . vars('question') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' .          $base_url . 'Zielsetzungen">' . vars('objective') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' .          $base_url . 'Ziele">' . vars('goal') . '</a></li>';
        echo '</ul>';
        echo '<p></p>';

        #Filtering
        echo '<div class="card mb-3">';
        echo '<div class="card-header"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="form-horizontal d-flex flex-wrap gap-2" method="get">';

        # filter study programs
        echo '<div class="form-group flex-grow-1">';
        echo '<select id="study" name="study" class="form-select input-sm" onchange="window.location.href=\'?st=\' + this.options[this.selectedIndex].value">';
        echo '<option value="0">' . vars('all_studies') . '</option>';
        foreach ($configurations as $key => $configuration) {
            if ($key != 0) {
                echo '<option value="' . $key . '"';
                if ($key == $current_configuration) {
                    echo ' selected';
                }
                echo '>' . $configuration . '</option>';
            }
        }
        echo '</select>';
        echo '</div>';

        # filter goals
        echo '<div class="form-group flex-grow-1">';
        echo '<select id="goal" name="goal" class="form-select input-sm" onchange="window.location.href=\'?g=\' + this.options[this.selectedIndex].value">';
        foreach ($goals as $key => $goal) {
            echo '<option value="' . $key . '"';
            if ($key == $current_goal?->id) {
                echo ' selected';
            }
            echo '>' . $goal . '</option>';
        }
        echo '</select>';
        echo '</div>';

        if (count($objectives) > 1) {
            # filter objectives
            echo '<div class="form-group flex-grow-1">';
            echo '<select id="objective" name="objective" class="form-select input-sm" onchange="window.location.href=\'?ob=\' + this.options[this.selectedIndex].value">';
            foreach ($objectives as $key => $objective) {
                echo '<option value="' . $key . '"';
                if ($key == $current_objective?->id) {
                    echo ' selected';
                }
                echo '>' . $objective . '</option>';
            }
            echo '</select>';
            echo '</div>';
        }
        echo '</div>';
        echo '</form>';
        echo '</div>';

        echo '<div class="m-2" style="text-align: right"><a href="' . $base_url . 'Fragen/Neu" class="btn btn-primary" role="button"><span  aria-hidden="true" class="glyphicon glyphicon-plus"></span> ' . vars('add_question') . ' </a></div>';


        echo '<h2>' . vars('corresp_traits') . '</h2>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('question') . '</th><th style="text-align: right">' . vars('action') . '</th></thead>';
        if (count($questions) == 0) {
            echo '<tr><td colspan="2">' . vars('no_traits') . '</td></tr>';
        } else {
            foreach ($questions as $key => $question) {
                echo '<tr><td>' . $question->name . '</td>';
                echo '<td style="text-align: right">';
                echo '<a href="' . $base_url . 'Fragen/Bearbeiten/' . $key . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>';
                echo '<a href="' . $base_url . 'Fragen/Loeschen/' . $key . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>';
                echo '</td>';
                echo '</tr>';
            }
        }
        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');
    }
}
