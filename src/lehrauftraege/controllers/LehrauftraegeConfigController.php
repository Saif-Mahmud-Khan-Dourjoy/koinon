<?php

namespace koinon\lehrauftraege\controllers;

use koinon\lehrauftraege\models\LehrauftraegeModel;
use koinon\lehrauftraege\views\LehrauftraegeConfigView;

readonly class LehrauftraegeConfigController
{
    /** @var array<int, string> */
    private array $config_array;
    /** @var array<int, string> */
    private array $config_mand_opt;
    /** @var array<int|string, string> */
    private array $schools;
    /** @var array<string, mixed> */
    public array $userdata;
    public int $user_type;

    public function __construct(private LehrauftraegeModel $model, private LehrauftraegeConfigView $view, private string $url_lang, private string $file_url)
    {
        global $user_type, $userdata;
        $this->config_array = [0 => vars('no'), 1 => vars('yes')];
        $this->config_mand_opt = [0 => vars('mandatory'), 1 => vars('optional'), 2 => vars('not_requested')];
        $this->user_type = $user_type;
        $this->userdata = $userdata;
        $this->schools = $this->fetchSchools();
    }

    /**
     * @param array{
     *     sess?: array{view_school?: int},
     *     post?: array<string, string>
     * } $request
     */
    public function main(array $request): void
    {
        $fields = [
            'checkbox_after_form',
            'sdg_question',
            'modulnumber',
            'dozent_without_degree_question',
            'remuneration_justification',
            'justification_compulsory_course',
            'publication_list',
            'general_justification',
            'curriculum_vitae',
            'highest_degree',
            'anerkennung_facharzt',
            'deans_email',
            'account_creator_entity',
            'kompensationszahlungen',
            'kostenstelle_school',
            'founds_school',
            //            'semesterwochen_wise',
            //            'semesterwochen_sose'
            'ask_abroad_online'
        ];

        // choose school id (always int)
        if ($this->user_type === 5) {
            $this->model->initiateFilterVariable($this->schools);

            $selected = $_SESSION['view_school'] ?? null;

            if (is_int($selected) && array_key_exists($selected, $this->schools)) {
                $school_id = $selected;
            } else {
                $firstKey = array_key_first($this->schools);
                // if there are no schools, fall back to 0 (or handle as error)
                $school_id = $firstKey === null ? 0 : (is_int($firstKey) ? $firstKey : (int)$firstKey);
            }
        } else {
            $firstKey  = array_key_first($this->schools);
            $school_id = $firstKey === null ? 0 : (is_int($firstKey) ? $firstKey : (int)$firstKey);
        }




        $check = $this->model->getConfig($school_id);

        foreach ($fields as $field) {
            $request['post'][$field] ??= '';
        }

        $la_req = $this->view->renderForm($check, $this->schools[$school_id], $this->config_array, $this->config_mand_opt, $this->schools, $this->user_type);

        if ($la_req->isFilled()) {
            if (!isset($request['post']['sdg_question']) || $request['post']['sdg_question'] === '') {
                $_SESSION['error'] = vars('sdg_question');
                redirect($this->url_lang . $this->file_url);
            }

            $this->model->updateConfigValues($school_id, $fields, $request['post']);

            $_SESSION['success'] = vars('success_entriesupd');
            redirect($this->url_lang . $this->file_url);
        }
    }
    /** @return array<int|string, string> */

    private function fetchSchools(): array
    {
        /** @var array<int|string, string> $schools */
        $schools = [];

        // admin type 5
        if ($this->user_type === 5) {
            $result = $this->model->getSchoolHasRight($this->userdata['id']);
            if ($result instanceof \mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $this->addSchoolRow($schools, $row);
                }
            }
            return $schools;
        }

        // non-admin: exactly one
        $result = $this->model->getSchoolHasRight($this->userdata['id']);
        if ($result instanceof \mysqli_result) {
            if ($row = $result->fetch_assoc()) {
                $this->addSchoolRow($schools, $row);
            }
        }
        return $schools;
    }
    /** 
     * @param array<int|string, string> $schools
     * @param array<string, mixed> $row
     */
    private function addSchoolRow(array &$schools, array $row): void
    {
        if (!isset($row['id']) || !isset($row['name'])) {
            return;
        }
        $key  = is_numeric($row['id']) ? (int)$row['id'] : (string)$row['id'];
        $name = (string)$row['name'];
        $schools[$key] = $name;
    }
}
