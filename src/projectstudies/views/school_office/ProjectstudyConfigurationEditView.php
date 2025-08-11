<?php

namespace koinon\projectstudies\views\school_office;

use Closure;
use FormField;
use koinon\models\common\duration\DurationUnit;
use koinon\models\common\grade\GradingScale;
use koinon\models\common\Location;
use koinon\models\common\study_program\Abschluss;
use koinon\models\common\study_program\Studiengang;
use koinon\projectstudies\models\ProjectstudyConfiguration;
use koinon\projectstudies\models\ProjectstudyExaminerMode;
use koinon\projectstudies\models\ProjectstudyExposeRequirement;
use koinon\projectstudies\models\ProjectstudyPresentationOptions;
use PolyForm;
use Radio;
use Select;
use TextArea;

readonly class ProjectstudyConfigurationEditView
{
    private Closure $validate_exam_code;
    private Closure $validate_title;
    private Closure $validate_anmelder_declaration;
    /**
     * @var array<int, string>
     */
    private array $boolean_selection;
    private Closure $validate_mail;

    public function __construct()
    {
        $this->validate_exam_code = function (string $formData) {
            // as of 2024S, these are the ragne of lengths that are present in TUMonline
            if (strlen($formData) > 10 || strlen($formData) < 2) {
                return vars('ps_error_exam_code_length');
            }
            return 0;
        };
        $this->validate_title = function (string $formData) {
            if (strlen($formData) > 255) {
                return vars('ps_error_title_length');
            }
            return 0;
        };
        $this->validate_anmelder_declaration = fn ($data) => strlen((string)$data) > 255 ? vars('too_long_max_255') : 0;

        $this->boolean_selection = [
            0 => vars('no'),
            1 => vars('yes')
        ];

        $this->validate_mail = function (string $data): int|string {
            if (preg_match("/\A\S{1,193}@((\w{1,10}\.)?tum\.de|mytum\.de)\Z/", $data)) {
                return 0;
            }
            return vars('error_tum_email_invalid_ansprechpartner');
        };
    }

    public function renderEdit(ProjectstudyConfiguration $configuration): PolyForm
    {
        global $base_url;
        self::commonTop();
        $form = new PolyForm();
        $form->initialize($base_url . 'Bearbeiten/' . $configuration->id, 'submit');
        echo '<h1>' . vars('pstudy_settings') . '</h1>';

        $form->add((new Select('studiengang', Studiengang::selections()))
            ->setDefaultValue($configuration->studiengang->id));
        $form->add((new Select('abschlussid', Abschluss::selections()))
            ->setDefaultValue($configuration->abschluss->abschlussid));
        // exam code confuses a password autofill, so use another name for the form field
        $form->add((new FormField('module'))->setDefaultValue($configuration->module ?? '')
            ->setRequired(false)->setValidation($this->validate_exam_code)->setTitle(vars('module'))
            ->setHelpText(vars('optional')));
        $form->add((new FormField('exam_id'))->setDefaultValue($configuration->exam_code ?? "")
            ->setRequired(false)->setValidation($this->validate_exam_code)->setTitle(vars('exam_code'))
            ->setHelpText(vars('optional')));

        echo '<div class="row mb-3"><div class="col-md-3 col-form-label"></div><div class="col-md-6">';
        echo '<button type="button" class="btn btn-primary mb-1" style="width: auto" onclick="fetchTitle();">';
        echo vars('ps_import_title');
        echo '</button>';
        echo '<div class="is-invalid"></div><div class="invalid-feedback" id="error-feedback"></div>';
        echo '</div></div>';

        $form->add((new FormField('title_de'))->setDefaultValue($configuration->title_de ?? "")
            ->setRequired(false)->setValidation($this->validate_title)->setHelpText(vars('optional')));
        $form->add((new FormField('title_en'))->setDefaultValue($configuration->title_en ?? "")
            ->setRequired(false)->setValidation($this->validate_title)->setHelpText(vars('optional')));
        $form->add((new Radio('zulassung', $this->boolean_selection))
            ->setDefaultValue($configuration->school_office_approval_required));
        $form->add((new Radio('meldung', $this->boolean_selection))
            ->setDefaultValue($configuration->student_approval_required));
        $form->add((new Radio('expose_required', ProjectstudyExposeRequirement::selections()))
            ->setDefaultValue($configuration->expose_required->value)->setTitle(vars('mandatory_expose')));
        if (module_active("aol")) {
            $form->add((new Radio('questionnaire', $this->boolean_selection))
                ->setDefaultValue($configuration->questionnaire_required));
        } else {
            $form->input_hidden('questionnaire', $configuration->questionnaire_required);
        }
        $form->add((new Radio('allow_multiple', $this->boolean_selection))
            ->setDefaultValue($configuration->allow_multiple)->setTitle(vars('ps_allow_multiple')));
        $form->add((new Select('grading_scale', GradingScale::selections()))
            ->setDefaultValue($configuration->grading_scale->key));
        $form->add((new Radio('presentation', ProjectstudyPresentationOptions::selections()))
            ->setDefaultValue($configuration->presentation->value)->setTitle(vars('presentation_req')));
        $form->add((new Radio('examiner', ProjectstudyExaminerMode::selections()))
            ->setDefaultValue($configuration->examiner_required->value)->setTitle(vars('examiner_req')));
        $form->add((new Radio('allow_teams', $this->boolean_selection))
            ->setDefaultValue($configuration->team));
        $form->add(
            (new Radio('sdg_question', $this->boolean_selection))
                ->setDefaultValue($configuration->sdg_question ?? -1)
                ->setValidation(function ($value) {
                    if (!in_array($value, [0, 1])) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );  // #751 Database: new table about SDG and some changes/new questions
        $form->optional_section("ps_has_duration", [
            (new Select('duration_unit', DurationUnit::selections(), true))
                ->setDefaultValue($configuration->duration->unit->value ?? ''),
            (new FormField('duration'))->setDefaultValue($configuration->duration->duration ?? ''),
        ], mydefaultvalue: $configuration->duration != null);
        $form->add((new Radio('central_upload', $this->boolean_selection))
            ->setDefaultValue($configuration->upload));
        $form->add((new Select('location', Location::selections()))
            ->setDefaultValue($configuration->location?->value));
        $form->add((new FormField('ansprechpartner'))->setDefaultValue($configuration->ansprechpartner));
        $form->add((new TextArea('anschrift'))->setRequired(false)
            ->setDefaultValue(preg_replace(
                '#<br\s*/?>#i',
                "\n",
                $configuration->ansprechpartner_anschrift ?? ''
            ))
            ->setHelpText(vars('optional')));
        $form->add((new FormField('ansprechpartner_mail'))
            ->setDefaultValue($configuration->ansprechpartner_mail)->setValidation($this->validate_mail));
        $form->add((new TextArea('anmelder_declaration'))
            ->setDefaultValue($configuration->anmelder_declaration ?? "")
            ->setValidation($this->validate_anmelder_declaration)->setRequired(false)
            ->setHelpText(vars('anmelder_declaration_help') . '<br/>(' . vars('optional') . ')'));
        $form->transact(vars('save'), $base_url);
        return $form;
    }

    private static function commonTop(): void
    {
        global $config, $js_optional_section, $base_url;
        $config['js'] .= $js_optional_section;
        $config['js'] .= "<script>
        function fetchTitle() {
            function doError(message) {
                document.getElementById('error-feedback').innerText = message;
            }
            const exam_code = document.getElementById('exam_id').value;
            if (exam_code.length < 2 || exam_code.length > 10) {
                doError('" . vars('ps_error_exam_code_length') . "');
                return;
            }
            doError('');
            const xmlHttp = new XMLHttpRequest();
            xmlHttp.responseType = 'json';
            xmlHttp.onreadystatechange = function() {
                if (xmlHttp.readyState === 4 && xmlHttp.status === 200) {   
                    if (!xmlHttp.response) {
                        doError('" . vars('not_found') . "');
                    } else if (xmlHttp.response.error) {
                        doError(xmlHttp.response.error);
                    } else {
                        document.getElementById('title_de').value = decodeURI(xmlHttp.response.title_de);
                        document.getElementById('title_en').value = decodeURI(xmlHttp.response.title_en);
                    }
                }
            }
            xmlHttp.open('GET', '" . $base_url . "title/' + exam_code, true);
            xmlHttp.send(null);
        }
        </script>";
    }

    public function renderNew(): PolyForm
    {
        global $base_url;
        self::commonTop();
        $form = new PolyForm();
        $form->initialize($base_url . 'Neu-Anlegen/', 'submit');
        echo '<h1>' . vars('pstudy_settings') . '</h1>';

        $form->add((new Select('studiengang', Studiengang::selections(), true)));
        $form->add((new Select('abschlussid', Abschluss::selections(), true)));
        // exam code confuses a password autofill, so use another name for the form field
        $form->add((new FormField('module'))
            ->setRequired(false)->setValidation($this->validate_exam_code)->setTitle(vars('module'))
            ->setHelpText(vars('optional')));
        $form->add((new FormField('exam_id'))
            ->setRequired(false)->setValidation($this->validate_exam_code)->setTitle(vars('exam_code'))
            ->setHelpText(vars('optional')));

        echo '<div class="row mb-3"><div class="col-md-3 col-form-label"></div><div class="col-md-6">';
        echo '<button type="button" class="btn btn-primary mb-1" style="width: auto" onclick="fetchTitle();">';
        echo vars('ps_import_title');
        echo '</button>';
        echo '<div class="is-invalid"></div><div class="invalid-feedback" id="error-feedback"></div>';
        echo '</div></div>';

        $form->add((new FormField('title_de'))
            ->setRequired(false)->setValidation($this->validate_title)->setHelpText(vars('optional')));
        $form->add((new FormField('title_en'))
            ->setRequired(false)->setValidation($this->validate_title)->setHelpText(vars('optional')));
        $form->add((new Radio('zulassung', $this->boolean_selection)));
        $form->add((new Radio('meldung', $this->boolean_selection)));
        $form->add((new Radio('expose_required', ProjectstudyExposeRequirement::selections()))->setTitle(vars('mandatory_expose')));
        if (module_active("aol")) {
            $form->add((new Radio('questionnaire', $this->boolean_selection)));
        } else {
            $form->input_hidden('questionnaire', 0);
        }
        $form->add((new Radio('allow_multiple', $this->boolean_selection))
            ->setTitle(vars('ps_allow_multiple')));
        $form->add(new Select('grading_scale', GradingScale::selections()));
        $form->add((new Radio('presentation', ProjectstudyPresentationOptions::selections()))
            ->setTitle(vars('presentation_req')));
        $form->add((new Radio('examiner', ProjectstudyExaminerMode::selections()))
            ->setTitle(vars('examiner_req')));
        $form->add((new Radio('allow_teams', $this->boolean_selection)));
        $form->add(
            (new Radio('sdg_question', $this->boolean_selection))
                ->setValidation(function ($value) {
                    if (!in_array($value, [0, 1])) {
                        return vars('enter_valid_data');
                    }
                    return 0;
                })
        );  // #751 Database: new table about SDG and some changes/new questions
        $form->optional_section("ps_has_duration", [
            new Select('duration_unit', DurationUnit::selections(), true),
            new FormField('duration'),
        ]);
        $form->add((new Radio('central_upload', $this->boolean_selection)));
        $form->add((new Select('location', Location::selections(), true)));
        $form->add((new FormField('ansprechpartner')));
        $form->add((new TextArea('anschrift'))->setRequired(false)
            ->setHelpText(vars('optional')));
        $form->add((new FormField('ansprechpartner_mail'))
            ->setValidation($this->validate_mail));
        $form->add((new TextArea('anmelder_declaration'))
            ->setValidation($this->validate_anmelder_declaration)->setRequired(false)
            ->setHelpText(vars('anmelder_declaration_help') . '<br/>(' . vars('optional') . ')'));
        $form->transact(vars('save'), $base_url);
        return $form;
    }
}
