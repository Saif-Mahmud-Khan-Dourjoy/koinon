<?php

//
//class ModuleSubmitView
//{
//    public string $url_lang;
//    public string $file_url;
//    public string $url_ftp;
//
//    /** @var array<string, string|int|int[]|null> */
//    public array $userdata;
//
//    /** @var array<int, string> */
//    public array $status_options;
//
//    /** @var array<int, string> */
//    public array $module_type;
//
//    /** @var array<int, string> */
//    public array $semester_duration;
//    /** @var array<int, string> */
//    public array $sustainability_type;
//
//    /** @var array<int, string> */
//    public array $level_of_degree;
//    /** @var array<int, string> */
//    public array $course_fields;
//
//
//    /** @var array<int, string> */
//    public array $cycle;
//
//    /** @var array<int, string> */
//    public array $type;
//
//    /** @var string[] */
//    public array $questionnaire_descriptions_arr;
//
//    /** @var string[] */
//    public array $questionnaire_options_arr;
//
//    /** @var array<int, string> */
//    public array $questionnaire_yesno_arr;
//
//
//    public function __construct(private readonly ModuleSubmitModel $model)
//    {
//        global $url_lang, $file_url, $userdata, $url_ftp;
//
//        $this->url_lang = $url_lang;
//        $this->file_url = $file_url;
//        $this->url_ftp = $url_ftp;
//        $this->userdata = $userdata;
//
//        $this->status_options = [-2 => vars('not_submitted_yet'), 1 => vars('notified_waiting_verification'), -1 => vars('verified_prerequisite_not_met'), 3 => vars('verified_requirements_checked'), 4 => vars('imported_tumonline')];
//        $this->module_type = [1 => vars('internal_module'), 2 => vars('export_module_other_schools'), 3 => vars('open_to_all_schools')];
//        $this->semester_duration = [1 => '1 Semester', 2 => '2 Semesters', 3 => '3 Semesters'];
//        $this->sustainability_type = [0 => vars('No SDG'), 1 => vars('With SDG')];
//        $this->level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];
//        $this->course_fields = [0 => 'lv_number', 1 => 'course_name', 2 => 'sws', 3 => 'cycle', 4 => 'type'];
//        $this->cycle = [0 => 'WiSe', 1 => 'SoSe', 2 => 'WiSe/SoSe', 3 => vars('irregular')];
//        $this->type = [0 => vars('vorlesung') . '(VO)', 1 => vars('Exercise') . '(UE)', 2 => 'Seminar (SE)', 3 => 'Proseminar (PS)', 4 => vars('hauptseminar') . '(HS)', 5 => vars('practical') . '(PR)', 6 => vars('tutorial') . '(TT)', 7 => vars('excursion') . '(EX)', 8 => vars('research_practical') . '(FO)', 9 => vars('colloquium') . '(KO)', 10 => vars('lecture_exercise') . '(VI)'];
//        $this->questionnaire_descriptions_arr = [vars('questionnaire_option_description'), vars('questionnaire_yesno_description')];
//        $this->questionnaire_options_arr = [vars('questionnaire_option0'), vars('questionnaire_option1'), vars('questionnaire_option2'), vars('questionnaire_option3'), vars('questionnaire_option4')];
//        $this->questionnaire_yesno_arr = [1 => vars('yes'), 0 => vars('no')];
//
//    }
//
//    /**
//     * @param array<string, mixed> $formData
//     */
//    public function renderGeneralAddForm($formData): PolyForm
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'general_add/', 'submit2');
//
//        echo '<h2>' . vars('gen_data') . '</h2>';
//
//        $this->setupFormFields($form, $formData);
//
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'new',
//            'back'
//        );
//
//        return $form;
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param array<string, mixed> $formData
//     */
//    private function setupFormFields(PolyForm $form, array $formData): void
//    {
//        // Fixed inputs
//        $form->input_fixed('chair', $formData['chair_name']);
//        $form->input_fixed('department', $formData['department_title']);
//
//        // Hidden inputs
//        if (isset($formData['gen_id'])) {
//            $form->input_hidden('gen_id', $formData['gen_id']);
//        }
//        $form->input_hidden('module_nr', ' ');
//
//        // Validation inputs
//        $inchargeInput = new InputValidation('incharge');
//        $inchargeInput->setValidation($formData['text_field_validation'])
//            ->setSize('col-sm-4');
//        if (isset($formData['in_charge'])) {
//            $inchargeInput->setDefaultValue($formData['in_charge']);
//        }
//        $form->add($inchargeInput);
//
//        // Select inputs
//        if (isset($formData['prop_round'])) {
//            $form->add((new Select('prop_round', $formData['active_round_names']))
//                ->setSize('col-sm-4')->setDefaultValue($formData['prop_round']));
//        } else {
//            $form->add((new Select('prop_round', $formData['active_round_names']))
//                ->setSize('col-sm-4'));
//        }
//
//
//        // Module names
//        $moduleNameEn = new InputValidation('module_name_en');
//        $moduleNameEn->setValidation($formData['text_field_validation'])
//            ->setSize('col-sm-4');
//        if (isset($formData['module_name_en'])) {
//            $moduleNameEn->setDefaultValue($formData['module_name_en']);
//        }
//        $form->add($moduleNameEn);
//
//        $moduleNameDe = new InputValidation('module_name_de');
//        $moduleNameDe->setValidation($formData['text_field_validation'])
//            ->setSize('col-sm-4');
//        if (isset($formData['module_name_de'])) {
//            $moduleNameDe->setDefaultValue($formData['module_name_de']);
//        }
//        $form->add($moduleNameDe);
//
//        // Credits and language
//        $creditsSelect = new Select('credits', $formData['credits_options']);
//        $creditsSelect->setSize('col-sm-4');
//        if (isset($formData['credits'])) {
//            $creditsSelect->setDefaultValue($formData['credits']);
//        }
//        $form->add($creditsSelect);
//
//        $langSelect = new Select('course_lang', $formData['language_options']);
//        $langSelect->setSize('col-sm-4');
//        if (isset($formData['sprache'])) {
//            $langSelect->setDefaultValue($formData['sprache']);
//        }
//        $form->add($langSelect);
//    }
//
//    /**
//     * @param array{
//     *   id: int|string,
//     *   sdgSettings: array<int, string>,
//     *   ownSdgArray: array<int, string>,
//     *   sdgPercent: int,
//     *   repair: array{un_sdg: bool},
//     *   url_lang: string,
//     *   file_url: string
//     * } $data
//     */
//    public function renderSDGForm($data): void
//    {
//        $form = new PolyForm();
//        $form->initialize(
//            $this->url_lang . $this->file_url . 'add_sdg/' . $data['id'],
//            'submit71'
//        );
//
//        $this->renderSDGHeaders();
//        $this->renderSDGPercentSelect($form, $data);
//        $this->renderSDGCheckboxes($form, $data);
//        $this->renderSDGFormTransactions($form, $data);
//    }
//
//    private function renderSDGHeaders(): void
//    {
//        echo '<h1>SDG</h1>';
//        echo '<h3>' . vars('sdg_ques') . '</h3>';
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param array{
//     *   id: int|string,
//     *   sdgSettings: array<int, string>,
//     *   ownSdgArray: array<int, string>,
//     *   sdgPercent: int,
//     *   repair: array{un_sdg: bool},
//     *   url_lang: string,
//     *   file_url: string
//     * } $data
//     */
//    private function renderSDGPercentSelect($form, $data): void
//    {
//        $sdg_percent_options = [1 => '0-20%', 2 => '21-40%', 3 => '41-60%', 4 => '61-80%', 5 => '81-100%'];
//
//        $form->add(
//            (new Select('sdg_percent', $sdg_percent_options))
//                ->setDefaultValue($data['sdgPercent'])
//                ->setSize('col-sm-4')
//        );
//
//        echo '<h3>' . vars('sdg_choose') . '</h3>';
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param array{
//     *   id: int|string,
//     *   sdgSettings: array<int, string>,
//     *   ownSdgArray: array<int, string>,
//     *   sdgPercent: int,
//     *   repair: array{un_sdg: bool},
//     *   url_lang: string,
//     *   file_url: string
//     * } $data
//     */
//    private function renderSDGCheckboxes($form, $data): void
//    {
//        $form->checkbox(
//            'un_sdg',
//            $data['sdgSettings'],
//            $data['ownSdgArray'],
//            $data['repair']['un_sdg']
//        );
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param array{
//     *   id: int|string,
//     *   sdgSettings: array<int, string>,
//     *   ownSdgArray: array<int, string>,
//     *   sdgPercent: int,
//     *   repair: array{un_sdg: bool},
//     *   url_lang: string,
//     *   file_url: string
//     * } $data
//     */
//    private function renderSDGFormTransactions($form, $data): void
//    {
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'module_content/' . $data['id'],
//            'back'
//        );
//    }
//
//    /**
//     * @param int $course_count
//     * @param int|string $id
//     */
//    public function renderCoursePage($course_count, $id): void
//    {
//        require_once($this->url_ftp . 'templates/top.php');
//        echo '<h1>' . vars('course') . '</h1>';
//        if ($course_count < 3) {
//            echo '<p>' . vars('course_add_button') . '</p>';
//            echo '<a href="' . $this->url_lang . $this->file_url . 'add_course/' . $id . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add') . '</a>';
//            echo '&nbsp';
//            echo '<a href="' . $this->url_lang . $this->file_url . 'general_edit/' . $id . '" class="btn btn-primary" role="button"> ' . vars('back') . '</a>';
//            echo '&nbsp';
//            echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-primary" role="button"> ' . vars('Cancel') . '</a>';
//            require_once($url_ftp . 'templates/bottom.php');
//        }
//    }
//
//    /**
//     * @param int|string $id
//     * @param int $course_count
//     * @param string $course_ids
//     * @return array{course_ids_a: array<int, string>, form: PolyForm}
//     */
//    public function renderCoursePolyForm($id, $course_count, $course_ids)
//    {
//
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'courses_overview/' . $id, 'new_module_31');
//        echo '<h3>' . vars('course') . ' ' . vars('add') . '</h3>';
//
//        $form->input_hidden('course_count', $course_count);
//        $course_ids_a = explode(",", (string)$course_ids);
//
//        if ($course_count < 3) {
//            //echo '<p>'.vars('course_add_button').'</p>';
//            echo '<div class="mb-3">';
//            echo '<a href="' . $this->url_lang . $this->file_url . 'add_course/' . $id . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . ' Add' . '</a>';
//            echo '</div>';
//        }
//        return [
//            'course_ids_a' => $course_ids_a,
//            'form' => $form
//        ];
//    }
//
//    /**
//     * @param int $course_count
//     * @param array<int, string> $course_ids_a
//     * @param int|string $id
//     * @param PolyForm $form
//     * @param callable(mixed): string|int $text_field_validation
//     * @param callable(mixed): string|int $numeric_field_validation
//     * @param array<int, string> $cycle
//     * @param array<int, string> $type
//     */
//    public function renderCoursePolyForm2($course_count, $course_ids_a, $id, $form, $text_field_validation, $numeric_field_validation, $cycle, $type): void
//    {
//
//        $course_fields = [0 => 'lv_number', 1 => 'course_name', 2 => 'sws', 3 => 'cycle', 4 => 'type'];
//
//
//        for ($x = 0; $x < $course_count; $x++) {
//
//
//            $y = $x + 1;
//
//            $get_course_query_query = $this->model->getCourse($course_ids_a, $x);
//            if ($get_course_query_query->num_rows > 0) {
//                $get_course_query = $get_course_query_query->fetch_assoc();
//
//                echo '<h4>' . vars('course') . ' ' . $y . '</h4>';
//
//                echo '<div class="mb-3">';
//                echo '<a href="' . $this->url_lang . $this->file_url . 'delete_course/' . $id . '/' . $course_ids_a[$x] . '" class="btn btn-danger" role="button">';
//                echo '<span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('') . '</a>';
//                echo '</div>';
//
//                $form->input_hidden('course_id' . $x, $course_ids_a[$x]);
//
//                echo '<div class="row">';
//                $form->add((new InputValidation($course_fields[0] . '_' . $x))
//                    ->setValidation($text_field_validation)
//                    ->setDefaultValue($get_course_query[$course_fields[0]])
//                    ->setSize('col-sm-6 mb-3')
//                    ->setHelpText(vars('optional')));
//                $form->add((new InputValidation($course_fields[1] . '_' . $x))
//                    ->setValidation($text_field_validation)
//                    ->setDefaultValue($get_course_query[$course_fields[1]])
//                    ->setSize('col-sm-6 mb-3'));
//                echo '</div>';
//
//                echo '<div class="row">';
//                $form->add((new InputValidation($course_fields[2] . '_' . $x))
//                    ->setValidation($numeric_field_validation)
//                    ->setDefaultValue($get_course_query[$course_fields[2]])
//                    ->setSize('col-sm-6 mb-3')
//                    ->setHelpText(vars('hours')));
//                echo '</div>';
//
//                echo '<div class="row">';
//                $form->add((new Select($course_fields[3] . '_' . $x, $cycle))
//                    ->setDefaultValue($get_course_query['cycle'])
//                    ->setSize('col-sm-6 mb-3'));
//                $form->add((new Select($course_fields[4] . '_' . $x, $type))
//                    ->setDefaultValue($get_course_query['type'])
//                    ->setSize('col-sm-6 mb-3'));
//                echo '</div>';
//            }
//        }
//        echo '<br>';
//        echo '<p></p>';
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'general_edit/' . $id,
//            'back'
//        );
//    }
//
//    public function renderCourseError(): void
//    {
//        require_once($this->url_ftp . 'templates/top.php');
//        echo '<h1>' . vars('modulmanagement') . '</h1>';
//        echo '<p>' . vars('data_404') . '</p>';
//        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-primary" role="button"> ' . vars('Cancel') . '</a>';
//        require_once($this->url_ftp . 'templates/bottom.php');
//    }
//
//    /**
//     * @param int|string $id
//     * @param int $course_count
//     * @param Closure(mixed): int|string $text_field_validation
//     */
//    public function renderAddCourse($id, $course_count, $text_field_validation): PolyForm
//    {
//
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'add_course/' . $id, 'new_module_1');
//        $form->input_hidden('course_count', $course_count);
//
//        for ($x = 0; $x < 1; $x++) {
//            $y = $x + 1;
//            echo '<h2>' . vars('course') . '</h2>';
//            $form->add((new InputValidation($this->course_fields[0] . '_' . $x))
//                ->setValidation($text_field_validation)
//                ->setDefaultValue(' ')
//                ->setSize('col-sm-4'));
//            $form->add((new InputValidation($this->course_fields[1] . '_' . $x))
//                ->setValidation($text_field_validation)
//                ->setSize('col-sm-4'));
//            $form->add((new InputValidation($this->course_fields[2] . '_' . $x))
//                ->setValidation($text_field_validation)
//                ->setSize('col-sm-4'));
//            $form->add((new Select($this->course_fields[3] . '_' . $x, $this->cycle))
//                ->setSize('col-sm-4'));
//            $form->add((new Select($this->course_fields[4] . '_' . $x, $this->type))
//                ->setSize('col-sm-4'));
//        }
//
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'courses_overview/' . $id,
//            'back'
//        );
//
//        return $form;
//    }
//
//
//    /**
//     * @param string $module_id
//     * @param string $q_ids_imploded
//     * @param bool|mysqli_result $questions_req
//     * @param array<int, array<string, mixed>> $answers
//     *
//    */
//    public function renderQuestionAol($module_id, $q_ids_imploded, $questions_req, $answers): PolyForm
//    {
//
//        $questionnaire_form = new PolyForm();
//        $questionnaire_form->initialize($this->url_lang . $this->file_url . 'questionnaire_aol/'.$module_id, 'new_module_7');
//        echo '<h1>'.vars('questionnaire').'</h1>';
//
//        $questionnaire_form->input_hidden('q_ids_imploded', $q_ids_imploded);
//        echo '<input type="hidden" name="submit" value="true" />';
//        echo '<table class="table table-striped">';
//        echo '<thead><tr><th>' . vars('objective') . '</th>
//                                <th>'. $this->questionnaire_descriptions_arr[0] .'</th>
//                                <th>'. $this->questionnaire_descriptions_arr[1] .'</th>
//                                </tr></thead>';
//
//        while ($question_tmp = $questions_req->fetch_assoc()) {
//
//            /* 1. Learning objective */
//            echo '<tr><td><strong>' . $question_tmp['question'] . '</strong></td>';
//
//            /* 2. Five degree options */
//            echo '<td>';
//            foreach ($this->questionnaire_options_arr as $option_key => $option_val) {
//                $option_id = 'id' . $question_tmp['id'] . '-option' . $option_key;
//                echo '<label for="' . $option_id . '"><input type="radio" name="option' . $question_tmp['id'] . '" id="' . $option_id . '" value="' . $option_key . '" ';
//                if (isset($answers[$question_tmp['id']]['answer']) && $answers[$question_tmp['id']]['answer'] == $option_key) {
//                    echo 'checked';
//                }
//                echo '/></label>' . ' ' . $option_val . '</br>';
//            }
//            echo '</td>';
//
//            /* 3. Two yesno options */
//            echo '<td>';
//            foreach ($this->questionnaire_yesno_arr as $yesno_key => $yesno_val) {
//                $yesno_id = 'id' . $question_tmp['id'] . '-yesno' . $yesno_key;
//                echo '<label for="' . $yesno_id . '"><input type="radio" name="yesno' . $question_tmp['id'] . '" id="' . $yesno_id . '" value="' . $yesno_key . '" ';
//                if (isset($answers[$question_tmp['id']]['yesno']) && $answers[$question_tmp['id']]['yesno'] == $yesno_key) {
//                    echo 'checked';
//                }
//                echo '/></label>' . ' ' . $yesno_val . '</br>';
//            }
//            echo '</td>';
//            echo '</tr>';
//
//        }
//        echo '</table>';
//
//        return $questionnaire_form;
//    }
//
//
//
//    public function render_delete(int $id): void
//    {
//        require_once(__DIR__ . '/../templates/top.php');
//        echo '<h1>' . vars('delete_module_h1') . '</h1>';
//        echo '<div style = "text-align:center;">';
//        echo '<a style = "text-align:center;" href="' . $this->url_lang . $this->file_url . '" class="btn btn-outline-secondary" role="button"><span class="glyphicon glyphicon-menu-left" aria-hidden="true"></span> ' . vars('No ') . '</a>';
//        echo '&nbsp;&nbsp;&nbsp;';
//        echo '<a style = "text-align:center;" href="' . $this->url_lang . $this->file_url . 'deleted1/' . $id . '" class="btn btn-outline-secondary" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('Yes') . '</a>';
//        echo '</div>';
//        require_once(__DIR__ . '/../templates/bottom.php');
//    }
//
//
//    /**
//     * @param array<string, mixed> $get_query
//     * @param Closure(mixed): int|string $text_field_validation
//     *
//    */public function render_module_content($get_query, $text_field_validation): PolyForm
//    {
//        $get_query['zielgruppe'] ??= '';
//        $get_query['voraussetzung'] ??= '';
//        $get_query['bewerbungsprozess'] ??= '';
//        $get_query['inhalt'] ??= '';
//        $get_query['lehr_lern_methode'] ??= '';
//        $get_query['wissenskompetenz'] ??= '';
//        $get_query['zeitplan'] ??= '';
//        $get_query['medien'] ??= '';
//        $get_query['literatur'] ??= '';
//        $get_query['nachhaltigkeit'] ??= '';
//        $id = $get_query['id'];
//
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'module_content/' . $id, 'submit7');
//
//        echo '<h2>' . vars('application_procedure') . '</h2>';
//        $form->add(
//            (new InputValidation('target_audience'))
//                ->setDefaultValue($get_query['zielgruppe'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//        $form->add(
//            (new InputValidation('prerequisites'))
//                ->setDefaultValue($get_query['voraussetzung'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//        $form->add(
//            (new InputValidation('application_process'))
//                ->setDefaultValue($get_query['bewerbungsprozess'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//
//        echo '<h2>' . vars('course_content') . '</h2>';
//        $form->add(
//            (new InputValidation('course_info'))
//                ->setDefaultValue($get_query['inhalt'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//        $form->add(
//            (new InputValidation('teaching_learning_methods'))
//                ->setDefaultValue($get_query['lehr_lern_methode'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//        $form->add(
//            (new InputValidation('knowledge_skills'))
//                ->setDefaultValue($get_query['wissenskompetenz'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//
//        echo '<h2>' . vars('intended_learning') . '</h2>';
//        $form->add(
//            (new InputValidation('preliminary_schedule'))
//                ->setDefaultValue($get_query['zeitplan'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//        $form->add(
//            (new InputValidation('media'))
//                ->setDefaultValue($get_query['medien'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//        $form->add(
//            (new InputValidation('reading_material'))
//                ->setDefaultValue($get_query['literatur'])
//                ->setValidation($text_field_validation)
//                ->setHelpText('')
//        );
//
//        $form->add(
//            (new Select('sustainability', $this->sustainability_type))
//                ->setDefaultValue(intval($get_query['nachhaltigkeit']))
//        );
//
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'organizational_data/' . $id,
//            'back'
//        );
//        return $form;
//    }
//
//    /**
//     * @param array<string, mixed> $get_query
//     * @param callable(mixed): int|string $numeric_field_validation
//     * @param callable(mixed): int|string $email_validation
//     * @return PolyForm
//    */
//    public function render_organizational_data($get_query, $numeric_field_validation, $email_validation)
//    {
//        $get_query['dauer'] ??= '';
//        $get_query['gesamtstunden'] ??= '';
//        $get_query['praesenzstunden'] ??= '';
//        $get_query['eigenstudiumsstunden'] ??= '';
//        $get_query['tel'] ??= '';
//        $get_query['email'] ??= '';
//        $id = $get_query['id'];
//
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'organizational_data/' . $id, 'submit6');
//
//        echo '<h2>' . vars('gen_data') . '</h2>';
//        $form->add(
//            (new Select('module_duration', $this->semester_duration))
//                ->setDefaultValue($get_query['dauer'])
//                ->setSize('col-sm-4')
//        );
//
//        echo '<h2>' . vars('workload') . '</h2>';
//        $form->add(
//            (new InputValidation('total_hours'))
//                ->setDefaultValue($get_query['gesamtstunden'])
//                ->setValidation($numeric_field_validation)
//                ->setHelpText(vars('hours'))
//                ->setSize('col-sm-4')
//        );
//        $form->add(
//            (new InputValidation('contact_hours'))
//                ->setDefaultValue($get_query['praesenzstunden'])
//                ->setValidation($numeric_field_validation)
//                ->setHelpText(vars('hours'))
//                ->setSize('col-sm-4')
//        );
//        $form->add(
//            (new InputValidation('self_study_hours'))
//                ->setDefaultValue($get_query['eigenstudiumsstunden'])
//                ->setValidation($numeric_field_validation)
//                ->setHelpText(vars('hours'))
//                ->setSize('col-sm-4')
//        );
//
//        echo '<h2>' . vars('course_instructors') . '</h2>';
//        $form->add(
//            (new InputValidation('tel'))
//                ->setDefaultValue($get_query['tel'])
//                ->setHelpText(vars('optional'))
//                ->setRequired(false)
//                ->setSize('col-sm-4')
//        );
//        $form->add(
//            (new InputValidation('email'))
//                ->setDefaultValue($get_query['email'])
//                ->setValidation($email_validation)
//                ->setHelpText('abc@tum.de/xyz@mytum.de')
//                ->setSize('col-sm-4')
//        );
//
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'exams_overview/' . $id,
//            'back'
//        );
//
//        return $form;
//    }
//
//    public function renderExamOverviewHeader(): void
//    {
//        require_once(__DIR__ . '/../templates/top.php');
//        echo '<h1>' . vars('Examination') . '</h1>';
//    }
//
//    public function renderExamOverviewAddButton(string $id): void
//    {
//        echo '<p><a href="' . $this->url_lang . $this->file_url . 'add_exam/' . $id .
//            '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' .
//            vars('add') . '</a></p>';
//    }
//
//    public function renderExamOverviewTableHeader(): void
//    {
//        echo '<table class="table table-striped">';
//        echo '<tr><th>' . vars('number') . '</th><th>' . vars('exam_format') . '</th><th>' .
//            vars('exam_properties') . '</th><th>' . vars('action') . '</th></tr>';
//    }
//
//    /**
//     * @param array<string, mixed> $examType
//     */
//    public function renderExamOverviewType($examType): void
//    {
//        echo '<td>' . ($examType ? vars($examType['name']) : ' ') . '</td>';
//    }
//
//    /**
//     * @param array<int, array{name: string, type: int, duration: string}> $properties
//     */
//    public function renderExamOverviewProperties($properties): void
//    {
//        if (empty($properties)) {
//            echo '<td>N/A</td>';
//            return;
//        }
//
//        $property_string = '';
//        foreach ($properties as $property) {
//            if ($property['type'] == 1) {
//                $property_string .= vars($property['name']) . ', ';
//            } elseif ($property['type'] == 2) {
//                $property_string .= vars($property['name']) . ': ' . $property['duration'] . ' Min';
//            }
//        }
//        echo '<td>' . rtrim($property_string, ' ,') . '</td>';
//    }
//
//    public function renderExamOverviewActions(string $id, string $exam_id): void
//    {
//        echo '<td>';
//        echo '<a href="' . $this->url_lang . $this->file_url . 'edit_exam/' . $id . '/' . $exam_id .
//            '" class="btn btn-primary"><span class="glyphicon glyphicon-edit"></span> ' . vars('edit') . '</a>';
//        echo '<a href="' . $this->url_lang . $this->file_url . 'delete_exam/' . $id . '/' . $exam_id .
//            '" class="btn btn-danger"><span class="glyphicon glyphicon-trash"></span> ' . vars('delete') . '</a>';
//        echo '</td>';
//    }
//
//    public function renderExamOverviewNavigation(string $id, bool $has_exams): void
//    {
//        echo '<div class="container"><div class="row"><div class="col-md-6 col-md-offset-3">';
//        if ($has_exams) {
//            echo '<a href="' . $this->url_lang . $this->file_url . 'organizational_data/' . $id .
//                '" class="btn btn-primary" role="button"> ' . vars('Next') . '</a>';
//        }
//        echo '&nbsp';
//        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary" role="button"> ' . vars('Cancel') . '</a>';
//        echo '&nbsp';
//        echo '<a href="' . $this->url_lang . $this->file_url . 'studiengang_overview/' . $id .
//            '" class="btn btn-secondary" role="button"> ' . vars('back') . '</a>';
//        echo '</div></div></div>';
//    }
//
//    public function renderEditExamHeader(int $id, int $exam_id_edit): PolyForm
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'edited_exam/' . $exam_id_edit, 'edited_exam');
//        echo '<h1>' . vars('edit') . ' ' . vars('examination') . '</h1>';
//        $form->input_hidden('module_id', $id);
//
//        return $form;
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param Closure(mixed): int|string $numeric_field_validation
//     * @param array<string, mixed> $exam_query
//     */
//    public function renderEditExamForm($form, $numeric_field_validation, $exam_query): void
//    {
//        $form->add(
//            (new InputValidation('duration'))
//                ->setValidation($numeric_field_validation)
//                ->setHelpText('Min')
//                ->setDefaultValue($exam_query['duration'])
//        );
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param array<int, string> $fields_exam_types
//     * @param array<int, string> $chosen_properties_a
//     */
//    public function renderEditExamProperties($form, $fields_exam_types, $chosen_properties_a): void
//    {
//        if (!empty($fields_exam_types)) {
//            $form->checkbox('exam_properties', $fields_exam_types, $chosen_properties_a);
//        }
//    }
//
//
//    /**
//     * @param int $id
//     * @param array<int, string> $examination_type_name
//     */
//    public function renderAddExams($id, $examination_type_name): void
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'add_exam2/' . $id, 'new_module_3a');
//        echo '<h2>' . vars('Examination Format') . '</h2>';
//        //    $form->select('format', $examination_type_name, '');
//        $form->add(new Select('format', $examination_type_name));
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'exams_overview/' . $id,
//            'back'
//        );
//    }
//
//    public function renderAddExam2Header(int $id): PolyForm
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'add_exam2/' . $id, 'submit5');
//        return $form;
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param array<string, mixed> $exam_property
//     * @param array<int, string> $no_yes_options
//     * @param callable(mixed): string|int $numeric_field_validation
//     */
//    public function renderAddExam2Form(PolyForm $form, $exam_property, $no_yes_options, $numeric_field_validation): void
//    {
//        if ($exam_property['type'] == 1) {
//            //            $form->select($exam_property['name'], $no_yes_options, '');
//            $form->add((new Select($exam_property['name'], $no_yes_options)));
//        } elseif ($exam_property['type'] == 2) {
//            //$form->input($exam_property['name'], '', '', '', 'Min');
//            $form->add(
//                (new InputValidation($exam_property['name']))
//                    ->setValidation($numeric_field_validation)
//                    ->setHelpText('Min')
//            );
//        }
//    }
//
//    /**
//     * @param int $id
//     * @param PolyForm $form
//     * @param string|int $exam_type
//     * @param string $exam_properties_varchar
//     */
//    public function renderAddExam2InputHidden($id, $form, $exam_type, $exam_properties_varchar): void
//    {
//        $form->input_hidden('format2', $exam_type);
//        $form->input_hidden('exam_properties_varchar', $exam_properties_varchar);
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'add_exam/' . $id,
//            'back'
//        );
//
//    }
//
//    //review view functions
//    /**
//     * @param int $id
//     * @param array<string, mixed>|null $get_query
//     * @param array<int, string> $credits_options
//     * @param array<int, string> $language_options
//     * @return PolyForm
//     */
//    public function renderReviewPageHeader($id, $get_query, $credits_options, $language_options)
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'review_page/' . $id, 'submit_module_2');
//        echo '<h1>Review</h1>';
//        echo '<h2>' . vars('gen_data') . '</h2>';
//
//        $form->input_fixed('module_name_en', $get_query['module_name_en']);
//        $form->input_fixed('module_name_de', $get_query['module_name_en']);
//        $form->input_fixed('credits', $credits_options[$get_query['credits']]);
//        $form->input_fixed('course_lang', $language_options[$get_query['sprache']]);
//
//        echo '<h2>' . vars('course') . '</h2>';
//
//        return $form;
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param array<int, string> $course_fields
//     * @param int $x
//     * @param array<string, mixed>|null $get_course_query
//     * @param array<string, mixed>|null $get_query
//     * @param array<int, string> $cycle
//     * @param array<int, string> $type
//     */
//    public function renderCourseInReview($form, $course_fields, $x, $get_course_query, $get_query, $cycle, $type): void
//    {
//        $form->input_fixed($course_fields[0] . '_' . $x, $get_course_query[$course_fields[0]]);
//        $form->input_fixed($course_fields[1] . '_' . $x, $get_course_query[$course_fields[1]]);
//        if ($get_query['credits'] == '0') {
//            $form->input_fixed($course_fields[2] . '_' . $x, '2');
//        } else {
//            $form->input_fixed($course_fields[2] . '_' . $x, '4');
//        }
//        $form->input_fixed($course_fields[3] . '_' . $x, $cycle[$get_course_query['cycle']]);
//        $form->input_fixed($course_fields[4] . '_' . $x, $type[$get_course_query['type']]);
//    }
//
//    /**
//     * @param array<string, mixed>|null $get_query
//     */
//    public function renderExamInReview($get_query): void
//    {
//        echo '<h2>' . vars('examination') . '</h2>';
//
//        echo '<table class="table table-striped">';
//        echo '<tr><th>' . vars('number') . '</th><th>' . vars('exam_format') . '</th><th>' . vars('exam_properties') . '</th></tr>';
//
//        $pruefung_id = $get_query['pruefung_id'];
//
//        if (strlen((string) $pruefung_id) > 0) {
//            $pruefung_id_a = explode(',', (string) $pruefung_id);
//            $exam_count = 1;
//            foreach ($pruefung_id_a as $exam_id) {
//
//                $examquery = $this->model->query("SELECT * FROM `modules__pruefung` WHERE id = '" . $exam_id . "'");
//
//                $examrequest = $examquery->fetch_assoc();
//
//                echo '<tr>';
//                echo '<td>' . $exam_count . '</td>';
//
//                if ($exam_id != '') {
//                    $get_exam_type = $this->model->query("SELECT * FROM modules__exam_type WHERE `id` = " . $examrequest['exam_type'])->fetch_assoc();
//                    if ($get_exam_type) {
//                        echo '<td>' . vars($get_exam_type['name']) . '</td>';
//                    }
//                }
//
//                $exam_properties_varchar = $examrequest['property_ids'];
//                if ($exam_properties_varchar == '' || $exam_properties_varchar == 0) {
//                    echo '<td>N/A</td>';
//                } else {
//                    $exam_properties_id_list = explode(',', (string) $exam_properties_varchar);
//                    $exam_property_string = '';
//                    foreach ($exam_properties_id_list as $exam_property_id) {
//                        $exam_property = $this->model->query("SELECT * FROM `modules__exam_properties` WHERE `id` = " . $exam_property_id)->fetch_assoc();
//                        if ($exam_property['type'] == 1) {
//                            $exam_property_string .= vars($exam_property['name']) . ', ';
//                        } elseif ($exam_property['type'] == 2) {
//                            $exam_property_string .= vars($exam_property['name']) . ': ' . $examrequest['duration'] . ' Min';
//                        }
//                    }
//                    echo '<td>' . rtrim($exam_property_string, ' ,') . '</td>';
//
//                    $exam_count++;
//                }
//                echo '</tr>';
//            }
//        }
//
//        echo '</table>';
//    }
//
//    /**
//     * @param int $id
//     * @param PolyForm $form
//     * @param array<string, mixed>|null $get_query
//     * @param array<int, string> $semester_duration
//     * @param array<string>|null $fields_4_course_instructor
//     * @param array<int, string> $sustainability_type
//     */
//    public function renderAllInReview($id, $form, $get_query, $semester_duration, $fields_4_course_instructor, $sustainability_type): void
//    {
//        echo '<h2>' . vars('duration') . '</h2>';
//        $form->input_fixed('module_duration', $semester_duration[$get_query['dauer']]);
//
//        echo '<h2>' . vars('workload') . '</h2>';
//        $form->input_fixed('total_hours', $get_query['gesamtstunden'] . ' ' . vars('hours'));
//        $form->input_fixed('contact_hours', $get_query['praesenzstunden'] . ' ' . vars('hours'));
//        $form->input_fixed('self_study_hours', $get_query['eigenstudiumsstunden'] . ' ' . vars('hours'));
//
//        echo '<h2>' . vars('course_instructors') . '</h2>';
//        foreach ($fields_4_course_instructor as $title) {
//            $form->input_fixed($title, $get_query[$title]);
//        }
//
//        echo '<h2>' . vars('application_procedure') . '</h2>';
//        $form->input_fixed('target_audience', $get_query['zielgruppe']);
//        $form->input_fixed('prerequisites', $get_query['voraussetzung']);
//        $form->input_fixed('application_process', $get_query['bewerbungsprozess']);
//
//        echo '<h2>' . vars('course_content') . '</h2>';
//        $form->input_fixed('course_info', $get_query['inhalt']);
//        $form->input_fixed('teaching_learning_methods', $get_query['lehr_lern_methode']);
//        $form->input_fixed('knowledge_skills', $get_query['wissenskompetenz']);
//
//        echo '<h2>' . vars('intended_learning') . '</h2>';
//        $form->input_fixed('preliminary_schedule', $get_query['zeitplan']);
//        $form->input_fixed('media', $get_query['medien']);
//        $form->input_fixed('reading_material', $get_query['literatur']);
//
//        $form->input_fixed('sustainability', $sustainability_type[intval($get_query['nachhaltigkeit'])]);
//
//        // If questionnaire set
//        if ($get_query['questionnaire_filled'] == '1') {
//            $form->transact(
//                'Submit',
//                $this->url_lang . $this->file_url,
//                null,
//                null,
//                null,
//                $this->url_lang . $this->file_url . 'questionnaire_aol/' . $id,
//                'back'
//            );
//        } else {
//            if ($get_query['nachhaltigkeit'] == 0) {
//                // If no SDG
//                $form->transact(
//                    'Submit',
//                    $this->url_lang . $this->file_url,
//                    null,
//                    null,
//                    null,
//                    $this->url_lang . $this->file_url . 'module_content/' . $id,
//                    'back'
//                );
//            } else {
//                // If SDG
//                $form->transact(
//                    'Submit',
//                    $this->url_lang . $this->file_url,
//                    null,
//                    null,
//                    null,
//                    $this->url_lang . $this->file_url . 'add_sdg/' . $id,
//                    'back'
//                );
//            }
//        }
//    }
//
//    /**
//     * @param int $id
//     * @param array<int, string> $level_of_degree
//     */
//    public function renderModuleDegreeType($id, $level_of_degree): void
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'module_specializations/'.$id, 'new_module_4');
//
//        echo '<h2>'. vars('Study Program') .'</h2>';
//        $form->add((new Select(
//            'degree_level',
//            $level_of_degree
//        ))->setSize('col-sm-6 mb-3'));
//        $form->transact(
//            vars('Next'),
//            $this->url_lang.$this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang.$this->file_url.'studiengang_overview/'.$id,
//            'back'
//        );
//    }
//
//    /**
//     * @param int $id
//     * @param array<int, string> $level_of_degree
//     * @param int $degreelevel
//     * @param array<int, string> $studiengang_list
//     */
//    public function renderModuleSpecialization($id, $level_of_degree, $degreelevel, $studiengang_list): void
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang.$this->file_url.'specialization/'.$id, '');
//        echo '<h1>'.vars('degreelevel').' : '.$level_of_degree[$degreelevel].'</h1>';
//        echo '<h2>'. vars('studiengang') .'</h2>';
//
//        $form->checkbox('all_studiengänge', $studiengang_list);
//        $form->input_hidden('degree_level', $degreelevel);
//
//        $form->transact(
//            vars('Next'),
//            $this->url_lang.$this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang.$this->file_url.'module_degree_type/'.$id,
//            'back'
//        );
//    }
//
//    //specialization form
//    public function renderSpecializationheader(string $id): PolyForm
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang.$this->file_url.'specialization/'.$id, 'submit4');
//
//        echo '<h2>'.'Specialization'.'</h2>';
//
//        return $form;
//    }
//
//    /**
//     * @param PolyForm $form
//     * @param string $studiengang_name_temp
//     * @param array<int, string> $specializations_name_list
//     */
//    public function renderSpecializationCheckbox($form, $studiengang_name_temp, $specializations_name_list): void
//    {
//        $form->checkbox('' . $studiengang_name_temp, $specializations_name_list);
//    }
//
//    public function renderSpecializationMain(string $id, PolyForm $form, string $studiengang_name_list, string $studiengang_list_id): void
//    {
//        $form->input_hidden('studiengang_name_list', $studiengang_name_list);
//        $form->input_hidden('studiengang_list_id', $studiengang_list_id);
//        $form->transact(vars('Next'), $this->url_lang.$this->file_url, null, null, null, $this->url_lang.$this->file_url.'module_degree_type/'.$id, 'back');
//    }
//
//
//    public function renderHeaderStudiengangOverview(): void
//    {
//        require_once(__DIR__ . '/../templates/top.php');
//        echo '<h1>' . vars('Study Program') . '</h1>';
//    }
//
//
//    /**
//     * @param string $id
//     * @param array<int, array{name: string, degree_level: int, specializations: string[]}> $entries
//     * @param array<string, mixed> $get_query
//     */
//    public function renderTableStudiengangOverview($id, $entries, $get_query): void
//    {
//        echo '<table class="table table-striped">';
//        echo '<tr><th>' . vars('studiengang') . '</th><th>' . vars('degreelevel') . '</th><th>' . vars('specialization') . '</th></tr>';
//
//        if (!empty($entries)) {
//            echo '<a href="' . $this->url_lang . $this->file_url . 'module_degree_type/' . $id .
//                '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cog" aria-hidden="true"></span> ' .
//                vars('edit') . '</a>';
//
//            foreach ($entries as $entry) {
//                echo '<tr>';
//                echo '<td>' . $entry['name'] . '</td>';
//                echo '<td>' . $this->level_of_degree[$entry['degree_level']] . '</td>';
//                echo '<td>' . implode(',', $entry['specializations']) . '</td>';
//                echo '</tr>';
//            }
//        } else {
//            if ($get_query['studiengang_entry'] == '') {
//                echo '<p>' . vars('add_button') . ' ' . vars('studiengang') . '</p>';
//                echo '<a href="' . $this->url_lang . $this->file_url . 'module_degree_type/' . $id . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add') . '</a>';
//                echo '</br>';
//            }
//
//            if ($get_query['studiengang_entry'] == '') {
//                echo '<tr><td>-</td><td>-</td><td>-</td></tr>';
//                echo '</table>';
//            }
//        }
//        echo '</table>';
//    }
//
//
//    public function renderNavigationStudiengangOverview(string $id, bool $has_entries): void
//    {
//        echo '<div class="container"><div class="row"><div class="col-md-6 col-md-offset-3">';
//        if ($has_entries) {
//            echo '<a href="' . $this->url_lang . $this->file_url . 'exams_overview/' . $id .
//                '" class="btn btn-primary" role="button"> ' . vars('Next') . '</a>';
//        }
//        echo '&nbsp;<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary" role="button"> ' .
//            vars('Cancel') . '</a>&nbsp;';
//        echo '<a href="' . $this->url_lang . $this->file_url . 'courses_overview/' . $id .
//            '" class="btn btn-secondary" role="button"> ' . vars('back') . '</a>';
//        echo '</div></div></div>';
//    }
//
//
//    public function render_empty(): void
//    {
//        require_once(__DIR__ . '/../templates/top.php');
//        echo '<h1>' . vars('modulmanagement') . '</h1>';
//        echo '<p>' . vars('data_404') . '</p>';
//        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-primary" role="button"> ' . vars('Cancel') . '</a>';
//        require_once(__DIR__ . '/../templates/bottom.php');
//    }
//
//
//
//    public function render_general_add(): PolyForm
//    {
//        // Prepare the formData
//        $gen_id = $this->model->getNextModuleId();
//        $chairInfo = $this->model->getChairInfo($this->userdata['org']);
//
//        $formData = [
//            'gen_id' => $gen_id,
//            'chair_name' => $chairInfo['name'],
//            'department_title' => $chairInfo['department_title'],
//            'text_field_validation' => fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0,
//            'active_round_names' => $this->model->getAllRounds(),
//            'credits_options' => [0 => '3', 1 => '6', 2 => '9', 3 => '12'],
//            'language_options' => [0 => vars('english'), 1 => vars('german')]
//        ];
//
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'general_add/', 'submit2');
//
//        echo '<h2>' . vars('gen_data') . '</h2>';
//
//        $this->setupFormFields($form, $formData);
//
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'new',
//            'back'
//        );
//
//        return $form;
//    }
//
//
//    /**
//     * @param array<string, mixed> $formData
//     */
//    public function renderGeneralEditForm($formData, mixed $moduleId): PolyForm
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'general_edit/' . $moduleId, 'submit21');
//
//        echo '<h2>' . vars('gen_data') . '</h2>';
//
//        $this->setupFormFields($form, $formData);
//
//        $form->transact(
//            vars('Next'),
//            $this->url_lang . $this->file_url,
//            null,
//            null,
//            null,
//            $this->url_lang . $this->file_url . 'new',
//            'back'
//        );
//
//        return $form;
//    }
//
//    public function render_new(): PolyForm
//    {
//        $form = new PolyForm();
//        $form->initialize($this->url_lang . $this->file_url . 'new/', 'new_module_0');
//        echo '<h1>' . vars('modul_typ') . '</h1>';
//        $form->add((new Select('modul_typ', $this->module_type)));
//        $form->transact(vars('Next'), $this->url_lang . $this->file_url);
//
//        return $form;
//    }
//
//    /**
//     * @param array<int, array<string, mixed>> $ongoing_modules
//     * @param array<int, array<string, mixed>> $ongoing_modules_own
//     * @param array<int, array<string, mixed>> $completed_modules
//     * @param array<int, array<string, mixed>> $completed_modules_own
//     * @param array<int, string> $all_round_names
//    */
//    public function render_overview($ongoing_modules, $ongoing_modules_own, $completed_modules, $completed_modules_own, $all_round_names): void
//    {
//        global $userdata;
//        require_once(__DIR__ . '/../../templates/top.php');
//        print_r($all_round_names);
//
//        $display_own = isset($request['sess']['display_own']) && $request['sess']['display_own'];
//        if (isset($request['get']['display_own'])) {
//            if ($request['get']['display_own'] == 'true') {
//                $display_own = true;
//                $_SESSION['display_own'] = true;
//            } else {
//                $display_own = false;
//                $_SESSION['display_own'] = false;
//            }
//        }
//
//        $show_options = ["ongoing", "finished"];
//        $show = (isset($request['sess']['show']) and in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'ongoing';
//        if (isset($request['get']['show']) and in_array($request['get']['show'], $show_options)) {
//            $show = $request['get']['show'];
//            $_SESSION['show'] = $request['get']['show'];
//        }
//
//        echo content('3001');
//
//        $active_rounds = $this->model->getActiveRounds();
//        if (!empty($active_rounds)) {
//            echo '<a href="' . $this->url_lang . $this->file_url . 'new/" class="btn btn-primary mb-2 " role="button">
//            <span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('new_module') . '</a>';
//        }
//        echo '<a href="' . $this->url_lang . 'Module-Management/export_ls' . '" class="btn btn-primary mb-2 mx-2 " role="button">
//            <span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a>';
//
//
//        echo '<div class="row">';
//        echo '<form class="form-horizontal" method="get">';
//        echo '<div class="form-group">';
//        echo '<label class="col-sm-6 control-label"><input type="checkbox" name="display_own" value="true" onchange="window.location.href=\'?display_own=\' + this.checked" ';
//
//        if ($display_own) {
//            echo ' checked="checked"';
//        }
//        echo '/> ' . vars('my_work') . '</label>';
//
//        echo '</div>';
//        echo '</form>';
//        echo '</div>';
//
//
//        echo '<ul class="nav nav-tabs" role="tablist">';
//        echo '<li class="nav-item"><a class="nav-link';
//        if ($show == 'ongoing') {
//            echo ' active';
//        }
//        echo '" href="' . $this->url_lang . $this->file_url . '?show=ongoing">' . vars('ongoing_work') . '</a></li>';
//        echo '<li class="nav-item"><a class="nav-link';
//        if ($show == 'finished') {
//            echo ' active';
//        }
//        echo '" href="' . $this->url_lang . $this->file_url . '?show=finished">' . vars('completed_work') . '</a></li>';
//        echo '</ul>';
//
//        echo '<p></p>';
//
//        if ($show == 'ongoing') {
//            $req_ab = $ongoing_modules;
//            if ($display_own) {
//                $req_ab = $ongoing_modules_own;
//            }
//            echo '<table class="table table-striped">';
//            echo '<thead><tr><th>' . 'Name' . '</th><th>'
//                . vars('prop_round')
//                . '</th><th>'
//                . vars('date_submitted') . '</th><th>Status</th><th>' . vars('aktion') . '</th></tr></thead>';
//            foreach ($req_ab as $ab) {
//                echo '<tr><td>' . $ab['module_name_en'] . '</td>';
//                if (isset($ab['prop_round']) && array_key_exists($ab['prop_round'], $all_round_names)) {
//                    echo '<td>' . $all_round_names[$ab['prop_round']] . '</td>';
//                } else {
//                    echo '<td>' . vars('none') . '</td>';
//                }
//                echo '<td>';
//                if (isset($ab['date_abgabe'])) {
//                    $data_abgabe = new DateTime($ab['date_abgabe']);
//                    echo $data_abgabe->format('d.m.Y');
//                } else {
//                    echo 'N/A';
//                }
//                echo '</td>';
//                echo '<td>' . $this->status_options[$ab['status']] . '</td>';
//                echo '<td>';
//                // drop down button
//                echo '<div class="btn-group">
//        <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
//        ' . vars('aktion') . ' <span class="caret"></span>
//        </button>
//        <ul class="dropdown-menu">';
//                if ($ab['status'] < 2) {
//                    echo '<li><a class="dropdown-item amenu" href="' . $this->url_lang . 'Module-Management/Submit-Module/studiengang_overview' . '/' . $ab['id'] . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . ' </a></li>';
//                    //echo '<li><a class="dropdown-item amenu" href="' . $url_lang . 'Module-Management/Submit-Module/' . $ab['page'] . '/' . $ab['id'] . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . ' </a></li>';
//                    echo '<li><a class="dropdown-item amenu" href="' . $this->url_lang . 'Module-Management/Submit-Module/delete1/' . $ab['id'] . '"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . ' </a></li>';
//                }
//                echo '</ul></div></td></tr>';
//
//            }
//            echo '</table>';
//
//        }
//
//        if ($show == 'finished') {
//            $req_fin = $completed_modules;
//            if ($display_own) {
//                $req_fin = $completed_modules_own;
//            }
//            echo '<table class="table table-striped">';
//            echo '<thead><tr><th>' . 'Name' . '</th><th>'
//                . vars('prop_round') . '</th><th>'
//                . vars('date_submitted') . '</th><th>Status</th><th>' . vars('aktion') . '</th></tr></thead>';
//            foreach ($req_fin as $fin) {
//
//                echo '<tr><td>' . $fin['module_name_en'] . '</td>';
//                if (isset($fin['prop_round']) && array_key_exists($fin['prop_round'], $all_round_names)) {
//                    echo '<td>' . $all_round_names[$fin['prop_round']] . '</td>';
//                } else {
//                    echo '<td>' . vars('none') . '</td>';
//                }
//                echo '<td>';
//                if (isset($fin['date_abgabe'])) {
//                    $data_abgabe = new DateTime($fin['date_abgabe']);
//                    echo $data_abgabe->format('d.m.Y');
//                } else {
//                    echo 'N/A';
//                }
//                echo '</td>';
//                echo '<td>' . $this->status_options[$fin['status']] . '</td>';
//                echo '<td>';
//                echo '</tr>';
//            }
//            echo '</table>';
//
//        }
//        // require_once(__DIR__ . '/../templates/bottom.php');
//    }
//}
