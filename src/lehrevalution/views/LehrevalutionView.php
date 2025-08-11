<?php

namespace koinon\lehrevalution\views;

use DateInput;
use Form;
use FormField;
use Select;
use TextArea;
use TimeInput;
use DateTime;
use PolyForm;
use Checkbox;

class LehrevalutionView
{
    public string $url_lang;
    public string $file_url;
    /** @var array<mixed> */
    public array $userdata;

    public function __construct()
    {
        global $url_lang, $file_url, $userdata;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
    }

    public function deletSuccess(string $url_lang, string $file_url): void
    {
        $_SESSION['success'] = vars('success_event_del');
        redirect($url_lang . $file_url);
    }
    /**
     * @param array<int, string> $vl_type_options
     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     *
     */
    public function delete(mixed $eva_req, $vl_type_options, $url_lang, $file_url, $url_ftp): void
    {
        if (!($eva_req)) {
            $_SESSION['error'] = vars('eva_order_del');
            redirect($url_lang . $file_url);
        } else {
            $eva = $eva_req;
            $userdata = $this->userdata;
            require_once($url_ftp . 'templates/top.php');
            echo content(41);

            echo '<h2>' . vars('lehrevaluation_del') . '</h2>';
            echo '<p>' . vars('soll_veranstaltung') . ': <strong>"' . $eva['veranstaltung'] . ' (' . $vl_type_options[$eva['type']] . ' - ' . $eva['dozent_titel'] . ' ' . $eva['dozent_vorname'] . ' ' . $eva['dozent_name'] . ')"</strong> ' . vars('wircklich_geloescht') . '</p>';
            $del_form = new Form();
            $del_form->initialize($url_lang . $file_url . 'loeschen/' . $eva['id'], 'deleted');
            $del_form->transact(vars('delete'), $url_lang . $file_url);
            require_once($url_ftp . 'templates/bottom.php');
        }
    }

    public function noEvalRound(string $url_ftp): void
    {
        require_once($url_ftp . 'templates/top.php');
        echo vars('no_eval_round');
        require_once($url_ftp . 'templates/bottom.php');
    }
    /**

     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     * @param array<string, mixed> $request
     *
     */
    public function evalRound($url_ftp, $url_lang, $file_url, mixed $courselist, $request): PolyForm
    {
        $userdata = $this->userdata;
        require_once($url_ftp . 'templates/top.php');
        echo content(41);

        $import_form2 = new PolyForm();
        $import_form2->initialize($url_lang . $file_url, 'import', 'submit');
        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>#</th><th>' . vars('lecture') . '</th><th>' . vars('type') . '</th><th>' . vars('lecturer') . '</th></tr></thead>';
        echo '<tbody>';
        foreach ($courselist as $id => $vl) {
            echo '<tr>';
            echo '<td></td>';
            echo '<td>' . $vl['coursename'] . '</td>';
            echo '<td>' . $vl['type_TO'] . '</td>';
            echo '<td>';
            foreach ($vl['person'] as $pid => $lecturer) {
                echo $lecturer['contact_title'] . ' ' . $lecturer['contact_given'] . ' ' . $lecturer['contact_family'] . '<br />';
            }
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';
        $import_form2->input_hidden('round', $request['db']['round']);
        $import_form2->transact('Import', $url_lang . $file_url);

        require_once($url_ftp . 'templates/bottom.php');
        return $import_form2;
    }
    /**
     * @param PolyForm $edit_form
     * @param array<string, mixed> $formConfig
     * @param array<int, string> $vl_type_options
     * @param array<int, array{
     *        id: int,
     *        name: string,
     *        sorted_name: string,
     *        timelimit: int,
     *        individual_times: bool,
     *        eva_start: DateTime,
     *        eva_end: DateTime,
     *    }> $prop_round
     * @param array<string, mixed> $eva
     * @param string $url_lang
     * @param string $file_url
     * @param array<string, mixed> $request
     * @return PolyForm
     */
    //public function edit($repair, $vl_type_options, $prop_round, $eva, $eva_id, $url_ftp, $url_lang, $file_url, $request): void
    public function edit($edit_form, $formConfig, $vl_type_options, $prop_round, $eva, $url_lang, $file_url, $request): PolyForm
    {
        global $js_optional_section, $config;
        $userdata = $this->userdata;

        echo content(41);
        echo '<h2>' . vars('evaluation') . '</h2>';

        $date_eval = !empty($eva['evaluation_time']) ? new DateTime($eva['evaluation_time']) : new DateTime();

        echo '<h3>' . vars('veranstaltung') . '</h3>';
        $edit_form->add((new FormField('veranstaltung'))
            ->setDefaultValue($eva['veranstaltung'])
            ->setRequired(true));

        if ($eva['imported']) {
            $edit_form->add((new FormField('tumonlinelv'))->setDefaultValue($eva['tumonlinelv'])->setReadonly(true));
        } else {
            $edit_form->add((new FormField('tumonlinelv'))->setDefaultValue($eva['tumonlinelv'])->setRequired(true));
        }

        echo content(39);
        $edit_form->add((new Select('vl_type', $vl_type_options))
            ->setDefaultValue($eva['type'])
            ->setRequired(true));

        $edit_form->add((new TextArea('comment'))
            ->setDefaultValue($eva['comment'])
            ->setHelpText(vars('eva_comment')));

        $config['js'] .= $js_optional_section;
        $evalution_confirm_value = null;
        if (isset($request['post']['edited'])) {
            $evalution_confirm_value = $_POST['fixed_places'] ?? '';
        } elseif (!empty($eva['fixed_places_enabled'])) {
            $evalution_confirm_value = 'fixed_places';
        }

        $edit_form->optional_checkbox(
            "fixed_places",
            [
            (new FormField("fixed_places_number"))
                ->setValidation($formConfig['fixed_places_validation'])
                ->setHelpText(vars('fixed_places_number_help'))
                ->setDefaultValue($eva['fixed_places_number'] ?? '')
        ],
            ["fixed_places" => vars("fixed_places_checkbox_help")],
            $evalution_confirm_value,
            "fixed_places",
        );
        echo content(129);



        // Dozent 1
        echo '<h3>' . vars('dozent') . '</h3>';
        $edit_form->add(
            (new FormField('dozent_mail'))
                ->setDefaultValue($request['db']['dozent_mail'] ?? $eva['dozent_mail'] ?? '')
                ->setRequired(true)
                ->setValidation(fn ($value) => get_tum_credentials($value) ? 0 : vars('enter_valid_email'))
        );

        $main_mail = $request['db']['dozent_mail'] ?? $eva['dozent_mail'] ?? '';
        $dozent = get_tum_credentials($main_mail);

        if (!empty($dozent['firstname'])) {
            $dozent_string = $dozent['title'] . ' ' . $dozent['lastname'] . ', ' . $dozent['firstname'] . ' <i>(' . vars('auto_update') . ')</i>';
            $edit_form->input_fixed(vars('name'), $dozent_string);
        }

        // Dozent 2 to 5
        for ($i = 2; $i <= 5; $i++) {
            echo '<h3>' . vars("dozent" . ($i - 1)) . ' (' . vars('optional') . ')</h3>';
            $field = "dozent{$i}_mail";

            $edit_form->add((new FormField($field))
                ->setDefaultValue($eva[$field] ?? '')
                ->setRequired(false)
                ->setValidation($formConfig['dozent_optional_validation']));

            if (!empty($eva["dozent{$i}_name"])) {
                $dozent_string = $eva["dozent{$i}_titel"] . ' ' . $eva["dozent{$i}_name"] . ', ' . $eva["dozent{$i}_vorname"] . ' <i>(' . vars('auto_update') . ')</i>';
                $edit_form->input_fixed(vars('name'), $dozent_string);
            }
        }

        // Evaluation timeframe
        echo '<h3>' . vars('eva_timeframe') . '</h3>';
        echo '<p>' . $prop_round[$eva['round_id']]['eva_start']->format('d.m.Y') . ' - ' . $prop_round[$eva['round_id']]['eva_end']->format('d.m.Y') . '</p>';

        if ($prop_round[$eva['round_id']]['individual_times']) {
            $edit_form->add((new DateInput('evaluation_date'))
                ->setDefaultValue($date_eval->format('d.m.Y'))
                ->setValidation($formConfig['date_time_validation'])
                ->setRequired(true));


            $edit_form->add((new TimeInput('evaluation_time'))
                ->setDefaultValue($date_eval->format('H:i'))
                ->setRequired(true));
        }


        $checkbox_value = 'evaluation_data_control';

        if (isset($request['post']['edited'])) {
            $checkbox_value = $request['post']['evaluation_data_control'] ??  "";
        }
        $edit_form->add(
            (new Checkbox('evaluation_data_confirmed', ['evaluation_data_control' => vars('evaluation_data_confirmed')]))
                ->setDefaultValue($checkbox_value)
                ->setRequired(true)
                ->setValidation(fn ($value) => ($value == 'evaluation_data_control' ? 0 : vars('evaluation_data_confirmed')))
                ->setTitle('')
        );



        $edit_form->transact(vars('save'), $url_lang . $file_url);
        return $edit_form;
    }
    /**
     * @param array<int, array{
     *        id: int,
     *        name: string,
     *        sorted_name: string,
     *        timelimit: int,
     *        individual_times: bool,
     *        eva_start: DateTime,
     *        eva_end: DateTime,
     *    }> $prop_round
     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     *
     */
    public function applyEvalRound($prop_round, $url_ftp, $url_lang, $file_url): void
    {
        $userdata = $this->userdata;
        require_once($url_ftp . 'templates/top.php');

        echo content(41);
        echo '<h2>' . vars('eva_req') . '</h2>';

        echo '<hr>';
        echo '<strong>' . vars('select_ev_round') . '</strong>';

        echo '<div class="list-group">';
        foreach ($prop_round as $prop) {
            echo '<a class="list-group-item" href="' . $url_lang . $file_url . 'bearbeiten/?r=' . $prop['id'] . '">';
            echo '<h4 class="list-group-item-heading">' . $prop['name'] . '</h4>';
            echo '<p class="list-group-item-text">' . vars('frist') . ': ' . date('d.m.Y H:i', $prop['timelimit']) . '</p>';
            echo '</a>';
        }
        echo '</div>';


        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param mixed $req_eva
     * @param int $time
     * @param array<int, string> $vl_type_options
     * @param mixed $round
     * @param mixed $evaround
     * @param mixed $get_round
     * @param string $url_ftp
     * @param string $url_lang
     * @param string $file_url
     * @return void
     *
     */
    public function overview(mixed $req_eva, int $time, array $vl_type_options, mixed $round, mixed $evaround, mixed $get_round, string$url_ftp, string$url_lang, string $file_url): void
    {
        $userdata = $this->userdata;
        require_once($url_ftp . 'templates/top.php');

        echo content(41);

        echo '<h2>Semester</h2>';
        $round_select = new Form();
        $round_select->switch_round($round, $get_round);

        echo '<p><a href="' . $url_lang . $file_url . 'bearbeiten/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('request_eva') . '</a></p>';

        echo '<h3>' . vars('reg_events') . '</h3>';

        if (count($req_eva) > 0) {
            echo '<table class="table table-striped">';
            echo '<thead>';
            echo '<tr><th>LV-Number</th><th>' . vars('lecture') . '</th><th>' . vars('type') . '</th><th>' . vars('lecturer') . '</th><th class="col-3">' . vars('action') . '</th></tr>';
            echo '</thead>';
            echo '<tbody>';
            foreach ($req_eva as $eva) {
                echo '<tr>';
                echo '<td>' . $eva['tumonlinelv']. '</td>';
                echo '<td>' . $eva['veranstaltung'] . '</td>';
                echo '<td>' . $vl_type_options[$eva['type']] . '</td>';

                echo '<td>';

                $lecturers = [];

                for ($i = 0; $i <= 5; $i++) {
                    $prefix = $i === 0 ? 'dozent' : "dozent{$i}";

                    $title    = $eva["{$prefix}_titel"]    ?? '';
                    $first    = $eva["{$prefix}_vorname"]  ?? '';
                    $last     = $eva["{$prefix}_name"]     ?? '';

                    if (trim($first . $last) !== '') {
                        $fullName = trim("{$title} {$first} {$last}");
                        $lecturers[] = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
                    }
                }

                echo implode('<br>', $lecturers);

                echo '</td>';

                //                echo '<td>' . $eva['dozent_titel'] . ' ' . $eva['dozent_vorname'] . ' ' . $eva['dozent_name'] . '</td>';
                echo '<td>';
                if ($evaround[$get_round]['timelimit'] > $time) {
                    echo '<a href="' . $url_lang . $file_url . 'bearbeiten/' . $eva['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span>' . ' ' . vars('check_and_edit') . '</a> ';
                    #if($eva['imported']!=1) {
                    echo '<a href="' . $url_lang . $file_url . 'loeschen/' . $eva['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span>' . ' ' . vars('delete') . '</a>';
                    #}
                }
                echo '</td>';
                echo '</tr>';
            }
            echo '</tbody>';
            echo '</table>';
        } else {
            echo '<p>' . vars('no_event') . '</p>';
        }
        require_once($url_ftp . 'templates/bottom.php');
    }
}
