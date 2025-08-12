<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireObjective;

class QuestionnaireObjectiveOverviewView
{
    /**
     * @param QuestionnaireObjective[] $objectives
     * @param string[] $goals
     * @param int $current_goal
     * @return void
     */
    public static function render(array $objectives, array $goals, int $current_goal): void
    {
        global $url_ftp, $base_url;
        require_once($url_ftp . 'templates/top.php');
        echo content(114);


        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $base_url . 'Zuweisung">'.vars('assign_traits').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $base_url . 'Fragen">'.vars('question').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link active amenu" href="' . $base_url . 'Zielsetzungen">'.vars('objective').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $base_url . 'Ziele">'.vars('goal').'</a></li>';
        echo '</ul>';

        echo '<p></p>';

        echo '<div class="card mb-3">';
        echo '<div class="card-header">';
        echo '<div class="card-title"><b>'.vars('filter_goals').'</b></div>';
        echo '</div>';
        echo '<div class="card-body">';
        echo '<form class="form-horizontal d-flex flex-wrap gap-2" method="get">';

        # filter study programs
        echo '<div class="form-group flex-grow-1">';
        echo '<select id="goal" name="goal" class="form-select input-sm" onchange="window.location.href=\'?objective&g=\' + this.options[this.selectedIndex].value">';
        foreach ($goals as $key => $goal) {
            echo '<option value="' . $key . '"';
            if ($key == $current_goal) {
                echo ' selected';
            }
            echo '>' . $goal . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</form>';
        echo '</div>';
        echo '</div>';

        echo '<div class="m-2" style="text-align: right"><a href="' . $base_url . 'Zielsetzungen/Neu" class="btn btn-primary" role="button"><span  aria-hidden="true" class="glyphicon glyphicon-plus"></span> ' . vars('add_objective') . ' </a></div>';

        echo '<br>';
        echo '<h2>' . vars('corrs_obj') . '</h2>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>'. vars('objective') . '</th><th style="text-align: right">' . vars('action') . '</th></thead>';
        if (count($objectives) == 0) {
            echo '<tr><td colspan="2">' . vars('no_objshow') . '</td></tr>';
        } else {
            foreach ($objectives as $key => $objective) {
                echo '<tr>';
                echo '<td>' . $objective->name . '</td>';
                echo '<td style="text-align: right">';
                echo '<a href="' . $base_url . 'Zielsetzungen/Bearbeiten/' . $key . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit').'</a> ';
                echo '<a href="' . $base_url . 'Zielsetzungen/Loeschen/' . $key . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').' </a>';
                echo '</td>';
                echo '</tr>';
            }
        }
        echo '</table>';

    }
}
