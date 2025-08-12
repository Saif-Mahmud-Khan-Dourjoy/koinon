<?php

namespace koinon\core_infrastructure\views\course_type;

use koinon\lehrdeputat\model\CourseType;

class CourseTypeOverviewView
{
    public static function render(): void
    {
        global $url_ftp, $base_url;
        require_once($url_ftp . 'templates/top.php');
        echo '<h1>' . vars('course_types') . '</h1>';
        echo '<p><a href="' . $base_url . 'Neu" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add_abschluss') . '</a></p>';
        echo '<table class="table table-standard">';
        echo '<thead><tr><th>' . vars('course_type') . '</th><th>' . vars('actions') . '</th></tr></thead>';
        foreach (CourseType::all() as $course_type) {
            echo '<tr>';
            echo '<td>' . $course_type . '</td>';
            echo '<td><a href="' . $base_url . 'Bearbeiten/' . $course_type->id . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> ';
            echo '<a href="' . $base_url . 'Loeschen/' . $course_type->id . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
            echo '</tr>';
        }
        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');
    }
}
