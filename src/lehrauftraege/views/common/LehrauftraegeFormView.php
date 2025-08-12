<?php

namespace koinon\lehrauftraege\views\common;

use DateInput;
use koinon\lehrauftraege\enums\LaVlArt;
use FormField;
use koinon\enums\ConfigValues;
use koinon\lehrauftraege\models\Dozent;
use koinon\lehrauftraege\models\Lehrauftraege;
use MultipleSelect;
use PdfFileInput;
use PolyForm;
use Select;
use TextArea;

class LehrauftraegeFormView
{
    public function __construct(
        private readonly string $url,
        private readonly string $url_lang,
        private readonly string $file_url
    ) {

    }

    private function defaultValue(array $post, string $field, ?Lehrauftraege $la, string $laProp = null)
    {
        return $la && property_exists($la, $laProp) ? $la->{$laProp} : $post[$field] ?? "";
    }

    /**
     * @param PolyForm $form ,
     * @param array<string, mixed> $request
     * @param array<int,string> $round_options
     * @param array<int,string> $studiengangOutUserSchool
     * @param array<int,string> $studiengangByUserSchool
     * @param array<int,string> $courseFormats
     * @param array<int,string> $courseTypes
     * @param array<int,string> $yesno_options
     * @param array<int,array{
     *     id:int,
     *     sdg:string,
     * }> $sdgs
     * @param array<int,string> $approvalReasons
     * @param array<string,int> $configs
     * @param ?Lehrauftraege $la
     */
    public function renderLaCreationCourse(
        PolyForm       $form,
        array          $request,
        array          $round_options,
        array          $studiengangOutUserSchool,
        array          $studiengangByUserSchool,
        array          $courseTypes,
        array          $courseFormats,
        array          $yesno_options,
        array          $sdgs,
        array          $approvalReasons,
        array          $configs,
        ?Lehrauftraege $la
    ): PolyForm {
        global $config;
        $config['js'] .= "
            <link href='" . $this->url . "css/select2.min.css' rel='stylesheet' />
                                <link href='" . $this->url . " css/select2-bootstrap.css' rel='stylesheet' />
                                <script src='" . $this->url . "js/select2.min.js'></script>
            <script>
            $(document).ready(function () {
                const schoolsDropDown = $('[name=\"studiengangs[]\"]');
                
                function updateSchoolsDropdown() {
                    const value = parseInt($('#isLaInSchool').val());
                    let optionsData = null;
                    if(value === 1){
                        optionsData = " . json_encode($studiengangByUserSchool) . ";
                    } else if (value === 2) {
                        optionsData = " . json_encode($studiengangOutUserSchool) . ";
                    }
                    if(!optionsData) return;
                    const optionsArray = Object.entries(optionsData).sort((a, b) => a[1].localeCompare(b[1]));
                    schoolsDropDown.empty();
                    optionsArray.forEach(([value, text]) => {
                        schoolsDropDown.append(new Option(text, value));
                    });
                    const option = schoolsDropDown.find('option[value=\"-1\"]');
                    if(option.length){
                        option.detach();
                        schoolsDropDown.prepend(option);
                    }
                    schoolsDropDown.trigger('change');
                }
                
                $('#isLaInSchool').on('change', updateSchoolsDropdown);
                updateSchoolsDropdown();
                let changing = false;
                schoolsDropDown.on('change', function (){
                    if(changing) return;
                    const selected = $(this).val();
                    if (selected && selected.includes('-1')) {
                        changing = true;
                        $(this).val([-1]).trigger('change');
                        $(this).find('option').each(function (){
                            if($(this).val()!== '-1'){
                                $(this).prop('disabled', true)
                            }
                        });
                        changing = false;
                    } else {
                        $(this).find('option').prop('disabled', false)
                    }
                })
            });
        </script>";
        echo content(64);
        echo '<h2>' . vars('req_assignment') . '</h2>';
        $editId = $la ? $la->id : "";
        $form->initialize($this->url_lang . $this->file_url . 'Neu/Course/' . $editId);

        echo '<h3>' . vars('daten_lehrveranstaltung') . '</h3>';
        $application_round_validation = function ($value) use ($round_options) {
            if ($value < 1 || !array_key_exists($value, $round_options)) {
                return vars('enter_valid_data');
            }
            return 0;
        };

        $actual_rounds = $round_options;
        unset($actual_rounds[-1]);//preselect
        if (count($actual_rounds) == 1) {
            $roundId = array_key_first($actual_rounds);
            $form->input_fixed('application_round', $roundId, myplaceholder: $actual_rounds[$roundId]);
        } else {
            /**
             * @var array{post: array{application_round: string}} $request
             * */
            $form->add((new Select('application_round', $round_options))
                ->setDefaultValue($this->defaultValue($request['post'], 'application_round', $la, 'round_id'))->setTitle(vars('prop_round'))->setMandatory(true)->setValidation($application_round_validation));
        }
        $yesno_validation = function ($value) use ($yesno_options) {
            if ($value < 1 || !array_key_exists($value, $yesno_options)) {
                return vars('enter_valid_data');
            }
            return 0;
        };
        $form->add((new Select('isLaInSchool', $yesno_options))->setMandatory()->setValidation($yesno_validation)->setRequired()->setHelpText(vars('isLaInSchoolHelpText'))
            ->setDefaultValue($this->defaultValue($request['post'], 'isLaInSchool', $la, 'isInApplicantSchool')));

        $isLaInSchool = $request['db']['isLaInSchool'] ?? null;
        $studiengangArr = $studiengangByUserSchool;
        if ($isLaInSchool == 1) {
            $studiengangArr = $studiengangByUserSchool;
        } elseif ($isLaInSchool == 2) {
            $studiengangArr = $studiengangOutUserSchool;
        }
        $text_validation = function ($value) {
            if (strlen((string)$value) > 100) {
                return str_replace('%X', '100', vars('character_limitX'));
            }
            return 0;
        };
        if ($configs['ask_abroad_online'] == ConfigValues::OPTIONAL->value or $configs['ask_abroad_online'] == ConfigValues::MANDATORY->value) {
            $form->add((new Select('ask_abroad_online', $yesno_options))
                ->setMandatory($configs['ask_abroad_online'] == ConfigValues::MANDATORY->value)
                ->setRequired($configs['ask_abroad_online'] == ConfigValues::MANDATORY->value)
                ->setValidation($yesno_validation)
                ->setHelpText(vars('la_abroadOnlineHelpText'))
                ->setDefaultValue($this->defaultValue($request['post'], 'ask_abroad_online', $la, 'is_course_abroad_or_online')));
        }
        /**
         * @var array{post: array{studiengangs: string}} $request
         * */
        $form->add((new MultipleSelect('studiengangs', $studiengangArr))
            ->setHelpText(vars('selectMultipleStudiengang'))->setTitle(vars('studiengang'))
            ->setDefaultValue($this->defaultValue($request['post'], 'studiengangs', $la, 'studiengangs')));

        /**
         * @var array{post: array{lehrveranstaltung: string}} $request
         * */
        $form->add((new FormField('la_title'))->setTitle(vars('lehrveranstaltung'))->setValidation($text_validation)->setHelpText(vars('laCourseHelpText'))
            ->setDefaultValue($this->defaultValue($request['post'], 'lehrveranstaltung', $la, 'la_title'))->setMandatory());


        if ($configs['modulnumber'] == ConfigValues::OPTIONAL->value or $configs['modulnumber'] == ConfigValues::MANDATORY->value) {
            /**
             * @var array{post: array{module_number: string}} $request
             * */
            $form->add((new FormField('module_number'))
                ->setRequired($configs['modulnumber'] == ConfigValues::MANDATORY->value)
                ->setMandatory($configs['modulnumber'] == ConfigValues::MANDATORY->value)->setDefaultValue($this->defaultValue($request['post'], 'module_number', $la, 'modul_nr'))->setValidation($text_validation));
        }
        /**
         * @var array{post: array{lv_number: string}} $request
         * */
        $form->add((new FormField('lv_number'))->setRequired(false)->setDefaultValue($this->defaultValue($request['post'], 'lv_number', $la, 'lehrveranstaltung_nr'))->setValidation($text_validation)->setHelpText(vars('lv_optional')));

        $courseTypes_validation = function ($value) use ($courseTypes) {
            if ($value < 1 || !array_key_exists($value, $courseTypes)) {
                return 1;
            }
            return 0;
        };
        /**
         * @var array{post: array{course_format: string}} $request
         * */
        $form->add((new Select('course_type', $courseTypes))->setTitle(vars('lv_type'))->setValidation($courseTypes_validation)
            ->setDefaultValue($this->defaultValue($request['post'], 'course_type', $la, 'course_type'))->setMandatory());

        $courseFormats_validation = function ($value) use ($courseFormats) {
            if ($value < 1 || !array_key_exists($value, $courseFormats)) {
                return 1;
            }
            return 0;
        };
        /**
         * @var array{post: array{course_type: string}} $request
         * */
        $form->add((new Select('course_format', $courseFormats))->setTitle(vars('lv_art'))->setValidation($courseFormats_validation)
            ->setDefaultValue($this->defaultValue($request['post'], 'course_format', $la, 'course_format'))->setMandatory());


        $sws_validation = function ($value) {
            if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                return vars('must_be_integer');
            }
            return (empty($value) || (int)$value > 9 || (int)$value < 0) ? vars('enter_valid_data') : 0;
        };

        /**
         * @var array{post: array{lv_dauer: string}} $request
         * */
        $form->add((new FormField('sws'))->setTitle(vars('lv_dauer'))->setInputAddon('SWS')->setValidation($sws_validation)
            ->setDefaultValue($this->defaultValue($request['post'], 'sws', $la, 'sws'))->setHelpText(vars('swsHelpText'))->setMandatory());


        $block_validation = function ($value) use ($yesno_options) {
            if ($value < 1 || !array_key_exists($value, $yesno_options)) {
                return 1;
            }
            return 0;
        };
        /**
         * @var array{post: array{block: string}} $request
         */
        $form->add((new Select('block', $yesno_options))->setValidation($block_validation)
            ->setDefaultValue($this->defaultValue($request['post'], 'block', $la, 'block'))->setMandatory());
        if ($configs['sdg_question'] == 1) {
            /**
             * @var array{post: array{sdg: string}} $request
             * */
            $form->add((new MultipleSelect('sdgs', $sdgs))->setHelpText(vars('sdgsHelpText'))->setTitle(vars('sdgs'))
                ->setDefaultValue($this->defaultValue($request['post'], 'sdgs', $la, 'sdgs'))->setMandatory());

        }
        $approvalReason_validation = function ($value) use ($approvalReasons) {
            if ($value < 1 || !array_key_exists($value, $approvalReasons)) {
                return 1;
            }
            return 0;
        };
        /**
         * @var array{post: array{approvalReason: string}} $request
         */
        $form->add((new Select('approvalReason', $approvalReasons))->setValidation($approvalReason_validation)
            ->setDefaultValue($this->defaultValue($request['post'], 'approvalReason', $la, 'approval_reason'))->setMandatory());

        echo '<b>' . vars('la_info_request') . '</b></br></br>';
        $formActionVars = $la ? vars('next') : vars('la_initial_application');
        $form->transact($formActionVars, $this->url_lang . $this->file_url);
        return $form;
    }


    /**
     * @param array<int|string> $renumeration_options
     * @param array<int|string> $funding_organization_options
     * @param array<int|string> $request
     * @param ?Lehrauftraege $la
     */
    public function renderFinanceForm(
        PolyForm       $form,
        array          $renumeration_options,
        array          $funding_organization_options,
        string         $js_optional_section,
        array          $request,
        $tumonline_semester_abbrev,
        array          $configs,
        ?Lehrauftraege $la
    ): PolyForm {
        global $config;
        echo content(64);
        echo '<h3>' . vars('daten_finance') . '</h3>';
        echo '<br>';

        $form->initialize($this->url_lang . $this->file_url . 'Neu/Finance/' . $la->id);

        $besoldet_validation = function ($value) use ($renumeration_options) {
            if ($value < 1 || !array_key_exists($value, $renumeration_options)) {
                return 1;
            }
            return 0;
        };

        $text_validation = function ($value, $length) {
            if (empty($value) || strlen((string)$value) > $length) {
                return str_replace('%X', $length, vars('character_limitX'));
            } else {
                return 0;
            }
        };

        $hourly_rate_validation = function ($value) {
            if (ctype_digit((string)$value) && (int)$value > 0 && (int)$value < 1000) {
                return 0;
            } else {
                return vars('hourly_rate_limit_error_message');
            }
        };

        $text_value_validation = function ($value, $length) {
            if (is_numeric($value) && strlen((string)intval($value)) === $length) {
                return 0;
            } else {
                return str_replace('%X', $length, vars('integer_limitX'));
            }
        };


        $funding_org_validation = function ($value) use ($funding_organization_options, $request) {
            if ($request['post']['lv_besoldung'] == 1) {
                if ($value < 1 || !array_key_exists($value, $funding_organization_options)) {
                    return 1;
                }
            }
            return 0;
        };
        $config['js'] .= $js_optional_section;

        echo '<input type="hidden" name="course_format_value" value="' . ($la->sws ?? 0) . '" />';
        echo '<input type="hidden" name="tumonline_semester_abbrev_value" value="' . ($tumonline_semester_abbrev) . '" />';
        echo '<input type="hidden" name="config_kostenstelle_school_value" value="' . ($configs['kostenstelle_school'] ?? 0) . '" />';
        echo '<input type="hidden" name="config_founds_school_value" value="' . ($configs['founds_school'] ?? 0) . '" />';


        $form->optional_section(
            'lv_besoldung',
            [
                (new Select('lv_funding_organization', $funding_organization_options))->setValidation($funding_org_validation)
                    ->setDefaultValue($this->defaultValue($request['post'], 'lv_funding_organization', $la, 'funding_organization'))
                    ->setHelpText(vars('lv_funding_organization_helptext')),
                (new FormField('lv_initiative'))
                    ->setValidation(fn ($value) => $text_validation($value, 200))
                    ->setDefaultValue($this->defaultValue($request['post'], 'lv_initiative', $la, 'initiative'))->setRequired(false),
                (new FormField('lv_kostenstelle'))
                    ->setValidation(fn ($value) => $text_value_validation($value, 10))
                    ->setInputAddon('€')
                    ->setDefaultValue($this->defaultValue($request['post'], 'lv_kostenstelle', $la, 'kostenstelle'))
                    ->setMandatory(),
                (new FormField('lv_fonds'))
                    ->setValidation(fn ($value) => $text_value_validation($value, 7))
                    ->setInputAddon('€')
                    ->setMandatory(),
                (new FormField('lv_hourly_rate'))
                    ->setValidation(fn ($value) => $hourly_rate_validation($value))
                    ->setDefaultValue($this->defaultValue($request['post'], 'lv_hourly_rate', $la, 'hourly_rate'))
                    ->setMandatory(),
                (new TextArea('lv_comment'))
                    ->setValidation(fn ($value) => $text_validation($value, 1000))
                    ->setDefaultValue($this->defaultValue($request['post'], 'lv_comment', $la, 'comment'))
                    ->setRequired(false),
                (new FormField('lv_expenditure_forecast'))->setReadOnly(true)
                    ->setDefaultValue($this->defaultValue($request['post'], 'lv_expenditure_forecast', $la, 'expenditure_forecast'))
                    ->setInputAddon('€')
                    ->setRequired(false),
            ],
            $renumeration_options,
            $this->defaultValue($request['post'], 'la_paid', $la, 'la_paid'),
            "1",
            true,
            $besoldet_validation,
            false,
            true,
            vars('lv_renumeration_tooltip')
        );

        $config['js'] .= '<script>
            const lvBesoldung = document.querySelector("[name=\'lv_besoldung\']");
            function updateValueStoring(){
                if (lvBesoldung.value == -1 || lvBesoldung.value == 2) {
                    document.querySelector("[name=\'lv_kostenstelle\']").value = "";
                    document.querySelector("[name=\'lv_fonds\']").value = "";
                    document.querySelector("[name=\'lv_expenditure_forecast\']").value = "";
                    document.querySelector("[name=\'lv_initiative\']").value = "";
                    document.querySelector("[name=\'lv_comment\']").value = "";
                }
            }
            
            lvBesoldung.addEventListener("change", updateValueStoring);
            updateValueStoring();
        </script>';

        $config['js'] .= '<script>
            const fundingOrganization = document.querySelector("[name=\'lv_funding_organization\']");
            const initiativeField = document.querySelector("[name=\'lv_initiative\']");
            const lv_kostenstelle = document.querySelector("[name=\'lv_kostenstelle\']");
            const lv_fonds = document.querySelector("[name=\'lv_fonds\']");
            const config_kostenstelle = document.querySelector("[name=\'config_kostenstelle_school_value\']");
            const config_fonds = document.querySelector("[name=\'config_founds_school_value\']");
            const initiativeLabelField = document.querySelector("[for=\'lv_initiative\']");
            const initiativeErrorField = document.querySelector(".invalid-feedback.lv_initiative");
            const allValidationErrors = document.querySelectorAll(".invalid-feedback");
            
            function updateInitiativeVisibility() {
                if (fundingOrganization.value === "2") {
                    lv_kostenstelle.value = config_kostenstelle.value;
                    lv_fonds.value = config_fonds.value;
                }else{
                    lv_kostenstelle.value = "' . ((!empty($request['post']['lv_kostenstelle']) || $la->kostenstelle === '')
                ? $request['post']['lv_kostenstelle']
                : ($la->kostenstelle ?? '')) . '";
                    lv_fonds.value = "' . ((!empty($request['post']['lv_fonds']) || $la->fonds === '')
                ? $request['post']['lv_fonds']
                : ($la->fonds ?? '')) . '";
                }
                
                if (fundingOrganization.value === "3") {
                    initiativeField.style.display = "block";
                    initiativeLabelField.style.display = "block";
                    initiativeErrorField.style.display = "block";
                } else {
                    initiativeField.style.display = "none";
                    initiativeLabelField.style.display = "none";
                    initiativeErrorField.style.display = "none";
                    initiativeField.value = "";
                }
            }
            fundingOrganization.addEventListener("change", updateInitiativeVisibility);
            updateInitiativeVisibility();
            
        </script>';

        $config['js'] .= "<script>
            document.addEventListener('DOMContentLoaded', function () {
                const hourlyRateInput = document.querySelector('[name=\"lv_hourly_rate\"]');
                const expenditureForecastField = document.querySelector('[name=\"lv_expenditure_forecast\"]');
                const courseFormatValue = document.querySelector('[name=\"course_format_value\"]');
                const TUMonlineSemesterAbbrevValue = document.querySelector('[name=\"tumonline_semester_abbrev_value\"]');
            
                if (expenditureForecastField) {
                    expenditureForecastField.readOnly = true;
                }
            
                if (hourlyRateInput) {
                    hourlyRateInput.addEventListener('input', function () {
                        if (expenditureForecastField) {
                            expenditureForecastField.value = hourlyRateInput.value * courseFormatValue.value * TUMonlineSemesterAbbrevValue.value;
                        }
                    });
                }
            });
            </script>";

        $form->transact(
            vars('Next'),
            $this->url_lang . $this->file_url,
            null,
            null,
            null,
            $this->url_lang . $this->file_url . 'Neu/Course/' . $la->id,
            'back'
        );

        return $form;
    }


    /**
     * Renders the form for external lecturer data entry.
     * This form handles:
     * - TUM affiliation status
     * - Personal information
     * - Teaching experience
     * - Teaching load
     *
     * The form implements conditional logic based on user selections:
     * 1. TUM Affiliation determines visibility of TUM email or personal info
     * 2. TUM Status affects required fields for existing TUM members
     * 3. Teaching experience influences additional form sections
     *
     * @param PolyForm $form The form object to be rendered
     * @param array<string, array<string, mixed>> $request Request data containing post and get arrays
     * @param array<int|string, string> $yesno_options Array of yes/no options [1 => 'yes', 0 => 'no']
     * @param array<string, string> $gender_options Array of gender options ['female' => '...', 'male' => '...', etc]
     *
     * @return PolyForm The populated form object
     * @throws \InvalidArgumentException If validation fails for required fields
     *
     * @throws \RuntimeException If required session variables are not set
     */
    public function renderExLecturerForm(
        PolyForm      $form,
        array         $request,
        array         $yesno_options,
        array         $gender_options,
        Lehrauftraege $la,
        ?object       $dozent = null,
        array         $country_options = []
    ): PolyForm {
        global $config;

        // Helper for default values
        $defaultValueLecturer = (fn (array $post, string $field, ?object $dozent, string $dozentProp = null) => ($dozent && $dozentProp && isset($dozent->{$dozentProp}) && $dozent->{$dozentProp} !== null && $dozent->{$dozentProp} !== '')
            ? $dozent->{$dozentProp}
            : ($post[$field] ?? ""));

        echo content(64);
        echo '<h2>' . vars('external_lecturer_data') . '</h2><br>';

        $form->initialize($this->url_lang . $this->file_url . 'Neu/Lecturer/' . $la->id);

        echo '<div id="real-name-comment" class="alert alert-info mb-3" style="font-size: 1rem; display:none">';
        echo vars('comment_to_exlecturer');
        echo '</div>';

        $visible = $request['post']['visible_fields'] ?? [];

        // --- Validators ---
        $tum_email_validation = function ($v) use ($visible) {
            if (!in_array('tum_email', $visible, true)) {
                return 0;
            }
            if (empty($v)) {
                return vars('required_field');
            }
            if (strlen($v) > 100) {
                return vars('email_too_long');
            }
            if (!str_ends_with($v, '@tum.de') && !str_ends_with($v, '@mytum.de')) {
                return vars('invalid_tum_email');
            }
            return 0;
        };
        $private_email_validation = function ($v) use ($visible) {
            if (!in_array('private_email', $visible, true)) {
                return 0;
            }
            if (empty($v)) {
                return vars('required_field');
            }
            if (strlen($v) > 100) {
                return vars('email_too_long');
            }
            if (str_ends_with($v, '@tum.de') || str_ends_with($v, '@mytum.de')) {
                return vars('no_tum_email_allowed');
            }
            if (!filter_var($v, FILTER_VALIDATE_EMAIL)) {
                return vars('invalid_email');
            }
            return 0;
        };
        $field_name_validation = (fn ($field) => function ($v) use ($field, $visible) {
            if (!in_array($field, $visible, true)) {
                return 0;
            }
            if ($field !== 'titel' && empty($v)) {
                return vars('required_field');
            }
            if (strlen($v) > 200) {
                return vars('name_too_long');
            }
            return 0;
        });
        $date_validation = function ($v) use ($visible) {
            if (!in_array('date_of_birth', $visible, true)) {
                return 0;
            }
            if (empty($v)) {
                return vars('required_field');
            }
            $d = \DateTime::createFromFormat('d.m.Y', $v) ?: \DateTime::createFromFormat('Y-m-d', $v);
            if (!$d) {
                return vars('invalid_date');
            }
            if ($d < new \DateTime('1900-01-01') || $d > new \DateTime('2015-12-31')) {
                return vars('date_out_of_range');
            }
            return 0;
        };
        $sws_validation = function ($v) use ($visible, $la, $request) {
            $totalSws = isset($request['post']['total_sws']) ? (int)$request['post']['total_sws'] : 0;
            if ((int)$v + $totalSws + $la->sws > 9) {
                return vars('more_than_9sws');
            }
            if (!in_array('additional_sws', $visible, true)) {
                return 0;
            }
            if (empty($v)) {
                return vars('required_field');
            }
            if (!is_numeric($v) || $v < 0) {
                return vars('invalid_sws');
            }
            return 0;
        };
        $select_required_validation = (fn ($field) => function ($v) use ($field, $visible) {
            if (!in_array($field, $visible, true)) {
                return 0;
            }
            if ($v === null || $v === '' || $v === '-1') {
                return vars('required_field');
            }
            return 0;
        });
        $citizenships_validation = function ($v) use ($visible) {

            if (empty($v) || count($v) === 0) {
                return vars('Select a minimum of one citizenship');
            }

            if (count($v) === 1 && $v[0] === '') {
                return vars('required_field');
            }

            return 0;
        };


        // --- Fields ---
        echo '<input type="hidden" name="total_sws" value="" />';
        $form->add(
            (new Select('tum_affiliation', $yesno_options))
                ->setRequired(true)
                ->setHelpText(vars('tum_affiliation_hlp'))
                ->setSize('col-md-5')
                ->setDefaultValue($defaultValueLecturer($request['post'], 'tum_affiliation', $dozent, 'tum_affiliation'))
        );
        $form->add(
            (new FormField('tum_email'))
                ->setValidation($tum_email_validation)
                ->setSize('col-md-5')
                ->setDefaultValue($defaultValueLecturer($request['post'], 'tum_email', $dozent, 'tum_email'))
                ->setHelpText(vars('tum_email_hlp'))
        );
        $form->add(
            (new Select('tum_status', $yesno_options))
                ->setDefaultValue($defaultValueLecturer($request['post'], 'tum_status', $dozent, 'tum_status'))
                ->setHelpText(vars('tum_status_hlp'))
                ->setSize('col-md-5')
        );
        $form->add(
            (new Select('titel_course', $yesno_options))
                ->setValidation($select_required_validation('titel_course'))
                ->setSize('col-md-5')
                ->setHelpText(vars('titel_course_hlp'))
                ->setDefaultValue($defaultValueLecturer($request['post'], 'titel_course', $dozent, 'titel_course'))
        );
        $form->add(
            (new Select('tum_experience', $yesno_options))
                ->setDefaultValue($defaultValueLecturer($request['post'], 'tum_experience', $dozent, 'tum_experience'))
                ->setHelpText(vars('tum_exp_help'))
                ->setSize('col-md-5')
        );
        $form->add(
            (new FormField('private_email'))
                ->setValidation($private_email_validation)
                ->setRequired(false)
                ->setDefaultValue($defaultValueLecturer($request['post'], 'private_email', $dozent, 'private_email'))
                ->setHelpText(vars('priv_email_hlp'))
                ->setSize('col-md-5')
        );
        $form->add(
            (new FormField('titel'))
                ->setValidation($field_name_validation('titel'))
                ->setRequired(false)
                ->setDefaultValue($defaultValueLecturer($request['post'], 'titel', $dozent, 'titel'))
                ->setHelpText(vars('titel_help'))
                ->setSize('col-md-5')
        );
        $form->add(
            (new FormField('first_name'))
                ->setRequired(false)
                ->setSize('col-md-5')
                ->setValidation($field_name_validation('first_name'))
                ->setDefaultValue($defaultValueLecturer($request['post'], 'first_name', $dozent, 'first_name'))
        );
        $form->add(
            (new FormField('family_name'))
                ->setRequired(false)
                ->setSize('col-md-5')
                ->setValidation($field_name_validation('family_name'))
                ->setDefaultValue($defaultValueLecturer($request['post'], 'family_name', $dozent, 'family_name'))
        );
        $form->add(
            (new DateInput('date_of_birth'))
                ->setRequired(false)
                ->setSize('col-md-5')
                ->setValidation($date_validation)
                ->setDefaultValue($defaultValueLecturer($request['post'], 'date_of_birth', $dozent, 'date_of_birth'))
        );
        $form->add(
            (new Select('teaching_experience', $yesno_options))
                ->setDefaultValue($defaultValueLecturer($request['post'], 'teaching_experience', $dozent, 'teaching_experience'))
                ->setHelpText(vars('teach_experience'))
                ->setSize('col-md-5')
        );
        $form->add(
            (new Select('gender', $gender_options))
                ->setSize('col-md-5')
                ->setDefaultValue($defaultValueLecturer($request['post'], 'gender', $dozent, 'gender'))
        );
        $form->add(
            (new Select('teaching_load', $yesno_options))
                ->setValidation($select_required_validation('teaching_load'))
                ->setSize('col-md-5')
                ->setDefaultValue($defaultValueLecturer($request['post'], 'teaching_load', $dozent, 'teaching_load'))
        );
        $form->add(
            (new MultipleSelect('current_citizenships', $country_options))
                ->setTitle(vars('current_citizenships'))
                ->setSize('col-md-5')
                ->setHelpText(vars('citizenship_comment'))
                ->setMandatory()
                ->setValidation($citizenships_validation)
                ->setDefaultValue($defaultValueLecturer($request['post'], 'current_citizenships', $dozent, 'current_citizenships'))
        );
        $form->add(
            (new FormField('additional_sws'))
                ->setValidation($sws_validation)
                ->setInputAddon('SWS')
                ->setRequired(false)
                ->setSize('col-md-5')
                ->setHelpText(vars('additional_sws_hlp'))
                ->setDefaultValue($defaultValueLecturer($request['post'], 'additional_sws', $dozent, 'additional_sws'))
        );

        // --- JavaScript ---
        $config['js'] .= '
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
                    const helpEl = document.querySelector("#helpBlock_additional_sws");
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

        $config['js'] .= "
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                function hideField(name) {
                    const field = document.querySelector('[name=\"' + name + '\"]');
                    if (field) {
                        const row = field.closest('.row.mb-3');
                        if (row) {
                            row.style.display = 'none';
                            field.removeAttribute('required');
                        }
                    }
                }
            
                function showField(name) {
                    const field = document.querySelector('[name=\"' + name + '\"]');
                    if (field) {
                        const row = field.closest('.row.mb-3');
                        if (row) {
                            row.style.display = '';
                            field.setAttribute('required', 'required');
                        }
                    }
                }
            
                function hideAllFields() {
                    const fields = [
                        'tum_email', 'tum_status', 'tum_experience',
                        'private_email', 'titel', 'first_name', 'family_name',
                        'date_of_birth', 'teaching_experience', 'gender',
                        'teaching_load', 'additional_sws', 'titel_course'
                    ];
                    fields.forEach(hideField);
                }
            
                function getVisibleFields() {
                    const visible = [];
                    const allFields = [
                        'tum_email', 'tum_status', 'tum_experience',
                        'private_email', 'titel', 'first_name', 'family_name',
                        'date_of_birth', 'teaching_experience', 'gender',
                        'teaching_load', 'additional_sws', 'titel_course'
                    ];
                    allFields.forEach(function(name) {
                        const field = document.querySelector('[name=\"' + name + '\"]');
                        if (field && field.closest('.row.mb-3') && field.closest('.row.mb-3').style.display !== 'none') {
                            visible.push(name);
                        }
                    });
                    return visible;
                }
            
                function updateFormFields() {
                    hideAllFields();
            
                    const tumAffiliation = document.querySelector('[name=\"tum_affiliation\"]')?.value;
                    const tumStatus = document.querySelector('[name=\"tum_status\"]')?.value;
                    const tumExperience = document.querySelector('[name=\"tum_experience\"]')?.value;
                    const teachingLoad = document.querySelector('[name=\"teaching_load\"]')?.value;
            
                    if (!tumAffiliation) return;
            
                    if (tumAffiliation === '1') {
                        showField('tum_email');
                        showField('tum_status');
            
                        if (!tumStatus) return;
            
                        if (tumStatus === '1') {
                            showField('titel_course');
                            showField('teaching_load');
                            showField('additional_sws');
            //                if (teachingLoad === '1') showField('additional_sws');
                            showField('gender');
                        } else if (tumStatus === '2') {
                            showField('tum_experience');
            
                            if (!tumExperience) return;
            
                            if (tumExperience === '1') {
                                showField('gender');
                                showField('teaching_load');
                                showField('additional_sws');
            //                    if (teachingLoad === '1') showField('additional_sws');
                            } else if (tumExperience === '2') {
                                showField('teaching_experience');
                                showField('gender');
                                showField('teaching_load');
                                showField('additional_sws');
            //                    if (teachingLoad === '1') showField('additional_sws');
                            }
                        }
                    } else if (tumAffiliation === '2') {
                        showField('titel');
                        showField('first_name');
                        showField('family_name');
                        showField('date_of_birth');
                        showField('teaching_experience');
                        showField('private_email');
                        showField('gender');
                        showField('teaching_load');
                        showField('additional_sws')
            //            if (teachingLoad === '1') showField('additional_sws');
                    }
                }
            
                function updateRealNameComment() {
                    const tumAffiliation = document.querySelector('[name=\"tum_affiliation\"]')?.value;
                    const comment = document.getElementById('real-name-comment');
                    if (!comment) return;
                    if (tumAffiliation === '2') {
                        comment.style.display = '';
                    } else {
                        comment.style.display = 'none';
                    }
                }
            
                const form = document.querySelector('form');
                const tumAffiliationField = document.querySelector('[name=\"tum_affiliation\"]');
                const tumStatusField = document.querySelector('[name=\"tum_status\"]');
                const tumExperienceField = document.querySelector('[name=\"tum_experience\"]');
                const teachingLoadField = document.querySelector('[name=\"teaching_load\"]');
            
                form.addEventListener('submit', function(e) {
                    document.querySelectorAll('input[name=\"visible_fields[]\"]').forEach(function(el) { el.remove(); });
                    const visible = getVisibleFields();
                    visible.forEach(function(name) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'visible_fields[]';
                        input.value = name;
                        form.appendChild(input);
                    });
                });
            
                if (tumAffiliationField) tumAffiliationField.addEventListener('change', function() {
                    updateFormFields();
                    updateRealNameComment();
                });
                if (tumStatusField) tumStatusField.addEventListener('change', updateFormFields);
                if (tumExperienceField) tumExperienceField.addEventListener('change', updateFormFields);
                if (teachingLoadField) teachingLoadField.addEventListener('change', updateFormFields);
            
                hideAllFields();
                updateFormFields();
                updateRealNameComment();
            });
            </script>
            ";

        $config['js'] .=
            '<script>
                document.addEventListener("DOMContentLoaded", function () {
                    const emailInput = document.getElementById("tum_email");
                
                    function isValidTumEmail(email) {
                        const maxLength = 100;
                        const tumPattern = /@tum\.de$|@mytum\.de$/i;
                        if (!email) return false;
                        if (email.length > maxLength) return false;
                        if (!tumPattern.test(email)) return false;
                        return true;
                    }
                    emailInput.addEventListener("blur", function () {
                        const email = emailInput.value.trim();
                        const existingDozentEmail = "' . ($dozent->tum_email ?? '') . '";
                        const roundId = "' . ($la->round_id ?? '') . '";
                        const data_dozent = emailInput.value;
                
                        if (!isValidTumEmail(email)) {
                            console.log("Invalid TUM email, skipping AJAX.");
                            const swsField = document.querySelector("[name=\'additional_sws\']");
                            swsField.value = null;
                        }
                
                        fetch("' . $this->url_lang . $this->file_url . 'Neu/Lecturer/' . $la->id . '/check_dozent_email", {
                                method: "POST",
                                headers: {
                                    "Content-Type": "application/x-www-form-urlencoded"
                                },
                                body: "tum_email=" + encodeURIComponent(email) +
                                      "&fetch_dozent_email=" + encodeURIComponent(existingDozentEmail) +
                                      "&roundId=" + encodeURIComponent(roundId) +
                                      "&data_dozent=" + encodeURIComponent(data_dozent)
                            })
                        .then(response => response.json())
                        .then(data => { 
                            const swsField = document.querySelector("[name=\'additional_sws\']");
                            const totalSWS = document.querySelector("[name=\'total_sws\']");
                            if (swsField) {
                                swsField.value = data.sws_additional_bavaria;
                            }
                            if (totalSWS) {
                                totalSWS.value = data.totalSWS;
                            }
                        });
                    });
                });
    
            </script>';


        $form->transact(
            vars('save'),
            $this->url_lang . $this->file_url,
            null,
            null,
            null,
            $this->url_lang . $this->file_url . 'Neu/Finance/' . $la->id,
            'back'
        );
        return $form;
    }

    /**
     * @param array<string, int> $configs
     * @param array<int, array{
     *     id:int,
     *     type:string,
     *     sig_required:int
     *     }> $all_files
     *
     * */
    public function renderLaDocs(PolyForm $form, Lehrauftraege $la, array $configs, array $all_files, Dozent $dozent): PolyForm
    {
        echo content(64);
        echo '<h2>' . vars('attachments') . '</h2><br>';
        $varsByFileType = [
            'general_justification' => vars('file_general_justification'),
            'remuneration_justification' => vars('file_remuneration_justification'),
            'justification_compulsory_course' => vars('file_pflichtfach'),
            'curriculum_vitae' => vars('file_cv'),
            'publication_list' => vars('file_publication_list'),
            'highest_degree' => vars('file_certificate'),
            'anerkennung_facharzt' => vars('anerkennung_facharzt') . ' (PDF)',
            'visum' => vars('visa') . ' (PDF)',
            'personal_bogen' => vars('personal_bogen'),
        ];
        $visaCheck = function (Lehrauftraege $la) use ($dozent) {

            if ($la->is_course_abroad_or_online === null || $la->is_course_abroad_or_online === 2) {
                $eu_ccn3 = [
                    040, 056, 100, 191, 196, 203, 208, 233, 246, 250,
                    276, 300, 348, 372, 380, 428, 440, 442, 470, 528,
                    616, 620, 642, 703, 705, 724, 752
                ];
                $efta_ccn3 = [352, 438, 578, 756];
                $eu_efta_ccn3 = array_merge($eu_ccn3, $efta_ccn3);
                $has_ccn3 = array_intersect($dozent->current_citizenships, $eu_efta_ccn3);
                return empty($has_ccn3); // dozent dont have eu efta citizenship, intersect is empty - ask visa
            }
            return false;
        };
        $form->initialize($this->url_lang . $this->file_url . 'Neu/Documents/' . $la->id, myEncType: 'multipart/form-data');
        $extraValidate = (fn (string $filename, Lehrauftraege $la): bool => match ($filename) {
            // 'remuneration_justification' => $la->la_paid == 1,
            'justification_compulsory_course' => $la->course_format == LaVlArt::Compulsory->value,
            'visum' => $visaCheck($la),
            default => true,
        });

        foreach ($all_files as $individual_file) {
            $type = $individual_file['type'];
            if ($this->shouldSkipFileBasedOnTumStatus($type, $dozent)) {
                continue;
            }
            if (isset($configs[$type]) and
                ($configs[$type] == ConfigValues::MANDATORY->value or $configs[$type] == ConfigValues::OPTIONAL->value)
                and $extraValidate($type, $la)) {
                $fileInput = (new PdfFileInput($type, 60, true))
                    ->setTitle($varsByFileType[$type])
                    ->setHelpText(
                        in_array($individual_file['id'], $la->files)
                            ? 'Aktuelle Datei: <a href="' . $this->url_lang . 'Download/LA/' . $la->id . '/' . $individual_file['id'] . '"><i class="glyphicon glyphicon-file" aria-hidden="true"></i>Download</a>'
                            : ''
                    )
                    ->setMandatory($configs[$type] == ConfigValues::MANDATORY->value)
                    ->setRequired(!in_array($individual_file['id'], $la->files) and $configs[$type] == ConfigValues::MANDATORY->value);
                $form->add($fileInput);
            }
        }
        $form->transact(
            vars('la_initial_application'),
            $this->url_lang . $this->file_url,
            custom_button_url: $this->url_lang . $this->file_url . 'Neu/Lecturer/' . $la->id,
            custom_button_vars: 'back'
        );
        return $form;
    }

    /**
     * Determines if a file input should be skipped based on Dozent's TUM status
     */
    public function shouldSkipFileBasedOnTumStatus(string $fileType, ?Dozent $dozent): bool
    {
        $exemptTypesIfTumPreviously = ['highest_degree', 'anerkennung_facharzt', 'curriculum_vitae'];
        if (!$dozent || !isset($dozent->tum_previously)) {
            return false;
        }
        $tumPreviously = strtolower(trim((string)$dozent->tum_previously));
        $isTumPreviously = in_array($tumPreviously, ['1', 1], true);
        return $isTumPreviously && in_array($fileType, $exemptTypesIfTumPreviously, true);
    }
}
