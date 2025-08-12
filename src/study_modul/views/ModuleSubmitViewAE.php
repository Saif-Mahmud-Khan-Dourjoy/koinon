<?php

readonly class ModuleSubmitViewAE
{
    public function __construct(private string $url_lang, private string $file_url)
    {
    }

    /**
     * @param array<string, mixed> $formData
     * @return PolyForm
     */
    public function renderGeneralAddForm(array $formData): PolyForm
    {
        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . 'general_add/', 'submit2');

        echo '<h2>' . vars('gen_data') . '</h2>';

        $this->setupFormFields($form, $formData);

        $form->transact(
            vars('Next'),
            $this->url_lang . $this->file_url,
            null,
            null,
            null,
            $this->url_lang . $this->file_url . 'new',
            'back'
        );

        return $form;
    }

    /**
     * @param array<string, mixed> $formData
     * @param int|string $moduleId
     * @return PolyForm
     */
    public function renderGeneralEditForm(array $formData, int|string $moduleId): PolyForm
    {
        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . 'general_edit/' . $moduleId, 'submit21');

        echo '<h2>' . vars('gen_data') . '</h2>';

        $this->setupFormFields($form, $formData);

        $form->transact(
            vars('Next'),
            $this->url_lang . $this->file_url,
            null,
            null,
            null,
            $this->url_lang . $this->file_url . 'new',
            'back'
        );

        return $form;
    }

    /**
     * @param PolyForm $form
     * @param array<string, mixed> $formData
     */
    private function setupFormFields(PolyForm $form, array $formData): void
    {
        // Fixed inputs
        $form->input_fixed('chair', $formData['chair_name']);
        $form->input_fixed('department', $formData['department_title']);

        // Hidden inputs
        if (isset($formData['gen_id'])) {
            $form->input_hidden('gen_id', $formData['gen_id']);
        }
        $form->input_hidden('module_nr', ' ');

        // Validation inputs
        $inchargeInput = new InputValidation('incharge');
        $inchargeInput->setValidation($formData['text_field_validation'])
            ->setSize('col-sm-4');
        if (isset($formData['in_charge'])) {
            $inchargeInput->setDefaultValue($formData['in_charge']);
        }
        $form->add($inchargeInput);

        // Select inputs
        $form->add((new Select('prop_round', $formData['active_round_names']))
            ->setSize('col-sm-4'));

        // Module names
        $moduleNameEn = new InputValidation('module_name_en');
        $moduleNameEn->setValidation($formData['text_field_validation'])
            ->setSize('col-sm-4');
        if (isset($formData['module_name_en'])) {
            $moduleNameEn->setDefaultValue($formData['module_name_en']);
        }
        $form->add($moduleNameEn);

        $moduleNameDe = new InputValidation('module_name_de');
        $moduleNameDe->setValidation($formData['text_field_validation'])
            ->setSize('col-sm-4');
        if (isset($formData['module_name_de'])) {
            $moduleNameDe->setDefaultValue($formData['module_name_de']);
        }
        $form->add($moduleNameDe);

        // Credits and language
        $creditsSelect = new Select('credits', $formData['credits_options']);
        $creditsSelect->setSize('col-sm-4');
        if (isset($formData['credits'])) {
            $creditsSelect->setDefaultValue($formData['credits']);
        }
        $form->add($creditsSelect);

        $langSelect = new Select('course_lang', $formData['language_options']);
        $langSelect->setSize('col-sm-4');
        if (isset($formData['sprache'])) {
            $langSelect->setDefaultValue($formData['sprache']);
        }
        $form->add($langSelect);
    }
}
