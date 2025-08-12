<?php

namespace koinon\lehrauftraege\views;

use Checkbox;
use koinon\lehrauftraege\views\common\LehrauftraegeDetailFileView;
use koinon\lehrauftraege\enums\LaVlTypes;
use FormField;
use PdfFileInput;
use PolyForm;
use Select;
use TextArea;

class LehrauftraegeGenehmigungView
{
    public function getFileUrl(): string
    {
        return $this->file_url;
    }

    public function getUrlFtp(): string
    {
        return $this->url_ftp;
    }

    public function getUrl(): string
    {
        return $this->url;
    }
    public function getUrlLang(): string
    {
        return $this->url_lang;
    }
    /** @var array<mixed> */
    private array $vl_type_options;
    /**
     * @param array<string, mixed> $config
     */
    private readonly LehrauftraegeDetailFileView $file_detail;
    public function __construct(private readonly string $url_lang, private readonly array $config, private readonly string $file_url, private readonly string $url_ftp, private readonly string $url)
    {
        $this->vl_type_options = LaVlTypes::options();
        $this->file_detail = new LehrauftraegeDetailFileView($this->url_lang, $this->url);
    }
    /**
     * @param array<int> $approved_la
     * @param array<int> $pending_la
     * @param array<int> $denied_la
     * @param array<string> $approved_vlg
     * @param array<string> $pending_vlg
     * @param array<string> $denied_vlg
     * @param array<int|string> $active_rounds
     */
    public function genehmigung(
        array $approved_la,
        array $pending_la,
        array $denied_la,
        array $approved_vlg,
        array $pending_vlg,
        array $denied_vlg,
        array $active_rounds
    ): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $tab = $_GET['tab'] ?? 'new';
        $tab = rtrim(strtolower((string) $tab), '/');
        if (!in_array($tab, ['new', 'renewal'], true)) {
            $tab = 'new';
        }

        $loadRound = function (string $param, string $sessionKey): int {
            if (isset($_GET[$param]) && ctype_digit((string) $_GET[$param])) {
                $_SESSION[$sessionKey] = (int)$_GET[$param];
                return (int)$_GET[$param];
            }
            return $_SESSION[$sessionKey] ?? 0;          // 0 → “all rounds”
        };

        $byRound = static function (array $rows, int $roundId): array {
            if ($roundId === 0) {
                return $rows;
            }
            return array_values(
                array_filter(
                    $rows,
                    static fn ($r) => (int)($r['round_id'] ?? 0) === $roundId
                )
            );
        };

        $printRoundSelect = function (
            string $htmlId,
            string $param,
            int    $current,
            string $tab,
            array  $active_rounds
        ): void {
            echo '<form class="form-inline mb-2" method="get" style="display:inline-block;">';
            echo '<input type="hidden" name="tab" value="' . $tab . '">';
            echo '<select id="' . $htmlId . '" name="' . $param .
                '" class="form-select form-select-sm" onchange="this.form.submit()">';
            echo '<option value="0"' . ($current === 0 ? ' selected' : '') . '>' .
                vars('all_application_rounds') . '</option>';
            foreach ($active_rounds as $rid => $round) {
                echo '<option value="' . $rid . '"' .
                    ($current === (int)$rid ? ' selected' : '') . '>' .
                    htmlspecialchars_decode((string)$round['name']) . '</option>';
            }
            echo '</select></form>';
        };

        $sel_pn = $loadRound('rdn_p', 'genehmigung_round_n_p');
        $sel_an = $loadRound('rdn_a', 'genehmigung_round_n_a');
        $sel_dn = $loadRound('rdn_d', 'genehmigung_round_n_d');

        $sel_pr = $loadRound('rdr_p', 'genehmigung_round_r_p');
        $sel_ar = $loadRound('rdr_a', 'genehmigung_round_r_a');
        $sel_dr = $loadRound('rdr_d', 'genehmigung_round_r_d');

        $filtered_pending_la   = $byRound($pending_la, $sel_pn);
        $filtered_approved_la  = $byRound($approved_la, $sel_an);
        $filtered_denied_la    = $byRound($denied_la, $sel_dn);

        $filtered_pending_vlg  = $byRound($pending_vlg, $sel_pr);
        $filtered_approved_vlg = $byRound($approved_vlg, $sel_ar);
        $filtered_denied_vlg   = $byRound($denied_vlg, $sel_dr);

        require_once($this->url_ftp . 'templates/top.php');
        echo content(56);
        if (!empty($active_rounds)) {
            echo '<p><a href="' . $this->url_lang . $this->file_url . 'Neu/Course" 
          class="btn btn-primary" role="button">
          <span class="glyphicon glyphicon-plus"></span> ' .
                vars('new_assignment') . '</a></p>';
        } else {
            echo '<h3>' . vars('no_LA_request') . '</h3>';
        }

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '  <li class="nav-item"><a class="nav-link' . ($tab === 'new' ? ' active' : '') .
            '" href="' . $this->url_lang . $this->file_url . '?tab=new">' .
            vars('new_application') . '</a></li>';
        echo '  <li class="nav-item"><a class="nav-link' . ($tab === 'renewal' ? ' active' : '') .
            '" href="' . $this->url_lang . $this->file_url . '?tab=renewal">' .
            vars('renewal') . '</a></li>';
        echo '</ul><p></p>';

        if ($tab === 'new') {
            $hasNew = !empty($pending_la) ||
                !empty($approved_la) ||
                !empty($denied_la);

            if (!$hasNew) {
                echo '<p>' . vars('no_assignment') . '</p>';
            } else {

                if (!empty($pending_la)) {
                    echo '<h2>' . vars('pend_assignment') . '</h2>';
                    $printRoundSelect('round_new_pending', 'rdn_p', $sel_pn, $tab, $active_rounds);

                    echo '<table class="table table-striped"><thead>
                    <tr >
                    <th style="width: 1%;">ID</th>
                    <th style="width: 20%;">' . vars('dozent') . '</th>
                    <th style="width: 20%; ">' . vars('veranstaltung') . '</th>
                    <th style="width: 10%;">Status</th>
                    <th style="width: 5%;">' .vars('prop_round') . '</th>
                    <th style="width: 1%;">' . vars('action') .'</th></tr></thead><tbody>';
                    foreach ($filtered_pending_la as $la_edit_data) {
                        echo '<tr>';
                        echo '<td>' . $this->config['school'] . '-LA-' . $la_edit_data['did'] . '</td>';
                        echo '<td >' . $la_edit_data['titel']. ' ' .
                            $la_edit_data['family_name'] . ' ' .
                            $la_edit_data['personal_name'] . '</td>';
                        echo '<td style="overflow-wrap: break-word; word-break: break-all;">' . $la_edit_data['la_title'] . '</td>';

                        /* status */
                        echo '<td>';
                        if ($la_edit_data['status'] == '1') {
                            echo vars('submitted');
                        } elseif ($la_edit_data['status'] == '2') {
                            echo vars('status_account_creation');
                        } elseif ($la_edit_data['status'] == '3') {
                            echo vars('status_lecturer_signing');
                        } elseif ($la_edit_data['status'] == '4') {
                            echo vars('formal_approve');
                        } elseif ($la_edit_data['status'] == '5') {
                            echo vars('sc_approve');
                        } elseif ($la_edit_data['status'] == '6') {
                            echo vars('status_hr_department');
                        } elseif ($la_edit_data['status'] == '0') {
                            echo '<a href="' . $this->url_lang . $this->file_url .
                                'bearbeiten/' . $la_edit_data['did'] .
                                '" class="btn btn-primary" role="button">
                         <span class="glyphicon glyphicon-edit"></span> ' .
                                vars('edit') . '</a>';
                        }
                        echo '</td>';

                        echo '<td>' . ($la_edit_data['application_round_name'] === '' ? 'None'
                                : $la_edit_data['application_round_name']) . '</td>';

                        /* actions */
                        echo '<td><div class="btn-group">';
                        if (!$la_edit_data['status']) {
                            echo '<a href="' . $this->url_lang . $this->file_url .
                                'loeschen/' . $la_edit_data['did'] .
                                '" class="btn btn-danger table-btn">
                         <span class="glyphicon glyphicon-trash"></span> ' .
                                vars('delete') . '</a>';
                        }
                        echo '<a href="' . $this->url_lang . $this->file_url .
                            'Ansicht/' . $la_edit_data['did'] .
                            '" class="btn btn-info table-btn">
                     <span class="glyphicon glyphicon-info-sign"></span> ' .
                            vars('details') . '</a>';
                        echo '</div></td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table>';
                }

                if (!empty($approved_la)) {
                    echo '<h2>' . vars('app_assignment') . '</h2>';
                    $printRoundSelect('round_new_approved', 'rdn_a', $sel_an, $tab, $active_rounds);

                    echo '<table class="table table-striped"><thead>
                    <tr><th>ID</th><th>' . vars('dozent') . '</th><th>' .
                        vars('veranstaltung') . '</th><th>' . vars('dauer') .
                        '</th><th>' . vars('prop_round') . '</th><th>Details</th></tr>
                  </thead><tbody>';
                    foreach ($filtered_approved_la as $la_edit_data) {
                        echo '<tr>';
                        echo '<td><div>' . $this->config['school'] . '-LA-' .
                            $la_edit_data['did'] . '</div>
                      <div class="text-danger">' .
                            ($la_edit_data['status'] == '7'
                                ? vars('no_longer_extentable') : '') .
                            '</div></td>';
                        echo '<td>' . $la_edit_data['titel'] . ' ' .
                            $la_edit_data['family_name'] . ' ' .
                            $la_edit_data['personal_name'] . '</td>';
                        echo '<td>' . $la_edit_data['la_title'] . '</td>';
                        echo '<td>' . $la_edit_data['dauer_h'] . ' SWS</td>';
                        echo '<td>' . ($la_edit_data['application_round_name'] === '' ? 'None'
                                : $la_edit_data['application_round_name']) . '</td>';
                        echo '<td><a href="' . $this->url_lang . $this->file_url .
                            'Ansicht/' . $la_edit_data['did'] .
                            '" class="btn btn-info">
                     <span class="glyphicon glyphicon-info-sign"></span> ' .
                            vars('details') . '</a></td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table>';
                }

                if (!empty($denied_la)) {
                    echo '<h2>' . vars('rej_assignment') . '</h2>';
                    $printRoundSelect('round_new_denied', 'rdn_d', $sel_dn, $tab, $active_rounds);

                    echo '<table class="table table-striped"><thead>
                    <tr><th>ID</th><th>' . vars('dozent') . '</th><th>' .
                        vars('veranstaltung') . '</th><th>' . vars('dauer') .
                        '</th><th>' . vars('prop_round') . '</th></tr>
                  </thead><tbody>';
                    foreach ($filtered_denied_la as $la_edit_data) {
                        echo '<tr>';
                        echo '<td>' . $this->config['school'] . '-LA-' .
                            $la_edit_data['did'] . '</td>';
                        echo '<td>' . $la_edit_data['titel'] . ' ' .
                            $la_edit_data['family_name'] . ' ' .
                            $la_edit_data['personal_name'] . '</td>';
                        echo '<td>' . $la_edit_data['la_title'] . '</td>';
                        echo '<td>' . $la_edit_data['dauer_h'] . ' SWS</td>';
                        echo '<td>' . ($la_edit_data['application_round_name'] === '' ? 'None'
                                : $la_edit_data['application_round_name']) . '</td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table>';
                }
            }
        }

        if ($tab === 'renewal') {
            $hasRenewal = !empty($pending_vlg) ||
                !empty($approved_vlg) ||
                !empty($denied_vlg);

            if (!$hasRenewal) {
                echo '<p>' . vars('no_assignment') . '</p>';
            } else {
                echo '
                <cite class="me-2">' . vars('la_renewal_button_txt') . '</cite>';
                echo '<a href="' . $this->url_lang .
                    'Lehrauftraege/Verlaengerung/verlaengern/" class="btn btn-primary" role="button">
         <span class="glyphicon glyphicon-expand" aria-hidden="true"></span> '
                    . vars('renew') .      // same label the Verlängerung page uses
                    '</a>';

                if (!empty($pending_vlg)) {
                    echo '<h2>' . vars('pend_assignment_renew') . '</h2>';
                    $printRoundSelect('round_renew_pending', 'rdr_p', $sel_pr, $tab, $active_rounds);

                    echo '<table class="table table-striped"><thead>
                    <tr><th>ID</th><th>' . vars('dozent') . '</th><th>' .
                        vars('veranstaltung') . '</th><th>Status</th><th>' .
                        vars('prop_round') . '</th><th>' . vars('action') .
                        '</th></tr></thead><tbody>';
                    foreach ($filtered_pending_vlg as $la_edit_data) {
                        echo '<tr>';
                        echo '<td>' . $this->config['school'] . '-VLG-' .
                            $la_edit_data['vlg_id'] . '</td>';
                        echo '<td>' . $la_edit_data['dozent_titel'] . ' ' .
                            $la_edit_data['dozent_vorname'] . ' ' .
                            $la_edit_data['personal_name'] . '</td>';
                        echo '<td>' . $la_edit_data['veranstaltung'] . '</td>';

                        /* status */
                        echo '<td>';
                        if ($la_edit_data['formal_vlg'] && $la_edit_data['sc_vlg']) {
                            echo vars('renewed_sc');
                        } elseif ($la_edit_data['formal_vlg']) {
                            echo vars('renewed_formal');
                        } elseif ($la_edit_data['sc_vlg']) {
                            echo '<a href="' . $this->url_lang . $this->file_url .
                                'bearbeiten/' . $la_edit_data['did'] .
                                '" class="btn btn-primary">
                                <span class="glyphicon glyphicon-edit"></span> ' .
                                vars('edit') . '</a>';
                        } else {
                            echo vars('renewed_upcoming');
                        }
                        echo '</td>';

                        echo '<td>' . ($la_edit_data['name'] === '' ? 'None'
                                : $la_edit_data['name']) . '</td>';

                        /* actions */
                        echo '<td><div class="btn-group">';
                        if (!$la_edit_data['formal_vlg'] && !$la_edit_data['sc_vlg']) {
                            echo '<a href="' . $this->url_lang . $this->file_url .
                                'loeschen_vlg/' . $la_edit_data['vlg_id'] .
                                '" class="btn btn-danger table-btn">
                         <span class="glyphicon glyphicon-trash"></span> ' .
                                vars('delete') . '</a>';
                        }
                        echo '<a href="' . $this->url_lang . $this->file_url .
                            'Ansicht_vlg/' . $la_edit_data['vlg_id'] .
                            '" class="btn btn-info table-btn">
                     <span class="glyphicon glyphicon-info-sign"></span> ' .
                            vars('details') . '</a>';
                        echo '</div></td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table>';
                }

                if (!empty($approved_vlg)) {
                    echo '<h2>' . vars('app_assignment_renew') . '</h2>';
                    $printRoundSelect('round_renew_approved', 'rdr_a', $sel_ar, $tab, $active_rounds);

                    echo '<table class="table table-striped"><thead>
                          <tr>
                              <th>ID</th>
                              <th>' . vars('dozent') . '</th>
                              <th>' . vars('art') . '</th>
                              <th>' . vars('veranstaltung') . '</th>
                              <th>' . vars('dauer') . '</th>
                              <th>' . vars('prop_round') . '</th>
                              <th>' . vars('details') . '</th>
                          </tr>
                      </thead><tbody>';

                    foreach ($filtered_approved_vlg as $vlg) {
                        echo '<tr>';
                        echo '<td>' . $this->config['school'] . '-VLG-' . $vlg['vlg_id'] . '</td>';
                        echo '<td>' . $vlg['dozent_titel'] . ' ' .
                            $vlg['dozent_vorname'] . ' ' .
                            $vlg['personal_name'] . '</td>';
                        echo '<td>' . $this->vl_type_options[$vlg['type']] . '</td>';
                        echo '<td>' . $vlg['veranstaltung'] . '</td>';
                        echo '<td>' . $vlg['dauer_h'] . ' SWS</td>';
                        echo '<td>' . ($vlg['name'] === '' ? 'None' : $vlg['name']) . '</td>';
                        echo '<td><a href="' . $this->url_lang . $this->file_url .
                            'Ansicht_vlg/' . $vlg['vlg_id'] .
                            '" class="btn btn-info btn-sm">
                         <span class="glyphicon glyphicon-info-sign"></span> ' .
                            vars('details') . '</a></td>';
                        echo '</tr>';
                    }

                    echo '</tbody></table>';
                }

                if (!empty($denied_vlg)) {
                    echo '<h2>' . vars('rej_assignment_renew') . '</h2>';
                    $printRoundSelect('round_renew_denied', 'rdr_d', $sel_dr, $tab, $active_rounds);

                    echo '<table class="table table-striped"><thead>
                    <tr><th>ID</th><th>' . vars('dozent') . '</th><th>' .
                        vars('veranstaltung') . '</th><th>' . vars('dauer') .
                        '</th><th>' . vars('prop_round') . '</th></tr>
                  </thead><tbody>';
                    foreach ($filtered_denied_vlg as $la_edit_data) {
                        echo '<tr>';
                        echo '<td>' . $this->config['school'] . '-VLG-' .
                            $la_edit_data['vlg_id'] . '</td>';
                        echo '<td>' . $la_edit_data['dozent_titel'] . ' ' .
                            $la_edit_data['dozent_vorname'] . ' ' .
                            $la_edit_data['personal_name'] . '</td>';
                        echo '<td>' . $la_edit_data['veranstaltung'] . '</td>';
                        echo '<td>' . $la_edit_data['dauer_h'] . ' SWS</td>';
                        echo '<td>' . ($la_edit_data['name'] === '' ? 'None'
                                : $la_edit_data['name']) . '</td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table>';
                }
            }
        }

        require_once($this->url_ftp . 'templates/bottom.php');
    }



    /**
     * @param array<int, array> $all_files
     * @param array<int|string> $anrede_options
     * @param array<int|string> $besoldet_options
     * @param array<int|string> $bscmsc_options
     * @param array<string, mixed> $la_edit_data
     * @param array<string, mixed> $request
     * @param array<int|string> $round_options
     * @param array<int|string> $semester_options
     * @param array<int|string> $studiengang
     * @param array<int|string> $vl_art_options
     * @param array<int|string> $vl_type_options
     * @param array<int|string> $yesno_options
     * @param string $bestaetigung
     */
    public function edit_form(PolyForm $form, int $id, array $request, array $all_files, array $round_options, array $la_edit_data, array $studiengang, array $bscmsc_options, array $vl_type_options, array $vl_art_options, array $besoldet_options, array $renumeration_options, array $funding_organization_options, string $js_optional_section, array $semester_options, array $yesno_options, array $anrede_options, string $bestaetigung, string $rem_justification, string $justification_compulsory, string $modul, string $publication_list): PolyForm
    {
        global $config;
        $active_tab =  $_GET['tab'] ?? 'default';
        $config['js'] .= '<script> $(document).ready(function() {
                              function toggleFields() {
                                var hasTumExp = $("#tum_lehrerfahrung").val();
                                if (hasTumExp === "1") {
                                    $("#additional_fields").show();
                                } else if (hasTumExp === "2") {
                                    $("#additional_fields").show();
                                } else {
                                    $("#additional_fields").hide();
                                }
                            }
                            toggleFields();
                            $("#tum_lehrerfahrung").change(function() {
                                toggleFields();
                            });
                                });
                        </script>';
        echo content(63);
        echo '<h2>'.vars('edit_assignment').'</h2>';

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item">';
        echo '<a class="nav-link';
        if ($active_tab == 'veranstaltung') {
            echo ' active';
        }
        echo '" href="#veranstaltung" aria-controls="veranstaltung" role="tab" data-bs-toggle="tab">'.vars('daten_lehrveranstaltung').'</a>';
        echo '</li>';

        echo '<li class="nav-item">';
        echo '<a class="nav-link';
        if ($active_tab == 'dozent') {
            echo ' active';
        }
        echo '" href="#dozent" aria-controls="dozent" role="tab" data-bs-toggle="tab">'.vars('daten_dozent').'</a>';
        echo '</li>';

        echo '<li class="nav-item">';
        echo '<a class="nav-link';
        if ($active_tab == 'anlagen') {
            echo ' active';
        }
        echo '" href="#anlagen" aria-controls="anlagen" role="tab" data-bs-toggle="tab">'.vars('attachments').'</a>';
        echo '</li>';
        echo '</ul>';

        echo '<p></p>';
        $form->initialize($this->url_lang . $this->file_url . 'bearbeiten/' . $id, 'edited', 'post', 'multipart/form-data');

        echo '<div class="tab-content">';
        echo '<div role="tabpanel" class="jumbotron tab-pane';
        if ($active_tab == 'veranstaltung') {
            echo ' active';
        }
        echo '" id="veranstaltung">';
        echo '<h3>'.vars('daten_lehrveranstaltung').'</h3>';
        $application_round_validation = function ($value) use ($round_options, &$active_tab) {
            if ($value < 1 || !array_key_exists($value, $round_options)) {
                if ($active_tab == 'default') {
                    $active_tab = 'veranstaltung';
                }
                return 1;
            }
            return 0;
        };
        $form->add(
            (new Select('application_round', $round_options))
                ->setDefaultValue($la_edit_data['round_id'])
                ->setTitle(vars('prop_round'))
                ->setMandatory(true)
                ->setValidation($application_round_validation)
        );

        $studiengangValidation = function ($value) use ($studiengang) {
            if ($value < 1 or !array_key_exists($value, $studiengang)) {
                return 1;
            }
            return 0;
        };
        $form->add(
            (new Select('studiengang', $studiengang))
                ->setDefaultValue($la_edit_data['studiengang_id'])
                ->setValidation($studiengangValidation)
        );

        $form->add(
            (new FormField('lehrveranstaltung'))
                ->setDefaultValue($la_edit_data['la_title'])
        );

        $module_number_validation = function ($value) {
            if (strlen((string) $value) > 255) {
                return 1;
            }
            return 0;
        };
        $form->add(
            (new FormField('module_number'))
                ->setRequired(false)
                ->setDefaultValue($la_edit_data['modul_nr'])
                ->setValidation($module_number_validation)
        );

        $lv_number_validation = function ($value) {
            if (strlen((string) $value) > 255) {
                return 1;
            }
            return 0;
        };
        $form->add(
            (new FormField('lv_number'))
                ->setRequired(false)
                ->setDefaultValue($la_edit_data['lehrveranstaltung_nr'])
                ->setValidation($lv_number_validation)
        );

        $lv_type_validation = function ($value) use ($vl_type_options) {
            if ($value < 1 || !array_key_exists($value, $vl_type_options)) {
                return 1;
            }
            return 0;
        };
        $form->add(
            (new Select('lv_type', $vl_type_options))
                ->setDefaultValue($la_edit_data['course_format'])
                ->setValidation($lv_type_validation)
        );

        $lv_art_validation = function ($value) use ($vl_art_options) {
            if ($value < 1 || !array_key_exists($value, $vl_art_options)) {
                return 1;
            }
            return 0;
        };
        $form->add(
            (new Select('lv_art', $vl_art_options))
                ->setDefaultValue($la_edit_data['course_type'])
                ->setValidation($lv_art_validation)
        );

        $besoldet_validation = function ($value) use ($besoldet_options) {
            if ($value < 1 || !array_key_exists($value, $besoldet_options)) {
                return 1;
            }
            return 0;
        };

        $config['js'] .= $js_optional_section;

        $form->optional_section('lv_besoldung', [
            (new Select('lv_funding_organization', $funding_organization_options))
                ->setDefaultValue((string)$la_edit_data['funding_organization']),
            (new FormField('lv_initiative'))
                ->setDefaultValue((string)$la_edit_data['initiative']),
            (new FormField('lv_kostenstelle'))
                ->setDefaultValue((string)$la_edit_data['kostenstelle']),
            (new FormField('lv_fonds'))
                ->setDefaultValue((string)$la_edit_data['fonds']),
            (new FormField('lv_hourly_rate'))
                ->setDefaultValue((string)$la_edit_data['hourly_rate']),
            (new TextArea('lv_nonstandard_rate_reason'))
                ->setDefaultValue((string)$la_edit_data['nonstandard_rate_reason'])

        ], $besoldet_options, $la_edit_data['la_paid'], "1", true, $besoldet_validation, false, true, vars('lv_besoldung'));



        $form->add(
            (new FormField('lv_dauer'))
                ->setDefaultValue($la_edit_data['dauer_h'])
                ->setInputAddon('SWS')
        );

        $fachsemester_validation = function ($value) {
            if ($value === '') {
                return 0;
            } elseif (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                return 0;
            } else {
                return 1;
            }
        };
        $form->add(
            (new FormField('fachsemester'))
                ->setRequired(false)
                ->setDefaultValue($la_edit_data['fachsemester'] ?? '')
                ->setValidation($fachsemester_validation)
        );

        $semester_validation = function ($value) use ($semester_options) {
            if ($value == -1 || !array_key_exists($value, $semester_options)) {
                return 1;
            }
            return 0;
        };
        //        $form->add(
        //            (new Select('semester', $semester_options))
        //                ->setDefaultValue($la_edit_data['semester'])
        //                ->setValidation($semester_validation)
        //        );

        $block_validation = function ($value) use ($yesno_options) {
            if ($value < 1 || !array_key_exists($value, $yesno_options)) {
                return 1;
            }
            return 0;
        };
        $form->add(
            (new Select('block', $yesno_options))
                ->setDefaultValue($la_edit_data['block'])
                ->setValidation($block_validation)
        );

        $form->add(
            (new FormField('credits'))
                ->setDefaultValue((string)$la_edit_data['credits'])
                ->setInputAddon('ECTS')
        );

        echo '</div>';

        echo '<div role="tabpanel" class="jumbotron tab-pane';
        if ($active_tab == 'dozent') {
            echo ' active';
        }
        echo '" id="dozent">';
        echo '<h3>'.vars('daten_dozent').'</h3>';

        $tum_lehrerfahrung_validation = function ($value) use ($yesno_options, &$active_tab) {
            if ($value < 1 or !array_key_exists($value, $yesno_options)) {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }
                return 1;
            }
            return 0;
        };
        $lehrerfahrung_validation = function ($value) use ($yesno_options, &$active_tab) {
            if ($_POST['tum_lehrerfahrung'] == "2" and ($value < 1 or !array_key_exists($value, $yesno_options))) {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }
                return 1;
            }
            return 0;
        };
        $requiredValidation = function ($value) use (&$active_tab) {
            if ($_POST['tum_lehrerfahrung'] == "2" and empty($value) and strlen($value) > 150) {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }
                return 1;
            }
            return 0;
        };
        $requiredValidationTitel = function ($value) use (&$active_tab) {
            if ($_POST['tum_lehrerfahrung'] == "2" and !empty($value) and strlen($value) > 50) {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }
                return 1;
            }
            return 0;
        };



        $form->optional_section('tum_lehrerfahrung', [
            (new FormField('titel'))
                ->setDefaultValue($la_edit_data['titel'] ?? '')
                ->setValidation($requiredValidationTitel)
                ->setRequired(false),
            (new FormField('nachname'))
                ->setDefaultValue($la_edit_data['family_name'] ?? '')
                ->setValidation($requiredValidation)
                ->setMandatory(),
            (new FormField('vorname'))
                ->setDefaultValue($la_edit_data['personal_name'] ?? '')
                ->setValidation($requiredValidation)
                ->setMandatory(),
            (new Select('lehrerfahrung', $yesno_options))
                ->setDefaultValue($la_edit_data['lehrerfahrung'] ?? '1')
                ->setHelpText(vars('lehrerfahrung_small'))
                ->setValidation($lehrerfahrung_validation)
                ->setMandatory()
        ], $yesno_options, $la_edit_data['tum_lehrerfahrung'] ?? '-1', "2", true, $tum_lehrerfahrung_validation, false, true, vars('tum_lehrerfahrung_small'));

        echo '<div id="additional_fields">';

        $email_validation = function ($value) use (&$active_tab) {
            if (($value == '' or !valid_email($value))) {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }
                return 1;

            } elseif (!get_tum_credentials($value) and $_POST['tum_lehrerfahrung'] == "1") {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }
                return $_SESSION['error'] = 'Not valid TUM email';

            }

            return 0;
        };

        $form->add(
            (new FormField('email'))
                ->setDefaultValue($la_edit_data['private_email'] ?? '')
                ->setValidation($email_validation)
                ->setMandatory()
        );

        $anrede_validation = function ($value) use ($anrede_options, $active_tab) {
            if ($value < 0 || !array_key_exists($value, $anrede_options)) {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }

                return 1;
            }
            return 0;
        };
        $form->add(
            (new Select('anrede', $anrede_options))
                ->setDefaultValue($la_edit_data['gender'] ?? '0')
                ->setValidation($anrede_validation)
                ->setMandatory()
        );


        echo '</div>';


        $lehrdeputate_erf_validation = function ($value) use ($yesno_options, &$active_tab) {
            if ($value < 1 || !array_key_exists($value, $yesno_options)) {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }

                return 1;
            }
            return 0;
        };
        $form->add(
            (new Select('lehrdeputate_erf', $yesno_options))
                ->setDefaultValue($la_edit_data['lehrdeputate_erf'] ?? '')
                ->setHelpText(vars('lehrdeputate_erf_small'))
                ->setValidation($lehrdeputate_erf_validation)
                ->setMandatory()
        );

        $form->add(
            (new FormField('weitere_la'))
                ->setRequired(false)
                ->setDefaultValue($la_edit_data['weitere_la'] ?? '0')
                ->setInputAddon('SWS')
                ->setHelpText(vars('weitere_la_small'))
        );

        if (isset($_POST['tum_lehrerfahrung'])) {
            if ($_POST['tum_lehrerfahrung'] == '1' and $_POST['email'] == '') {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }
            } elseif ($_POST['tum_lehrerfahrung'] == '2'  and ($_POST['titel'] == '' or $_POST['nachname'] == '' or $_POST['vorname'] == '')) {
                if ($active_tab == 'default') {
                    $active_tab = 'dozent';
                }
            }
        }

        echo '</div>';

        echo '<div role="tabpanel" class="jumbotron tab-pane';
        if ($active_tab == 'anlagen') {
            echo ' active';
        }
        echo '" id="anlagen">';
        echo '<h3>'.vars('attachments').'</h3>';

        # Anlagen
        // uncomment once legal requirements are clear ( tum experience ) remove below block mark with start to end
        //            if(
        //                $la_edit_data['tum_lehrerfahrung'] != 1
        //            ) {
        //                # Begründung allgemein
        //                $filehelpttext = '';
        //                if (!empty($la_edit_data['file_general_justification'])) {
        //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_general_justification'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
        //                }
        //                $la_edit->file('file_general_justification', $filehelpttext, $repair['file_general_justification']);
        //                # Modulbeschreibung
        //                $filehelpttext = '';
        //                if (!empty($la_edit_data['file_module_description'])) {
        //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
        //                }
        //                $la_edit->file('file_module_description', $filehelpttext, $repair['file_module_description']);
        //
        //
        //            } elseif ($modul == 1) {
        //                # Modulbeschreibung
        //                $filehelpttext = '';
        //                if (!empty($la_edit_data['file_module_description'])) {
        //                    $filehelpttext = 'Aktuelle Datei: <a href="' . $url_lang . 'Download/LA/' . $la_edit_data['file_module_description'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
        //                }
        //                $la_edit->file('file_module_description', $filehelpttext, $repair['file_module_description']);
        //
        //            }
        //start


        # Anlagen
        foreach ($all_files as $individual_file) {
            $fileInput = new PdfFileInput($individual_file['type'], 60, true);

            // Set help text if the file exists
            if (in_array($individual_file['id'], $la_edit_data['files'])) {
                $fileHelpText = 'Aktuelle Datei: <a href="' . $this->url_lang . 'Download/LA/' .$la_edit_data['id'] .'/'. $individual_file['id'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i> Download</a>';
                $fileInput->setHelpText($fileHelpText)->setUploaded()->setRequired(false)->setMandatory(false);
            }

            // Apply specific logic for individual files
            /**
             * @var array{sess: array{error: string}} $request
             */
            if ($individual_file['type'] == 'file_module_description' && $modul) {
                if ($modul == 0) {
                    $form->add(in_array($individual_file['id'], $la_edit_data['files']) ? $fileInput : $fileInput->setMandatory());
                    if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
                        if ($active_tab == 'default') {
                            $active_tab = 'anlagen'; // Set active tab to highlight validation error
                        }
                    }
                } elseif ($modul == 1) {
                    $form->add($fileInput->setRequired(false));
                }
            } elseif ($individual_file['type'] == 'file_remuneration_justification' && isset($la_edit_data['la_paid'])) {
                if ($la_edit_data['la_paid'] == 1) {
                    if ($rem_justification == 0) {
                        $form->add(in_array($individual_file['id'], $la_edit_data['files']) ? $fileInput : $fileInput->setMandatory());
                        if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
                            if ($active_tab == 'default') {
                                $active_tab = 'anlagen';
                            }
                        }
                    } elseif ($rem_justification == 1) {
                        $form->add($fileInput->setRequired(false));
                    }
                }
            } elseif ($individual_file['type'] == 'file_pflichtfach' && isset($la_edit_data['course_type'])) {
                if ($la_edit_data['course_type'] == 1) {
                    if ($justification_compulsory == 0) {
                        $form->add(in_array($individual_file['id'], $la_edit_data['files']) ? $fileInput : $fileInput->setMandatory());
                        if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
                            if ($active_tab == 'default') {
                                $active_tab = 'anlagen';
                            }
                        }
                    } elseif ($justification_compulsory == 1) {
                        $form->add($fileInput->setRequired(false));
                    }
                }
            } elseif ($individual_file['type'] == 'file_publication_list' && $publication_list) {
                if ($publication_list == 0) {
                    $form->add(in_array($individual_file['id'], $la_edit_data['files']) ? $fileInput : $fileInput->setMandatory());
                    if ($fileInput->validate() && !empty($request['sess']['error']) && $request['sess']['error'] == vars('enter_valid_data')) {
                        if ($active_tab == 'default') {
                            $active_tab = 'anlagen';
                        }
                    }
                } elseif ($publication_list == 1) {
                    $form->add($fileInput->setRequired(false));
                }
            } else {
                // Default case for all other files
                if ($fileInput->validate() && !empty($_POST)) {
                    if ($active_tab == 'default') {
                        $active_tab = 'anlagen'; // Set active tab to highlight validation error
                    }
                }
                $form->add(in_array($individual_file['id'], $la_edit_data['files']) ? $fileInput : $fileInput->setMandatory());

            }
        }

        echo '</div>';
        echo '</div>';

        $config['js'] .= '<script>
                            document.addEventListener("DOMContentLoaded", function () {
                                const activeTab = "' . htmlspecialchars(($active_tab == 'default') ? 'veranstaltung' : $active_tab, ENT_QUOTES, 'UTF-8') . '";
                                const targetTab = document.querySelector(`a[href="#${activeTab}"]`);
                                if (targetTab) {
                                    targetTab.click(); // Activate the tab with errors
                                }
                            });
                        </script>';

        if ($bestaetigung) {
            $form->add((new Checkbox('completed', [1 => vars('completed_hint')])));
        }

        $form->transact(vars('save'), $this->url_lang . $this->file_url);

        return $form;
    }

    /**
     * @param array<int|string> $anrede_options
     * @param array<int|string> $besoldet_options
     * @param array<int|string> $bscmsc_options
     * @param array<int|string> $genehmigt_options
     * @param array<int> $la
     * @param array<int|string> $yesno_options
     * @param string $school_short
     * @param array<int|string> $vl_art_options
     * @param array<int|string> $semester_options
     */
    public function details(array $la, array $yesno_options, string $school_short, array $bscmsc_options, array $vl_art_options, array $besoldet_options, array $semester_options, array $genehmigt_options, array $anrede_options, array $funding_organization_options, array $all_files): void
    {
        $la_id = $la['id'];
        if (strlen((string) $la['id']) == 1) {
            $la['id'] = '00'.$la['id'];
        }
        if (strlen((string) $la['id']) == 2) {
            $la['id'] = '0'.$la['id'];
        }
        $id = $school_short.'-LA-'.$la['id'];

        $status_detail = "";
        if ($la['status'] == '1') {
            $status_detail = vars('submitted');
        } elseif ($la['status'] == '2') {
            $status_detail =  vars('status_account_creation');
        } elseif ($la['status'] == '3') {
            $status_detail =  vars('status_lecturer_signing');
        } elseif ($la['status'] == '4') {
            $status_detail =  vars('formal_approve');
        } elseif ($la['status'] == '5') {
            $status_detail =  vars('sc_approve');
        } elseif ($la['status'] == '6') {
            $status_detail =  vars('status_hr_department');
        } elseif ($la['status'] == '0') {
            $status_detail =  vars('handed_in');
        } else {
            $status_detail =  vars('approved_requests');
        }

        require_once($this->url_ftp.'templates/top.php');
        echo content(56);
        echo '<h2>'.$id.'</h2>';
        echo '<h3>'.vars('veranstaltung').'</h3>
		<table class="table table-striped">
		<tr><td><strong>'.vars('chair').'</strong></td><td colspan="2">'.htmlspecialchars_decode((string) $la['lehrstuhl']).'</td></tr>		
        <tr><td><strong>'.vars('prop_round').'</strong></td><td colspan="2">'.$la['application_round_name'].'</td></tr>
        <tr><td><strong>'.vars('lehrveranstaltung').'</strong></td><td colspan="2">'.$la['la_title'].'</td></tr>
        <tr><td><strong>'.vars('module_number').'</strong></td><td colspan="2">'.$la['modul_nr'].'</td></tr>
        <tr><td><strong>'.vars('lv_number').'</strong></td><td colspan="2">'.$la['lehrveranstaltung_nr'].'</td></tr>
		<tr><td><strong>'.vars('vl_type').'</strong></td><td colspan="2">'.$this->vl_type_options[$la['course_format']].'</td></tr>
		<tr><td><strong>'.vars('lv_art').'</strong></td><td colspan="2">'.$vl_art_options[$la['course_type']].'</td></tr>
		<tr><td><strong>'.vars('lv_besoldung').'</strong></td><td colspan="2">'.$besoldet_options[$la['la_paid']].'</td></tr>
		<tr><td><strong>'.vars('lv_funding_organization').'</strong></td><td colspan="2">'.$funding_organization_options[$la['funding_organization']].'</td></tr>
		<tr><td><strong>'.vars('lv_initiative').'</strong></td><td colspan="2">'.$la['initiative'].'</td></tr>
		<tr><td><strong>'.vars('lv_kostenstelle').'</strong></td><td colspan="2">'.$la['kostenstelle'].'</td></tr>
		<tr><td><strong>'.vars('lv_fonds').'</strong></td><td colspan="2">'.$la['fonds'].'</td></tr>
		<tr><td><strong>'.vars('lv_hourly_rate').'</strong></td><td colspan="2">'.$la['hourly_rate'].'</td></tr>
		<tr><td><strong>'.vars('lv_nonstandard_rate_reason').'</strong></td><td colspan="2">'.$la['nonstandard_rate_reason'].'</td></tr>
		<tr><td><strong>'.vars('lv_dauer').'</strong></td><td colspan="2">'.$la['dauer_h'].' SWS</td></tr>
		<tr><td><strong>'.vars('fachsemester').'</strong></td><td colspan="2">'.$la['fachsemester'].'</td></tr>
		<tr><td><strong>'.vars('semester').'</strong></td><td colspan="2">'.$la['predefined_semester'].'</td></tr>
		<tr><td><strong>'.vars('blockveranstaltung').'</strong></td><td colspan="2">'.$yesno_options[$la['block']].'</td></tr>
		<tr><td><strong>'.vars('credits').'</strong></td><td colspan="2">'.$la['credits'].' ECTS</td></tr>
		<tr><td><strong>'.vars('status').'</strong></td><td colspan="2">'.$status_detail.'</td></tr>
		<tr><td><strong>'.vars('antragsteller').'</strong></td><td colspan="2">'.$la['firstname_la'].' '.$la['lastname_la'].'<br>'.$la['email_la'].'</td></tr>
		</table>
		<h3>'.vars('dozent').'</h3>
		<table class="table table-striped">
		<tr><td><strong>'.vars('anrede').'</strong></td><td colspan="2">'.$anrede_options[$la['gender']].'</td></tr>
		<tr><td><strong>'.vars('title').'</strong></td><td colspan="2">'.$la['titel'].'</td></tr>
		<tr><td><strong>'.vars('nachname').'</strong></td><td colspan="2">'.$la['family_name'].'</td></tr>
		<tr><td><strong>'.vars('vorname').'</strong></td><td colspan="2">'.$la['personal_name'].'</td></tr>
		<tr><td><strong>'.vars('email').'</strong></td><td colspan="2">'.$la['private_email'].'</td></tr>
		<tr><td><strong>'.vars('lehrerfahrung').'</strong></td><td colspan="2">'.$yesno_options[$la['lehrerfahrung'] != '' ? $la['lehrerfahrung'] : -1].'</td></tr>
		<tr><td><strong>'.vars('lehrdeputate_erf').'</strong></td><td colspan="2">'.$yesno_options[$la['lehrdeputate_erf'] != '' ? $la['lehrdeputate_erf'] : -1].'</td></tr>
		<tr><td><strong>'.vars('weitere_la').'</strong></td><td colspan="2">'.$la['weitere_la'].' SWS</td></tr>
		</table>';
        /*echo '<h3>Verantwortlich</h3>';
        echo '<table class="table table-striped">
        <tr><td><strong>'.vars('name').'</strong></td><td>'.$la['firstname'].' '.$la['lastname'].'</td></tr>';
        echo '<tr><td><strong>'.vars('email').'</strong></td><td>'.$la['contact_mail'].'</td></tr>';
        echo '</table>';*/
        $this->file_detail->renderFilesDetails($all_files, $la['la_files'], $la['did']);

        echo '<p><a href="'.$this->url_lang.$this->file_url.'" role="button" class="btn btn-secondary">'.vars('back').'</a></p>';

        require_once($this->url_ftp.'templates/bottom.php');
    }

    /**
     * @param array<string> $ver
     * @param array<int|string> $yesno_options
     * @param string $school_short
     * @param array<int|string> $bscmsc_options
     * @param array<int|string> $vl_art_options
     * @param array<int|string> $besoldet_options
     * @param array<int|string> $semester_options
     * @param array<int|string> $genehmigt_options
     * @param array<int|string> $anrede_options
     */
    public function details_vlg(array $ver, array $yesno_options, string $school_short, array $bscmsc_options, array $vl_art_options, array $besoldet_options, array $semester_options, array $genehmigt_options, array $anrede_options): void
    {
        $ver_id = $ver['vid'];
        if (strlen((string) $ver['vid']) == 1) {
            $ver['vid'] = '00'.$ver['vid'];
        }
        if (strlen((string) $ver['vid']) == 2) {
            $ver['vid'] = '0'.$ver['vid'];
        }
        $doz_id = $ver['did'];
        if (strlen((string) $ver['did']) == 1) {
            $ver['did'] = '00'.$ver['did'];
        }
        if (strlen((string) $ver['did']) == 2) {
            $ver['did'] = '0'.$ver['did'];
        }
        $id = $school_short.'-VLG-'.$ver['vid'];
        $did = $school_short.'-LA-'.$ver['did'];
        $yesno_options[0] = 'n/a';

        require_once($this->url_ftp.'templates/top.php');
        echo content(56);
        echo '<h2>'.$id.'</h2>';
        echo '<h5>'.vars('vlg_connected_to').'<a href='.$this->url_lang.$this->file_url.'Ansicht/'.$ver['did'].'>'.$did.'</a></h5>';
        echo '<h3>'.vars('veranstaltung').'</h3>
		<table class="table table-striped">
		<tr><td><strong>'.vars('chair').'</strong></td><td colspan="2">'.htmlspecialchars_decode((string) $ver['lehrstuhl']).'</td></tr>		
        <tr><td><strong>'.vars('prop_round').'</strong></td><td colspan="2">'.$ver['round'].'</td></tr>
        <tr><td><strong>'.vars('studiengang').'</strong></td><td>'.$ver['studiengang'].'</td><td>'.$bscmsc_options[$ver['bsc_msc']].'</td></tr>
        <tr><td><strong>'.vars('lehrveranstaltung').'</strong></td><td colspan="2">'.$ver['veranstaltung'].'</td></tr>
        <tr><td><strong>'.vars('module_number').'</strong></td><td colspan="2">'.$ver['modul_nr'].'</td></tr>
        <tr><td><strong>'.vars('lv_number').'</strong></td><td colspan="2">'.$ver['tumonlinelv'].'</td></tr>
		<tr><td><strong>'.vars('vl_type').'</strong></td><td colspan="2">'.$this->vl_type_options[$ver['lv_type']].'</td></tr>
		<tr><td><strong>'.vars('lv_art').'</strong></td><td colspan="2">'.$vl_art_options[$ver['art']].'</td></tr>
		<tr><td><strong>'.vars('lv_besoldung').'</strong></td><td colspan="2">'.$besoldet_options[$ver['besoldet']].'</td></tr>
		<tr><td><strong>'.vars('finanzierung').'</strong></td><td colspan="2">'.($ver['finanzierung'] ?: "n/a").'</td></tr>
		<tr><td><strong>'.vars('lv_dauer').'</strong></td><td colspan="2">'.$ver['dauer_h'].' SWS</td></tr>
		<tr><td><strong>'.vars('fachsemester').'</strong></td><td colspan="2">'.$ver['fachsemester'].'</td></tr>
		<tr><td><strong>'.vars('semester').'</strong></td><td colspan="2">'.$semester_options[$ver['semester']].'</td></tr>
		<tr><td><strong>'.vars('blockveranstaltung').'</strong></td><td colspan="2">'.$yesno_options[$ver['block']].'</td></tr>
		<tr><td><strong>'.vars('credits').'</strong></td><td colspan="2">'.$ver['credits'].' ECTS</td></tr>
		<tr><td><strong>'.vars('genehmigt').'</strong></td><td colspan="2">'.$genehmigt_options[$ver['genehmigt']].'</td></tr>
		<tr><td><strong>'.vars('antragsteller_la').'</strong></td><td colspan="2">'.$ver['firstname_la'].' '.$ver['lastname_la'].'<br>'.$ver['email_la'].'</td></tr>
		<tr><td><strong>'.vars('antragsteller_vlg').'</strong></td><td colspan="2">'.$ver['firstname_vlg'].' '.$ver['lastname_vlg'].'<br>'.$ver['email_vlg'].'</td></tr>
		<tr><td><strong>'.vars('participants').'</strong></td><td colspan="2">'.$ver['participants'].'</td></tr>
		<tr><td><strong>'.vars('exam_participants').'</strong></td><td colspan="2">'.$ver['exam_participants'].'</td></tr>
		</table>
		<h3>'.vars('dozent').'</h3>
		<table class="table table-striped">
		<tr><td><strong>'.vars('anrede').'</strong></td><td colspan="2">'.$anrede_options[$ver['dozent_anrede']].'</td></tr>
		<tr><td><strong>'.vars('title').'</strong></td><td colspan="2">'.$ver['dozent_titel'].'</td></tr>
		<tr><td><strong>'.vars('nachname').'</strong></td><td colspan="2">'.$ver['personal_name'].'</td></tr>
		<tr><td><strong>'.vars('vorname').'</strong></td><td colspan="2">'.$ver['dozent_vorname'].'</td></tr>
		<tr><td><strong>'.vars('email').'</strong></td><td colspan="2">'.$ver['dozent_mail'].'</td></tr>
		<tr><td><strong>'.vars('lehrerfahrung').'</strong></td><td colspan="2">'.$yesno_options[$ver['lehrerfahrung']].'</td></tr>
		<tr><td><strong>'.vars('lehrdeputate_erf').'</strong></td><td colspan="2">'.$yesno_options[$ver['lehrdeputate_erf']].'</td></tr>
		<tr><td><strong>'.vars('weitere_la').'</strong></td><td colspan="2">'.$ver['weitere_la'].'</td></tr>
		</table>';

        echo '<h3>'.vars('attachments').'</h3>
		<table class="table table-striped">';
        echo '<tr><td><strong>'.vars('file_general_justification').'</strong></td><td>';
        if (!empty($ver['file_general_justification'])) {
            echo '<a href="'.$this->url_lang.'Download/LA/'.$ver['file_general_justification'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
        }
        echo '</td></tr>';
        echo '<tr><td><strong>'.vars('file_remuneration_justification_optional').'</strong></td><td>';
        if (!empty($ver['file_remuneration_justification']) and $ver['besoldet'] == 1) {
            echo '<a href="'.$this->url_lang.'Download/LA/'.$ver['file_remuneration_justification'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
        }
        echo '</td></tr>';
        echo '<tr><td><strong>'.vars('file_pflichtfach').'</strong></td><td>';
        if (!empty($ver['file_pflichtfach']) and $ver['art'] == 1) {
            echo '<a href="'.$this->url_lang.'Download/LA/'.$ver['file_pflichtfach'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
        }
        echo '</td></tr>';
        echo '<tr><td><strong>'.vars('file_cv').'</strong></td><td>';
        if (!empty($ver['file_cv'])) {
            echo '<a href="'.$this->url_lang.'Download/LA/'.$ver['file_cv'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
        }
        echo '</td></tr>';
        echo '<tr><td><strong>'.vars('publication_list').'</strong></td><td>';
        if (!empty($ver['file_publication_list'])) {
            echo '<a href="'.$this->url_lang.'Download/LA/'.$ver['file_publication_list'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
        }
        echo '</td></tr>';
        echo '<tr><td><strong>'.vars('certificate').'</strong></td><td>';
        if (!empty($ver['file_certificate'])) {
            echo '<a href="'.$this->url_lang.'Download/LA/'.$ver['file_certificate'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
        }
        echo '</td></tr>';
        echo '<tr><td><strong>'.vars('personalbogen').'</strong></td><td>';
        if (!empty($ver['file_personalbogen'])) {
            echo '<a href="'.$this->url_lang.'Download/LA-renewal/'.$ver['file_personalbogen'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
        }
        echo '</td></tr>';
        echo '<tr><td><strong>'.vars('additional_data').'</strong></td><td>';
        if (!empty($ver['file_additionaldata'])) {
            echo '<a href="'.$this->url_lang.'Download/LA-renewal/'.$ver['file_additionaldata'].'"><img src="'.$this->url.'assets/img/pdf.png" alt="Download" /> Download</a>';
        }
        echo '</td></tr>';
        echo '</table>';

        echo '<p><a href="'.$this->url_lang.$this->file_url.'" role="button" class="btn btn-secondary">'.vars('back').'</a></p>';

        require_once($this->url_ftp.'templates/bottom.php');
    }
    /**
     * @param array<string, mixed> $la
     */
    public function deleteLaForm(array $la, string $action): PolyForm
    {
        $del_gen = new PolyForm();
        echo content(63);
        $del_gen->initialize($this->url_lang . $this->file_url . $action .'/' . $la['id'], 'deleted');
        echo '<h2>' . vars('del_assignment') . '</h2>';
        echo '<p>' . vars('should_assignment') . ' <strong>' . $la['veranstaltung'] .
             ' (' . $this->vl_type_options[$la['type']] . ' - ' . $la['dozent_titel'] .
             ' ' . $la['dozent_vorname'] . ' ' . $la['personal_name'] . ')</strong> ' .
              vars('confirm_delete') . '</p>';
        $del_gen->transact(vars('delete'), $this->url_lang . $this->file_url);
        return $del_gen;
    }

}
