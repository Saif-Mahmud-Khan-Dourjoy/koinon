<?php

namespace App\views\studienpreise;

use DateInput;
use Form;
use FormField;
use MultiCheckbox;
use PdfFileInput;
use Select;
use TextArea;

class StudienPreiseView
{
    public function render($url_lang, $file_url, $nominierungen, $preise, $round, $get_round): void
    {
        global $request;
        echo content(77);

        echo '<h2>' . vars('nom_reg') . '</h2>';
        /* SWITCH ANTRAGSRUNDE */
        $round_select = new Form();
        $round_select->switch_round($round, $get_round);
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th scope="col">Student</th><th scope="col">' . vars('award') . '</th><th scope="col">' . vars('nominator') . '</th><th scope="col">' . vars('action') . '</th></tr></thead>';
        echo '<tbody>';

        if ($nominierungen->num_rows > 0) {
            while ($nominierung = $nominierungen->fetch_assoc()) {
                echo '<tr><td>' . $nominierung['lastname'] . ', ' . $nominierung['firstname'] . '</td><td>' . $nominierung['title'] . '</td><td>' . $nominierung['nominator'] . '</td>';
                echo '<td><a href="' . $url_lang . $file_url . 'bearbeiten/' . $nominierung['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> <a href="' . $url_lang . $file_url . 'loeschen/' . $nominierung['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td></tr>';
            }
        } else {
            echo '<tr><td colspan="4"><p>' . vars('no_nom_reg') . '.</p></td></tr>';
        }

        echo '</tbody></table></div>';

        $collapse = 1;
        echo '<h2>' . vars('current_award') . '</h2>';
        echo '<div class="accordion" id="accordionExample">';
        foreach ($preise as $preis) {
            echo '<div class="accordion-item">';
            echo '<h2 class="accordion-header" id="heading' . $collapse . '">';
            echo '<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse' . $collapse . '" aria-expanded="true" aria-controls="collapse' . $collapse . '">';
            echo $preis['title'];
            echo '</button></h2>';
            echo '<div id="collapse' . $collapse . '" class="accordion-collapse collapse" aria-labelledby="heading' . $collapse . '" data-bs-parent="#accordionExample">';
            echo '<div class="accordion-body">' . $preis['description_' . $request['db']['language']];
            echo '<p class="mt-2"><a href="' . $url_lang . $file_url . 'Nominierung/" role="button" class="btn btn-primary"><span class="glyphicon glyphicon-plus"></span> ' . vars('nom_std') . '</a></p></div></div>';
            echo '</div>';
            $collapse++;
        }
        echo '</div>';

        echo '<p class="mt-2"><a href="' . $url_lang . $file_url . 'Nominierung/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus"></span> ' . vars('nom_std') . '</a></p>';

    }

    public function renderDelete($url_lang, $file_url, $this_lp): void
    {
        global $request;
        echo '<h2>'.vars('delete_preis_candidate').'</h2>';
        echo '<p>'.$this_lp['lastname'].', '.$this_lp['firstname'].'</p>';
        $sqk_del = new Form();
        $sqk_del->initialize($url_lang.$file_url.'/loeschen/'.$request['get']['delete'], 'deleted');
        $sqk_del->transact(vars('delete'), $url_lang.$file_url);
    }

    public function renderNomination($url_lang, $file_url, $prop_round, $round, $nomination_form, $preise_select, $abschluss_type_options, $organisation_name, $request, $preise)
    {
        global $request;
        echo content(77);
        echo '<h2>'.vars('nom_in').' - '.$prop_round[$round]['name'].'</h2>';

        $nomination_form->initialize($url_lang . $file_url . 'Nominierung/' . $round, 'submitted', 'post', 'multipart/form-data');

        echo '<h3>'.vars('personal_data_std').'</h3>';
        $nomination_form->add(
            (new FormField('nachname'))
                ->setDefaultValue($request['post']['nachname'] ?? '')
                ->setRequired()
        );
        $nomination_form->add(
            (new FormField('vorname'))
                ->setDefaultValue($request['post']['vorname'] ?? '')
                ->setRequired()
        );
        $validate_mail = function ($value) {
            // First Check the default email validation
            if (!valid_email($value)) {
                return vars('valid_email');
            }
            // Then apply the TUM-specific validation
            if (preg_match("/\A\S{1,193}@((\w*\.)?tum\.de|mytum\.de)\Z/", (string) $value)) {
                return 0;
            }
            return vars('error_tum_email_invalid_ansprechpartner');
        };

        $nomination_form->add(
            (new FormField('email'))
                ->setDefaultValue($request['post']['email'] ?? '')
                ->setRequired()
                ->setValidation($validate_mail)
        );

        $nomination_form->add(
            (new FormField('phone'))
                ->setDefaultValue($request['post']['phone'] ?? '')
                ->setRequired()
        );
        $nomination_form->add(
            (new FormField('address'))
                ->setDefaultValue($request['post']['address'] ?? '')
                ->setRequired()
        );

        echo '<h3>'.vars('nom_award').'</h3>';

        $awards_select_value = isset($request['post']['awards_select']) ? (array)$request['post']['awards_select'] : [];
        $nomination_form->add(
            (new MultiCheckbox('awards_select', $preise_select))
                ->setDefaultValue($awards_select_value)
                ->setRequired()
        );
        echo '<h3>'.vars('nom_work').'</h3>';

        $nomination_form->add(
            (new FormField('title_thesis'))
                ->setDefaultValue($request['post']['title_thesis'] ?? '')
                ->setRequired()
        );

        $nomination_form->add(
            (new Select('abschluss_art', $abschluss_type_options))
                ->setDefaultValue($request['post']['abschluss_art'] ?? '')
                ->setRequired()
                ->setValidation(function ($value) use ($preise) {
                    global $request;
                    if (isset($request['post']['awards_select'])) {
                        foreach ($request['post']['awards_select'] as $id) {
                            $type_av = explode(',', (string)$preise[$id]['abschluss_type']);
                            if (!in_array($value, $type_av)) {
                                return vars('valid_abschluss_art');
                            }
                        }
                    }
                    return 0;
                })
        );

        $nomination_form->add(
            (new PdfFileInput('thesis', 50))
                ->setHelpText('Format: PDF, max. 50 MB')
                ->setRequired()
        );

        $nomination_form->add(
            (new TextArea('thesis_summary', 10)) // Set 10 rows for the text area
            ->setDefaultValue($request['post']['thesis_summary'] ?? '')
                ->setRequired()
        );

        $nomination_form->add(
            (new FormField('grade'))
                ->setDefaultValue($request['post']['grade'] ?? '')
                ->setRequired()
                ->setValidation(function ($value) {
                    if (!is_numeric($value)) {
                        return vars('valid_grade');
                    }
                    return 0;
                })
        );

        $nomination_form->add(
            (new DateInput('abgabe'))
                ->setDefaultValue($request['post']['abgabe'] ?? '')
                ->setRequired()
        );

        $nomination_form->add(
            (new FormField('semester'))
                ->setDefaultValue($request['post']['semester'] ?? '')
                ->setRequired()
                ->setValidation(function ($value) {
                    if (!is_numeric($value)) {
                        return vars('valid_semester');
                    }
                    return 0;
                })
        );


        echo '<h3>'.vars('nom').'</h3>';

        $nomination_form->add(
            (new TextArea('begruendung', 8)) // Set 8 rows for the text area
            ->setDefaultValue($request['post']['begruendung'] ?? '')
                ->setHelpText(vars('Award justification hint'))
                ->setRequired()
        );

        $nomination_form->add(
            (new TextArea('student_situation', 6)) // Set 6 rows for the text area
            ->setDefaultValue($request['post']['student_situation'] ?? '')
                ->setHelpText('optional')
                ->setRequired(false)
        );

        $nomination_form->add(
            (new FormField('nominator'))
                ->setDefaultValue($request['post']['nominator'] ?? '')
                ->setRequired()
        );

        $nomination_form->input_fixed(vars('lehrstuhl'), $organisation_name);

        $nomination_form->transact(vars('nom_std'), $url_lang . $file_url);

        return $nomination_form;
    }

    public function renderNoRoundForNomination($url_lang, $file_url, $prop_round): void
    {
        echo content(77);
        echo '<h2>'.vars('nom_std').'</h2>';

        echo '<hr>';
        echo '<p>'.vars('nominate_student').'</p>';
        echo '<div class="list-group">';
        foreach ($prop_round as $prop) {
            echo '<a class="list-group-item" href="'.$url_lang.$file_url.'Nominierung/'.$prop['id'].'">';
            echo '<h4 class="list-group-item-heading">'.$prop['name'].'</h4>';
            echo '<p class="list-group-item-text">'.vars('frist').': '.date('d.m.Y H:i', $prop['timelimit']).' '.vars('time').'</p>';
            echo '</a>';
        }
        echo '</div>';
    }

    public function renderEdit($url_lang, $file_url, $prop_round, $this_lp, $preis_nominierung, $awards_selected, $preise_select, $abschluss_type_options, $preise, $date_abgabe, $organisation_name)
    {
        global $request;
        echo '<h2>'.vars('nom_in').' ' . $prop_round[$this_lp['round_id']]['name'] . '</h2>';
        echo content(77);
        $preis_nominierung->initialize($url_lang . $file_url . 'bearbeiten/' . $request['db']['edit'], 'submitted', 'post');
        echo '<h3>'.vars('personal_data_std').'</h3>';

        $preis_nominierung->add(
            (new FormField('nachname'))
                ->setDefaultValue($request['post']['nachname'] ?? $this_lp['lastname'])
                ->setRequired()
        );
        $preis_nominierung->add(
            (new FormField('vorname'))
                ->setDefaultValue($request['post']['vorname'] ?? $this_lp['firstname'])
                ->setRequired()
        );
        $validate_mail = function ($value) {
            // First Check the default email validation
            if (!valid_email($value)) {
                return vars('valid_email');
            }
            // Then apply the TUM-specific validation
            if (preg_match("/\A\S{1,193}@((\w*\.)?tum\.de|mytum\.de)\Z/", (string) $value)) {
                return 0;
            }
            return vars('error_tum_email_invalid_ansprechpartner');
        };

        $preis_nominierung->add(
            (new FormField('email'))
                ->setDefaultValue($request['post']['email'] ?? $this_lp['email'])
                ->setRequired()
                ->setValidation($validate_mail)
        );

        $preis_nominierung->add(
            (new FormField('phone'))
                ->setDefaultValue($request['post']['phone'] ?? $this_lp['phone'])
                ->setRequired()
        );
        $preis_nominierung->add(
            (new FormField('address'))
                ->setDefaultValue($request['post']['address'] ?? $this_lp['address'])
                ->setRequired()
        );

        echo '<h3>'.vars('nom_award').'</h3>';
        if ($_SERVER['REQUEST_METHOD'] == "POST") {
            $awards_select_value = isset($request['post']['awards_select'])
                ? (array) $request['post']['awards_select']
                : [];
        } else {
            $awards_select_value = $awards_selected;
        }
        $preis_nominierung->add(
            (new MultiCheckbox('awards_select', $preise_select))
                ->setDefaultValue($awards_select_value)
                ->setRequired()
        );
        echo '<h3>'.vars('nom_work').'</h3>';

        $preis_nominierung->add(
            (new FormField('title_thesis'))
                ->setDefaultValue($request['post']['title_thesis'] ?? $this_lp['thesis_title'])
                ->setRequired()
        );
        $preis_nominierung->add(
            (new Select('abschluss_art', $abschluss_type_options))
                ->setDefaultValue($request['post']['abschluss_art'] ?? $this_lp['type'])
                ->setRequired()
                ->setValidation(function ($value) use ($preise) {
                    global $request;
                    if (isset($request['post']['awards_select'])) {
                        foreach ($request['post']['awards_select'] as $id) {
                            $type_av = explode(',', (string)$preise[$id]['abschluss_type']);
                            if (!in_array($value, $type_av)) {
                                return vars('valid_abschluss_art');
                            }
                        }
                    }
                    return 0;
                })
        );

        $preis_nominierung->add(
            (new TextArea('thesis_summary', 10)) // Set 10 rows for the text area
            ->setDefaultValue($request['post']['thesis_summary'] ?? $this_lp['file_thesis_summary'])
                ->setRequired()
        );

        $preis_nominierung->add(
            (new FormField('grade'))
                ->setDefaultValue($request['post']['grade'] ?? $this_lp['grade'])
                ->setRequired()
                ->setValidation(function ($value) {
                    if (!is_numeric($value)) {
                        return vars('valid_grade');
                    }
                    return 0;
                })
        );

        $preis_nominierung->add(
            (new DateInput('abgabe'))
                ->setDefaultValue($request['post']['abgabe'] ?? $date_abgabe->format('d.m.Y'))
                ->setRequired()
        );

        $preis_nominierung->add(
            (new FormField('semester'))
                ->setDefaultValue($request['post']['semester'] ?? $this_lp['semester'])
                ->setRequired()
                ->setValidation(function ($value) {
                    if (!is_numeric($value)) {
                        return vars('valid_semester');
                    }
                    return 0;
                })
        );


        echo '<h3>'.vars('nom').'</h3>';

        $preis_nominierung->add(
            (new TextArea('begruendung', 8)) // Set 8 rows for the text area
            ->setDefaultValue($request['post']['begruendung'] ?? $this_lp['file_begruendung'])
                ->setHelpText(vars('Award justification hint'))
                ->setRequired()
        );

        $preis_nominierung->add(
            (new TextArea('student_situation', 6)) // Set 6 rows for the text area
            ->setDefaultValue($request['post']['student_situation'] ?? $this_lp['file_student_situation'])
                ->setHelpText('optional')
        );

        $preis_nominierung->add(
            (new FormField('nominator'))
                ->setDefaultValue($request['post']['nominator'] ?? $this_lp['nominator'])
                ->setRequired()
        );

        $preis_nominierung->input_fixed(vars('lehrstuhl'), $organisation_name);

        $preis_nominierung->transact(vars('nom_std'), $url_lang . $file_url);

        return $preis_nominierung;
    }
}
