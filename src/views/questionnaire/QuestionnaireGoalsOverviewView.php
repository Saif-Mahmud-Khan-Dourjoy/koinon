<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireGoal;

class QuestionnaireGoalsOverviewView
{
    /**
     * @param QuestionnaireGoal[] $goals
     * @return void
     */
    public static function render(array $goals): void
    {
        global $url_ftp, $base_url;
        require_once($url_ftp . 'templates/top.php');
        echo content(114);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $base_url . 'Zuweisung">' . vars('assign_traits') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $base_url . 'Fragen">' . vars('question') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $base_url . 'Zielsetzungen">' . vars('objective') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link active amenu" href="' . $base_url . 'Ziele">' . vars('goal') . '</a></li>';
        echo '</ul>';

        echo '<p></p>';

        echo '<div class="m-2" style="text-align: right"><a href="' . $base_url . 'Ziele/Neu" class="btn btn-primary" role="button"><span  aria-hidden="true" class="glyphicon glyphicon-plus"></span> ' . vars('add_goal') . ' </a></div>';

        echo '<h2>' . vars('all_goals') . '</h2>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('goal') . '</th><th style="text-align: right">' . vars('action') . '</th></thead>';
        if (count($goals) == 0) {
            echo '<tr><td colspan="5">' . vars('no_goals') . '</td></tr>';
        } else {
            foreach ($goals as $key => $goal) {
                echo '<tr>';
                echo '<td>' . $goal->name . '</td>';
                echo '<td style="text-align: right">';
                echo '<a href="' . $base_url . 'Ziele/Bearbeiten/' . $key . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> ';
                echo '<a href="' . $base_url . 'Ziele/Loeschen/' . $key . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . ' </a>';
                echo '</td>';
                echo '</tr>';
            }
        }
        echo '</table>';

        require_once($url_ftp . 'templates/bottom.php');
    }
}
