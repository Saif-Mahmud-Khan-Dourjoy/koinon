<?php

namespace koinon\lehrauftraege\views;

use FormField;
use PolyForm;
use Radio;
use koinon\lehrauftraege\views\common\LehrauftraegeDetailFileView;
use MultipleSelect;

class LehrauftraegeLehrbeauftragteuebersichtView
{
    /**
     * @param array<string, mixed> $config
     */
    private readonly LehrauftraegeDetailFileView $file_detail;

    public function __construct(
        protected string $url_lang,
        protected string $file_url,
        protected string $url_ftp,
        protected array  &$request,
        protected array  &$config,
        protected string $url
    ) {
        $this->config['box_right'] = content(78);
        $this->file_detail = new LehrauftraegeDetailFileView($this->url_lang, $this->url);
    }

    public function main(string $show, $application_tabs, $current_tabs, $archive_tabs, $active_rounds, $la_status, $time): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo '<h1>' . vars('la_lehrbeauftragteübersicht') . '</h1>';
        echo content(734);
        echo '<div class="d-flex justify-content-start">';
        echo '</a>';
        echo '</div>';

        echo '<div class="row mb-3">';
        echo '<form class="row g-3" method="get">';
        echo '<div class="col-3">';

        echo '<a href="' . $this->url_lang . 'Lehrauftraege/Lehrbeauftragteuebersicht/Profile/" class="btn btn-primary me-2">';
        echo '<i class="bi bi-plus-circle" aria-hidden="true"></i> <span class="glyphicon glyphicon-pencil"></span> ' . vars('edit_profile');
        echo '</a>';

        echo '</div>';

        echo '<div class="col-4">';

        echo '<a href="' .$this->url_lang .'Lehrauftraege/Lehrbeauftragteuebersicht/EditSemesterData/" class="btn btn-primary me-2">';
        echo '<i class="bi bi-plus-circle" aria-hidden="true"></i> <span class="glyphicon glyphicon-pencil"></span> ' . vars('edit_semester_data');
        echo '</a>';

        echo '</div>';
        echo '</form>';
        echo '</div>';


        echo '<script>
                document.addEventListener("DOMContentLoaded", function () {
                const tabLinks = document.querySelectorAll(".nav-link[data-bs-toggle=\'tab\']");
            
                tabLinks.forEach(function (tab) {
                    tab.addEventListener("click", function (event) {
                        const href = this.getAttribute("href");
                        const tabId = href.replace("#", ""); // Extract the tab ID (e.g., "applications")
            
                        // Update the URL without reloading the page
                        const url = new URL(window.location);
                        url.searchParams.set("tab", tabId);
                        window.history.pushState({}, "", url);
                    });
                });
            
                // Activate the correct tab on page load based on the URL
                const params = new URLSearchParams(window.location.search);
                const activeTab = params.get("tab");
                if (activeTab) {
                    const tabToActivate = document.querySelector(`.nav-link[href="#${activeTab}"]`);
                    if (tabToActivate) {
                        tabToActivate.click();
                    }
                }
            });
           </script>
        ';


        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item" role="presentation">';
        echo '<a class="nav-link ' . ($show === "applications" ? ' active ' : '');
        echo '" href="#applications" aria-controls="new" role="tab" data-bs-toggle="tab">' . vars('applications') . '</a>';
        echo '</li>';
        echo '<li class="nav-item">';
        echo '<a class="nav-link ' . ($show === "current" ? ' active ' : '');
        echo '" href= "#current" aria-controls="current" role="tab" data-bs-toggle="tab">' . vars('current') . '</a>';
        echo '</li>';
        echo '<li class="nav-item">';
        echo '<a class="nav-link ' . ($show === "archive" ? ' active ' : '');
        echo '" href= "#archive" aria-controls="archive" role="tab" data-bs-toggle="tab">' . vars('archive') . '</a>';
        echo '</li>';
        echo '</ul>';

        echo '<p></p>';

        $loadRound = function (string $param, string $sessionKey): int {
            if (isset($_GET[$param]) && ctype_digit((string)$_GET[$param])) {
                $_SESSION[$sessionKey] = (int)$_GET[$param];
                return (int)$_GET[$param];
            }
            return $_SESSION[$sessionKey] ?? 1;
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
            string $show,
            array  $active_rounds
        ): void {
            echo '<form class="form-inline mb-2" method="get" style="display:inline-block;">';
            echo '<input type="hidden" name="tab" value="' . $show . '">';
            echo '<select id="' . $htmlId . '" name="' . $param .
                '" class="form-select form-select-sm" onchange="this.form.submit()">';
            echo '<option value="1"' . ($current === 1 ? ' selected disabled' : '') . '>' .
                vars('select_semester') . '</option>';
            foreach ($active_rounds as $rid => $round) {
                $value_add = $rid + 1;
                echo '<option value="' . $value_add . '"' .
                    ($current === (int)$value_add ? ' selected' : '') . '>' .
                    htmlspecialchars_decode((string)$round['application_round_name']) . '</option>';
            }
            echo '</select></form>';
        };

        echo '<script>
            document.addEventListener("DOMContentLoaded", function () {
                const dropdown = document.getElementById("dynamicDropdown");
                const loadingIndicator = document.getElementById("loadingIndicator");
                const resultArea = document.getElementById("resultArea");
            
                dropdown.addEventListener("change", function () {
                    const selectedValue = this.value;
            
                    // Show loading indicator
                    loadingIndicator.style.display = "block";
            
                    // Send AJAX request
                    fetch("/fetch-data?option=" + selectedValue, {
                        method: "GET",
                    })
                    .then(response => response.text())
                    .then(data => {
                        // Update result area with fetched content
                        resultArea.innerHTML = data;
            
                        // Hide loading indicator
                        loadingIndicator.style.display = "none";
                    })
                    .catch(error => {
                        console.error("Error fetching data:", error);
            
                        // Hide loading indicator on error
                        loadingIndicator.style.display = "none";
                    });
                });
            });
            </script>';


        $sel_pn = $loadRound('semester_filter', 'semester_filter');

        $filtered_semester_la = $byRound($archive_tabs, $sel_pn);

        echo '<div class="tab-content">
                <div class="tab-pane fade show active" id="applications" role="tabpanel" aria-labelledby="applications-tab">';
        echo '<p>' . vars('application_tab') . '</p>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('id') . '</th><th>' . vars('title') . '</th><th>' . vars('school') . '</th><th>' . vars('chair') . '</th><th>' . vars('semester') . '</th><th>' . vars('status') . '</th><th>' . vars('actions') . '</th></tr></thead>';
        echo '<tbody>';
        foreach ($application_tabs as $application_tab) {
            echo '<tr>';
            echo '<td>' . $this->config['school'] . '-LA-' . $application_tab['did'] . '</td>';
            echo '<td>' . $application_tab['titel'] . ' ' .
                $application_tab['family_name'] . ' ' .
                $application_tab['personal_name'] . '</td>';
            echo '<td>' . $application_tab['la_title'] . '</td>';
            echo '<td>' . $application_tab['lehrstuhl'] . '</td>';

            echo '<td>' . ($application_tab['application_round_name'] === '' ? 'None'
                    : $application_tab['application_round_name']) . '</td>';

            /* status */
            echo '<td>';
            echo $la_status[$application_tab['status']];
            echo '</td>';

            /* actions */
            echo '<td><div class="btn-group">';
            echo '<a href="' . $this->url_lang . $this->file_url .
                'Ansicht/' . $application_tab['did'] .
                '" class="btn btn-info table-btn">
                                     <span class="glyphicon glyphicon-info-sign"></span> ' .
                vars('details') . '</a>';
            echo '</div></td>';
            echo '</tr>';

        }
        echo '</tbody>';
        echo '</table>';
        echo '</div>
                <div class="tab-pane fade" id="current" role="tabpanel" aria-labelledby="current-tab">';
        echo '<p>' . vars('current_tab') . '</p>';

        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('id') . '</th><th>' . vars('title') . '</th><th>' . vars('school') . '</th><th>' . vars('chair') . '</th><th>' . vars('semester') . '</th><th>' . vars('status') . '</th><th>' . vars('actions') . '</th></tr></thead>';
        echo '<tbody>';
        $today_date = date('Y-m-d', $time);
        foreach ($current_tabs as $current_tab) {
            if ($current_tab['start_date_application_round'] < $today_date and $current_tab['deadline_application_round'] > $today_date) {
                echo '<tr>';
                echo '<td>' . $this->config['school'] . '-LA-' . $current_tab['did'] . '</td>';
                echo '<td>' . $current_tab['titel'] . ' ' .
                    $current_tab['family_name'] . ' ' .
                    $current_tab['personal_name'] . '</td>';
                echo '<td>' . $current_tab['la_title'] . '</td>';
                echo '<td>' . $current_tab['lehrstuhl'] . '</td>';

                echo '<td>' . ($current_tab['application_round_name'] === '' ? 'None'
                        : $current_tab['application_round_name']) . '</td>';

                /* status */
                echo '<td>';
                echo $la_status[$current_tab['status']];
                echo '</td>';

                /* actions */
                echo '<td><div class="btn-group">';
                echo '<a href="' . $this->url_lang . $this->file_url .
                    'Ansicht/' . $current_tab['did'] .
                    '" class="btn btn-info table-btn">
                                         <span class="glyphicon glyphicon-info-sign"></span> ' .
                    vars('details') . '</a>';
                echo '</div></td>';
                echo '</tr>';
            }
        }
        echo '</tbody>';
        echo '</table>';
        echo '</div>
                <div class="tab-pane fade" id="archive" role="tabpanel" aria-labelledby="archive-tab">';
        echo '<p>' . vars('archive_tab') . '</p>';

        $printRoundSelect('round_new_pending', 'semester_filter', $sel_pn, 'archive', $active_rounds);

        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('id') . '</th><th>' . vars('title') . '</th><th>' . vars('school') . '</th><th>' . vars('chair') . '</th><th>' . vars('status') . '</th><th>' . vars('actions') . '</th></tr></thead>';
        echo '<tbody>';
        foreach ($filtered_semester_la as $archive_tab) {
            echo '<tr>';
            echo '<td>' . $this->config['school'] . '-LA-' . $archive_tab['did'] . '</td>';
            echo '<td>' . $archive_tab['titel'] . ' ' .
                $archive_tab['family_name'] . ' ' .
                $archive_tab['personal_name'] . '</td>';
            echo '<td>' . $archive_tab['la_title'] . '</td>';
            echo '<td>' . $archive_tab['lehrstuhl'] . '</td>';

            /* status */
            echo '<td>';
            echo $la_status[$archive_tab['status']];

            echo '</td>';
            /* actions */
            echo '<td><div class="btn-group">';
            echo '<a href="' . $this->url_lang . $this->file_url .
                'Ansicht/' . $archive_tab['did'] .
                '" class="btn btn-info table-btn">
                                         <span class="glyphicon glyphicon-info-sign"></span> ' .
                vars('details') . '</a>';
            echo '</div></td>';
            echo '</tr>';

        }

        echo '</tbody>';
        echo '</table>';
        echo '</div>
            </div>';

        require_once($this->url_ftp . 'templates/bottom.php');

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
    public function filtertabsdetails(
        array $la,
        array $yesno_options,
        array $vl_art_options,
        array $vl_type_options,
        array $besoldet_options,
        array $anrede_options,
        array $funding_organization_options,
        array $la_status,
        array $all_files
    ): void {
        $la_id = $la['id'];
        if (strlen((string)$la['id']) == 1) {
            $la['id'] = '00' . $la['id'];
        }
        if (strlen((string)$la['id']) == 2) {
            $la['id'] = '0' . $la['id'];
        }
        $id = $this->config['school'] . '-LA-' . $la['id'];

        $status_detail = "";
        $status_detail = $la_status[$la['status']];

        require_once($this->url_ftp . 'templates/top.php');
        echo content(56);
        echo '<h2>' . $id . '</h2>';
        echo '<h3>' . vars('veranstaltung') . '</h3>
		<table class="table table-striped">
		<tr><td><strong>' . vars('chair') . '</strong></td><td colspan="2">' . htmlspecialchars_decode((string)$la['lehrstuhl']) . '</td></tr>		
        <tr><td><strong>' . vars('prop_round') . '</strong></td><td colspan="2">' . $la['application_round_name'] . '</td></tr>
        <tr><td><strong>' . vars('lehrveranstaltung') . '</strong></td><td colspan="2">' . $la['la_title'] . '</td></tr>
        <tr><td><strong>' . vars('module_number') . '</strong></td><td colspan="2">' . $la['modul_nr'] . '</td></tr>
        <tr><td><strong>' . vars('lv_number') . '</strong></td><td colspan="2">' . $la['lehrveranstaltung_nr'] . '</td></tr>
		<tr><td><strong>' . vars('vl_type') . '</strong></td><td colspan="2">' . $vl_type_options[$la['course_format']] . '</td></tr>
		<tr><td><strong>' . vars('lv_art') . '</strong></td><td colspan="2">' . $vl_art_options[$la['course_type']] . '</td></tr>
		<tr><td><strong>' . vars('lv_besoldung') . '</strong></td><td colspan="2">' . $besoldet_options[$la['la_paid']] . '</td></tr>
		<tr><td><strong>' . vars('lv_funding_organization') . '</strong></td><td colspan="2">' . $funding_organization_options[$la['funding_organization']] . '</td></tr>
		<tr><td><strong>' . vars('lv_initiative') . '</strong></td><td colspan="2">' . $la['initiative'] . '</td></tr>
		<tr><td><strong>' . vars('lv_kostenstelle') . '</strong></td><td colspan="2">' . $la['kostenstelle'] . '</td></tr>
		<tr><td><strong>' . vars('lv_fonds') . '</strong></td><td colspan="2">' . $la['fonds'] . '</td></tr>
		<tr><td><strong>' . vars('lv_hourly_rate') . '</strong></td><td colspan="2">' . $la['hourly_rate'] . '</td></tr>
		<tr><td><strong>' . vars('lv_nonstandard_rate_reason') . '</strong></td><td colspan="2">' . $la['nonstandard_rate_reason'] . '</td></tr>
		<tr><td><strong>' . vars('lv_dauer') . '</strong></td><td colspan="2">' . $la['dauer_h'] . ' SWS</td></tr>
		<tr><td><strong>' . vars('fachsemester') . '</strong></td><td colspan="2">' . $la['fachsemester'] . '</td></tr>
		<tr><td><strong>' . vars('semester') . '</strong></td><td colspan="2">' . $la['predefined_semester'] . '</td></tr>
		<tr><td><strong>' . vars('blockveranstaltung') . '</strong></td><td colspan="2">' . $yesno_options[$la['block']] . '</td></tr>
		<tr><td><strong>' . vars('credits') . '</strong></td><td colspan="2">' . $la['credits'] . ' ECTS</td></tr>
		<tr><td><strong>' . vars('status') . '</strong></td><td colspan="2">' . $status_detail . '</td></tr>
		<tr><td><strong>' . vars('antragsteller') . '</strong></td><td colspan="2">' . $la['firstname_la'] . ' ' . $la['lastname_la'] . '<br>' . $la['email_la'] . '</td></tr>
		</table>
		<h3>' . vars('dozent') . '</h3>
		<table class="table table-striped">
		<tr><td><strong>' . vars('anrede') . '</strong></td><td colspan="2">' . $anrede_options[$la['gender']] . '</td></tr>
		<tr><td><strong>' . vars('title') . '</strong></td><td colspan="2">' . $la['titel'] . '</td></tr>
		<tr><td><strong>' . vars('nachname') . '</strong></td><td colspan="2">' . $la['family_name'] . '</td></tr>
		<tr><td><strong>' . vars('vorname') . '</strong></td><td colspan="2">' . $la['personal_name'] . '</td></tr>
		<tr><td><strong>' . vars('email') . '</strong></td><td colspan="2">' . $la['private_email'] . '</td></tr>
		<tr><td><strong>' . vars('lehrerfahrung') . '</strong></td><td colspan="2">' . $yesno_options[$la['lehrerfahrung'] != '' ? $la['lehrerfahrung'] : -1] . '</td></tr>
		<tr><td><strong>' . vars('lehrdeputate_erf') . '</strong></td><td colspan="2">' . $yesno_options[$la['lehrdeputate_erf'] != '' ? $la['lehrdeputate_erf'] : -1] . '</td></tr>
		<tr><td><strong>' . vars('weitere_la') . '</strong></td><td colspan="2">' . $la['weitere_la'] . ' SWS</td></tr>
		</table>';
        /*echo '<h3>Verantwortlich</h3>';
        echo '<table class="table table-striped">
        <tr><td><strong>'.vars('name').'</strong></td><td>'.$la['firstname'].' '.$la['lastname'].'</td></tr>';
        echo '<tr><td><strong>'.vars('email').'</strong></td><td>'.$la['contact_mail'].'</td></tr>';
        echo '</table>';*/

        $this->file_detail->renderFilesDetails($all_files, $la['la_files'], $la['did']);

        echo '<p><a href="' . $this->url_lang . $this->file_url . '" role="button" class="btn btn-secondary">' . vars('back') . '</a></p>';

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    public function editProfile(array $dozent, array $temprequest, array $countries, array $allCountries, array $currentCountries, array $pastCountries): PolyForm
    {
        $this->config['js'] .= '<link href="' . $this->url . '/css/select2.min.css" rel="stylesheet" />
                    <script src="' . $this->url . '/js/select2.min.js"></script>
                    <link href="' . $this->url . '/css/select2.css" rel="stylesheet">
                    <link href="' . $this->url . '/css/select2-bootstrap.css" rel="stylesheet">
             <style>
             .flag-option img {
                  width: 20px;
                  height: 15px;
                  margin-right: 8px;
                  vertical-align: middle;
                }
            </style>
            <script>
            $(document).ready(function() {
           
            function formatCountry (state) {
              if (!state.id) return state.text;
              const flagUrl = $(state.element).data("flag");
              return $("<span class=\"flag-option\"><img src=" + flagUrl + " alt=`Flag`> " + state.text + "</span>");
            }
            $("#country").select2({
              templateResult: formatCountry,
              templateSelection: formatCountry,
              minimumResultsForSearch: 1,
              dropdownAutoWidth: true,
              width: "resolve"
            }).on("select2:open", function () {
                  setTimeout(() => {
                    $(".select2-results__options").addClass("overflow-auto").css("max-height", "250px");
                  }, 0);
                });
            $("#phone_code").select2({
              templateResult: formatCountry,
              templateSelection: function(state){
                if (!state.id) return state.text;
                const flagUrl = $(state.element).data("flag");
                  return $("<span>" + state.id + "</span>");
              },
              minimumResultsForSearch: 1,
              dropdownAutoWidth: true,
              width: "resolve"
            }).on("select2:open", function () {
                  setTimeout(() => {
                    $(".select2-results__options").addClass("overflow-auto").css("max-height", "250px");
                  }, 0);
                });
            const noIbanDiv =  $("#no_iban");
            const ibanGroup = $(".iban-group");
            if(noIbanDiv.find("input.is-invalid").length > 0) {
                noIbanDiv.collapse("show");
            }
            });
        </script>';

        $pastCitizenshipValidation = function ($value) use ($temprequest) {
            $current = $temprequest['post']['current_citizenship'] ?? [];

            $value = is_array($value) ? $value : [$value];
            $current = is_array($current) ? $current : [$current];

            $overlap = array_intersect($value, $current);
            if (!empty($overlap)) {
                return vars('past_and_current_overlap_error');
            }

            return 0;
        };
        $currentCitizenshipValidation = function ($value) {
            $value = is_array($value) ? $value : [$value];
            if (empty($value) || (count($value) === 1 && $value[0] === '')) {
                return vars('required_field');
            }
            return 0;
        };

        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . 'Profile/', 'edit');
        echo '<h2>' . vars('edit_profile') . '</h2>
        <hr>
        <h3>' . vars('personal_data') . '</h3>    
        <p>' . vars('edit_profile_personal') . '</p>';
        $form->input_fixed('titel', $dozent['dozent_titel'] ?? '');
        $form->input_fixed('nachname', $dozent['dozent_family_name'] ?? '');
        $form->input_fixed('vorname', $dozent['dozent_personal_name'] ?? '');
        $form->input_fixed('email', $dozent['private_email'] ?? '');
        $form->add(
            (new MultipleSelect('current_citizenship', array_column($allCountries, 'name', 'name')))
                ->setHelpText(vars('current_citizenship_help'))
                ->setTitle(vars('current_citizenship'))
                ->setDefaultValue($currentCountries)
                ->setValidation($currentCitizenshipValidation)
                ->setMandatory()
                ->setRequired()
        );
        $form->add(
            (new MultipleSelect('past_citizenship', array_column($allCountries, 'name', 'name')))
                ->setHelpText(vars('past_citizenship_help'))
                ->setTitle(vars('past_citizenship'))
                ->setDefaultValue($pastCountries ?? [])
                ->setValidation($pastCitizenshipValidation)
                ->setRequired(false)
        );


        echo '
        <hr>
        <h3>' . vars('address') . '</h3>    
        <p>' . vars('edit_profile_address') . '</p>';

        //countries
        echo '<div class="row mb-3"><label for="country" class="col-md-3 col-form-label text-end required">' . vars('country') . '</label>
            <div class="col-md-6"><select id="country" name="dozent_country" class="form-select" required><option value="">' . vars('preselect_option') . '</option>';
        foreach ($countries as $opt) {
            echo '<option value="' . htmlspecialchars((string)$opt['name']) . '"  ' . ($temprequest['post']['dozent_country'] == $opt['name'] ? 'selected' : '') . '
                        data-flag="' . htmlspecialchars((string)$opt['flag']) . '">
                  ' . htmlspecialchars((string)$opt['name']) . '
                </option>';
        }
        echo '</select></div></div>';
        $text_field_validation = fn ($value, $length) => (empty($value) || strlen((string)$value) > $length) ? vars('enter_valid_data') : 0;
        $int_fixed_length_validation = function ($value, $length) {
            if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                return vars('must_be_integer');
            }
            return (empty($value) || strlen((string)$value) != $length) ? str_replace('%X', $length, vars('must_be_exactly_x_digits')) : 0;
        };

        $form->add((new FormField('dozent_city'))->setTitle(vars('city'))->setDefaultValue(htmlspecialchars((string)$temprequest['post']['dozent_city']))->setMandatory()->setValidation(fn ($value) => $text_field_validation($value, 100)));
        $form->add((new FormField('dozent_zip'))->setTitle(vars('zip'))->setDefaultValue(htmlspecialchars((string)$temprequest['post']['dozent_zip']))->setHelpText(vars('zip_code_help'))->setMandatory()->setValidation(fn ($value) => $text_field_validation($value, 10)));
        $form->add((new FormField('dozent_street'))->setTitle(vars('street'))->setDefaultValue(htmlspecialchars((string)$temprequest['post']['dozent_street']))->setMandatory()->setValidation(fn ($value) => $text_field_validation($value, 100)));
        $form->add((new FormField('dozent_house_number'))->setTitle(vars('house_number'))->setDefaultValue(htmlspecialchars((string)$temprequest['post']['dozent_house_number']))->setMandatory()->setValidation(fn ($value) => $text_field_validation($value, 10)));

        echo '
        <hr>
        <h3>' . vars('phone') . '</h3>    
        <p>' . vars('edit_profile_phone') . '</p>';

        echo '<div class="row mb-3">
            <label for="phone_code" class="col-md-3 col-form-label text-end required">' . vars('phone') . '</label>
            <div class="col-md-6">
            <div class="input-group">
                <select id="phone_code" required name="dozent_phone_country_code" class="form-select" style="max-width: 100px;">
                    <option value="">' . vars('code') . '</option>';
        foreach ($countries as $opt) {
            echo '<option value="' . htmlspecialchars((string)$opt['phone_code']) . '"
                      ' . ($temprequest['post']['dozent_phone_country_code'] == $opt['phone_code'] ? 'selected' : '') . ' data-flag="' . htmlspecialchars((string)$opt['flag']) . '">
                      ' . htmlspecialchars((string)$opt['name']) . ' ' . $opt['phone_code'] . '
                  </option>';
        }
        echo '</select>
                <input type="text" class="form-control" id="phone" name="dozent_phone_number" required value="' . htmlspecialchars((string)$temprequest['post']['dozent_phone_number']) . '" placeholder="' . vars('phone') . '">
            </div>
            </div>
        </div>';

        echo '
            <hr>
            <h3>' . vars('bank') . '</h3>    
            <p>' . vars('edit_profile_bank') . '</p>
             <div class="iban-group">';

        $form->add((new FormField('dozent_iban'))->setTitle('IBAN')->setRequired(false)->setMandatory(false)->setValidation($this->validateIbanAndGetBic(...))
            ->setDefaultValue(htmlspecialchars($temprequest['post']['dozent_iban'] ?? '')));

        $form->add((new FormField('dozent_bic'))->setTitle('BIC')->setRequired(false)->setMandatory(false)->setValidation(fn ($value) => $text_field_validation($value, 11))
            ->setDefaultValue(htmlspecialchars($temprequest['post']['dozent_bic'] ?? '')));

        $form->add((new FormField('dozent_bank_name'))->setTitle(vars('bank_name'))->setRequired(false)->setMandatory(false)->setValidation(fn ($value) => $text_field_validation($value, 100))
            ->setDefaultValue(htmlspecialchars($temprequest['post']['dozent_bank_name'] ?? '')));

        echo '</div><div class="row p-3">
                <div class="col-md-3">
                <button class="w-100 btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#no_iban" aria-expanded="false" aria-controls="no_iban">' . vars('no_iban') . '</button>
        </div></div><div class="collapse mb-3" id="no_iban"><div class="card card-body ">
        ';

        $form->add((new FormField('dozent_account_number'))->setTitle(vars('account_number'))->setRequired(false)->setMandatory()
            ->setDefaultValue(htmlspecialchars($temprequest['post']['dozent_account_number'] ?? ''))
            ->setValidation(fn ($value) => $int_fixed_length_validation($value, 30)));

        $form->add((new FormField('dozent_routing_number'))->setTitle(vars('routing_number'))->setRequired(false)->setMandatory()
            ->setValidation((fn ($value) => $int_fixed_length_validation($value, 15)))
            ->setDefaultValue(htmlspecialchars($temprequest['post']['dozent_routing_number'] ?? '')));
        echo '</div></div>';

        $text_tax_field_validation = fn ($value, $length) => (empty($value) || strlen((string)$value) > $length) ? vars('character_limit_validation') : 0;

        echo '
            <hr>
            <h3>' . vars('tax_detail') . '</h3>    
            <p>' . vars('edit_profile_tax_detail') . '</p>
             <div class="">';

        $form->add((new FormField('dozent_tax_identification_number'))
            ->setTitle(vars('tax_identification_number'))
            ->setMandatory()
            ->setDefaultValue(htmlspecialchars((string)$temprequest['post']['dozent_tax_identification_number']))
            ->setValidation(fn ($value) => $text_tax_field_validation($value, 100)));

        $form->add((new FormField('dozent_responsible_tax_office'))
            ->setTitle(vars('responsible_tax_office'))
            ->setMandatory()
            ->setValidation(fn ($value) => $text_tax_field_validation($value, 100))
            ->setDefaultValue(htmlspecialchars($temprequest['post']['dozent_responsible_tax_office'] ?? '')));

        echo '</div>';

        $form->transact(vars('update'), $this->url_lang . $this->file_url);
        return $form;
    }

    /**
     * @return string|int
     */
    public function validateIbanAndGetBic(string $iban): string|int //TODO: change to official API later
    {
        $cleanIban = urlencode(str_replace(' ', '', $iban));
        $apiUrl = "https://openiban.com/validate/$cleanIban?getBIC=true&validateBankCode=true";
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!$response or $httpCode != 200) {
            return vars('iban_api_error');
        }
        $data = json_decode($response, true);
        if ($data['valid'] === true) {
            $this->request['post']['dozent_bic'] = $data['bankData']['bic'];
            return 0;
        } else {
            return vars('iban_format_error');
        }
    }

    /**
     * @param array<string> $getCurrentSemesters
     * @param array<string> $getLatestSemesters
     * @param array<LecturerContext> $la_current_lect_teaching_context
     * @param array<LecturerContext> $la_lect_teaching_context
     * @param array<string> $public_sector_status
     * @param array<\koinon\lehrauftraege\models\LecturerContext> $la_lect_teaching_context
     * @param array<LecturerContext> $la_current_lect_teaching_context
     * @param array<string, mixed> $request
     * @param array<string, float|int> $workload_adjusted
     */
    public function editSemesterDataMain(
        PolyForm $form,
        string $show,
        array $public_sector_status,
        array $la_lect_teaching_context,
        array $workload_adjusted,
        array $request,
        array $getCurrentSemesters,
        array $getLatestSemesters,
        array $la_current_lect_teaching_context
    ): PolyForm {
        echo '<h1>'. vars('edit_semester_data') . '</h1>';
        echo '<p>' . vars('edit_semester_data_personal') . '</p>';
        echo '<hr>';

        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item" role="presentation">';
        echo '<a class="nav-link '.($show === "upcoming" ? ' active ' : '');
        echo '" href="#upcoming" aria-controls="new" role="tab" data-bs-toggle="tab">'.$getLatestSemesters['title'].'</a>';
        echo '</li>';
        echo '<li class="nav-item">';
        echo '<a class="nav-link '.($show === "current" ? ' active ' : '');
        echo '" href= "#current" aria-controls="current" role="tab" data-bs-toggle="tab">'.$getCurrentSemesters['title'].'</a>';
        echo '</li>';
        echo '</ul>';

        echo '<p></p>';
        echo '<div class="tab-content">';
        echo '<div class="tab-pane fade show active" id="upcoming" role="tabpanel" aria-labelledby="upcoming-tab">';
        echo '<br>';
        $form->initialize($this->url_lang.$this->file_url.'EditSemesterData/', 'edit');

        $sws_validation = function ($v) {
            if ($v > 9 || $v > 9) {
                return vars('more_than_9sws_in_dozent');
            }
            if (!is_numeric($v) || $v < 0) {
                return vars('invalid_sws');
            }
            return 0;
        };

        $workload_amount = function ($v) {
            if (!filter_var($v, FILTER_VALIDATE_INT)) {
                return vars('value_must_be_integer');
            }
            return 0;
        };

        $employment_institution = function ($v) {
            if (empty($v)) {
                return vars('required_field');
            }
            if (strlen($v) > 200) {
                return vars('name_too_long');
            }
            return 0;
        };
        /**
         * @var array{post: array{sws_additional_bavaria: string}} $request
         * */
        $form->add((new FormField('sws_additional_bavaria'))
            ->setTitle(vars('sws_additional_bavaria'))
            ->setInputAddon('SWS')
            ->setSize('col-md-5')
            ->setValidation(fn ($value) => $sws_validation($value))
            ->setDefaultValue($la_lect_teaching_context['sws_additional_bavaria']
                ?? $request['post']['sws_additional_bavaria']
                ?? '')
            ->setHelpText(vars('additional_sws_hlp'))
            ->setMandatory());

        $form->add((new Radio('public_sector_status', $public_sector_status))
            ->setRequired(false)
            ->setSize('col-md-5')
            ->setHelpText(vars('public_sector_status_hlp'))
            ->setDefaultValue(($la_lect_teaching_context['public_sector_status'] ?? 0)));

        $form->add((new FormField('employment_institution'))->setTitle(vars('employment_institution'))
            ->setRequired(false)->setValidation(fn ($value) => $employment_institution($value))
            ->setSize('col-md-5')
            ->setHelpText(vars('employment_institution_hlp'))
            ->setDefaultValue(($la_lect_teaching_context['employment_institution'] ?? null)));

        $form->add((new Radio('workload_adjusted', $workload_adjusted))
            ->setRequired(false)
            ->setSize('col-md-5')
            ->setHelpText(vars('workload_adjusted_hlp'))
            ->setDefaultValue(($la_lect_teaching_context['is_workload_adjusted'] ?? 0)));

        $form->add((new FormField('workload_amount'))->setTitle(vars('workload_amount'))
            ->setRequired(false)->setValidation(fn ($value) => $workload_amount($value))
            ->setHelpText(vars('workload_amount_hlp'))
            ->setSize('col-md-5')
            ->setDefaultValue(($la_lect_teaching_context['workload_amount'] ?? null)));

        echo '</div>';

        echo '<div class="tab-pane fade" id="current" role="tabpanel" aria-labelledby="current-tab">';

        if (empty($la_current_lect_teaching_context)) {
            echo '<p>'. vars('empty_current_semester_banner') .'<p>';
        } else {
            echo '<p>'. vars('current_semester_banner') .'<p>';
            $form->input_fixed('current_sws_additional_bavaria', $la_current_lect_teaching_context['sws_additional_bavaria'] ?? '');
            $form->input_fixed('current_public_sector_status', $la_current_lect_teaching_context['public_sector_status'] == 0 ? vars('no') : vars('yes'));
            if ($la_current_lect_teaching_context['public_sector_status'] == 1) {
                $form->input_fixed('current_employment_institution', $la_current_lect_teaching_context['employment_institution'] ?? '');
                $form->input_fixed('current_workload_adjusted', $la_current_lect_teaching_context['is_workload_adjusted'] == 0 ? vars('no') : vars('yes'));
                if ($la_current_lect_teaching_context['is_workload_adjusted'] == 1) {
                    $form->input_fixed('current_workload_amount', $la_current_lect_teaching_context['workload_amount'] ?? '');
                }
            }

        }
        echo '</div>';
        echo '</div>';

        // --- JavaScript ---
        $this->config['js'] .= '
            <style>
                .hover-tooltip {
                    position: relative;
                    cursor: help;
                    display: inline-block;
                }
            
                .hover-tooltip .tooltip-content {
                    visibility: hidden;
                    opacity: 0;
                    width: 320px;
                    background-color: #f9f9f9;
                    color: #333;
                    text-align: left;
                    border: 1px solid #ccc;
                    border-radius: 4px;
                    padding: 10px;
                    position: absolute;
                    z-index: 999;
                    top: 100%;
                    left: 0;
                    margin-top: 5px;
                    transition: opacity 0.3s ease;
                }
            
                .hover-tooltip:hover .tooltip-content {
                    visibility: visible;
                    opacity: 1;
                }
            
                .tooltip-content ul {
                    margin: 0;
                    padding-left: 20px;
                }
            </style>
            
            <script>
                document.addEventListener("DOMContentLoaded", function () {
                    const helpEl = document.querySelector("#helpBlock_sws_additional_bavaria");
                    console.log(helpEl)
                    const originalText = helpEl.textContent;
                    helpEl.innerHTML = `
                        <span class="hover-tooltip">
                            ${originalText}
                            <div class="tooltip-content">
                                <ul>
                                    <li>' . vars("additional_sws_hlp_firstPoint") . '</li>
                                    <li>' . vars("additional_sws_hlp_secondPoint") . '</li>
                                    <li>' . vars("additional_sws_hlp_thirdPoint") . '</li>
                                </ul>
                            </div>
                        </span>
                    `;
                });
            </script>
        ';


        $this->config['js'] .= "
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    function hideField(name) {
                        const fields = document.querySelectorAll('[name=\"' + name + '\"]');
                        fields.forEach(field => {
                            const row = field.closest('.row.mb-3');
                            if (!row) return;
                
                            row.style.display = 'none';
                            field.removeAttribute('required');
                
                            if (['text', 'email', 'number'].includes(field.type)) {
                                field.dataset.prevValue = field.value;
                                field.value = '';
                            } else if (field.type === 'radio') {
                                field.checked = (field.value === '0');
                            }
                        });
                    }
                
                    function showField(name) {
                        const fields = document.querySelectorAll('[name=\"' + name + '\"]');
                        fields.forEach(field => {
                            const row = field.closest('.row.mb-3');
                            if (!row) return;
                
                            row.style.display = '';
                            field.setAttribute('required', 'required');
                
                            if (['text', 'email', 'number'].includes(field.type) && field.dataset.prevValue !== undefined) {
                                field.value = field.dataset.prevValue;
                                delete field.dataset.prevValue;
                            }
                        });
                    }
                
                    function updatePublicSectorVisibility() {
                        const publicSector = document.querySelector('[name=\"public_sector_status\"]:checked');
                        if (!publicSector) return;
                
                        if (publicSector.value === '0') {
                            ['employment_institution', 'workload_adjusted', 'workload_amount'].forEach(hideField);
                        } else {
                            ['employment_institution', 'workload_adjusted'].forEach(showField);
                
                            const workloadAdjusted = document.querySelector('[name=\"workload_adjusted\"]:checked');
                            if (workloadAdjusted && workloadAdjusted.value === '0') {
                                hideField('workload_amount');
                            } else {
                                showField('workload_amount');
                            }
                        }
                    }
                
                    function updateWorkloadAdjustVisibility() {
                        const workloadAdjusted = document.querySelector('[name=\"workload_adjusted\"]:checked');
                        if (!workloadAdjusted) return;
                
                        if (workloadAdjusted.value === '0') {
                            hideField('workload_amount');
                        } else {
                            showField('workload_amount');
                        }
                    }
                
                    // Attach event listeners
                    document.querySelectorAll('[name=\"public_sector_status\"]').forEach(el => {
                        el.addEventListener('change', updatePublicSectorVisibility);
                    });
                
                    document.querySelectorAll('[name=\"workload_adjusted\"]').forEach(el => {
                        el.addEventListener('change', updateWorkloadAdjustVisibility);
                    });
                
                    // Initial setup
                    updatePublicSectorVisibility();
                    updateWorkloadAdjustVisibility();
                });
            </script>
        ";

        $this->config['js'] .= "<script>
            document.addEventListener('DOMContentLoaded', function () {
                const btnContainer = document.querySelector('.row.mb-3 > .offset-md-3.col-md-6');
                if (!btnContainer) return;
            
                function updateButtonVisibility() {
                    const upcomingTabPane = document.getElementById('upcoming');
                    if (upcomingTabPane.classList.contains('active')) {
                        btnContainer.style.display = 'block';
                    } else {
                        btnContainer.style.display = 'none';
                    }
                }
            
                document.querySelectorAll('a[data-bs-toggle=\"tab\"]').forEach(tab => {
                    tab.addEventListener('shown.bs.tab', updateButtonVisibility);
                });
            
                // Initial visibility check
                updateButtonVisibility();
            });
        </script>";

        $form->transact(vars('save'), $this->url_lang . $this->file_url);
        return $form;
    }


}
