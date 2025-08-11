<?php

namespace koinon\projectstudies\views\student;

use koinon\projectstudies\controllers\ProjectstudiesStudentController;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyStatus;

class ProjectstudiesStudentOverview
{
    /**
     * @param Projectstudy[] $projectstudies
     * @return void
     */
    public static function render(array $projectstudies): void
    {
        global $url_ftp;

        require_once($url_ftp . 'templates/top.php');
        echo content(135);
        if (count($projectstudies) == 0) {
            echo '<tr><td colspan="6">' . vars('keine_arbeit') . '</td></tr>';
        } else {
            foreach ($projectstudies as $projectstudy) {
                $student = ProjectstudiesStudentController::findStudent($projectstudy);
                if (!$student) {
                    continue;
                }

                echo '<p><div class="card">';
                echo '<div class="card-body">';
                echo '<h2 class="card-title">' . $projectstudy->title_temp . '</h2>';
                echo '<h3 class="card-subtitle mb-2 text-muted">' . $student->type . '</h3>';
                echo '<p class="card-text">';
                echo '<table class="table">';
                echo '<tr><td>' . vars('chair') . '</td><td>' . $projectstudy->chair . '</td>';
                echo '<tr><td>' . vars('betreuer') . '</td><td>' . $projectstudy->both_betreuer . '</td>';
                echo '<tr><td>' . vars('pruefer') . '</td><td>' . $projectstudy->both_pruefer . '</td>';
                echo '<tr><td>' . vars('date_beginn') . '</td><td>' . $projectstudy->date_beginn->format("d.m.Y") . '</td></tr>';
                if ($projectstudy->date_due != null) {
                    echo '<tr><td>' . vars('due_date') . '</td><td>' . $projectstudy->date_due->format("d.m.Y") . '</td></tr>';
                }
                echo '<tr><td>' . vars('accepted') . '</td><td>' . ($student->student_approved ? vars('yes') : vars('no')) . '</td></tr>';
                if ($projectstudy->status->value >= ProjectstudyStatus::Graded->value) {
                    if ($student->grade != null) {
                        echo '<tr><th>' . vars('grade') . '</th><td>' . $student->grade . '</td></tr>';
                    }
                    if ($student->presentation_grade != null) {
                        echo '<tr><th>' . vars('grade_presentation') . '</th><td>' . $student->presentation_grade . '</td></tr>';
                    }
                }
                echo '</td></tr>';
                echo '<tr><td>' . vars('aktion') . '</td><td>';
                $actions = $projectstudy->studentActions($student);
                if (count($actions) > 0) {
                    foreach ($actions as $action) {
                        echo '<p><a href="' . $action->href . '" class="btn btn-primary"><span class="glyphicon ' . $action->icon . '" aria-hidden="true"></span> ' . $action->title . '</a></p>';
                    }
                } else {
                    echo '-';
                }
                echo '</table>';
                echo '</p></div></div></p>';
            }
        }
        require_once($url_ftp . 'templates/bottom.php');
    }
}
