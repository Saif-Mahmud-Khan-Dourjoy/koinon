<?php

class PraktikumView
{
    public function renderDetails(array $internship, string $baseUrl): void
    {
        echo '<h1>' . vars('new_internship') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';
        echo "<table class='table table-bordered'>";
        echo "<tr><td>" . vars('vorname') . "</td><td>{$internship['vorname']}</td></tr>";
        echo "<tr><td>" . vars('name') . "</td><td>{$internship['name']}</td></tr>";
        echo "<tr><td>" . vars('startdatum') . "</td><td>{$internship['startdatum']}</td></tr>";
        echo "<tr><td>" . vars('enddatum') . "</td><td>{$internship['enddatum']}</td></tr>";
        echo "<tr><td>" . vars('name_stelle') . "</td><td>{$internship['name_stelle']}</td></tr>";
        echo "<tr><td>" . vars('betreuername') . "</td><td>{$internship['betreuername']}</td></tr>";
        echo "<tr><td>" . vars('betreuer_email') . "</td><td>{$internship['betreuer_email']}</td></tr>";
        echo "<tr><td>" . vars('taetigkeiten') . "</td><td>{$internship['taetigkeiten']}</td></tr>";
        echo "</table>";

        echo "<div class='d-flex justify-content-start'>";
        echo '<a class="btn btn-secondary" role="button" href="' . $baseUrl . '"> ' . vars('back') . '</a><br>';
        echo "<button onclick='window.print()' class='btn btn-info'>" . vars('print') . "</button>";
        echo "</div>";
    }

    public function renderDelete(array $request, array $praktikum, string $baseUrl, array $program, array $semester, array $field, array $seminarOptions): void
    {
        echo '<h1>' . vars('new_internship') . '</h1>';
        echo '<h2>' . vars('delete') . '</h2>';

        $del_conf = new Form();
        $del_conf->initialize($baseUrl .'?del=' . (int)$request['get']['del'], 'submit');
        $del_conf->input_fixed(vars('vorname'), $praktikum['vorname']);
        $del_conf->input_fixed(vars('name'), $praktikum['name']);
        $del_conf->input_fixed(vars('studiengang'), $program[$praktikum['studiengang']]);
        $del_conf->input_fixed(vars('matrikelnummer'), $praktikum['matrikelnummer']);
        $del_conf->input_fixed(vars('semester'), $semester[$praktikum['semester']]);
        $del_conf->input_fixed(vars('tum_email'), $praktikum['tum_email']);
        $bereich_value = ($praktikum['bereich'] == '-1') ? $praktikum['other_bereich'] : $field[$praktikum['bereich']];
        $del_conf->input_fixed(vars('bereich'), $bereich_value);
        $del_conf->input_fixed(vars('praktikumseminar'), $seminarOptions[$praktikum['praktikumseminar']]);
        $del_conf->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $del_conf->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $del_conf->input_fixed(vars('woche'), $praktikum['woche']);
        $del_conf->input_fixed(vars('arbeitszeit'), $praktikum['arbeitszeit']);
        $del_conf->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $del_conf->input_fixed(vars('anschrift'), $praktikum['anschrift']);
        $del_conf->input_fixed(vars('website'), $praktikum['website']);
        $del_conf->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $del_conf->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $del_conf->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        $del_conf->transact(vars('delete'), $baseUrl);

    }

    public function renderRejectComplete(string $actionUrl, string $baseUrl, array $praktikum): void
    {
        echo '<h1>' . vars('reject_completion') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';

        $confirm = new Form();
        $confirm->initialize($actionUrl, 'submit');
        $confirm->input_fixed(vars('vorname'), $praktikum['vorname']);
        $confirm->input_fixed(vars('name'), $praktikum['name']);
        $confirm->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $confirm->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $confirm->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $confirm->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $confirm->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $confirm->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        $confirm->transact(vars('reject'), $baseUrl);

    }

    public function renderComplete(string $actionUrl, string $baseUrl, array $praktikum): void
    {
        echo '<h1>' . vars('approve_completion') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';

        $confirm = new Form();
        $confirm->initialize($actionUrl, 'submit', 'post');
        $confirm->input_fixed(vars('vorname'), $praktikum['vorname']);
        $confirm->input_fixed(vars('name'), $praktikum['name']);
        $confirm->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $confirm->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $confirm->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $confirm->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $confirm->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $confirm->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        //$fileHelpText = '';
        //$confirm->file('certificate_file', $fileHelpText, null, vars('certificate_file'), 'application/pdf');
        $confirm->transact(vars('confirm'), $baseUrl);

    }

    public function renderRejectStart(string $actionUrl, string $baseUrl, array $praktikum): void
    {
        echo '<h1>' . vars('reject_start') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';

        $confirm = new Form();
        $confirm->initialize($actionUrl, 'submit');
        $confirm->input_fixed(vars('vorname'), $praktikum['vorname']);
        $confirm->input_fixed(vars('name'), $praktikum['name']);
        $confirm->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $confirm->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $confirm->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $confirm->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $confirm->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $confirm->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        $confirm->transact(vars('reject'), $baseUrl);

    }

    public function renderApproveStart(array $praktikum, string $actionUrl, string $baseUrl): void
    {
        echo '<h1>' . vars('approve_start') . '</h1>';
        echo '<h2>' . vars('details') . '</h2>';

        $confirm = new Form();
        $confirm->initialize($actionUrl, 'submit', 'post');
        $confirm->input_fixed(vars('vorname'), $praktikum['vorname']);
        $confirm->input_fixed(vars('name'), $praktikum['name']);
        $confirm->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $confirm->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $confirm->input_fixed(vars('name_stelle'), $praktikum['name_stelle']);
        $confirm->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $confirm->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $confirm->input_fixed(vars('taetigkeiten'), $praktikum['taetigkeiten']);
        //$fileHelpText = '';
        //$confirm->file('approve_file', $fileHelpText, null, vars('approve_file'), 'application/pdf');

        $confirm->transact(vars('confirm'), $baseUrl);
    }

    public function renderSearchStudent(string $baseUrl, string $matriculation, callable $validationFunction): PolyForm
    {
        $form = new PolyForm();
        echo '<h1>' . vars('internship') . '</h1>';
        echo '<h3>' . vars('search_student') . '</h3>';

        $form->initialize($baseUrl . '?search_student', 'submit');

        $form->add(
            (new FormField('matrikel_numb'))
            ->setDefaultValue($matriculation)
            ->setValidation($validationFunction)
            ->setHelpText(vars('search_student_help'))
        );

        $form->transact(vars('stu_search'), $baseUrl);

        return $form;
    }

    public function renderNewInternship(
        array $request,
        string $baseUrl,
        array $student_found,
        array $student_study,
        array $semesterOptions,
        array $fieldOptions,
        array $seminarOptions,
        ?string $otherFieldId,
        string $js,
        array $certificate
    ): PolyForm {
        global $field, $js_optional_section, $config;
        $config['js'] .= $js_optional_section;

        $form = new PolyForm();
        echo '<h1>' . vars('internship') . '</h1>';
        echo '<h3>' . vars('person_details') . '</h3>';

        $form->initialize($baseUrl . '?new_internship&edit=' . $request['db']['edit'], 'submit');

        // Add personal details
        $form->input_fixed('vorname', $student_found['firstname']);
        $form->input_fixed('name', $student_found['lastname']);

        $form->add(
            (new Select('studiengang', $student_study))
                ->setValidation(fn ($value) => !$value ? vars('enter_valid_data') : 0)
                ->setDefaultValue($request['db']['studiengang'])
                ->setRequired(true)
        );

        $form->input_fixed('matrikel_numb', $student_found['matrikel']);
        $form->add(
            (new Select('semester', $semesterOptions))
                ->setValidation(fn ($value) => !$value ? vars('enter_valid_data') : 0)
                ->setDefaultValue($request['db']['semester'])
                ->setHelpText(vars('semfor_internship'))
                ->setRequired(true)
        );
        $form->input_fixed('tum_email', $student_found['mail']);

        // Add internship details
        echo '<h3>' . vars('praktikum_details') . '</h3>';
        $config['js'] .= $js;

        $form->optional_section(
            'bereich',
            [(new TextArea('other_bereich'))->setDefaultValue($request['db']['other_bereich'])],
            $fieldOptions,
            $request['db']['bereich'],
            $otherFieldId,
            validation: function ($value) use ($otherFieldId) {
                global $request;
                $other = isset($request['db']['other_bereich']) ?
                    htmlspecialchars(strip_tags(trim((string)$request['db']['other_bereich'])), ENT_QUOTES, 'UTF-8') : '';

                if (empty($value)) {
                    return vars('error_bereich');
                } elseif ($value === $otherFieldId && empty($other)) {
                    return vars('error_other_bereich');
                } elseif (strlen($other) > 100) {
                    return vars('error_otherbb');
                }
                return 0;
            }
        );

        $form->optional_section(
            'praktikumseminar',
            [(new TextArea('begruendung'))->setDefaultValue($request['db']['begruendung'])->setSize('col-md-4')],
            $seminarOptions,
            $request['db']['praktikumseminar'],
            '2',
            validation: function ($value) use ($field) {
                global $request;
                $begruendung = isset($request['db']['begruendung']) ?
                    htmlspecialchars(strip_tags(trim((string)$request['db']['begruendung'])), ENT_QUOTES, 'UTF-8') : '';
                if (empty($value)) {
                    return vars('error_praktikumseminar');
                } elseif ($value === '2' && empty($begruendung)) {
                    return vars('error_begruendung');
                } elseif (strlen($begruendung) > 50) {
                    return vars('error_begrtxt');
                }
                return 0;
            },
            helpText: vars('prak_seminar'),
            customSize: 'col-md-4'
        );
        $startDatum = $request['db']['startdatum'] ? date("d.m.Y", strtotime((string) $request['db']['startdatum'])) : '';

        $form->add((new DateInput('startdatum'))->setDefaultValue($startDatum)->setRequired(true));

        $endDatum = $request['db']['enddatum'] ? date("d.m.Y", strtotime((string) $request['db']['enddatum'])) : '';
        $form->add((new DateInput('enddatum'))->setDefaultValue($endDatum));

        addWeekCountAndDatePicker('startdatum', 'enddatum', 'woche');

        $form->add(
            (new FormField('woche'))
                ->setReadOnly(true)
                ->setDefaultValue($request['db']['woche'])
                ->setValidation(function ($value) {
                    if (empty($value)) {
                        return vars('week_count');
                    } else {
                        $value = (int)$value;
                        $isValid = ($value >= 6 && $value <= 14) || $value === 20;
                        if (!$isValid) {
                            return vars('invalid_weeks');
                        }
                    }
                    return 0;
                })
                ->setHelpText(vars('week_count'))
        );

        $form->add(
            (new FormField('arbeitszeit'))
                ->setDefaultValue($request['db']['arbeitszeit'])
                ->setValidation(function ($value) {
                    if (empty($value)) {
                        return vars('error_arbeitszeit');
                    } elseif ((int)$value < 35 || (int)$value > 40) {
                        return vars('error_arbzeit');
                    }
                    return 0;
                })
                ->setHelpText(vars('error_arbzeit'))
                ->setRequired(true)
        );

        $form->add(
            (new FormField('name_stelle'))
                ->setDefaultValue(htmlspecialchars(strip_tags(trim((string)$request['db']['name_stelle'])), ENT_QUOTES, 'UTF-8'))
                ->setHelpText(vars('full_correct'))
                ->setRequired(true)
        );

        $form->add(
            (new FormField('anschrift'))
                ->setDefaultValue(htmlspecialchars(strip_tags(trim((string)$request['db']['anschrift'])), ENT_QUOTES, 'UTF-8'))
                ->setHelpText(vars('address_intern'))
                ->setRequired(true)
        );

        $website = trim((string)$request['db']['website']);

        $form->add(
            (new FormField('website'))
                ->setDefaultValue($website)
                ->setHelpText(vars('link_social'))
                ->setRequired(true)
                ->setValidation(function ($value) {
                    if (!filter_var($value, FILTER_VALIDATE_URL)) {
                        return vars('invalid_url');
                    }
                    return 0;
                })->setHelpText(vars('help_website'))
        );

        $form->add(
            (new FormField('betreuername'))
                ->setDefaultValue(htmlspecialchars(strip_tags(trim((string)$request['db']['betreuername'])), ENT_QUOTES, 'UTF-8'))
                ->setHelpText(vars('ful_nam'))
                ->setRequired(true)
        );

        $form->add(
            (new FormField('betreuer_email'))
                ->setDefaultValue($request['db']['betreuer_email'])
                ->setValidation(fn ($value) => empty($value) || !filter_var($value, FILTER_VALIDATE_EMAIL) ? vars('error_betreuer_email') : 0)
                ->setHelpText(vars('email_appr'))
                ->setRequired(true)
        );

        $form->add(
            (new TextArea('taetigkeiten'))
                ->setDefaultValue($request['db']['taetigkeiten'])
                ->setValidation(function ($value) {
                    $sanitized = htmlspecialchars(strip_tags(trim((string) $value)), ENT_QUOTES, 'UTF-8');
                    if (empty($sanitized)) {
                        return vars('error_taetigkeiten');
                    } elseif (strlen($sanitized) < 200 || strlen($sanitized) > 500) {
                        return vars('error_taetigkeiten_length');
                    }
                    return 0;
                })
                ->setHelpText(vars('taetig_k'))
                ->setRequired(true)
        );


        $form->add((new Radio('certificate_comp', $certificate))
            ->setDefaultValue($request['db']['certificate_comp'] ?? 0)
            ->setHelpText(vars('certificate_help')));

        addConfirmationToButton('.btn-primary', vars('reminder_p'));

        $form->transact(vars('submit'), $baseUrl);

        return $form;
    }

    public function renderMainOverview($data, $baseUrl, $show, $field, $status, $program, $semester): void
    {
        global $db,$url_ftp, $url_lang, $request, $userdata;
        require_once($url_ftp . 'templates/top.php');
        echo content(148);
        // FILTER TABLE with 4 filters
        echo '<div class="card">';
        echo '<div class="card-header"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3" method="get">';
        $viewSessArray = ["view_f", "view_st", "view_pro", "view_sem"];
        foreach ($viewSessArray as $item) {
            $request['sess'][$item] ??= 0;
        }

        $filterColArray = ["f" => $field, "st" => $status, "pro" => $program, "sem" => $semester];
        foreach ($filterColArray as $filterKey => $filterVal) {
            if (isset($request['get'][$filterKey]) && array_key_exists($request['get'][$filterKey], $filterVal)) {
                $_SESSION['view_' . $filterKey] = $request['sess']['view_' . $filterKey] = $request['db'][$filterKey];
            }
        }

        $matrikel = isset($request['get']['matrikel']) ? $db->real_escape_string($request['get']['matrikel']) : '';


        $printSelect = function ($options, $id, $urlparam, $size, $allowAll = null, $add_classes = ''): void {
            global $request;

            echo '<div class="col-md-' . $size . '">';
            echo '<select id="' . $id . '" name="' . $id . '" class="form-select form-select-sm' . $add_classes . '" onchange="window.location.href=\'?' . $urlparam . '=\' + this.options[this.selectedIndex].value">';
            if ($allowAll) {
                echo '<option value="0">' . $allowAll . '</option>';
            }
            foreach ($options as $key => $title) {
                if (!$allowAll or $key != 0) {
                    echo '<option value="' . $key . '"';
                    if ($key == $request['sess']['view_' . $urlparam]) {
                        echo ' selected';
                    }
                    echo '>' . $title . '</option>';
                }
            }
            echo '</select>';
            echo '</div>';
        };

        # Calling filter functions
        $printSelect($field, 'field', 'f', 3);
        $printSelect($status, 'status', 'st', 3);
        $printSelect($program, 'program', 'pro', 3);
        $printSelect($semester, 'semester', 'sem', 3, vars('semester'));

        echo '</form>';
        echo '</div>';
        echo '</div>';

        echo '<div class="d-flex justify-content-start">';
        echo '</a>';
        echo '</div>';

        echo '<div class="row mb-3">';
        echo '<form class="row g-3" method="get">';
        echo '<div class="col-12">';

        echo '<a href="' . $baseUrl . '?search_student" class="btn btn-primary me-2">';
        echo '<i class="bi bi-plus-circle" aria-hidden="true"></i> <span class="glyphicon glyphicon-plus"></span> ' . vars('New Internship');
        echo '</a>';
        echo '<a href="' . $url_lang . 'Praktikum/Export" class="btn btn-secondary">';
        echo '<i class="bi bi-download" aria-hidden="true"></i> <span class="glyphicon glyphicon-save-file"></span> ' . vars('export');

        echo '</div>';
        echo '</form>';
        echo '</div>';

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item">';
        echo '<a class="nav-link';

        if ($show == 'ongoing') {
            echo ' active';
        }
        echo '" href="' . $baseUrl . '?show=ongoing">' . vars('ongoing_internship') . '</a>';
        echo '</li>';
        echo '<li class="nav-item">';
        echo '<a class="nav-link';

        if ($show == 'finished') {
            echo ' active';
        }
        echo '" href="' . $baseUrl . '?show=finished">' . vars('completed_internship') . '</a>';
        echo '</li>';

        echo '</ul>';

        echo '<p></p>';

        if ($show == 'ongoing') {
            echo '<table class="table table-standard">';
            echo '<thead><tr><th>' . vars('student') . '</th><th>' . vars('name_stelle') . '</th><th>' . vars('Dauer') . '</th><th>' . vars('status') . '</th><th>' . vars('actions') . '</th></tr></thead>';
            while ($row = $data->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . $row['vorname'] . ' ' . $row['name'] . ' (' . $row['matrikelnummer'] . ')</td>';
                echo '<td>' . $row['name_stelle'] . '</td>';
                echo '<td>' . $row['woche'] . '</td>';
                echo '<td>' . $status[$row['status']] . '</td>';

                //actions
                echo '<td><div class="btn-group">';
                echo '<a href="' . $baseUrl. '?new_internship&edit=' . $db->real_escape_string($row['id']) . '" class="btn btn-primary"><i class="glyphicon glyphicon-edit" aria-hidden="true"></i></a> ';
                echo '<a href="' . $baseUrl . '?del=' . $db->real_escape_string($row['id']) . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
                echo '<a href="' . $baseUrl . '?details=' . $db->real_escape_string($row['id']) . '" class="btn btn-info"><span class="glyphicon glyphicon-question-sign" aria-hidden="true"></span></a>';

                if ($row['status'] == 1) {
                    echo '<a class="btn btn-success" href="' . $baseUrl . '?approve_start=' . $db->real_escape_string($row['id']) . '"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span></a> ';
                    echo '<a class="btn btn-danger" href="' . $baseUrl . '?reject_start=' . $db->real_escape_string($row['id']) . '"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span></a>';
                }
                if ($row['status'] == 4) {
                    echo '<a class="btn btn-success" href="' . $baseUrl . '?complete=' . $db->real_escape_string($row['id']) . '"><span class="glyphicon glyphicon-ok" aria-hidden="true"></span></a> ';
                    echo '<a class="btn btn-danger" href="' . $baseUrl . '?reject_complete=' . $db->real_escape_string($row['id']) . '"><span class="glyphicon glyphicon-remove" aria-hidden="true"></span></a>';
                }
                echo '</div>';
                echo '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }

        if ($show == 'finished') {

            echo '<h1>' . vars('Internship Settings') . '</h1>';

            echo '<div class="d-flex justify-content-center">';
            echo '<form class="row g-3 align-items-center" method="get" action="">';


            echo '<div class="col-auto">';
            echo '<label for="matrikel" class="col-form-label">' . vars('find_student') . '</label>';
            echo '</div>';

            echo '<div class="col-auto">';
            echo '<input type="text" id="matrikel" name="matrikel" placeholder="Enter Matrikelnummer" value="' . htmlspecialchars((string) $matrikel) . '" class="form-control">';
            echo '</div>';

            echo '<div class="col-auto">';
            echo '<button type="submit" class="btn btn-secondary">';
            echo '<i class="glyphicon glyphicon-search"></i>';
            echo '</button>';

            echo '</div>';
            echo '</form>';
            echo '</div>';



            echo '<table class="table table-standard">';
            echo '<thead><tr><th>' . vars('student') . '</th><th>' . vars('Praktikumstelle') . '</th><th>' . vars('Dauer') . '</th><th>' . vars('startdatum') . '</th><th>' . vars('enddatum') . '</th><th>' . vars('betreuername') . '</th><th>' . vars('actions') . '</th></tr></thead>';
            while ($row = $data->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . $row['vorname'] . ' ' . $row['name'] . ' (' . $row['matrikelnummer'] . ')</td>';
                echo '<td>' . $row['name_stelle'] . '</td>';
                echo '<td>' . $row['woche'] . '</td>';
                echo '<td>' . $row['startdatum'] . '</td>';
                echo '<td>' . $row['enddatum'] . '</td>';
                echo '<td>' . $row['betreuername'] . '</td>';
                echo '<td>
                        <div class="btn-group">
                            <a href="' . $baseUrl . '?new_internship&edit=' . htmlspecialchars((string) $row['id']) . '" class="btn btn-primary">
                                <i class="glyphicon glyphicon-edit" aria-hidden="true"></i>
                            </a>
                            <a href="' . $baseUrl . '?del=' . htmlspecialchars((string) $row['id']) . '" class="btn btn-danger">
                                <i class="glyphicon glyphicon-trash" aria-hidden="true"></i>
                            </a>
                            <a href="' . $baseUrl . '?details=' . htmlspecialchars((string) $row['id']) . '" class="btn btn-info">
                                <i class="glyphicon glyphicon-question-sign" aria-hidden="true"></i>
                            </a>
                        </div>
                     </td>';
                echo '</tr>';
            }
            echo '</table>';
        }

        require_once($url_ftp . 'templates/bottom.php');
    }

}
