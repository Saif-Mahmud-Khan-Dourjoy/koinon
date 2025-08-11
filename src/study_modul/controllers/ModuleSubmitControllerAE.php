<?php

class ModuleSubmitControllerAE
{
    /**
     * @param ModuleSubmitModelAE $model
     * @param ModuleSubmitViewAE $view
     * @param array<string, mixed> $userdata
     * @param string $url_lang
     * @param string $file_url
     */
    public function __construct(private readonly ModuleSubmitModelAE $model, private readonly ModuleSubmitViewAE $view, private readonly array $userdata, private readonly string $url_lang, private readonly string $file_url)
    {
    }

    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $formConfig
     */
    public function handleGeneralAdd(array $request, array $formConfig): void
    {
        $gen_id = $this->model->getNextModuleId();
        $chairInfo = $this->model->getChairInfo($this->userdata['org']);

        $formData = [
            'gen_id' => $gen_id,
            'chair_name' => $chairInfo['name'],
            'department_title' => $chairInfo['department_title'],
            'text_field_validation' => $formConfig['text_field_validation'],
            'active_round_names' => $formConfig['active_round_names'],
            'credits_options' => $formConfig['credits_options'],
            'language_options' => $formConfig['language_options']
        ];

        $form = $this->view->renderGeneralAddForm($formData);

        if ($form->isFilled()) {
            $moduleData = $this->prepareModuleData($_POST, 'courses_overview');

            if ($this->model->createNewModule($moduleData)) {
                redirect($this->url_lang . $this->file_url . 'courses_overview/' . $moduleData['id']);
            }
        }
    }

    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $formConfig
     */
    public function handleGeneralEdit(array $request, array $formConfig): void
    {
        $id = $request['db']['general_edit'];
        $chairInfo = $this->model->getChairInfo($this->userdata['org']);
        $moduleInfo = $this->model->getModuleById($id);

        if ($moduleInfo) {
            $formData = [
                'chair_name' => $chairInfo['name'],
                'department_title' => $chairInfo['department_title'],
                'text_field_validation' => $formConfig['text_field_validation'],
                'active_round_names' => $formConfig['active_round_names'],
                'credits_options' => $formConfig['credits_options'],
                'language_options' => $formConfig['language_options'],
                'in_charge' => $moduleInfo['in_charge'],
                'module_name_en' => $moduleInfo['module_name_en'],
                'module_name_de' => $moduleInfo['module_name_de'],
                'credits' => $moduleInfo['credits'],
                'sprache' => $moduleInfo['sprache'],
                'prop_round' => $moduleInfo['prop_round']
            ];

            $form = $this->view->renderGeneralEditForm($formData, $id);

            if ($form->isFilled()) {
                $moduleData = $this->prepareModuleData($_POST, 'courses_overview');
                $moduleData['id'] = $id;

                if ($this->model->updateModule($moduleData)) {
                    redirect($this->url_lang . $this->file_url . 'courses_overview/' . $id);
                }
            }
        } else {
            $_SESSION['error'] = vars('data_404');
            redirect($this->url_lang . $this->file_url);
        }
    }

    /**
     * @param array<string, mixed> $postData
     * @param string $page
     * @return array<string, mixed>
     */
    private function prepareModuleData(array $postData, string $page): array
    {
        return [
            'id' => $postData['gen_id'] ?? '',
            'module_name_en' => $postData['module_name_en'] ?? '',
            'module_name_de' => $postData['module_name_de'] ?? '',
            'credits' => $postData['credits'] ?? '',
            'course_lang' => $postData['course_lang'] ?? '',
            'in_charge' => $postData['incharge'] ?? '',
            'module_nr' => $postData['module_nr'] ?? '',
            'prop_round' => $postData['prop_round'] ?? '',
            'page' => $page
        ];
    }
}
