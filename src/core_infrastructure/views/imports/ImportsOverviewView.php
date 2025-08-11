<?php

namespace koinon\core_infrastructure\views\imports;

use koinon\models\common\user\UserType;

class ImportsOverviewView
{
    public static function render(): void
    {
        global $url_ftp, $base_url, $current_user_type;
        require_once($url_ftp . 'templates/top.php');
        echo '<h1>' . vars('tumonline_imports') . '</h1>';
        echo '<p>' . vars('import_description') . '</p>';
        if ($current_user_type->value >= UserType::ITAdmin->value) {
            echo '<p><a href="' . $base_url . 'Schools" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cloud-download" aria-hidden="true"></span> Schools </a></p>';
        }
        if ($current_user_type->value >= UserType::Superadmin->value) {
            echo '<p><a href="' . $base_url . 'Departments" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cloud-download" aria-hidden="true"></span> Departments </a></p>';
        }
        if ($current_user_type->value >= UserType::Superadmin->value) {
            echo '<p><a href="' . $base_url . 'Lehrstuehle" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cloud-download" aria-hidden="true"></span> ' . vars('chair') . ' </a></p>';
        }
        if ($current_user_type->value >= UserType::Superadmin->value) {
            echo '<p><a href="' . $base_url . 'Abschluss" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cloud-download" aria-hidden="true"></span> ' . vars('abschluss') . ' </a></p>';
        }
        if ($current_user_type->value >= UserType::Superadmin->value) {
            echo '<p><a href="' . $base_url . 'Kursarten" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cloud-download" aria-hidden="true"></span> ' . vars('course_types') . ' </a></p>';
        }
        require_once($url_ftp . 'templates/bottom.php');
    }
}
