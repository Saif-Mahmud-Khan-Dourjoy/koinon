<?php

namespace koinon\core_infrastructure\views\abschluss;

use koinon\models\common\study_program\Abschluss;

class AbschlussOverviewView
{
    /**
     * @param Abschluss[] $abschlusses
     * @return void
     */
    public static function render(array $abschlusses): void
    {
        global $url_ftp, $base_url;
        require_once($url_ftp . 'templates/top.php');
        echo '<h1>' . vars('abschlussid') . '</h1>';
        echo '<p><a href="' . $base_url . 'Neu" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add_abschluss') . '</a></p>';
        echo '<table class="table table-standard">';
        echo '<thead><tr><th>' . vars('abschlussid') . '</th><th>' . vars('actions') . '</th></tr></thead>';
        foreach ($abschlusses as $abschluss) {
            echo '<tr>';
            echo '<td>' . $abschluss . '</td>';
            echo '<td><a href="' . $base_url . 'Bearbeiten/' . $abschluss->id . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> ';
            echo '<a href="' . $base_url . 'Loeschen/' . $abschluss->id . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
            echo '</tr>';
        }
        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');
    }
}
