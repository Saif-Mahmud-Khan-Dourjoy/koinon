<?php

namespace koinon\projectstudies\views\chair;

use koinon\models\common\Semester;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyGradeConfirmationStatus;
use koinon\projectstudies\models\ProjectstudyStatus;

class ProjectstudiesChairOverview
{
    public static function renderTop(bool $display_own, ProjectstudiesChairOverviewMode $show): void
    {
        global $url_ftp, $base_url, $url, $config;
        require_once($url_ftp . 'templates/top.php');
        echo content(136);

        echo '<p><a href="' . $base_url . 'Melden" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('report_new_project') . '</a></p>';


        echo '<div class="row">';
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="form-group">';
        echo '<label class="col-form-label"><input type="checkbox" name="display_own" value="true" onchange="window.location.href=\'?display_own=\' + this.checked" ';
        if ($display_own) {
            echo ' checked="checked"';
        }
        echo '/> ' . vars('my_work') . '</label>';

        echo '</div>';
        echo '</form>';
        echo '</div>';

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link';
        if ($show == ProjectstudiesChairOverviewMode::Ongoing) {
            echo ' active';
        }
        echo '" href="' . $base_url . '?show=ongoing">' . vars('ongoing_work') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($show == ProjectstudiesChairOverviewMode::PendingReview) {
            echo ' active';
        }
        echo '" href="' . $base_url . '?show=pending">' . vars('grading_pending') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($show == ProjectstudiesChairOverviewMode::Finished) {
            echo ' active';
        }
        echo '" href="' . $base_url . '?show=finished">' . vars('completed_work') . '</a></li>';
        echo '</ul>';

        echo '<p></p>';

        $config['js'] = '<script src="' . $url . 'js/jquery.tablesorter.min.js"></script>
        <script>
        const
        MONTHS_OFFSET = 1,
        NO_MATCH_VALUE = 0,
        // Function to update sorting indicators
        updateHeaders = (table) => {
            $(table).find("th").removeClass("sorted-asc sorted-desc");
            $(table).find("th").each(() => {
                if ($(this).hasClass("tablesorter-headerAsc")) {
                    $(this).addClass("sorted-asc");
                } else if ($(this).hasClass("tablesorter-headerDesc")) {
                    $(this).addClass("sorted-desc");
                }
            });
        }
        ;
        // Define the custom parser for "Beginn: DD.MM.YYYY" dates
        $.tablesorter.addParser({
            format(text) {
                // Extract the date part from the string
                const matches = text.match(/Beginn: (?<day>\d{2})\.(?<month>\d{2})\.(?<year>\d{4})/u);
                if (matches) {
                    // Construct a sortable timestamp from the date parts
                    return -(new Date(matches.year, matches.month - MONTHS_OFFSET, matches.day).getTime());
                }
                // Fallback for non-matching strings
                return NO_MATCH_VALUE;
            },
            id: "dates",
            is() {
                // Prevent auto-detection
                return false;
            },
            // Sort as numeric values
            type: "numeric"
        });
        </script>';
    }

    /**
     * @param Projectstudy[] $projectstudies
     * @return void
     */
    public static function renderOngoing(array $projectstudies): void
    {
        global $config, $base_url, $url_ftp;
        $config['js'] .= '
            <script>
            $(document).ready(() => {
                $("#ongoingTable").tablesorter({
                    headers: {
                        0: { sorter: "text" },
                        1: { sorter: false }, 
                        2: { sorter: "dates" },
                        3: { sorter: "text" },
                        4: { sorter: "text" },
                        5: { sorter: false }, 
                        6: { sorter: false }
                    },
                    initialized(table) {
                        updateHeaders(table);
                    },
                    // Default sort column and direction
                    sortList: [[1, 1]],
                    theme: "default",
                }).bind("sortEnd", () => {
                    updateHeaders(this);
                });
            });
            </script>';

        echo '<table class="table table-striped" id="ongoingTable">';
        echo '<thead><tr><th class="sortable">' . vars('thema') . ' </th><th>' . vars('students') . '</th><th class="sortable">' . vars('zeitraum') . '</th><th class="sortable">' . vars('betreuer') . '</th><th class="sortable">' . vars('examiner') . '</th><th>Status</th><th>' . vars('aktion') . '</th></tr></thead>';
        if (count($projectstudies) == 0) {
            echo '<tr><td colspan="7">' . vars('lauf_arbeit') . '</td></tr></table>';
            require_once($url_ftp . 'templates/bottom.php');
            return;
        }
        foreach ($projectstudies as $projectstudy) {
            echo '<tr><td>' . $projectstudy->type() . '<br/>' . $projectstudy->title_temp . '</td>';
            echo '<td>';
            foreach ($projectstudy->students as $student) {
                echo '<p>';
                if ($student->type->student_approval_required && !$student->student_approved) {
                    echo '<span class="glyphicon glyphicon-time text-warning" aria-hidden="true"></span>&nbsp;';
                } else {
                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true"></span>&nbsp;';
                }
                echo $student->lastname . ', ' . $student->firstname . ' </p>';
            }
            echo '</td>';
            echo '<td>Beginn: ' . $projectstudy->date_beginn->format('d.m.Y') . '</td>';
            echo '<td>' . $projectstudy->both_betreuer . '</td>';
            echo '<td>' . $projectstudy->both_pruefer . '</td>';
            echo '<td>';
            if ($projectstudy->status == ProjectstudyStatus::WaitingForStudentApproval) {
                echo '<span class="glyphicon glyphicon-time text-warning"';
            } elseif ($projectstudy->status == ProjectstudyStatus::WaitingForSchoolOfficeApproval) {
                echo '<span class="glyphicon glyphicon-cog"';
            } else {
                echo '<span class="glyphicon glyphicon-ok text-success"';
            }
            echo ' aria-hidden="true" title="' . $projectstudy->status->toString() . '"></span>';
            echo '</td>';
            echo '<td>';
            echo '<div class="dropdown" role="group">
    <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
    ' . vars('aktion') . ' <span class="caret"></span>
    </button>
    <ul class="dropdown-menu">';
            echo '<li><a class="amenu dropdown-item" href="' . $base_url . 'Bearbeiten/' . $projectstudy->id . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . ' </a></li>';
            if (!$projectstudy->all_students_approved) {
                echo '<li><a class="amenu dropdown-item" href="' . $base_url . 'Erinnerung/' . $projectstudy->id . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('reminder') . ' </a></li>';
            }
            if ($projectstudy->waiting_for_expose_confirmation) {
                echo '<li><a class="amenu dropdown-item" href="' . $base_url . 'Expose/' . $projectstudy->id . '"><span class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span> ' . vars('Expose') . '</a></li>';
            }
            if ($projectstudy->status == ProjectstudyStatus::InProgress) {
                if ($projectstudy->questionnaire_required && module_active('aol')) {
                    echo '<li><a class="amenu dropdown-item" href="' . $base_url . 'Questionnaire/' . $projectstudy->id . '"><span class="glyphicon glyphicon-equalizer" aria-hidden="true"></span> ' . vars('questionnaire') . '</a></li>';
                }
                if ($projectstudy->upload_final && isset($projectstudy->uploaded_file)) {
                    echo '<li><a class="amenu dropdown-item" href="' . $base_url . 'Download/' . $projectstudy->id . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('download_submission') . '</a></li>';
                }
                if ($projectstudy->upload_final && isset($projectstudy->additional_data_link)) {
                    echo '<li><a class="amenu dropdown-item" href="' . $projectstudy->additional_data_link . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('show_sync_and_share') . '</a></li>';
                }
                echo '<li><a class="amenu dropdown-item" href="' . $base_url . 'Note-melden/' . $projectstudy->id . '"><span class="glyphicon glyphicon-bullhorn" aria-hidden="true"></span> ' . vars('grade_sub') . '</a></li>';
            }
            if ($projectstudy->expose_file) {
                echo '<li><a class="amenu dropdown-item" href="' . $base_url . 'Expose-Download/' . $projectstudy->id . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('download_expose') . '</a></li>';
            }

            if ($projectstudy->status == ProjectstudyStatus::WaitingForStudentApproval) {
                echo '<li><a class="amenu dropdown-item" href="' . $base_url . 'Loeschen/' . $projectstudy->id . '"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('del_msg') . '</a></li>';
            }
            echo '</ul></div></td></tr>';
        }
        echo '</table>';
        echo '<h4>' . vars('legend') . '</h4>';
        echo '<p><span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="' . ProjectstudyStatus::WaitingForStudentApproval->toString() . '"></span> ' . ProjectstudyStatus::WaitingForStudentApproval->toString() . '</p>';
        echo '<p><span class="glyphicon glyphicon-cog" aria-hidden="true" title="' . ProjectstudyStatus::WaitingForSchoolOfficeApproval->toString() . '"></span> ' . ProjectstudyStatus::WaitingForSchoolOfficeApproval->toString() . '</p>';
        echo '<p><span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="' . ProjectstudyStatus::InProgress->toString() . '"></span> ' . ProjectstudyStatus::InProgress->toString() . '</p>';
        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param Projectstudy[] $own_chair_projectstudies
     * @param Projectstudy[] $other_chair_projectstudies
     * @return void
     */
    public static function renderPending(array $own_chair_projectstudies, array $other_chair_projectstudies): void
    {
        global $config, $url_ftp;
        $config['js'] = '<script></script>';

        echo '<h2>' . vars('ps_from_my_chair') . '</h2>';
        ProjectstudiesChairOverview::showPendingProjectstudies($own_chair_projectstudies);
        echo '<h2>' . vars('ps_from_other_chairs') . '</h2>';
        ProjectstudiesChairOverview::showPendingProjectstudies($other_chair_projectstudies);
        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * show the projectstudies for the pending view
     * @param Projectstudy[] $projectstudies
     */
    private static function showPendingProjectstudies(array $projectstudies): void
    {
        global $userdata, $base_url;
        echo '<table class="table table-striped sortableTable">';
        echo '<thead><tr><th>' . vars('thema') . '</th><th>' . vars('students') . '</th><th>' . vars('pruefer_1') . '</th><th>' . vars('confirmed') . '</th><th>' . vars('pruefer_2') . '</th><th>' . vars('confirmed') . '</th><th>' . vars('aktion') . '</th></tr></thead>';
        if (count($projectstudies) == 0) {
            echo '<tr><td colspan="7">' . vars('ps_no_pending_grading') . '</td></tr>';
            echo '</table>';
            return;
        }
        foreach ($projectstudies as $projectstudy) {
            echo '<tr><td>' . $projectstudy->type() . '<br/>' . $projectstudy->title_temp . '</td>';

            echo '<td>';
            foreach ($projectstudy->students as $student) {
                echo '<p>' . $student->lastname . ', ' . $student->firstname . ' </p>';
            }
            echo '</td>';

            if (isset($projectstudy->pruefer_1)) {
                echo '<td>' . $projectstudy->pruefer_1->fullname . '</td>';
                echo '<td>';
                if ($projectstudy->grade_confirmed != ProjectstudyGradeConfirmationStatus::FirstExaminerConfirmed) {
                    echo '<span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="waiting"></span>';
                } else {
                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="ok"></span>';
                }
                echo '</td>';
            } else {
                echo '<td>-</td><td>-</td>';
            }

            if (isset($projectstudy->pruefer_2)) {
                echo '<td>' . $projectstudy->pruefer_2->fullname . '</td>';
                echo '<td>';
                if ($projectstudy->grade_confirmed != ProjectstudyGradeConfirmationStatus::SecondExaminerConfirmed) {
                    echo '<span class="glyphicon glyphicon-time text-warning" aria-hidden="true" title="waiting"></span>';
                } else {
                    echo '<span class="glyphicon glyphicon-ok text-success" aria-hidden="true" title="ok"></span>';
                }
                echo '</td>';
            } else {
                echo '<td>-</td><td>-</td>';
            }

            if (($userdata['username'] == $projectstudy->pruefer_1?->username
                    && $projectstudy->grade_confirmed != ProjectstudyGradeConfirmationStatus::FirstExaminerConfirmed) ||
                ($userdata['username'] == $projectstudy->pruefer_2?->username
                    && $projectstudy->grade_confirmed != ProjectstudyGradeConfirmationStatus::SecondExaminerConfirmed)) {
                echo '<td><a href="' . $base_url . 'Note-melden/' . $projectstudy->id . '" class="btn btn-primary">' . vars('confirm') . '</a></td>';
            } else {
                echo '<td>-</td>';
            }
        }
        echo '</table>';
    }

    /**
     * @param int $selected_sem
     * @param Projectstudy[] $projectstudies
     * @return void
     */
    public static function renderFinished(int $selected_sem, array $projectstudies): void
    {
        global $base_url, $url_ftp;
        echo '<form class="form-horizontal" method="get">';
        echo '<div class="row mb-3">';
        echo '<label for="filter" class="col-md-3 col-form-label" style="margin-left: 10px;">' . vars('select_sem') . '</label>';
        echo '<div class="col-md-4">';
        echo '<div class="form-group">';
        echo '<select id="semester" name="semester" class="form-select input-sm" onchange="window.location.href=\'?s=\' + this.options[this.selectedIndex].value">';
        foreach (array_slice(array_reverse(Semester::all()), 0, 6) as $key => $semester) {
            echo '<option value="' . $key . '"';
            if ($key == $selected_sem) {
                echo ' selected';
            }
            echo '>' . $semester->title . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</form>';


        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('thema') . '</th><th>Student</th><th>' . vars('delivery') . '</th><th>' . vars('aktion') . '</th></tr></thead>';
        if (count($projectstudies) == 0) {
            echo '<tr><td colspan="5">' . vars('keine_sem') . '</td></tr>';
        } else {
            foreach ($projectstudies as $projectstudy) {
                echo '<tr>';
                echo '<td>' . $projectstudy->title . '</td>';
                echo '<td>';
                foreach ($projectstudy->students as $student) {
                    echo '<p>' . $student->lastname . ', ' . $student->firstname . '(' . $student->matrikel . ')</p>';
                }
                echo '</td>';
                echo '<td>' . ($projectstudy->date_abgabe?->format('d.m.Y') ?? '-');
                echo '<br />' . vars('deputat') . ':';
                // TODO: this is completely broken, needs to be redone at some point
                // $check_ld = $db->query("SELECT * FROM lehrdeputat__arbeiten a JOIN lehrdeputat__round r ON a.round_id=r.id WHERE a.matrikel='" . $stud['matrikel'] . "' AND a.active AND a.lehrstuhl_id='" . $userdata['org'] . "' AND r.semesterid='" . $selected_sem . "'")->num_rows;
                // if ($check_ld == count($ps['students'])) {
                //     echo '<span class="glyphicon glyphicon-ok" />';
                // } else {
                echo '<span class="glyphicon glyphicon-remove" />';
                // }
                echo '<td><a href="' . $base_url . 'Note-melden/' . $projectstudy->id . '" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('eva_form') . '</a></td></tr>';
            }
        }
        echo '</table>';
        require_once($url_ftp . 'templates/bottom.php');
    }
}
