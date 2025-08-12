<?php

class StudienpreiseMgmtView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public array $userdata;


    public function __construct()
    {
        global $url_lang, $file_url, $url_ftp,$userdata;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
    }
    public function deleteTemplate($award, &$request): void
    {
        $userdata = $this->userdata;
        require_once($this->url_lang . 'templates/top.php');
        echo content(87);
        echo '<h2>' . vars('delete_award') . '</h2>';
        echo '<p>' . vars('should_the') . ' ' . vars('teach_award') . ' "' . $award['title'] . '" ' . vars('confirm_delete') . '</p>';

        $la_del = new Form();
        $la_del->initialize($this->url_lang . $this->file_url . 'Preise/loeschen/' . $request['get']['del'], 'deleted');
        $la_del->transact('Ja', $this->url_lang . $this->file_url);
        require_once($this->url_lang . 'templates/bottom.php');
    }

    public function activedeactiveTemplate($award, $request): void
    {
        $userdata = $this->userdata;
        require_once($this->url_lang . 'templates/top.php');
        echo content(87);
        echo '<h2>' . vars('activate_award') . '</h2>';
        echo '<p>' . vars('should_the') . ' ' . vars('teach_award') . ' "' . $award['title'] . '" ';
        if ($award['active'] == 1) {
            echo vars('deactivate');
        } else {
            echo vars('activate');
        }
        echo ' ' . vars('be_so') . '?</p>';

        $la_del = new Form();
        $la_del->initialize($this->url_lang . $this->file_url . 'Preise/aktivieren/' . $request['get']['act'], 'activated');
        $la_del->transact('Ja', $this->url_lang . $this->file_url);
        require_once($this->url_lang . 'templates/bottom.php');
    }
    public function editTemplate($award, $abschluss_type_options, $selected_abschluss, $request): void
    {
        $userdata = $this->userdata;
        require_once($this->url_lang . 'templates/top.php');
        echo content(87);
        echo '<h2>' . vars('edit_award') . '</h2>';

        $la_edit = new Form();
        $la_edit->initialize($this->url_lang . $this->file_url . 'Preise/bearbeiten/' . $request['get']['edit'], 'edited');
        $la_edit->input('title', $award['title']);
        $la_edit->textarea('description_de', $award['description_de'], null, 'col-sm-9', '8');
        $la_edit->textarea('description_en', $award['description_en'], null, 'col-sm-9', '8');
        $la_edit->checkbox('abschluss_art', $abschluss_type_options, $selected_abschluss);
        $la_edit->transact('Studienpreis bearbeiten', $this->url_lang . $this->file_url);
        require_once($this->url_lang . 'templates/bottom.php');
    }

    public function addTemplate($abschluss_type_options, $request): PolyForm
    {
        $award_form = new PolyForm();
        echo content(87);
        echo '<h2 style="margin-bottom: 30px;">'.vars('add_award').'</h2>';
        $award_form->initialize($this->url_lang . $this->file_url . 'Preise/neu/', 'add');

        // Title field
        $award_form->add(
            (new FormField('title'))
                ->setDefaultValue($request['post']['title'] ?? '')
                ->setRequired(true)
                ->setValidation(function ($value) {
                    if (empty($value)) {
                        return vars('enter_valid_title');
                    }
                    return 0;
                })
        );

        // Description fields (German and English)
        $award_form->add(
            (new TextArea('description_de', 8)) // Set 8 rows for the text area
            ->setDefaultValue($request['post']['description_de'] ?? '')
                //->setHelpText(vars('description_de')) // Use field name as help text
                ->setRequired(true)
                ->setSize('col-md-9')
        );

        $award_form->add(
            (new TextArea('description_en', 8)) // Set 8 rows for the text area
            ->setDefaultValue($request['post']['description_en'] ?? '')
                //->setHelpText(vars('description_en')) // Use field name as help text
                ->setRequired(true)
                ->setSize('col-md-9')
        );

        // Checkbox for thesis type
        $award_form->add(
            (new Checkbox('abschluss_art', $abschluss_type_options))
                ->setDefaultValueCheckBox((array) ($request['post']['abschluss_art'] ?? []))
                ->setRequired(true) // Make the checkbox required
                ->setValidation(function ($value) {
                    if (empty($value)) {
                        return 'Please select at least one thesis type.';
                    }
                    return 0;
                })
        );

        // Submit button and form transaction
        $award_form->transact(vars('add_study_award'), $this->url_lang . $this->file_url);
        return $award_form;
    }

    public function overview($get_round, $round_options, $preise_req): void
    {
        global $userdata;
        require_once($this->url_ftp . 'templates/top.php');
        echo content(87);

        echo '<p><a href="' . $this->url_lang . $this->file_url . 'Preise/neu/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('study_award') . '</a></p>';

        echo '<h2>' . vars('current_award') . '</h2>';

        $round_select = new Form();
        $round_select->switch_round($round_options, $get_round);

        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('award') . '</th><th>' . vars('noms') . '</th><th>Export</th><th>' . vars('actions') . '</th></tr></thead>';
        while ($preis = $preise_req->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $preis['title'] . '</td>';
            echo '<td>';
            if ($preis['nominations'] > 0) {
                echo '<a href="' . $this->url_lang . $this->file_url . 'Nominierungen/' . $get_round . '/' . $preis['id'] . '" role="button" class="btn btn-primary"><span class="glyphicon glyphicon-user" aria-hidden="true"></span> ' . $preis['nominations'] . ' ' . vars('students') . '</a>';
            } else {
                echo '-';
            }
            echo '</td>';
            echo '<td>';
            if ($preis['nominations'] > 0) {
                echo '<a href="' . $this->url_lang . $this->file_url . 'Export/' . $get_round . '/' . $preis['id'] . '" role="button" class="btn btn-primary"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> Export</a>';
            }
            echo '</td>';
            if ($preis['active'] == 1) {
                echo '<td><a href="' . $this->url_lang . $this->file_url . 'Preise/bearbeiten/' . $preis['id'] . '" role="button" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>';
                echo ' <a href="' . $this->url_lang . $this->file_url . 'Preise/aktivieren/' . $preis['id'] . '" role="button" class="btn btn-danger"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span> ' . vars('deactivate') . '</a></td>';
            } else {
                echo '<td><a href="' . $this->url_lang . $this->file_url . 'Preise/aktivieren/' . $preis['id'] . '" role="button" class="btn btn-success"><span class="glyphicon glyphicon-chevron-right" aria-hidden="true"></span> ' . vars('activate') . '</a>';
                echo ' <a href="' . $this->url_lang . $this->file_url . 'Preise/loeschen/' . $preis['id'] . '" role="button" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
            }
            echo '</tr>';
        }
        echo '</table>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    public function nomineeStudentDetails($preise, $request, $round, $nominee, $abschluss_type_options): void
    {
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');
        echo content(87);

        echo '<h2>' . vars('noms_for') . ' ' . $preise[$request['get']['a']]['title'] . ' im ' . $round[$request['get']['r']]['name'] . '</h2>';

        echo '<h3>' . vars('personal_data_std') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><td class="col-sm-3">' . vars('name') . '</td><td>' . $nominee['lastname'] . ', ' . $nominee['firstname'] . '</td></tr>';
        echo '<tr><td>' . vars('email') . '</td><td>' . $nominee['email'] . '</td></tr>';
        echo '<tr><td>' . vars('phone') . '</td><td>' . $nominee['phone'] . '</td></tr>';
        echo '<tr><td>' . vars('address') . '</td><td>' . $nominee['address'] . '</td></tr>';
        echo '</table>';

        echo '<h3>' . vars('nom_work') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><td class="col-sm-3">' . vars('title_thesis') . '</td><td>' . $nominee['thesis_title'] . '</td></tr>';
        echo '<tr><td>' . vars('thesis') . '</td><td><a href="' . $this->url_lang . 'Download/Studienpreis/Thesis/' . $nominee['id'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a></td></tr>';
        echo '<tr><td>' . vars('abschluss_art') . '</td><td>' . $abschluss_type_options[$nominee['type']] . '</td></tr>';
        echo '<tr><td>' . vars('thesis_summary') . '</td><td>' . $nominee['file_thesis_summary'] . '</td></tr>';
        echo '<tr><td>' . vars('grade') . '</td><td>' . $nominee['grade'] . '</td></tr>';
        echo '<tr><td>' . vars('abgabe') . '</td><td>' . date('d.m.Y', strtotime((string)$nominee['abgabe'])) . '</td></tr>';
        echo '<tr><td>' . vars('semester') . '</td><td>' . $nominee['semester'] . '</td></tr>';
        echo '</table>';

        echo '<h3>' . vars('nom') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><td class="col-sm-3">' . vars('begruendung') . '</td><td>' . $nominee['file_begruendung'] . '</td></tr>';
        echo '<tr><td>' . vars('student_situation') . '</td><td>' . $nominee['file_student_situation'] . '</td></tr>';
        echo '<tr><td>' . vars('nominator') . '</td><td>' . $nominee['nominator'] . '</td></tr>';
        echo '<tr><td>' . vars('chair') . '</td><td>' . $nominee['shortname'] . '</td></tr>';
        echo '</table>';

        echo '<p><a href="' . $this->url_lang . $this->file_url . 'Nominierungen/' . $request['get']['r'] . '/' . $request['get']['a'] . '" role="button" class="btn btn-primary">' . vars('back') . '</a>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    public function nominations($preise, $request, $round, $nominations_req): void
    {
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');
        echo content(87);

        echo '<h2>' . vars('noms_for') . ' ' . $preise[$request['get']['a']]['title'] . ' (' . $round[$request['get']['r']]['name'] . ')</h2>';

        echo '<table class="table table-striped">';
        echo '<thead><tr><th>Name</th><th>' . vars('work') . '</th><th>Note</th><th>' . vars('nominator') . '</th><th>Details</th></tr></thead>';

        while ($nomination = $nominations_req->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $nomination['lastname'] . ', ' . $nomination['firstname'] . '</td>';
            echo '<td>' . $nomination['thesis_title'] . '</td>';
            echo '<td>' . $nomination['grade'] . '</td>';
            echo '<td>' . $nomination['nominator'] . '</td>';
            echo '<td><a href="' . $this->url_lang . $this->file_url . 'Nominierungen/' . $request['get']['r'] . '/' . $request['get']['a'] . '/' . $nomination['id'] . '" role="button" class="btn btn-info"><span class="glyphicon glyphicon-expand" aria-hidden="true"></span>Details</a></td>';
            echo '</tr>';
        }

        echo '</table>';
        echo '<p><a href="' . $this->url_lang . $this->file_url . '" role="button" class="btn btn-secondary">' . vars('back') . '</a>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }
}
