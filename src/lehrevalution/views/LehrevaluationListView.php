<?php

namespace koinon\lehrevalution\views;

use Form;
use DateTime;
use InputValidation;
use PolyForm;
use Select;
use TextArea;
use TimeInput;
use DateInput;
use FormField;
use Checkbox;

class LehrevaluationListView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    /**
     * @var array<string, int|string|null>
     */
    public array $userdata;

    public function __construct()
    {
        global $url_lang, $file_url, $url_ftp, $userdata;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
    }

    /**
     * @param array<string,float|int|string|null> $evaluationDetails
     * @param string $deleteUrl
     * @return PolyForm
     */
    public function deleteConfirmation(array $evaluationDetails, string $deleteUrl): PolyForm
    {
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');

        echo '<h2>' . vars('Evaluation round - Settings') . '</h2>';
        echo '<h3>' . vars('delete') . '</h3>';

        $delForm = new PolyForm();
        $delForm->initialize($deleteUrl, 'submit');
        $delForm->input_fixed(vars('veranstaltung'), $evaluationDetails['veranstaltung']);
        $delForm->input_fixed(vars('dozent_titel'), $evaluationDetails['dozent_titel']);
        $delForm->input_fixed(vars('dozent_name'), $evaluationDetails['dozent_name']);
        $delForm->input_fixed(vars('dozent_vorname'), $evaluationDetails['dozent_vorname']);
        $delForm->input_fixed(vars('eval_round'), $evaluationDetails['eval_round']);
        $delForm->input_fixed(vars('official_id'), $evaluationDetails['official_id']);
        $delForm->input_fixed(vars('evaluation_time'), $evaluationDetails['evaluation_time']);
        $delForm->transact(vars('delete'), $this->url_lang . $this->file_url);

        require_once($this->url_ftp . 'templates/bottom.php');

        return $delForm;
    }

    /**
     * @param string $show
     * @param array<int|string, int|string> $checkbox_array
     * @return void
     */
    public function overviewTop(string $show, array $checkbox_array): void
    {
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');

        echo '<h1>' . vars('school_over') . '</h1>';
        echo '<p>' . vars('eval_description') . '</p>';

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link';
        if ($show == 'current') {
            echo ' active';
        }
        echo '" href="' . $this->url_lang . $this->file_url . '?show=current">' . vars('evaluation_list') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($show == 'backend') {
            echo ' active';
        }
        echo '" href="' . $this->url_lang . $this->file_url . '?show=backend">' . vars('edits') . '</a></li>';
        echo '</ul>';

        echo '<p></p>';

        /**
         * REQUIRED
         * officialID (incremental)
         * active = 1
         * round_id (taken from evaluation_round)
         * veranstaltung = courseName
         * type = type of event
         * type_TO (same as type)
         * internal_unique = roundid_tumonlinelv_type
         * lehrstuhlid = lrz in database umonlinelv = courseCode"lehrstuhl"
         * dozent_to = contactid
         * dozenttitel
         * dozentvorname
         * dozentnachname
         * dozentmail
         */
        //instead of DE "Evaluationsrunde" / EN "Evaluation Round" use the already existing DE "Antragsrunde" / EN "Application Round".


        //Style for filter button (dropdown content)
        echo '<style>
          .dropdown {
                position: relative;
                display: inline-block;
           }

          .dropdown-content {
                display: none;
                position: absolute;
                background-color: #f9f9f9;
                min-width: 400px;
                box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
                padding: 12px 16px;
                z-index: 1;
          }

          .dropdown:hover .dropdown-content {
                display: block;
          }
          </style>';

        echo '<div class="dropdown">';

        //Instead of Var DE/EN "Filters" use DE "Spalten" / EN "Columns" ;
        echo '<p><a class="btn btn-primary" role="button"><span class="glyphicon glyphicon-arrow-down" aria-hidden="true"></span><span style="margin-left: 10px;">' . vars('columns') . '</span></a></p>';

        //instead of DE "Evaluationsrunde" / EN "Evaluation Round" use the already existing DE "Antragsrunde" / EN "Application Round".

        //edited
        echo '<div class="dropdown-content">';

        $import_form2 = new Form();
        $import_form2->initialize($this->url_lang . $this->file_url, 'filter_apply');
        $import_form2->checkbox('Filters', $checkbox_array);
        $import_form2->transact('Apply');

        echo '</div>';
        echo '</div>';

        // Default view of Evaluation List tab
        echo '<table class="table table-striped sortableTable">';
        $table_headers = ['text', 'text', 'text', 'text', 'text', 'dates', 'text', 'text'];
        tableSorter($table_headers);

    }

    /**
     *  @param array<string, array<string,string|scalar|null>> $request
     * @param array<int, array<string, float|int|string|null>> $req_ab
     * @param array<int|string, string> $checkbox_array
     * @param array<int|string, string> $database_array
     * @return void
     * @throws \DateMalformedStringException
     */
    public function filterCurrentOverview(array $request, array $req_ab, array $checkbox_array, array $database_array): void
    {

        $num_of_columns = 0;
        echo '<thead><tr>';
        /** @var array<int|string, string> $filters */
        $filters = $request['db']['Filters'] ?? [];

        foreach ($filters as $key) {
            echo '<th>' . $checkbox_array[$key] . '</th>';
            $num_of_columns++;
        }

        echo '</tr></thead>';

        if (count($req_ab) == 0) {
            echo '<tr><td colspan="' . $num_of_columns . '">No data to be shown</td></tr>';
        } else {
            foreach ($req_ab as $ab) {
                echo '<tr>';
                foreach ($filters as $key) {

                    if ($key == 3) {
                        if ($ab['dozent_titel'] != '') {
                            echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
                        } else {
                            echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
                        }
                    } elseif ($key == 4) {
                        if (trim((string)$ab[$database_array[$key]], " ") == "") {
                            echo '<td>N</td>';
                        } else {
                            echo '<td>Y</td>';
                        }
                    } elseif ($key == 6) {
                        if ($ab[$database_array[$key]] == 1) {
                            echo '<td>Active</td>';
                        } else {
                            echo '<td>Not Active</td>';
                        }

                    } elseif ($key == 7) {
                        if ($ab['dozent_titel'] != '') {
                            echo '<td>' . $ab['dozent_vorname'] . ', ' . $ab['dozent_name'] . '</td>';
                        } else {
                            echo '<td>' . $ab['dozent_vorname'] . ', ' . $ab['dozent_name'] . '</td>';
                        }
                    } elseif ($key == 8) {

                        $date = new DateTime((string)$ab['evaluation_time']);
                        echo '<td>' . ((int)$ab['timestamp'] ? $date->format("d.m.Y H:i:s") : '-') . '</td>';
                    } else {
                        echo '<td>' . $ab[$database_array[$key]] . '</td>';
                    }
                }
                echo '<td class="col-2">
                            <a href="' . $this->url_lang . $this->file_url . '?edit=' . $ab['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>
                            <a href="' . $this->url_lang . $this->file_url . '?del=' . $ab['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>
                         </td>';
                echo '</tr>';
            }
        }
        echo '</table>';

    }

    /**
     * @param array<int, array<string, float|int|string|null>> $req_ab
     * @param array<int, string> $checkbox_array
     * @return void
     */
    public function currentOverview(array $req_ab, array $checkbox_array): void
    {
        echo '<thead><tr>';
        echo '<th class ="sortable">' . $checkbox_array[0] . '</th>'; // First column (not sortable)
        echo '<th class ="sortable">' . $checkbox_array[1] . '</th>';
        echo '<th class ="sortable">' . $checkbox_array[2] . '</th>'; // Third column
        echo '<th class="sortable">' . $checkbox_array[3] . '</th>'; // Fourth column
        echo '<th class="sortable">' . $checkbox_array[4] . '</th>'; // Fifth column
        echo '<th class="sortable">' . $checkbox_array[5] . '</th>'; // Sixth column
        echo '<th class="sortable">' . $checkbox_array[6] . '</th>'; // Seventh column
        echo '<th class="sortable">' . $checkbox_array[9] . '</th>'; // Eighth column
        echo '<th class="sortable">' . $checkbox_array[10] . '</th>'; //ninth column
        echo '<th class="sortable">' . $checkbox_array[11] . '</th>'; //tenth column
        echo '<th class="sortable">' . $checkbox_array[12] . '</th>'; //eleventh column



        echo '<th class="col-2">' . vars('actions') . '</th>'; // Actions column
        echo '<th>.</th>';
        echo '<th>.</th>';
        echo '</tr></thead>';


        if (count($req_ab) == 0) {
            echo '<tr><td colspan="8">' . 'No data to be shown' . '</td></tr>';
        } else {
            foreach ($req_ab as $ab) {
                echo '<tr>';

                echo '<td>' . $ab['official_id'] . '</td>' . '<td>' . $ab['veranstaltung'] . '</td>';


                echo '<td>' . $ab['eval_round'] . '</td>';
                if ($ab['dozent_titel'] != '') {
                    echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
                } else {
                    echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
                }

                if (trim((string)$ab['dozent2_name'], " ") == "") {
                    echo '<td>N</td>';
                } else {
                    echo '<td>Y</td>';
                }

                $hasIndividual = (int) ($ab['individual_times'] ?? 0);

                if ($hasIndividual === 1 && !empty($ab['evaluation_time'])) {
                    $formatted = $this->formatDateTime($ab['evaluation_time']);

                    $timestamp = strtotime($formatted);
                    if ($timestamp !== false) {
                        $datePart = date('d.m.Y', $timestamp);
                        $timePart = date('H:i', $timestamp);

                        echo '<td>' . $datePart . '<br>' . $timePart . '</td>';
                    } else {
                        echo '<td>-</td>';
                    }
                } else {
                    echo '<td>-</td>';
                }
                //edited
                if ($ab['active'] == 1) {
                    echo '<td>Active</td>';
                } else {
                    echo '<td>Not Active</td>';
                }
                echo '<td>' . $ab['fixed_places_enabled'] . '</td>';
                echo '<td>' . $ab['fixed_places_number'] . '</td>';
                echo '<td>' . $ab['evaluation_data_confirmed'] . '</td>';


                echo '<td>' . (!empty($ab['lehrstuhl_name']) ? html_entity_decode((string)$ab['lehrstuhl_name'], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '-') . '</td>';
                echo '<td>
                <a href="' . $this->url_lang . $this->file_url . '?edit=' . $ab['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>
                <a href="' . $this->url_lang . $this->file_url . '?del=' . $ab['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a>
              </td>';
                echo '</tr>';
            }
        }
        echo '</table>';
    }

    /**
     * @param array<string, array<string,string|scalar|null>> $request
     * @param array<int, array<string, float|int|string|null>> $req_ab
     * @param array<int, string> $checkbox_array
     * @param array<int, string> $database_array
     * @return void
     */
    public function filterBackendOverview(array $request, array $req_ab, array $checkbox_array, array $database_array): void
    {
        $num_of_columns = 0;
        echo '<thead><tr>';
        /** @var array<int|string, string> $filters */
        $filters = $request['db']['Filters'] ?? [];

        foreach ($filters as $key) {
            echo '<th>' . $checkbox_array[$key] . '</th>';
            $num_of_columns++;
        }
        echo '</tr></thead>';

        if (count($req_ab) == 0) {
            echo '<tr><td colspan="' . $num_of_columns . '">No data to be shown</td></tr>';
        } else {
            foreach ($req_ab as $ab) {
                echo '<tr>';

                foreach ($filters as $key) {

                    if ($key == 3) {
                        if ($ab['dozent_titel'] != '') {
                            echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
                        } else {
                            echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
                        }
                    } elseif ($key == 4) {
                        if (trim((string)$ab[$database_array[$key]], " ") == "") {
                            echo '<td>N</td>';
                        } else {
                            echo '<td>Y</td>';
                        }
                    } elseif ($key == 6) {
                        if ($ab[$database_array[$key]] == 1) {
                            echo '<td>Active</td>';
                        } else {
                            echo '<td>Not Active</td>';
                        }
                    } elseif ($key == 7) {
                        if ($ab['dozent_titel'] != '') {
                            echo '<td>' . $ab['dozent_vorname'] . ', ' . $ab['dozent_name'] . '</td>';
                        } else {
                            echo '<td>' . $ab['dozent_vorname'] . ', ' . $ab['dozent_name'] . '</td>';
                        }
                    } elseif ($key == 8) {
                        echo '<td>' . (!empty($ab['timestamp']) ? date("d.m.Y H:i:s ", (int)$ab['timestamp']) : '-') . '</td>';
                    } else {
                        echo '<td>' . $ab[$database_array[$key]] . '</td>';
                    }
                }

                echo '</tr>';
            }
        }
        echo '</table>';
    }

    /**
     * @param array<int, array<string, float|int|string|null>> $req_ab
     * @param array<int, string> $checkbox_array
     * @return void
     */
    public function backendOverview(array $req_ab, array $checkbox_array): void
    {
        echo '<thead><tr>';

        echo '<th class="sortable" >' . $checkbox_array[0] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[1] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[2] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[3] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[4] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[5] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[6] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[7] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[8] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[9] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[10] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[11] . '</th>';
        echo '<th class="sortable">' . $checkbox_array[12] . '</th>';

        // Add the sortable class to the relevant columns
        echo '</tr></thead>';

        if (count($req_ab) == 0) {
            echo '<tr><td colspan="8">' . 'No data to be shown' . '</td></tr>';
        } else {
            foreach ($req_ab as $ab) {
                echo '<tr>';

                echo '<td>' . $ab['official_id'] . '</td>' . '<td>' . $ab['veranstaltung'] . '</td>';

                echo '<td>' . $ab['eval_round'] . '</td>';
                if ($ab['dozent_titel'] != '') {
                    echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
                } else {
                    echo '<td>' . $ab['dozent_name'] . ', ' . $ab['dozent_vorname'] . '</td>';
                }

                if (trim((string)$ab['dozent2_name'], " ") == "") {
                    echo '<td>N</td>';
                } else {
                    echo '<td>Y</td>';
                }


                //edited
                $formatted = $this->formatDateTime($ab['evaluation_time']);

                $timestamp = strtotime($formatted);
                if ($timestamp !== false) {
                    $datePart = date('d.m.Y', $timestamp);
                    $timePart = date('H:i', $timestamp);

                    echo '<td>' . $datePart . '<br>' . $timePart . '</td>';
                } else {
                    echo '<td>-</td>';
                }
                //echo '<td>' . $this->formatDateTime($ab['evaluation_time']) . '</td>';
                //edited
                if ($ab['active'] == 1) {
                    echo '<td>Active</td>';
                } else {
                    echo '<td>Not Active</td>';
                }
                // username (edited by)

                //echo '<td>' . ($ab['lastname'] . ', ' . $ab['firstname'] ?? '-') . '</td>';
                $fullName = trim(($ab['lastname'] ?? '') . ' ' . ($ab['firstname'] ?? ''));
                echo '<td>' . ($fullName ?: '-') . '</td>';
                // timestamp
                echo '<td>' . (!empty($ab['timestamp']) ? date("d.m.Y H:i:s ", (int)$ab['timestamp']) : '-') . '</td>';

                echo '<td>' . $ab['fixed_places_enabled'] . '</td>';
                echo '<td>' . $ab['fixed_places_number'] . '</td>';
                //data review
                echo '<td>' . $ab['evaluation_data_confirmed'] . '</td>';
                //chair
                echo '<td>' . (!empty($ab['lehrstuhl_name']) ? html_entity_decode((string)$ab['lehrstuhl_name'], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '-') . '</td>';
                echo '</tr>';
            }
        }
        echo '</table>';
    }

    /**
     * @param array<string, array<string, bool|float|int|string|null>> $request
     * @param array<string, bool> $repair
     * @param array<int|string, array<string, DateTime|scalar|null>> $prop_round
     * @param array<int,mixed> $vl_type_options
     * @param array<string, float|string|int|null> $eva
     * @param DateTime|null $date_eval
     * @param array<string, \Closure> $formConfig
     * @return PolyForm
     */
    public function editForm(array $request, array $repair, array $prop_round, array $vl_type_options, array $eva, ?DateTime $date_eval, array $formConfig): PolyForm
    {
        global $js_optional_section, $config;
        $userdata = $this->userdata;
        require_once($this->url_ftp . 'templates/top.php');
        echo content(41);

        $lehrev_edit = new PolyForm();
        $lehrev_edit->initialize($this->url_lang . $this->file_url . '?edit=' . $request['db']['edit'], 'submit');

        echo '<h3>' . vars('veranstaltung') . '</h3>';
        $lehrev_edit->add((new FormField('veranstaltung'))
            ->setDefaultValue($eva['veranstaltung'])
            ->setRequired(true));
        if ($eva['imported']) {
            $lehrev_edit->add((new FormField('tumonlinelv'))->setDefaultValue($eva['tumonlinelv'])->setReadonly(true));
        } else {
            $lehrev_edit->add((new FormField('tumonlinelv'))->setDefaultValue($eva['tumonlinelv'])->setRequired(true));
        }
        echo content(39);
        $lehrev_edit->add((new Select('vl_type', $vl_type_options))
            ->setDefaultValue($eva['type'])
            ->setRequired(true));
        $lehrev_edit->add((new TextArea('comment'))
            ->setDefaultValue($eva['comment'])
            ->setHelpText(vars('eva_comment')));

        $config['js'] .= $js_optional_section;
        $evalution_confirm_value = null;
        if (isset($request['post']['submit'])) {
            $evalution_confirm_value = $_POST['fixed_places'] ?? '';
        } elseif (!empty($eva['fixed_places_enabled'])) {
            $evalution_confirm_value = 'fixed_places';
        }

        $lehrev_edit->optional_checkbox(
            'fixed_places',
            [
                (new FormField('fixed_places_number'))
                    ->setValidation($formConfig['fixed_places_validation'])
                    ->setHelpText(vars('fixed_places_number_help'))
                    ->setDefaultValue($eva['fixed_places_number'] ?? '')
            ],
            ['fixed_places' => vars('fixed_places_checkbox_help')],
            $evalution_confirm_value,
            'fixed_places'
        );

        echo content(129);

        echo '<h3>' . vars('dozent') . '</h3>';
        $lehrev_edit->add(
            (new FormField('dozent_mail'))
                ->setDefaultValue($eva['dozent_mail'])
                ->setRequired(true)
                ->setValidation($formConfig['dozent_optional_validation'])
        );
        $dozent_string = !empty($eva['dozent_name']) ? $eva['dozent_titel'] . ' ' . $eva['dozent_name'] . ' ' . $eva['dozent_vorname'] . ' <i>(wird automatisch aktualisiert)</i>' : '';
        $lehrev_edit->input_fixed(vars('name'), $dozent_string);


        echo '<h3>' . vars('dozent1') . ' (' . vars('optional') . ')</h3>';
        $lehrev_edit->add(
            (new FormField('dozent2_mail'))
                ->setDefaultValue($eva['dozent2_mail'])
                ->setHelpText(vars('email'))
                ->setRequired(false)
                ->setValidation($formConfig['dozent_optional_validation'])
        );
        $dozent2_string = (!empty($eva['dozent2_mail']) & !$repair['dozent2_mail']) ? $eva['dozent2_titel'] . ' ' . $eva['dozent2_name'] . ', ' . $eva['dozent2_vorname'] . ' <i>(wird automatisch aktualisiert)</i>' : '';
        $lehrev_edit->input_fixed(vars('name'), $dozent2_string);


        echo '<h3>' . vars('dozent2') . ' (' . vars('optional') . ')</h3>';
        $lehrev_edit->add(
            (new FormField('dozent3_mail'))
                ->setDefaultValue($eva['dozent3_mail'])
                ->setHelpText(vars('email'))
                ->setRequired(false)
                ->setValidation($formConfig['dozent_optional_validation'])
        );
        $dozent3_string = (!empty($eva['dozent3_mail']) & !$repair['dozent3_mail']) ? $eva['dozent3_titel'] . ' ' . $eva['dozent3_name'] . ', ' . $eva['dozent3_vorname'] . ' <i>(wird automatisch aktualisiert)</i>' : '';
        $lehrev_edit->input_fixed(vars('name'), $dozent3_string);


        echo '<h3>' . vars('dozent3') . ' (' . vars('optional') . ')</h3>';
        $lehrev_edit->add(
            (new FormField('dozent4_mail'))
                ->setDefaultValue($eva['dozent4_mail'])
                ->setHelpText(vars('email'))
                ->setRequired(false)
                ->setValidation($formConfig['dozent_optional_validation'])
        );
        $dozent4_string = (!empty($eva['dozent4_mail']) & !$repair['dozent4_mail']) ? $eva['dozent4_titel'] . ' ' . $eva['dozent4_name'] . ', ' . $eva['dozent4_vorname'] . ' <i>(wird automatisch aktualisiert)</i>' : '';
        $lehrev_edit->input_fixed(vars('name'), $dozent4_string);


        echo '<h3>' . vars('dozent4') . ' (' . vars('optional') . ')</h3>';
        $lehrev_edit->add(
            (new FormField('dozent5_mail'))
                ->setDefaultValue($eva['dozent5_mail'])
                ->setHelpText(vars('email'))
                ->setRequired(false)
                ->setValidation($formConfig['dozent_optional_validation'])
        );
        $dozent5_string = (!empty($eva['dozent5_mail']) & !$repair['dozent5_mail']) ? $eva['dozent5_titel'] . ' ' . $eva['dozent5_name'] . ', ' . $eva['dozent5_vorname'] . ' <i>(wird automatisch aktualisiert)</i>' : '';
        $lehrev_edit->input_fixed(vars('name'), $dozent5_string);


        echo '<h3>' . vars('eva_timeframe') . '</h3>';

        $start = $prop_round[$eva['round_id']]['eva_start'] ?? null;
        $end = $prop_round[$eva['round_id']]['eva_end'] ?? null;

        echo '<p>' .
            ($start instanceof DateTime ? $start->format('d.m.Y') : '-') .
            ' - ' .
            ($end instanceof DateTime ? $end->format('d.m.Y') : '-') .
            '</p>';

        if (!empty($prop_round[$eva['round_id']]['individual_times']) && ($date_eval !== null)) {
            $lehrev_edit->add(
                (new DateInput('evaluation_date'))
                    ->setDefaultValue($date_eval->format('d.m.Y'))
                    ->setRequired(true)
            );

            $lehrev_edit->add(
                (new TimeInput('evaluation_time'))
                    ->setDefaultValue($date_eval->format('H:i'))

                    ->setRequired(true)
            );
        }


        $checkboxvalue = '';
        if (isset($request['post']['submit'])) {

            $checkboxvalue = $request['post']['evaluation_data_control'] ?? "";

        }
        $validation = function ($value) {
            global $request;
            if (isset($request['post']['submit'])) {
                $checkboxvalue = $request['post']['evaluation_data_control'] ?? "";
                if ($checkboxvalue == 'evaluation_data_control') {
                    return 0;
                } else {
                    return vars('evaluation_data_confirmed');
                }
            }

            return 0;
        };

        $lehrev_edit->add(
            (new Checkbox('evaluation_data_confirmed', ['evaluation_data_control' => vars('evaluation_data_confirmed')]))
                ->setDefaultValue($checkboxvalue)
                ->setRequired(true)
                ->setValidation($validation)
                ->setTitle('')
        );

        $lehrev_edit->transact(vars('save'), $this->url_lang . $this->file_url);
        require_once($this->url_ftp . 'templates/bottom.php');

        return $lehrev_edit;
    }

    /**
     * @param int|string|null|float $dateTime
     * @return string
     */
    private function formatDateTime(int|string|null|float $dateTime): string
    {
        if ($dateTime === null) {
            return '-';
        }

        // If it's already a timestamp (int or float), use it directly
        if (is_numeric($dateTime)) {
            return date('d.m.Y H:i:s', (int)$dateTime);
        }

        // Otherwise, try to parse it as a string
        $timestamp = strtotime((string)$dateTime);
        return $timestamp !== false ? date('d.m.Y H:i:s', $timestamp) : '-';
    }
}
