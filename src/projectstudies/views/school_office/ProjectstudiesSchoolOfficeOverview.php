<?php

namespace koinon\projectstudies\views\school_office;

use koinon\models\common\Semester;
use koinon\models\common\user\Chair;
use koinon\models\common\user\User;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyConfiguration;
use koinon\projectstudies\models\ProjectstudyStatus;

class ProjectstudiesSchoolOfficeOverview
{
    /**
     * @param Projectstudy[] $projectstudies
     * @param User[] $supervisors
     * @param User[] $examiners
     * @param int[] $matrikels
     * @param ProjectstudyStatus|null $status
     * @return void
     */
    public static function render(
        array               $projectstudies,
        array               $supervisors,
        array               $examiners,
        array               $matrikels,
        ?ProjectstudyStatus $status,
    ): void {
        global $url_ftp, $base_url, $url, $config;
        require_once($url_ftp . 'templates/top.php');
        echo content(144);

        echo '<p style="text-align: right">';
        echo '<a href="' . $base_url . 'Einstellungen" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cog" aria-hidden="true"></span> ' . vars('settings') . '</a></p>';
        echo '<p style="clear:both;"></p>';

        # FILTERING
        echo '<div class="card">';
        echo '<div class="card-header">';
        echo '<div class="card-title">Filter</div>';
        echo '</div>';
        echo '<div class="card-body">';
        echo '<form class="form-horizontal d-flex flex-wrap gap-2" method="get">';

        self::printSelectField(ProjectstudyStatus::selections(), 'status', vars('all_ps'));
        self::printSelectField(ProjectstudyConfiguration::selections(), 'type', vars('all_arten'), ' select_searchable');
        self::printSelectField(
            array_map(fn (Chair $chair) => $chair->name, Chair::all()),
            'chair',
            vars('all_chairs'),
            ' select_searchable'
        );
        self::printSelectField(
            array_map(fn (User $user) => $user->firstname . ' ' . $user->lastname, $supervisors),
            'supervisor',
            vars('all_betreuers'),
            ' select_searchable'
        );
        self::printSelectField(
            array_map(fn (User $user) => $user->firstname . ' ' . $user->lastname, $examiners),
            'examiner',
            vars('all_pruefers'),
            ' select_searchable'
        );
        self::printSelectField($matrikels, 'matrikel', vars('all_matrikel'), ' select_searchable');
        if (($status->value ?? 0) >= ProjectstudyStatus::Archived->value) {
            self::printSelectField(array_map(fn (Semester $semester) => $semester->title ?? '', Semester::all()), 'semester', null, ' select_searchable');
        }


        echo '</form>';
        echo '</div>';
        echo '</div>';

        $sortable_columns = ['start_beginn', 'date_abgabe', 'chair', 'supervisor', 'examiner'];
        echo '<table class="table table-striped tablesorter" id="projectstudies_overview">';

        echo '<thead><tr>';
        echo '<th>' . vars('students') . '</th>';
        echo '<th class="sortable sorter-text">' . vars('chair') . '</th>';
        if (($status->value ?? 0) >= ProjectstudyStatus::Archived->value) {
            echo '<th class="sortable sorter-shortDate" data-date-format="ddmmyyyy">' . vars('date_end') . '</th>';
        } else {
            echo '<th class="sortable sorter-shortDate" data-date-format="ddmmyyyy">' . vars('start_beginn') . '</th>';
        }
        echo '<th class="sortable sorter-text">' . vars('betreuer') . '</th>';
        echo '<th class="sortable sorter-text">' . vars('examiner') . '</th>';
        echo '<th>' . vars('details') . '</th>';
        echo '<th>' . vars('action') . '</th>';
        echo '</tr></thead>';


        $config['js'] .= '
    <link href="' . $url . '/css/select2.min.css" rel="stylesheet" />
    <script src="' . $url . 'js/select2.min.js"></script>
    <script src="' . $url . 'js/jquery.tablesorter.min.js"></script>
    <link href="' . $url . 'css/select2.css" rel="stylesheet">
    <link href="' . $url . 'css/select2-bootstrap.css" rel="stylesheet">
    <script>
        // Function to update sorting indicators
        const updateHeaders = (table) => {
            $(table).find("th").removeClass("sorted-asc sorted-desc");
            $(table).find("th").each(() => {
                if ($(this).hasClass("tablesorter-headerAsc")) {
                    $(this).addClass("sorted-asc");
                } else if ($(this).hasClass("tablesorter-headerDesc")) {
                    $(this).addClass("sorted-desc");
                }
            });
        }
        $(document).ready(() => {
            $(".select_searchable").select2();
            const containers = $(".select2-container");
            containers.css("min-width", containers.css("width"));
            containers.css("width", "100%");
           
            $("#projectstudies_overview").tablesorter({
                initialized(table) {
                    updateHeaders(table);
                },
                // Default sort column and direction
                sortList: [[2, 1]],
                theme: "default",
            }).bind("sortEnd", () => {
                updateHeaders(this);
            });
        });
    </script>';

        if (count($projectstudies) == 0) {
            echo '<tr><td colspan="7">' . vars('ps_no_matching') . '</td></tr>';
        } else {
            foreach ($projectstudies as $projectstudy) {
                echo '<tr>';
                echo '<td>';
                foreach ($projectstudy->students as $student) {
                    echo $student->firstname . ' ' . $student->lastname . ' (' . $student->matrikel .
                        ')<br/>- ' . $student->type . '<br/>';
                }
                echo '</td>';
                echo '<td>' . $projectstudy->chair . '</td>';
                if (($status->value ?? 0) >= ProjectstudyStatus::Archived->value) {
                    assert($projectstudy->date_abgabe != null);
                    echo '<td>' . $projectstudy->date_abgabe->format('d.m.Y') . '</td>';
                } else {
                    echo '<td>' . $projectstudy->date_beginn->format('d.m.Y') . '</td>';
                }
                echo '<td>' . $projectstudy->both_betreuer . '</td>';
                echo '<td>' . $projectstudy->both_pruefer . '</td>';
                echo '<td><a href="' . $base_url . 'Details/' . $projectstudy->id . '" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span> ' . vars('details') . '</a></td>';
                $actions = $projectstudy->getActions();
                if (count($actions) == 0) {
                    echo '<td>-</td>';
                } elseif (count($actions) == 1) {
                    // just show the single action
                    $action = $actions[0];
                    echo '<td><a href="' . $action->href . '" class="btn btn-primary"><span class="glyphicon ' . $action->icon . '" aria-hidden="true"></span> ' . $action->title . '</a></td>';
                } else {
                    // show a dropdown
                    echo '<td><div class="d-grid gap-2 dropdown" role="group">';
                    echo '<button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    echo vars('aktion') . ' <span class="caret"></span>';
                    echo '</button>';
                    echo '<ul class="dropdown-menu">';
                    foreach ($actions as $action) {
                        echo '<li><a class="amenu dropdown-item" href="' . $action->href . '"><span class="glyphicon ' . $action->icon . '" aria-hidden="true"></span> ' . $action->title . '</a></li>';
                    }
                    echo '</ul></div></td>';
                }
                echo '</tr>';
            }
        }

        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param string[] $options
     * @param string $urlparam
     * @param string|null $allowAll
     * @param string $add_classes
     * @return void
     */
    private static function printSelectField(array $options, string $urlparam, ?string $allowAll = null, string $add_classes = ''): void
    {
        global $request;

        echo '<div class="form-group flex-grow-1">';
        echo '<select id="' . $urlparam . '" name="' . $urlparam . '" class="form-select form-select-lg fs-6 lh-lg ' . $add_classes . '" onchange="window.location.href=\'?' . $urlparam . '=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">' . $allowAll . '</option>';
        }
        foreach ($options as $key => $title) {
            if (!$allowAll or $key != 0) {
                echo '<option value="' . $key . '"';
                if ($key == $request['sess']['ps_view_' . $urlparam]) {
                    echo ' selected';
                }
                echo '>' . $title . '</option>';
            }
        }
        echo '</select>';
        echo '</div>';
    }
}
