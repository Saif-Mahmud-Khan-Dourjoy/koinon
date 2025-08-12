<?php

namespace koinon\projectstudies\views\chair;

use koinon\models\common\Language;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyStatus;

class ProjectstudyChairEditView
{
    public static function render(Projectstudy $projectstudy): void
    {
        global $url_ftp, $base_url;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('edit') . '</h1>';

        echo '<h3>' . vars('students') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th>' . vars('name') . '</th><th>' . vars('matrikel') . '</th><th>' . vars('type') . '</th><th>' . vars('action') . '</th></tr>';
        foreach ($projectstudy->students as $student) {
            echo '<tr><td>' . $student->lastname . ', ' . $student->firstname . '</td>';
            echo '<td>' . $student->matrikel . '</td>';
            echo '<td>' . $student->type . '</td>';
            echo '<td><a href="' . $base_url . 'Entfernen/' . $projectstudy->id . '/' . $student->id . '" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-minus" aria-hidden="true"></span> ' . vars('delete') . ' </a></td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '<h3>' . vars('work') . '</h3>';
        echo '<table class="table table-bordered">';
        if ($projectstudy->status->value >= ProjectstudyStatus::WaitingForGradeConfirmation->value) {
            echo '<tr><th class="col-xs-3">' . vars('title_de') . '</th><td>' . $projectstudy->title_de . '</td></tr>';
            echo '<tr><th>' . vars('title_en') . '</th><td>' . $projectstudy->title_en . '</td></tr>';
            echo '<tr><th>' . vars('language') . '</th><td>' . (Language::toString($projectstudy->language) ?? '-') . '</td></tr>';
            echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . $projectstudy->chair . '</td></tr>';
        } else {
            echo '<tr><th class="col-xs-3">' . vars('title_temp') . '</th><td>' . $projectstudy->title_temp . '</td></tr>';
            echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . $projectstudy->chair . '</td></tr>';

            if ($projectstudy->betreuer_1 != null) {
                echo '<tr><th>' . vars('betreuer_1') . '</th><td>' . $projectstudy->betreuer_1->fullname . '</td></tr>';
            }
            if ($projectstudy->betreuer_2 != null) {
                echo '<tr><th>' . vars('betreuer_2') . '</th><td>' . $projectstudy->betreuer_2->fullname . '</td></tr>';
            }
            if ($projectstudy->pruefer_1 != null) {
                echo '<tr><th>' . vars('betreuer_2') . '</th><td>' . $projectstudy->pruefer_1->fullname . '</td></tr>';
            }
            if ($projectstudy->pruefer_2 != null) {
                echo '<tr><th>' . vars('betreuer_2') . '</th><td>' . $projectstudy->pruefer_2->fullname . '</td></tr>';
            }

            echo '<tr><th>' . vars('date_beginn') . '</th><td>' . $projectstudy->date_beginn->format('d.m.Y') . '</td></tr>';
            if ($projectstudy->date_due != null) {
                echo '<tr><th>' . vars('date_due') . '</th><td>' . $projectstudy->date_due->format('d.m.Y') . '</td></tr>';
            }
        }
        echo '</table>';

        if ($projectstudy->status->value >= ProjectstudyStatus::WaitingForGradeConfirmation->value) {
            echo '<h3>' . vars('organiz') . '</h3>';
            echo '<table class="table table-bordered">';
            echo '<tr><th class="col-xs-4">' . vars('date_beginn') . '</th><td class="col-xs-2">' . $projectstudy->date_beginn->format('d.m.Y') . '</td></tr>';
            if ($projectstudy->date_due != null) {
                echo '<tr><th>' . vars('date_due') . '</th><td>' . $projectstudy->date_due->format('d.m.Y') . '</td></tr>';
            }
            if ($projectstudy->date_abgabe != null) {
                echo '<th class="col-xs-4">' . vars('date_abgabe') . '</th><td class="col-xs-2">' . $projectstudy->date_abgabe->format('d.m.Y') . '</td></tr>';
            }
            if ($projectstudy->date_presentation != null) {
                echo '<tr><th>' . vars('date_vortrag') . '</th><td>' . $projectstudy->date_presentation->format('d.m.Y') . '</td></tr>';
            }
            if ($projectstudy->date_grading != null) {
                echo '<tr><th>' . vars('date_beurteilung') . '</th><td>' . $projectstudy->date_grading->format('d.m.Y') . '</td>';
            }
            echo '</table>';
        }

        echo '<p><a class="btn btn-secondary"  role="button" href="' . $base_url . '">' . vars('Cancel') . '</a></p>';

        require_once($url_ftp . 'templates/bottom.php');

    }
}
