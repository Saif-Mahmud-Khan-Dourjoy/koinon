<?php

namespace koinon\projectstudies\views\school_office;

use koinon\models\common\Language;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyLogEntry;
use koinon\projectstudies\models\ProjectstudyStatus;

class ProjectstudyDetailView
{
    /**
     * @param Projectstudy $projectstudy
     * @param array<ProjectstudyLogEntry> $logs
     * @return void
     */
    public static function render(Projectstudy $projectstudy, array $logs): void
    {
        global $url_ftp, $base_url, $config;
        require_once $url_ftp . 'templates/top.php';
        if ($projectstudy->status->value >= ProjectstudyStatus::Graded->value) {
            echo '<h1 style="margin-top: 50px;">' . vars('eva_formps') . '</h1>';
        } else {
            echo '<h1 style="margin-top: 50px;">' . vars('ps_details') . '</h1>';
        }
        echo '<h3>Student</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th>' . vars('name') . '</th><th>' . vars('matrikel') . '</th><th>' . vars('type') . '</th><th>' . vars('grade') . '</th><th>' . vars('grade_presentation') . '</th></tr>';
        foreach ($projectstudy->students as $student) {
            echo '<tr><td>' . $student->lastname . ', ' . $student->firstname . '</td>';
            echo '<td>' . $student->matrikel . '</td>';
            echo '<td>' . $student->type . '</td>';
            echo '<td>' . ($student->grade ?? '-') . '</td>';
            echo '<td>' . ($student->presentation_grade ?? '-') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '<h3>' . vars('work') . '</h3>';
        echo '<table class="table table-bordered">';
        if ($projectstudy->status->value >= ProjectstudyStatus::WaitingForGradeConfirmation->value) {
            echo '<tr><th class>' . vars('title_de') . '</th><td>' . $projectstudy->title_de . '</td></tr>';
            echo '<tr><th>' . vars('title_en') . '</th><td>' . $projectstudy->title_en . '</td></tr>';
            echo '<tr><th>' . vars('language') . '</th><td>' . Language::toString($projectstudy->language) . '</td></tr>';
        } else {
            echo '<tr><th>' . vars('title_temp') . '</th><td>' . $projectstudy->title_temp . '</td></tr>';
        }
        echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . $projectstudy->chair . '</td></tr>';
        echo '<tr><th>' . vars('betreuer_1') . '</th><td>' . ($projectstudy->betreuer_1->fullname ?? '-') . '</td></tr>';
        echo '<tr><th>' . vars('betreuer_2') . '</th><td>' . ($projectstudy->betreuer_2->fullname ?? '-') . '</td></tr>';
        echo '<tr><th>' . vars('pruefer_1') . '</th><td>' . ($projectstudy->pruefer_1->fullname ?? '-') . '</td></tr>';
        echo '<tr><th>' . vars('pruefer_2') . '</th><td>' . ($projectstudy->pruefer_2->fullname ?? '-') . '</td></tr>';
        echo '<tr><th>' . vars('date_beginn') . '</th><td>' . $projectstudy->date_beginn->format('d.m.Y') . '</td></tr>';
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


        echo '<div class="noprint"><table class="table table-bordered">';
        echo '<tr><th>' . vars('date') . '</th><th>' . vars('action') . '</th><th>' . vars('user') . '</th><th>' . vars('student') . '</th></tr>';
        foreach ($logs as $log) {
            echo '<tr>';
            echo '<td>' . $log->date->format("d.m.Y H:i") . '</td>';
            echo '<td>' . $log->getMessage() . '</td>';
            echo '<td>' . $log->user->lastname . ', ' . $log->user->firstname . '</td>';
            if ($log->student != null) {
                echo '<td>' . $log->student . '</td>';
            } else {
                echo '<td></td>';
            }
            echo '</tr>';
        }
        echo '</table>';

        echo "<iframe id='comment-frame' sandbox='allow-same-origin allow-scripts allow-forms allow-top-navigation-by-user-activation' style='width:100%' src='{$base_url}Comment/$projectstudy->id'
        onload='this.style.height=this.contentWindow.document.body.scrollHeight+\"px\";'></iframe>";

        $config['js'] .= "<script>
        $(window).on('resize', () => {
            const frame = $('#comment-frame');
            frame.height(frame.contents().height());
        });
        </script>";

        echo '<a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('drucken') . '</a> <a href="' . $base_url . '" class="btn btn-secondary">' . vars('Cancel') . '</a>';

        foreach ($projectstudy->getActions() as $action) {
            if ($action->title == vars('delete')) {
                $style = 'btn btn-danger';
            } else {
                $style = 'btn btn-primary';
            }
            echo ' <a href="' . $action->href . '" class="' . $style . '"><span class="glyphicon ' . $action->icon . '" aria-hidden="true"></span> ' . $action->title . '</a>';
        }

        echo '</div>';

        require_once($url_ftp . 'templates/bottom.php');

    }
}
