<?php

class PraktikumStudentView
{
    public function renderDetails(string $baseUrl, array $praktikum): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('new_internship') . '</h1>';

        echo '<h2>' . vars('details') . '</h2>';

        echo '<table class="table table-bordered">';
        echo '<tr><td class="col-xs-3">' . vars('startdatum') . '</td><td>' . $praktikum['startdatum'] . '</td></tr>';
        echo '<tr><td>' . vars('enddatum') . '</td><td>' . $praktikum['enddatum'] . '</td></tr>';
        echo '<tr><td>' . vars('betreuername') . '</td><td>' . $praktikum['betreuername'] . '</td></tr>';
        echo '<tr><td>' . vars('betreuer_email') . '</td><td>' . $praktikum['betreuer_email'] . '</td></tr>';
        echo '</table>';


        echo '<p><a href="' . $baseUrl . '" class="btn btn-primary">' . vars('back') . '</a></p>';

        require_once($url_ftp . 'templates/bottom.php');
    }

    public function renderDelete(array $praktikum, string $baseUrl, array $request, array $program, array $semester, array $field, array $seminarOptions): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');
        echo '<h1>' . vars('new_internship') . '</h1>';
        echo '<h2>' . vars('delete') . '</h2>';

        $del_conf = new Form();
        $del_conf->initialize($baseUrl . '?del=' . $request['db']['del'], 'submit');
        $del_conf->input_fixed(vars('vorname'), htmlspecialchars((string) $praktikum['vorname']));
        $del_conf->input_fixed(vars('name'), htmlspecialchars((string) $praktikum['name']));
        $del_conf->input_fixed(vars('studiengang'), htmlspecialchars((string) $program[$praktikum['studiengang']]));
        $del_conf->input_fixed(vars('matrikelnummer'), htmlspecialchars((string) $praktikum['matrikelnummer']));
        $del_conf->input_fixed(vars('semester'), htmlspecialchars((string) $semester[$praktikum['semester']]));
        $del_conf->input_fixed(vars('tum_email'), htmlspecialchars((string) $praktikum['tum_email']));
        $bereich_value = ($praktikum['bereich'] == '-1') ? $praktikum['other_bereich'] : $field[$praktikum['bereich']];
        $del_conf->input_fixed(vars('bereich'), $bereich_value);
        $del_conf->input_fixed(vars('praktikumseminar'), htmlspecialchars((string) $seminarOptions[$praktikum['praktikumseminar']]));
        $del_conf->input_fixed(vars('startdatum'), htmlspecialchars((string) $praktikum['startdatum']));
        $del_conf->input_fixed(vars('enddatum'), htmlspecialchars((string) $praktikum['enddatum']));
        $del_conf->input_fixed(vars('woche'), htmlspecialchars((string) $praktikum['woche']));
        $del_conf->input_fixed(vars('arbeitszeit'), htmlspecialchars((string) $praktikum['arbeitszeit']));
        $del_conf->input_fixed(vars('name_stelle'), htmlspecialchars((string) $praktikum['name_stelle']));
        $del_conf->input_fixed(vars('anschrift'), htmlspecialchars((string) $praktikum['anschrift']));
        $del_conf->input_fixed(vars('website'), htmlspecialchars((string) $praktikum['website']));
        $del_conf->input_fixed(vars('betreuername'), htmlspecialchars((string) $praktikum['betreuername']));
        $del_conf->input_fixed(vars('betreuer_email'), htmlspecialchars((string) $praktikum['betreuer_email']));
        $del_conf->input_fixed(vars('taetigkeiten'), htmlspecialchars((string) $praktikum['taetigkeiten']));
        $del_conf->transact(vars('delete'), $baseUrl);

        require_once($url_ftp . 'templates/bottom.php');

    }

    public function renderReminder(array $praktikum, string $baseUrl, array $request): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');
        echo '<h1>' . vars('send_reminder') . '</h1>';
        echo '<h2>' . vars('reminder_sent') . '</h2>';

        $reminder = new Form();
        $reminder->initialize($baseUrl . '?reminder=' . htmlspecialchars((string) $request['db']['reminder']), 'submit');
        $reminder->input_fixed(vars('vorname'), htmlspecialchars((string) $praktikum['vorname']));
        $reminder->input_fixed(vars('name'), htmlspecialchars((string) $praktikum['name']));
        $reminder->input_fixed(vars('startdatum'), htmlspecialchars((string) $praktikum['startdatum']));
        $reminder->input_fixed(vars('enddatum'), htmlspecialchars((string) $praktikum['enddatum']));
        $reminder->input_fixed(vars('betreuername'), htmlspecialchars((string) $praktikum['betreuername']));
        $reminder->input_fixed(vars('betreuer_email'), htmlspecialchars((string) $praktikum['betreuer_email']));
        $reminder->transact(vars('confirm'), $baseUrl);

        require_once($url_ftp . 'templates/bottom.php');
    }

    public function renderReminderSecond(array $praktikum, string $baseUrl, array $request): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('send_reminder') . '</h1>';
        echo '<h2>' . vars('reminder_sent') . '</h2>';

        $reminder = new Form();
        $reminder->initialize($baseUrl . '?reminder_second=' . $request['db']['reminder_second'], 'submit');
        $reminder->input_fixed(vars('vorname'), $praktikum['vorname']);
        $reminder->input_fixed(vars('name'), $praktikum['name']);
        $reminder->input_fixed(vars('startdatum'), $praktikum['startdatum']);
        $reminder->input_fixed(vars('enddatum'), $praktikum['enddatum']);
        $reminder->input_fixed(vars('betreuername'), $praktikum['betreuername']);
        $reminder->input_fixed(vars('betreuer_email'), $praktikum['betreuer_email']);
        $reminder->transact(vars('confirm'), $baseUrl);

        require_once($url_ftp . 'templates/bottom.php');
    }

    public function renderConfirmInternship(array $praktikum, string $baseUrl, array $request): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('approve_completion') . '</h1>';
        echo '<h4>' . vars('alert_conf') . '</h4>';
        echo '<h4>' . vars('details') . '</h4>';

        $confirm = new Form();
        $confirm->initialize($baseUrl . '?confirm_internship=' . htmlspecialchars((string) $request['db']['confirm_internship']), 'submit');
        $confirm->input_fixed(vars('vorname'), htmlspecialchars((string) $praktikum['vorname']));
        $confirm->input_fixed(vars('name'), htmlspecialchars((string) $praktikum['name']));
        $confirm->input_fixed(vars('startdatum'), htmlspecialchars((string) $praktikum['startdatum']));
        $confirm->input_fixed(vars('enddatum'), htmlspecialchars((string) $praktikum['enddatum']));
        $confirm->input_fixed(vars('name_stelle'), htmlspecialchars((string) $praktikum['name_stelle']));
        $confirm->input_fixed(vars('betreuername'), htmlspecialchars((string) $praktikum['betreuername']));
        $confirm->input_fixed(vars('betreuer_email'), htmlspecialchars((string) $praktikum['betreuer_email']));
        $confirm->transact(vars('confirm'), $baseUrl);

        require_once($url_ftp . 'templates/bottom.php');
    }

    public function renderNewInternship(array $request, string $baseUrl, array $program, array $semester, array $fieldOptions, array $seminarOptions, array $certificate, string $js): PolyForm
    {
        global $js_optional_section,$config, $userdata, $db, $field;
        $config['js'] .= $js_optional_section;

        $edit_conf = new PolyForm();
        echo '<h1>' . vars('internship') . '</h1>';
        echo '<h3>' . vars('person_details') . '</h3>';

        $edit_conf->initialize($baseUrl . '?new_internship&edit=' . $request['db']['edit'], 'submit');
        $edit_conf->input_fixed('vorname', $userdata['firstname']);
        $edit_conf->input_fixed('name', $userdata['lastname']);
        $edit_conf->add(
            (new Select('studiengang', $program))
                ->setValidation(fn ($value) => !$value ? vars('enter_valid_data') : 0)
                ->setDefaultValue($request['db']['studiengang'])
                ->setRequired(true)
        );
        $edit_conf->input_fixed('matrikel_numb', $db->real_escape_string($userdata['matrikel']));
        $edit_conf->add(
            (new Select('semester', $semester))
                ->setValidation(fn ($value) => !$value ? vars('enter_valid_data') : 0)
            ->setDefaultValue($request['db']['semester'])
            ->setRequired(true)->setHelpText(vars('semfor_internship'))
        );
        $edit_conf->input_fixed('tum_email', $db->real_escape_string($userdata['contact_mail']));

        echo '<h3>' . vars('praktikum_details') . '</h3>';
        $config['js'] .= $js;

        $edit_conf->optional_section(
            'bereich',
            [(new TextArea('other_bereich'))->setDefaultValue($request['db']['other_bereich'] ?? '')],
            $fieldOptions,
            $request['db']['bereich'] ?? '',
            -1,
            validation: function ($value) use ($request) {
                global $request;

                $other = isset($request['db']['other_bereich']) ?
                    htmlspecialchars(strip_tags(trim((string)$request['db']['other_bereich'])), ENT_QUOTES, 'UTF-8') : '';

                if (empty($value)) {
                    return vars('error_bereich');
                } elseif ($value === -1 && empty($other)) {
                    return vars('error_other_bereich');
                } elseif ($value === -1 && strlen($other) > 100) {
                    return vars('error_otherbb');
                }

                return 0;
            }
        );


        $edit_conf->optional_section(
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
                } elseif ($value === '2' && strlen($begruendung) > 50) {
                    return vars('error_begrtxt');
                }
                return 0;
            },
            helpText: vars('prak_seminar'),
            customSize: 'col-md-4'
        );

        $startDatum = $request['db']['startdatum'] ? date("d.m.Y", strtotime((string) $request['db']['startdatum'])) : '';

        $edit_conf->add((new DateInput('startdatum'))->setDefaultValue($startDatum)->setRequired(true));

        $endDatum = $request['db']['enddatum'] ? date("d.m.Y", strtotime((string) $request['db']['enddatum'])) : '';
        $edit_conf->add((new DateInput('enddatum'))->setDefaultValue($endDatum));

        addWeekCountAndDatePicker('startdatum', 'enddatum', 'woche');

        $edit_conf->add(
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

        $edit_conf->add(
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

        $edit_conf->add(
            (new FormField('name_stelle'))
                ->setDefaultValue(htmlspecialchars(strip_tags(trim((string)$request['db']['name_stelle'])), ENT_QUOTES, 'UTF-8'))
                ->setHelpText(vars('full_correct'))
                ->setRequired(true)
        );

        $edit_conf->add(
            (new FormField('anschrift'))
                ->setDefaultValue(htmlspecialchars(strip_tags(trim((string)$request['db']['anschrift'])), ENT_QUOTES, 'UTF-8'))
                ->setHelpText(vars('address_intern'))
                ->setRequired(true)
        );

        $website = trim((string)$request['db']['website']);

        $edit_conf->add(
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

        $edit_conf->add(
            (new FormField('betreuername'))
                ->setDefaultValue(htmlspecialchars(strip_tags(trim((string)$request['db']['betreuername'])), ENT_QUOTES, 'UTF-8'))
                ->setHelpText(vars('ful_nam'))
                ->setRequired(true)
        );

        $edit_conf->add(
            (new FormField('betreuer_email'))
                ->setDefaultValue($request['db']['betreuer_email'])
                ->setValidation(fn ($value) => empty($value) || !filter_var($value, FILTER_VALIDATE_EMAIL) ? vars('error_betreuer_email') : 0)
                ->setHelpText(vars('email_appr'))
                ->setRequired(true)
        );

        $edit_conf->add(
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

        $edit_conf->add((new Radio('certificate_comp', $certificate))
            ->setDefaultValue($request['db']['certificate_comp'] ?? 0)
            ->setHelpText(vars('certificate_help')));

        addConfirmationToButton('.btn-primary', vars('reminder_p'));

        $edit_conf->transact(vars('submit'), $baseUrl);

        return $edit_conf;
    }

    /**
     * @throws Exception
     */
    public function renderMainOverview($baseUrl, $show, $praktikum_req, $status): void
    {
        global $url_ftp, $db, $userdata;
        require_once($url_ftp . 'templates/top.php');
        echo content(148);

        echo '<div><a href="' . $baseUrl . '?new_internship&edit" class="btn btn-primary me-2"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('New Internship') . '</a></div>';

        echo '<div class="row mb-3">';
        echo '<form class="row g-3" method="get">';
        echo '<div class="col-12">';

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
            echo '<thead><tr><th>' . vars('Praktikumstelle') . '</th><th>' . vars('Dauer') . '</th><th>' . vars('Status') . '</th><th>' . vars('actions') . '</th></tr></thead>';
            while ($praktikum = $praktikum_req->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . $db->real_escape_string($praktikum['name_stelle']) . '</td>';
                echo '<td>' . $db->real_escape_string($praktikum['woche']) . ' </td>';
                echo '<td>' . $status[$praktikum['status']] . '</td>';

                // Actions column
                echo '<td><div class="btn-group">';
                echo '<a href="' . $baseUrl . '?details=' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-info"><span class="glyphicon glyphicon-question-sign" aria-hidden="true"></span></a>';
                if ($praktikum['status'] == 0) {
                    echo '<a href="' . $baseUrl. '?new_internship&edit=' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a> ';
                    echo '<a href="' . $baseUrl . '?del=' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a> ';
                    echo '<a href="' . $baseUrl . '?reminder_second=' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-secondary"><span class="glyphicon glyphicon-send" aria-hidden="true"></span>' . vars('reminder_second') . '</a> ';
                }

                if (new DateTime() > new DateTime($praktikum['enddatum']) && $praktikum['status'] == 2) {
                    echo '<a href="' . $baseUrl . '?confirm_internship=' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-secondary"><span class="glyphicon glyphicon-envelope" aria-hidden="true"></span>' . vars('completed') . '</a>';
                }
                if ($praktikum['status'] == 3) {
                    echo '<a href="' . $baseUrl . '?reminder=' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-secondary"><span class="glyphicon glyphicon-send" aria-hidden="true"></span>' . vars('reminder_second') . '</a>';
                }
                if ($praktikum['status'] == 2) {
                    // echo '<a href="/Download/Approval/' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-secondary"><span class="glyphicon glyphicon-download" aria-hidden="true"></span>' . vars('approval') . '</a>';
                }
                echo '</div>';
                echo '</td>';

                echo '</tr>';
            }
            echo '</table>';

            echo '<p><a href="' . $baseUrl . '" class="btn btn-primary">' . vars('back') . '</a></p>';
        }

        if ($show == 'finished') {
            echo '<table class="table table-standard">';
            echo '<thead><tr><th>' . vars('student') . '</th><th>' . vars('Praktikumstelle') . '</th><th>' . vars('Dauer') . '</th><th>' . vars('startdatum') . '</th><th>' . vars('enddatum') . '</th><th>' . vars('betreuername') . '</th><th>' . vars('actions') . '</th></tr></thead>';
            while ($praktikum = $praktikum_req->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . $db->real_escape_string($praktikum['vorname']) . ' ' . $db->real_escape_string($praktikum['name']) . ' (' . $db->real_escape_string($praktikum['matrikelnummer']) . ')</td>';
                echo '<td>' . $db->real_escape_string($praktikum['name_stelle']) . ' </td>';
                echo '<td>' . $db->real_escape_string($praktikum['woche']) . '</td>';
                echo '<td>' . $db->real_escape_string($praktikum['startdatum']) . '</td>';
                echo '<td>' . $db->real_escape_string($praktikum['enddatum']) . '</td>';
                echo '<td>' . $db->real_escape_string($praktikum['betreuername']) . '</td>';
                echo '<td><div class="btn-group">';
                if ($praktikum['status'] == 5) {
                    // echo '<a href="/Download/Certificate/' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-secondary" download><span class="glyphicon glyphicon-download" aria-hidden="true"></span>' . vars('Certificate') . '</a> ';
                }
                echo '<a href="' . $baseUrl . '?details=' . $db->real_escape_string($praktikum['id']) . '" class="btn btn-info"><span class="glyphicon glyphicon-question-sign" aria-hidden="true"></span></a>';
                echo '</div></td>';

                echo '</tr>';
            }

            echo '</table>';

        }
        require_once($db->real_escape_string($url_ftp) . 'templates/bottom.php');

    }
}
