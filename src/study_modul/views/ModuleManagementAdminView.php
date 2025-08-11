<?php

namespace koinon\study_modul\views;

use DateMalformedStringException;
use DateTime;
use Form;
use FormField;
use MultiCheckbox;
use PolyForm;
use Select;

class ModuleView
{
    public string $url_lang;
    public string $file_url;

    public function __construct()
    {
        global $url_lang, $file_url;

        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
    }


    /**
     * @param array<int, array<string, mixed>> $specialisations
     * @return void
     */
    public function renderSpecialization(array $specialisations): void
    {
        echo '<h1>' . vars('Module Settings - Specialisation') . '</h1>';
        echo '<div class="row">';
        echo '<div class="col-md-12">';
        echo '<p><a href="' . $this->url_lang . $this->file_url . 'Einstellungen/?mgmt&editing" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('Add Specialisation') . '</a></p>';
        echo '<table class="table table-standard">';
        echo '<thead><tr><th>' . vars('Name_special') . '</th><th>' . vars('Abbreviation') . '</th>' . '<th>' . vars('actions') . '</th></tr></thead>';
        foreach ($specialisations as $specialisation) {
            echo '<tr>';
            echo '<td>' . $specialisation['specialisation'] . '</td>';
            echo '<td>' . $specialisation['abbreviation'] . '</td>';
            echo '<td class=""><a href="' . $this->url_lang . $this->file_url . 'Einstellungen/?mgmt&editing=' . $specialisation['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> 
                  <a href="' . $this->url_lang . $this->file_url . 'Einstellungen/?mgmt&delete=' . $specialisation['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '<p><a href="' . $this->url_lang . $this->file_url . 'Einstellungen" class="btn btn-secondary">' . vars('back') . '</a></p>';
        echo '</div>';
        echo '<div class="col-md-12">';
        echo '</div>';
        echo '</div>';
    }

    /**
     * @param array<string, mixed> $specialisations
     * @return void
     */
    public function renderDeleteSpecialisation(array $specialisations): void
    {
        global $request;
        echo '<h1>Specialisation Settings</h1>';
        echo '<h2>' . vars('delete') . '</h2>';
        $del_conf = new Form();
        $del_conf->initialize($this->url_lang . $this->file_url . 'Einstellungen/?mgmt&delete=' . $request['db']['delete'], 'submit');
        $del_conf->input_fixed(vars('specialisation'), $specialisations['specialisation']);
        $del_conf->input_fixed(vars('abbreviation'), $specialisations['abbreviation']);
        $del_conf->transact(vars('delete'), $this->url_lang . $this->file_url . 'Einstellungen/?mgmt');
    }

    /**
     * @param int|null $edit_id
     * @param PolyForm $add_ab
     * @param array<string, mixed> $request
     * @param callable $validateSpecialisation
     * @param callable $validateAbbreviation
     * @return PolyForm
     */
    public function renderNewSpecialisation(
        ?int     $edit_id,
        PolyForm $add_ab,
        array    $request,
        callable $validateSpecialisation,
        callable $validateAbbreviation
    ): PolyForm {
        echo '<h1>Module Settings - New Specialisation</h1>';
        echo '<br>';

        $add_ab->initialize($this->url_lang . $this->file_url . 'Einstellungen/?mgmt&editing=' . ($edit_id ?? ''), 'submit');

        //add form fields
        $add_ab->add(
            (new FormField('specialisation'))
                ->setDefaultValue($request['db']['specialisation'])
                ->setValidation($validateSpecialisation)
        );

        $add_ab->add(
            (new FormField('abbreviation'))
                ->setDefaultValue($request['db']['abbreviation'])
                ->setValidation($validateAbbreviation)
        );
        $add_ab->transact(vars('save'), $this->url_lang . $this->file_url . 'Einstellungen/?mgmt');
        return $add_ab;
    }

    /**
     * @param PolyForm $add_ab
     * @param array<int, string> $studiengang
     * @param array<int, string> $specialisations
     * @param array<int, string> $degree_level
     * @param callable $studiengang_validation
     * @param callable $ansprechpartner_mail_validation
     * @param callable $degreelevel_validation
     * @param callable $specialisation_validation
     * @param callable $ansprechpartner_validation
     * @return PolyForm
     */
    public function renderNewModuleSetting(
        PolyForm $add_ab,
        array    $studiengang,
        array    $specialisations,
        array    $degree_level,
        callable $studiengang_validation,
        callable $ansprechpartner_mail_validation,
        callable $degreelevel_validation,
        callable $specialisation_validation,
        callable $ansprechpartner_validation
    ): PolyForm {

        echo '<h1 class="mb-2">' . vars('Module Settings - New Program') . '</h1>';
        echo '<br>';
        $add_ab->initialize($this->url_lang . $this->file_url . 'Einstellungen/?new_program', 'submit');


        $add_ab->add(
            (new Select('studiengang', $studiengang))
                ->setValidation($studiengang_validation)->setRequired()
        );


        $add_ab->add(
            (new Select('degreelevel', $degree_level))
                ->setValidation($degreelevel_validation)
                ->setRequired()
        );


        $add_ab->add(
            (new MultiCheckbox('specialisation', $specialisations))
                ->setValidation($specialisation_validation)
                ->setRequired()
        );

        $add_ab->add(
            (new Select('aol', [0 => "No", 1 => "Yes"], false))
                ->setRequired()
        );



        $add_ab->add(
            (new FormField('ansprechpartner'))
                ->setValidation($ansprechpartner_validation)
                ->setRequired()
        );


        $add_ab->add(
            (new FormField('ansprechpartner_mail'))
                ->setValidation($ansprechpartner_mail_validation)
                ->setRequired()
        );
        $add_ab->transact(vars('save'), $this->url_lang . $this->file_url . 'Einstellungen');

        return $add_ab;
    }

    /**
     * @param PolyForm $edit_conf
     * @param int $editId
     * @param array{
          *     studiengang: string,
          *     degreelevel: string,
          *     ansprechpartner: string,
          *     ansprechpartner_mail: string
          * } $program
     * @param array<int, string> $level_of_degree
     * @param array<int, string> $studiengang
     * @param array<int, string> $specialisations
     * @param array<int, string> $selected_specialisations
     * @param callable $specialisation_validation (mixed) $specialisation_validation
     * @param int|string $aol_value
     * @param callable $ansprechpartner_validation (mixed) $ansprechpartner_validation
     * @param callable $ansprechpartner_mail_validation (mixed) $ansprechpartner_mail_validation
     * @return PolyForm
     */
    public function renderEditModuleSetting(
        PolyForm   $edit_conf,
        int        $editId,
        array      $program,
        array      $level_of_degree,
        array      $studiengang,
        array      $specialisations,
        array      $selected_specialisations,
        callable   $specialisation_validation,
        int|string $aol_value,
        callable   $ansprechpartner_validation,
        callable $ansprechpartner_mail_validation
    ): PolyForm {
        echo '<h1>' . vars('Module Settings - Edit Program') . '</h1>';
        $edit_conf->initialize($this->url_lang . $this->file_url . 'Einstellungen/?edit=' . $editId, 'submit');
        $edit_conf->input_fixed('studiengang', $studiengang[$program['studiengang']]);
        $edit_conf->input_fixed('degreelevel', $level_of_degree[$program['degreelevel']]);
        $edit_conf->add((new MultiCheckbox('specialisation', $specialisations))->setDefaultValue($selected_specialisations)->setValidation($specialisation_validation)->setRequired());
        $edit_conf->add((new Select('aol', [0 => "No", 1 => "Yes"], false))->setDefaultValue($aol_value)->setRequired());
        $edit_conf->add((new FormField('ansprechpartner'))->setDefaultValue($program['ansprechpartner'])->setValidation($ansprechpartner_validation)->setRequired());
        $edit_conf->add((new FormField('ansprechpartner_mail'))->setDefaultValue($program['ansprechpartner_mail'])->setValidation($ansprechpartner_mail_validation)->setRequired());
        $edit_conf->transact(vars('save'), $this->url_lang . $this->file_url . 'Einstellungen');
        return $edit_conf;
    }

    /**
     * @param array<string, mixed> $studiengang
     * @param array<int, string> $level_of_degree
     * @return void
     */
    public function renderDeleteModuleSetting(array $studiengang, array $level_of_degree): void
    {
        global $request;
        echo '<h1>' . vars('New Program - Settings') . '</h1>';

        echo '<h2>' . vars('delete') . '</h2>';

        $del_conf = new Form();
        $del_conf->initialize($this->url_lang . $this->file_url . 'Einstellungen/?del=' . $request['db']['del'], 'submit');
        $del_conf->input_fixed(vars('studiengang'), $studiengang['studiengang']);
        $del_conf->input_fixed(vars('degreelevel'), $level_of_degree[$studiengang['degreelevel']]);
        $del_conf->input_fixed(vars('specialisation'), $studiengang['specialisation']);
        $del_conf->input_fixed(vars('aol'), $studiengang['aol']);
        $del_conf->input_fixed(vars('ansprechpartner'), $studiengang['ansprechpartner']);
        $del_conf->input_fixed(vars('ansprechpartner_mail'), $studiengang['ansprechpartner_mail']);
        $del_conf->transact(vars('delete'), $this->url_lang . $this->file_url . 'Einstellungen');
    }

    /**
     * @param array<int, array<string, mixed>> $reqStudiengang
     * @param array<int, string> $level_of_degree
     * @param array<int, string> $abbreviation_map
     * @return void
     */
    public function renderModuleSettings(array $reqStudiengang, array $level_of_degree, array $abbreviation_map): void
    {
        echo '<h1>' . vars('Module Settings') . '</h1>';

        echo '<div><a href="' . $this->url_lang . $this->file_url . 'Einstellungen/?new_program" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('New Program') . '</a>
        <a href="' . $this->url_lang . $this->file_url . 'Einstellungen/?mgmt" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('Specialisation') . '</a>
        <a href="' . $this->url_lang . $this->file_url . 'sdg" class="btn btn-primary">' . vars('SDG') . '</a></div>';

        echo '<br>';
        echo '<table class="table table-standard">';
        echo '<thead><tr><th>' . vars('Program') . '</th><th>' . vars('degreelevel') . '</th><th>' . vars('Specialisation') . '</th><th>' . vars('AoL') . '</th><th>' . vars('ansprechpartner') . '</th><th>' . vars('actions') . '</th></tr></thead>';

        foreach ($reqStudiengang as $studiengang) {
            $specialisation_ids = explode(',', (string) $studiengang['specialisation']); //Split the'specialisation' string (assumed to be a comma-separated list of IDs) into an array
            $abbreviations = [];

            foreach ($specialisation_ids as $id) { // Loop through each ID in the exploded 'specialisation' array
                $id = (int)$id;
                $abbreviations[] = $abbreviation_map[$id] ?? '-';
            }

            $abbreviations_string = count($abbreviations) >= 2
                ? implode(' - ', $abbreviations)
                : implode('<br>', $abbreviations);

            echo '<tr>';
            echo '<td>' . htmlspecialchars((string) $studiengang['short']) . '</td>';
            echo '<td>' . htmlspecialchars($level_of_degree[$studiengang['degreelevel']] ?? '-') . '</td>';
            echo '<td>' . $abbreviations_string . '</td>';
            echo '<td>' . ($studiengang['aol'] == 1 ? 'X' : '-') . '</td>';
            echo '<td>' . htmlspecialchars((string) $studiengang['ansprechpartner_mail']) . '</td>';
            echo '<td>
                    <a href="' . $this->url_lang . $this->file_url . 'Einstellungen/?edit=' . $studiengang['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> 
                    <a href="' . $this->url_lang . $this->file_url . 'Einstellungen/?del=' . $studiengang['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>
                  </td>';
            echo '</tr>';
        }
        echo '</table>';

        echo '<p><a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">' . vars('back') . '</a></p>';
    }

    /**
     * @param array<int, array<string, mixed>> $req_module
     * @param array<int, string> $status
     * @param array<int, string> $sem
     * @param array<int, string> $chair
     * @param array<int, string> $status_options
     * @param string|null $programs
     * @return void
     * @throws DateMalformedStringException
     */
    public function render(array $req_module, array $status, array $sem, array $chair, array $status_options, ?string $programs): void
    {

        echo content(3002);

        // Settings button
        echo '<p class="pull-right">';

        $settings_label = vars('settings');
        echo '<p><a href="' . $this->url_lang . 'Module-Management/study_modul_admin/Einstellungen/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cog" aria-hidden="true"></span>' . ' ' . $settings_label . '</a></p>';
        echo '<p style="clear:both;"></p>';

        echo '<h1>Module Management</h1>';

        /* -------- filter table starts --------  */
        // FILTER TABLE with 6 filters
        echo '<div class="card mb-3">';
        echo '<div class="card-header"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3" method="get">';

        /* Calling filter functions */
        $this->printSelect($status, 'status', 'st', 4);
        $this->printSelect($sem, 'semester', 'sem', 4, vars('prop_round'));
        $this->printSelect($chair, 'chair', 'cha', 4, vars('chair'), ' select_searchable');

        echo '</form>';
        echo '</div>';
        echo '</div>';

        /* -------- filter table ends --------  */

        // 8 column names: modulnr, date_abgabe, status, program, semester, chair, action, delete
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('module_name')
            . '</th><th>' . vars('abgabe')
            . '</th><th>' . vars('state')
            . '</th><th>' . vars('program')
            . '</th><th>' . vars('prop_round')
            . '</th><th>' . vars('chair')
            . '</th><th>' . vars('aktion')
            . '</th><th>' . vars('delete')
            . '</th></tr></thead>';

        if (empty($req_module)) {
            echo '<tr><td colspan="8">' . vars('no_module') . '</td></tr>';
        } else {
            foreach ($req_module as $module_row) {
                /* 1. modulnr */
                echo '<tr>';
                echo '<td>' . $module_row['module_name_en'] . '</td>';

                /* 2. date_abgabe */
                echo '<td>';
                $date_beginn = new DateTime($module_row['date_abgabe']);
                echo $date_beginn->format('d.m.Y');
                echo '</td>';

                /* 3. status */
                echo '<td>';
                echo $module_row['status'] == 0 ? '-' : $status_options[$module_row['status']];
                echo '</td>';

                /* 4. program */
                echo '<td>';
                echo rtrim((string) ($programs ?? ''), ',') ?: '-';
                echo '</td>';

                /* 5. semester */
                echo '<td>';
                echo $sem[$module_row['prop_round']] ?? '-';
                echo '</td>';

                /* 6. chair */
                echo '<td>';
                echo $module_row['shortname'];
                echo '</td>';

                /* 7. action */
                if ($module_row['status'] < -1) {
                    echo '<td>' . '-' . '</td>';
                } elseif ($module_row['status'] == -1) {
                    echo '<td>';
                    echo '<div class="btn-group">
            <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            ' . vars('aktion') . ' <span class="caret"></span>
            </button>
            <ul class="dropdown-menu">';
                    echo '<li><a href="' . $this->url_lang . $this->file_url . '?view=' . $module_row['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-search" aria-hidden="true"></span> ' . vars('view') . '</a></li>';
                    //echo '<li><a href="' . $url_lang . $file_url . '?reset=' . $module_row['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-repeat" aria-hidden="true"></span> ' . vars('reset') . '</a></li>';
                    echo '<li><a href="' . $this->url_lang . $this->file_url . '?forward=' . $module_row['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span> ' . vars('accept') . '</a></li>';
                    echo '</ul></div></td>';
                } elseif ($module_row['status'] < 4) {
                    echo '<td>';
                    echo '<div class="btn-group">
            <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            ' . vars('aktion') . ' <span class="caret"></span>
            </button>
            <ul class="dropdown-menu">';
                    echo '<li><a href="' . $this->url_lang . $this->file_url . '?view=' . $module_row['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-search" aria-hidden="true"></span> ' . vars('view') . '</a></li>';
                    echo '<li><a href="' . $this->url_lang . $this->file_url . '?reset=' . $module_row['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-repeat" aria-hidden="true"></span> ' . vars('reset') . '</a></li>';
                    echo '<li><a href="' . $this->url_lang . $this->file_url . '?forward=' . $module_row['id'] . '" class="dropdown-item"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span> ' . vars('accept') . '</a></li>';
                    echo '</ul></div></td>';
                } elseif ($module_row['status'] == 4) {
                    echo '<td><a href="' . $this->url_lang . $this->file_url . '?view=' . $module_row['id'] . '" class="btn btn-info"><span class="glyphicon glyphicon-info-sign" aria-hidden="true"></span> ' . vars('details') . '</a></td>';
                }
                //            elseif ($module_row['status'] == 4) {
                //                echo '<td><a href="' . $url_lang . $file_url . '?view=' . $module_row['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-search" aria-hidden="true"></span> ' . vars('view') . '</a></td>';
                //            }

                /* 8. delete */
                echo '<td><a href="' . $this->url_lang . $this->file_url . '?delete=' . $module_row['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
                echo '</tr>';
            }
        }
        echo '</table>';
    }


    /**
     * @param array<string, mixed> $get_query
     * @param array<int, array<string, mixed>> $get_courses_query
     * @param array<int, array<string, mixed>> $examination
     * @param array<int, string> $credits_options
     * @param array<int, string> $language_options
     * @param array<int, string> $course_fields
     * @param array<int, string> $cycle
     * @param array<int, string> $type
     * @param array<int, string> $semester_duration
     * @param array<int, string> $sustainability_type
     * @param array<int, string> $fields_4_course_instructor
     * @return void
     */
    public function renderViewModule(
        array $get_query,
        array $get_courses_query,
        array $examination,
        array $credits_options,
        array $language_options,
        array $course_fields,
        array $cycle,
        array $type,
        array $semester_duration,
        array $sustainability_type,
        array $fields_4_course_instructor
    ): void {
        echo '<h1>Review</h1>';
        echo '<h2>' . vars('gen_data') . '</h2>';
        $form = new Form();
        // EQUUIVALENCE WITH SUBMIT PAGE BEGINS
        $form->initialize($this->url_lang . $this->file_url, 'view_module');
        $form->input_fixed('module_name_en', $get_query['module_name_en']);
        $form->input_fixed('module_name_de', $get_query['module_name_en']);
        $form->input_fixed('credits', $credits_options[$get_query['credits']]);
        $form->input_fixed('course_lang', $language_options[$get_query['sprache']]);

        echo '<h2>' . vars('course') . '</h2>';

        foreach ($get_courses_query as $index => $get_course_query) {
            $y = $index + 1;
            echo '<h3>' . vars('course') . ' ' . $y . '</h3>';
            $form->input_fixed($course_fields[0] . '_' . $index, $get_course_query[$course_fields[0]]);
            $form->input_fixed($course_fields[1] . '_' . $index, $get_course_query[$course_fields[1]]);
            if ($get_query['credits'] == '0') {
                $form->input_fixed($course_fields[2] . '_' . $index, '2');
            } else {
                $form->input_fixed($course_fields[2] . '_' . $index, '4');
            }
            $form->input_fixed($course_fields[3] . '_' . $index, $cycle[$get_course_query['cycle']]);
            $form->input_fixed($course_fields[4] . '_' . $index, $type[$get_course_query['type']]);
        }
        echo '<h2>' . vars('examination') . '</h2>';
        echo '<table class="table">';
        echo '<tr>' . '<th>' . vars('exam_format') . '</th>' . '<th>' . vars('exam_properties') . '</th>' . '</tr>';


        $pruefung_id =  $get_query['pruefung_id'];
        if (!empty($pruefung_id)) {
            foreach ($examination as $exam) {
                echo '<tr>';
                //Display the exam name
                echo '<td>' . vars($exam['type']) . '</td>';

                //Display the Exam Properties
                $examProperties = $exam['properties'] ?? '';
                echo '<td>' . htmlspecialchars(rtrim((string) $examProperties, ' ,')) . '</td>';
            }
        }

        echo '</tr>';
        echo '</table>';
        echo '<h2>' . vars('duration') . '</h2>';
        $form->input_fixed('module_duration', $semester_duration[$get_query['dauer']]);
        echo '<h2>' . vars('workload') . '</h2>';
        $form->input_fixed('total_hours', $get_query['gesamtstunden'] . ' ' . vars('hours'));
        $form->input_fixed('contact_hours', $get_query['praesenzstunden'] . ' ' . vars('hours'));
        $form->input_fixed('self_study_hours', $get_query['eigenstudiumsstunden'] . ' ' . vars('hours'));
        echo '<h2>' . vars('course_instructors') . '</h2>';
        foreach ($fields_4_course_instructor as $title) {
            $form->input_fixed($title, $get_query[$title]);
        }
        echo '<h2>' . vars('application_procedure') . '</h2>';
        $form->input_fixed('target_audience', $get_query['zielgruppe']);
        $form->input_fixed('prerequisites', $get_query['voraussetzung']);
        $form->input_fixed('application_process', $get_query['bewerbungsprozess']);
        echo '<h2>' . vars('course_content') . '</h2>';
        $form->input_fixed('course_info', $get_query['inhalt']);
        $form->input_fixed('teaching_learning_methods', $get_query['lehr_lern_methode']);
        $form->input_fixed('knowledge_skills', $get_query['wissenskompetenz']);
        echo '<h2>' . vars('intended_learning') . '</h2>';
        $form->input_fixed('preliminary_schedule', $get_query['zeitplan']);
        $form->input_fixed('media', $get_query['medien']);
        $form->input_fixed('reading_material', $get_query['literatur']);
        $form->input_fixed('sustainability', $sustainability_type[intval($get_query['nachhaltigkeit'])]);

        echo '<div class="container">';
        echo '<div class="row">';
        echo '<div class="col-md-6 col-md-offset-1">'; // This will center the column and push it 1/4th from the left
        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-primary" role="button" style="margin-right: 10px;"> ' . vars('cancel') . '</a>';
        if ($get_query['status'] == -1) {
            echo '<a href="' . $this->url_lang . $this->file_url . '?forward=' . $get_query['id'] . '" class="btn btn-info" style="margin-right: 10px;"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span> ' . vars('accept') . '</a>';
            echo '<a href="' . $this->url_lang . $this->file_url . '?delete=' . $get_query['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-minus" aria-hidden="true"></span> ' . vars('delete') . '</a>';
        } elseif ($get_query['status'] < 4) {
            echo '<a href="' . $this->url_lang . $this->file_url . '?reset=' . $get_query['id'] . '" class="btn btn-info" style="margin-right: 10px;"><span class="glyphicon glyphicon-repeat" aria-hidden="true"></span> ' . vars('reset') . '</a>';
            echo '<a href="' . $this->url_lang . $this->file_url . '?forward=' . $get_query['id'] . '" class="btn btn-info" style="margin-right: 10px;"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span> ' . vars('accept') . '</a>';
            echo '<a href="' . $this->url_lang . $this->file_url . '?delete=' . $get_query['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-minus" aria-hidden="true"></span> ' . vars('delete') . '</a>';
        }
        echo '</div>'; // Close the column
        echo '</div>'; // Close the row
        echo '</div>'; // Close the container

    }

    /**
     * @param array<string, mixed> $qs
     * @return void
     */
    public function renderDeleteModule(array $qs): void
    {
        global $request;
        $qs_del = new Form();
        $qs_del->initialize($this->url_lang . $this->file_url . '?delete=' . $request['db']['delete'], 'do');
        echo '<h2>' . vars('del_module') . '</h2>';
        $qs_del->input_fixed('module_name', $qs['module_name_en'] . ' / ' . $qs['module_name_de']);
        $qs_del->transact(vars('delete'), $this->url_lang . $this->file_url);
    }


    /**
     * @param array<int, string> $options
     * @param string $id
     * @param string $urlparam
     * @param int $size
     * @param string|null $allowAll
     * @param string $add_classes
     * @return void
     */
    public function printSelect(array $options, string $id, string $urlparam, int $size, string $allowAll = null, string $add_classes = ''): void
    {
        global $request;

        echo '<div class="col-' . $size . '">';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-select' . $add_classes . '" onchange="window.location.href=\'?' . $urlparam . '=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">' . $allowAll . '</option>';
        }
        foreach ($options as $key => $title) {
            if (!$allowAll || $key != 0) {
                echo '<option value="' . $key . '"';
                if ($key == $request['sess']['view_' . $urlparam]) {
                    echo ' selected';
                }
                echo '>' . $title . '</option>';
            }
        }
        echo '</select>';
        echo '</div>';
    }


}
