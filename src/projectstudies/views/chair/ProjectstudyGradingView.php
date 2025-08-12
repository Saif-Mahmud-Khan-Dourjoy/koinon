<?php

namespace koinon\projectstudies\views\chair;

use DateInput;
use DateTime;
use koinon\models\common\grade\Grade;
use koinon\models\common\Language;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyPresentationOptions;
use PolyForm;
use Select;
use TextArea;

class ProjectstudyGradingView
{
    public static function renderEvaluationForm(Projectstudy $projectstudy): void
    {
        global $url, $url_ftp, $base_url;
        require_once($url_ftp . 'templates/top.php');
        echo '<div style="text-align: right;"><img src="' . $url . 'img/tum-logo.svg" title="TUM Logo" alt="TUM LOGO" /></div>';
        echo '<h1>' . vars('title_temp') . ': ' . $projectstudy->title_temp . '</h1>';

        foreach ($projectstudy->students as $student) {
            echo '<table class="table table-bordered">';
            echo '<tr><th class="col-xs-3">' . vars('student') . '</th><td>' . $student->lastname . ', ' . $student->firstname . '</td></tr>';
            echo '<tr><th>' . vars('matrikel') . '</th><td>' . $student->matrikel . '</td></tr>';
            echo '<tr><th>' . vars('grade') . '</th><td>' . ($student->grade ?? '-') . '</td></tr>';
            if ($student->presentation_grade != null) {
                echo '<tr><th>' . vars('grade_presentation') . '</th><td>' . $student->presentation_grade . '</td></tr>';
            }
            echo '</table>';
        }

        echo '<table class="table table-bordered">';
        echo '<tr><th class="col-xs-3">' . vars('title_de') . '</th><td>' . $projectstudy->title_de . '</td></tr>';
        echo '<tr><th>' . vars('title_en') . '</th><td>' . $projectstudy->title_en . '</td></tr>'; // en title(or title final) to be implemented or not
        echo '<tr><th>' . vars('language_thesis') . '</th><td>' . Language::toString($projectstudy->language) . '</td></tr>';
        echo '<tr><th>' . vars('lehrstuhl') . '</th><td>' . $projectstudy->chair . '</td></tr>';
        echo '</table>';

        echo '<h3>' . vars('organiz') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><th class="col-xs-3">' . vars('date_beginn') . '</th><td>' . $projectstudy->date_beginn->format('d.m.Y') . '</td></tr>';
        if ($projectstudy->date_abgabe != null) {
            echo '<tr><th>' . vars('date_abgabe') . '</th><td>' . $projectstudy->date_abgabe->format('d.m.Y') . '</td>';
        }
        if ($projectstudy->date_presentation != null) {
            echo '<tr><th>' . vars('date_vortrag') . '</th><td>' . $projectstudy->date_presentation->format('d.m.Y') . '</td></tr>';
        }
        if ($projectstudy->date_grading != null) {
            echo '<tr><th>' . vars('date_beurteilung') . '</th><td>' . $projectstudy->date_grading->format('d.m.Y') . '</td></tr>';
        }
        echo '</tr>';
        echo '</table>';

        echo '<div class="noprint">
                <p><a onclick="window.print()" class="btn btn-info"><span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('drucken') . '</a>
                        <a href="' . $base_url . '" class="btn btn-secondary">' . vars('Cancel') . '</a></p>';

        if ($projectstudy->upload_final && $projectstudy->uploaded_file != null) {
            echo '<p><a class="btn btn-primary" href="' . $base_url . 'Download/' . $projectstudy->id . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('download_submission') . '</a></p>';
        }
        if ($projectstudy->upload_final && $projectstudy->additional_data_link != null) {
            echo '<p><a class="btn btn-primary" href="' . $projectstudy->additional_data_link . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('show_sync_and_share') . '</a></p>';
        }

        echo '</div>';

        require_once($url_ftp . 'templates/bottom.php');
    }

    public static function renderChangeGrade(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Note-melden/' . $projectstudy->id . '?change_grade', 'submit');
        echo vars('set_new_grade');
        foreach ($projectstudy->students as $student) {
            $form->input_fixed(vars('lastname'), $student->lastname);
            $form->input_fixed(vars('firstname'), $student->firstname);
            $form->input_fixed(vars('matrikel'), $student->matrikel);
            $available_grades = [];
            foreach (Grade::all() as $grade) {
                if ($grade->grading_scale->key == $student->type->grading_scale->key) {
                    $available_grades[$grade->id] = $grade->toString();
                }
            }
            $form->add((new Select('grade_' . $student->matrikel, $available_grades))->setTitle(vars('grade') . vars('projectstudy'))->setDefaultValue($student->grade?->id));
            if ($student->presentation_grade != null) {
                $form->add((new Select('presentation_grade_' . $student->matrikel, $available_grades))->setTitle(vars('grade_presentation'))->setDefaultValue($student->presentation_grade->id));
            }
            echo '<hr/>';
        }
        echo '<h3>' . vars('ps_info') . '</h3>';
        $form->input_fixed(vars('title_temp'), $projectstudy->title_temp);
        $form->input_fixed(vars('title_de'), $projectstudy->title_de ?? "-");
        $form->input_fixed(vars('title_en'), $projectstudy->title_en ?? "-");
        $form->input_fixed(vars('language_thesis'), Language::toString($projectstudy->language));
        $projectstudy->showGeneralData($form);

        if ($projectstudy->upload_final && $projectstudy->uploaded_file != null) {
            echo '<p><a class="btn btn-primary" href="' . $base_url . 'Download/' . $projectstudy->id . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('download_submission') . '</a></p>';
        }
        if ($projectstudy->upload_final && $projectstudy->additional_data_link != null) {
            echo '<p><a class="btn btn-primary" href="' . $projectstudy->additional_data_link . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('show_sync_and_share') . '</a></p>';
        }

        $form->transact(vars('change_grade'), $base_url . 'Note-melden/' . $projectstudy->id);
        return $form;
    }

    public static function confirmGrade(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Note-melden/' . $projectstudy->id, 'submit');
        echo '<h2>' . vars('confirm_grade') . '</h2>';

        foreach ($projectstudy->students as $student) {
            $form->input_fixed(vars('lastname'), $student->lastname);
            $form->input_fixed(vars('firstname'), $student->firstname);
            $form->input_fixed(vars('matrikel'), $student->matrikel);
            if ($student->grade != null) {
                $form->input_fixed(vars('grade'), $student->grade->toString());
            }
            if ($student->presentation_grade != null) {
                $form->input_fixed(vars('grade_presentation'), $student->presentation_grade->toString());
            }
            echo '<hr/>';
        }
        echo '<h3>' . vars('work') . '</h3>';
        $form->input_fixed(vars('title_temp'), $projectstudy->title_temp);
        $form->input_fixed(vars('title_de'), $projectstudy->title_de ?? "-");
        $form->input_fixed(vars('title_en'), $projectstudy->title_en ?? "-");
        $form->input_fixed(vars('language_thesis'), Language::toString($projectstudy->language));
        $projectstudy->showGeneralData($form);

        if ($projectstudy->upload_final && $projectstudy->uploaded_file != null) {
            echo '<p><a class="btn btn-primary" href="' . $base_url . 'Download/' . $projectstudy->id . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('download_submission') . '</a></p>';
        }
        if ($projectstudy->upload_final && $projectstudy->additional_data_link != null) {
            echo '<p><a class="btn btn-primary" href="' . $projectstudy->additional_data_link . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('show_sync_and_share') . '</a></p>';
        }

        $form->transact(vars('confirm'), $base_url, custom_button_url: $base_url . 'Note-melden/' . $projectstudy->id . '?change_grade', custom_button_vars: 'change_grade');
        return $form;
    }

    public static function renderGrading(Projectstudy $projectstudy): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Note-melden/' . $projectstudy->id, 'submit');

        echo '<h1>' . vars('meldung_note') . '</h1>';
        echo '<h3>' . vars('stu_data') . '</h3>';

        foreach ($projectstudy->students as $student) {
            $form->input_fixed(vars('lastname'), $student->lastname);
            $form->input_fixed(vars('firstname'), $student->firstname);
            $form->input_fixed(vars('matrikel'), $student->matrikel);
            $available_grades = [];
            foreach (Grade::all() as $grade) {
                if ($grade->grading_scale->key == $student->type->grading_scale->key) {
                    $available_grades[$grade->id] = $grade->toString();
                }
            }

            $form->add((new Select('grade_' . $student->matrikel, $available_grades, hasNoneOption: true))->setTitle(vars('grade') . ' ' . vars('projectstudy')));
            if ($student->type->presentation == ProjectstudyPresentationOptions::GradedPresentation) {
                $form->add((new Select('presentation_grade_' . $student->matrikel, $available_grades, hasNoneOption: true))->setTitle(vars('grade_presentation')));
            }
            echo '<hr/>';
        }

        echo '<h3>' . vars('thesis') . '</h3>';
        $form->input_fixed(vars('title_temp'), $projectstudy->title_temp);
        $title_length_validation = fn ($data, $name) => strlen((string)$data) > 200 ? vars('titel200') : 0;
        $form->add((new TextArea('title_de'))->setValidation($title_length_validation));
        $form->add((new TextArea('title_en'))->setValidation($title_length_validation));
        $form->add(new Select('language_thesis', array_map(fn (Language $language) => Language::toString($language), Language::cases())));

        $projectstudy->showGeneralData($form);

        $end_date_validation = function ($data) use ($projectstudy) {
            $date_abgabe = valid_date($data);
            if (!$date_abgabe) {
                return 1;
            }
            return ($date_abgabe < $projectstudy->date_beginn) ? 1 : 0;
        };
        $date_abgabe = (new DateInput('date_abgabe'))->setValidation($end_date_validation);
        if ($projectstudy->last_upload != null) {
            $date_abgabe->setDefaultValue($projectstudy->last_upload->format('d.m.Y'));
        }
        $form->add($date_abgabe);
        if ($projectstudy->has_presentation) {
            $form->add((new DateInput('date_presentation'))->setTitle(vars('date_vortrag'))->setValidation($end_date_validation));
        }
        $today = new DateTime();
        $form->add((new DateInput('date_grading'))->setTitle(vars('date_beurteilung'))->setValidation($end_date_validation)->setDefaultValue($today->format('d.m.Y')));

        if ($projectstudy->upload_final && $projectstudy->uploaded_file != null) {
            echo '<p><a class="btn btn-primary" href="' . $base_url . 'Download/' . $projectstudy->id . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('download_submission') . '</a></p>';
        }
        if ($projectstudy->upload_final && $projectstudy->additional_data_link != null) {
            echo '<p><a class="btn btn-primary" href="' . $projectstudy->additional_data_link . '"><span class="glyphicon glyphicon-download" aria-hidden="true"></span> ' . vars('show_sync_and_share') . '</a></p>';
        }

        $form->transact(vars('note_melden'), $base_url);
        return $form;
    }
}
