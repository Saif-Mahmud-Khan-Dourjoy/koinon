<?php

use koinon\study_modul\mails\StudymodulSubmitMailtoAdmin;
use koinon\study_modul\mails\StudymodulSubmittoUser;

class ModuleSubmitController
{
    public string $url_lang;
    public string $file_url;

    public string $url_ftp;

    /** @var array<int, string> */
    public array $course_fields;
    /** @var array<int, string> */
    public array $credits_options;
    /** @var array<int, string> */
    public array $language_options;
    /** @var array<int, string> */
    public array $cycle;
    /** @var array<int, string> */
    public array $type;
    /** @var array<int, string> */
    public array $semester_duration;
    /** @var array<int, string> */
    public array $fields_4_course_instructor;
    /** @var array<int, string> */
    public array $sustainability_type;

    /**
    * @param array<string, mixed> $userdata
    */

    public function __construct(private readonly ModuleSubmitModel $model, private readonly ModuleSubmitView $view, private readonly array $userdata)
    {
        global $url_lang, $file_url, $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;

        $this->course_fields = [0 => 'lv_number', 1 => 'course_name', 2 => 'sws', 3 => 'cycle', 4 => 'type'];
        $this->credits_options = [0 => '3', 1 => '6', 2 => '9', 3 => '12'];
        $this->language_options =  [0 => vars('english'), 1 => vars('german')];
        $this->cycle = [0 => 'WiSe', 1 => 'SoSe', 2 => 'WiSe/SoSe', 3 => vars('irregular')];
        $this->type = [0 => vars('vorlesung').'(VO)', 1 => vars('Exercise').'(UE)', 2 => 'Seminar (SE)', 3 => 'Proseminar (PS)', 4 => vars('hauptseminar').'(HS)', 5 => vars('practical').'(PR)', 6 => vars('tutorial').'(TT)', 7 => vars('excursion').'(EX)', 8 => vars('research_practical').'(FO)', 9 => vars('colloquium').'(KO)', 10 => vars('lecture_exercise').'(VI)'];
        $this->semester_duration = [1 => '1 Semester', 2 => '2 Semesters', 3 => '3 Semesters'];
        $this->fields_4_course_instructor = ['tel', 'email'];
        $this->sustainability_type = [0 => vars('No SDG'), 1 => vars('With SDG')];
    }


    /** @param array<string, mixed> $request
     * @throws \PHPMailer\PHPMailer\Exception|DateMalformedStringException
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['new'])) {
            $this->new($request);
        } elseif (isset($request['get']['general_add'])) {
            $this->handleGeneralAdd($this->getFormConfig());
        } elseif (isset($request['get']['general_edit'])) {
            $this->handleGeneralEdit($request, $this->getFormConfig());
        } elseif (isset($request['get']['add_sdg'])) {
            $this->handleSDGSubmission($request);
        } elseif (isset($request['get']['courses_overview'])) {
            $this->courseOverview($request);
        } elseif (isset($request['get']['add_course'])) {
            $this->addCourse($request);
        } elseif (isset($request['get']['delete_course'])) {
            $this->deleteCourse($request);
        } elseif (isset($request['get']['questionnaire_aol'])) {
            $this->questionnaireAol($request);
        } elseif (isset($request['get']['exams_overview'])) {
            $this->exams_overview($request);
        } elseif (isset($request['get']['edit_exam'])) {
            $this->edit_exam($request);
        } elseif (isset($request['get']['edited_exam'])) {
            $this->edited_exam($request);
        } elseif (isset($request['get']['delete_exam'])) {
            $this->delete_exam($request);
        } elseif (isset($request['get']['add_exam'])) {
            $this->add_exam($request);
        } elseif (isset($request['get']['add_exam2'])) {
            $this->add_exam2($request);
        } elseif (isset($request['get']['review_page'])) {
            $this->reviewPage($request);
        } elseif (isset($request['get']['organizational_data'])) {
            $this->organizational_data($request);
        } elseif ((isset($request['get']['module_content']))) {
            $this->module_content($request);
        } elseif ((isset($request['get']['delete1']))) {
            $this->delete_module($request);
        } elseif ((isset($request['get']['deleted1']))) {
            $this->delete_module_execute($request);
        } elseif (isset($request['get']['studiengang_overview'])) {
            $this->studiengang_overview($request);
        } elseif (isset($request['get']['module_degree_type'])) {
            $this->module_degree_type($request);
        } elseif (isset($request['get']['module_specializations'])) {
            $this->module_specialization($request);
        } elseif (isset($request['get']['specialization'])) {
            $this->specialization($request);
        } else {
            $this->overview($request);
        }
    }

    /**
     * @return array{
     *     text_field_validation: callable(mixed): int|string,
     *     active_round_names: array<int, string>,
     *     credits_options: array<int, string>,
     *     language_options: array<int, string>
     * }
     */
    private function getFormConfig(): array
    {
        return [
            'text_field_validation' => fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0,
            'active_round_names' => $this->model->getActiveRounds(),
            'credits_options' => [0 => '3', 1 => '6', 2 => '9', 3 => '12'],
            'language_options' => [0 => vars('english'), 1 => vars('german')]
        ];
    }


    /**
     * @param array{
          *     text_field_validation: callable(mixed): int|string,
          *     active_round_names: array<int, string>,
          *     credits_options: array<int, string>,
          *     language_options: array<int, string>
          * } $formConfig
     */
    public function handleGeneralAdd(array $formConfig): void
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
            $moduleData = $this->prepareModuleData($_POST);

            if ($this->model->createNewModule($moduleData)) {
                redirect($this->url_lang . $this->file_url . 'courses_overview/' . $moduleData['id']);
            }
        }
    }

    /**
     * @param array<string, mixed> $request
     * @param array{
          *     text_field_validation: callable(mixed): int|string,
          *     active_round_names: array<int, string>,
          *     credits_options: array<int, string>,
          *     language_options: array<int, string>
          * } $formConfig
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
                $moduleData = $this->prepareModuleData($_POST);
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
     * @return array<string, mixed>
    */
    private function prepareModuleData(array $postData): array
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
            'page' => 'courses_overview'
        ];
    }

    /**
     * @param array<string, mixed> $request
    */
    private function handleSDGSubmission(array $request): void
    {
        $id = $request['db']['add_sdg'];
        $moduleData = $this->model->getModuleById($id);
        $sdgSettings = $this->model->getActiveSDGSettings();

        $ownSdgArray = [];
        if (!empty($moduleData['sdg_entries'])) {
            $ownSdgArray = explode(',', (string) $moduleData['sdg_entries']);
        }

        if ($this->isSDGFormSubmitted($request)) {
            $this->processSDGFormSubmission($request, $id);
            return;
        }

        $formData = [
            'id' => $id,
            'sdgSettings' => $sdgSettings,
            'ownSdgArray' => $ownSdgArray,
            'sdgPercent' => $moduleData['sdg_percent'] ?? '',
            'repair' => ['un_sdg' => false],
            'url_lang' => $this->url_lang,
            'file_url' => $this->file_url
        ];

        $this->view->renderSDGForm($formData);
    }

    /**
     * @param array<string, mixed> $request
    */
    private function isSDGFormSubmitted(array $request): bool
    {
        return !empty($request['post']);
    }

    /**
     * @param array<string, mixed> $request
     * @param int $id
    */
    private function processSDGFormSubmission(array $request, int $id): void
    {
        if (empty($request['post']['un_sdg'])) {
            $_SESSION['error'] = vars('unfilled_form') . ': SDG';
            redirect($this->url_lang . $this->file_url . 'add_sdg/' . $id);
            return;
        }

        $sdgEntries = implode(',', $request['post']['un_sdg']);
        $this->model->updateModuleSDG($id, $sdgEntries, $_POST['sdg_percent']);
        redirect($this->url_lang . $this->file_url . 'questionnaire_aol/' . $id);
    }

    /**
     * @param array<string, mixed> $request
    */
    public function courseOverview(array $request): void
    {
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;
        $numeric_field_validation = fn ($value) => (empty($value) || !is_numeric($value)) ? vars('enter_valid_data') : 0;

        $course_contents = [];
        for ($x = 0; $x <= 4; $x++) {
            $course_contents[$this->course_fields[0] . '_' . $x] = '';
            $course_contents[$this->course_fields[1] . '_' . $x] = '';
            $course_contents[$this->course_fields[2] . '_' . $x] = '';
            $course_contents[$this->course_fields[3] . '_' . $x] = '';
            $course_contents[$this->course_fields[4] . '_' . $x] = '';
        }
        $cycle = [0 => 'WiSe', 1 => 'SoSe', 2 => 'WiSe/SoSe', 3 => vars('irregular')];
        $type = [0 => vars('vorlesung') . '(VO)', 1 => vars('Exercise') . '(UE)', 2 => 'Seminar (SE)', 3 => 'Proseminar (PS)', 4 => vars('hauptseminar') . '(HS)', 5 => vars('practical') . '(PR)', 6 => vars('tutorial') . '(TT)', 7 => vars('excursion') . '(EX)', 8 => vars('research_practical') . '(FO)', 9 => vars('colloquium') . '(KO)', 10 => vars('lecture_exercise') . '(VI)'];


        $id = $request['db']['courses_overview'];
        $get_query_query = $this->model->courseID($id);
        if ($get_query_query instanceof \mysqli_result && $get_query_query->num_rows > 0) {
            $get_query = $get_query_query->fetch_assoc();

            if (!is_array($get_query)) {
                $this->view->renderCourseError();
                return;
            }

            $course_count = (int)($get_query['course_count'] ?? 0);
            $course_ids = (string)($get_query['course_id'] ?? '');

            if ($course_ids === '') {
                $this->view->renderCoursePage($course_count, $id);
            } else { // WHEN A COURSE HAVE ALREADY BEEN ADDED
                // Fetch all course data first
                $courses_data = [];
                $course_ids_a = explode(',', $course_ids);

                for ($x = 0; $x < $course_count; $x++) {
                    $course_query = $this->model->getCourse($course_ids_a, $x);
                    if ($course_query instanceof \mysqli_result && $course_query->num_rows > 0) {
                        $courses_data[$x] = $course_query->fetch_assoc();
                    }
                }

                $result = $this->view->renderCoursePolyForm($id, $course_count, $course_ids);

                // Access the returned variables
                $course_ids_a = $result['course_ids_a'];
                $form = $result['form'];

                $this->view->renderCoursePolyForm2(
                    $course_count,
                    $course_ids_a,
                    $id,
                    $form,
                    $text_field_validation,
                    $numeric_field_validation,
                    $cycle,
                    $type,
                    $courses_data
                );

                if ($form->isFilled()) {
                    // SWS CHECKING START
                    $total_sws = 0;
                    $sws_flag = false;


                    for ($x = 0; $x < $course_count; $x++) {
                        $course_contents[$this->course_fields[2] . '_' . $x] = $_POST[$this->course_fields[2] . '_' . $x] ?? $course_contents[$this->course_fields[2] . '_' . $x];
                        if (!is_numeric($course_contents[$this->course_fields[2] . '_' . $x])) {
                            $_SESSION['error'] = vars('sws_error');
                            redirect($this->url_lang . $this->file_url . 'courses_overview/' . $id);
                            //$error++;
                        }
                        $total_sws = $total_sws + $course_contents[$this->course_fields[2] . '_' . $x];
                    }

                    if (($get_query['credits'] == '0' && $total_sws == 2) || ($get_query['credits'] == '1' && $total_sws == 4) || ($get_query['credits'] == '2' && $total_sws == 6) || ($get_query['credits'] == '3' && $total_sws == 8)) {
                        $sws_flag = true;
                    }

                    if (!$sws_flag) {
                        $_SESSION['error'] = vars('sws_error');
                        redirect($this->url_lang . $this->file_url . 'courses_overview/' . $id);
                    }

                    for ($x = 0; $x < $course_count; $x++) {
                        $course_contents[$this->course_fields[0] . '_' . $x] = $_POST[$this->course_fields[0] . '_' . $x] ?? $course_contents[$this->course_fields[0] . '_' . $x];
                        $course_contents[$this->course_fields[1] . '_' . $x] = $_POST[$this->course_fields[1] . '_' . $x] ?? $course_contents[$this->course_fields[1] . '_' . $x];
                        $course_contents[$this->course_fields[2] . '_' . $x] = $_POST[$this->course_fields[2] . '_' . $x] ?? $course_contents[$this->course_fields[2] . '_' . $x];
                        $course_contents[$this->course_fields[3] . '_' . $x] = $_POST[$this->course_fields[3] . '_' . $x] ?? $course_contents[$this->course_fields[3] . '_' . $x];
                        $course_contents[$this->course_fields[4] . '_' . $x] = $_POST[$this->course_fields[4] . '_' . $x] ?? $course_contents[$this->course_fields[4] . '_' . $x];
                        $course_id[$x] = $_POST['course_id' . $x];

                        if (strlen((string)$course_contents[$this->course_fields[1] . '_' . $x]) == 0 || strlen((string)$course_contents[$this->course_fields[1] . '_' . $x]) > 255) {
                            $_SESSION['error'] = vars('unfilled_form') . ' : ' . vars($this->course_fields[1] . '_' . $x);
                            redirect($this->url_lang . $this->file_url . 'courses_overview/' . $id);
                            //$error++;
                        }

                        $course_query_execution = $this->model->courseDetail($course_contents, $this->course_fields, $x, $course_id);

                    }
                    redirect($this->url_lang . $this->file_url . 'studiengang_overview/' . $id);
                }


            }
        } else {

            $this->view->renderCourseError();
        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function addCourse(array $request): void
    {
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;
        $course_contents = [];
        for ($x = 0; $x <= 4; $x++) {
            $course_contents[$this->course_fields[0] . '_' . $x] = '';
            $course_contents[$this->course_fields[1] . '_' . $x] = '';
            $course_contents[$this->course_fields[2] . '_' . $x] = '';
            $course_contents[$this->course_fields[3] . '_' . $x] = '';
            $course_contents[$this->course_fields[4] . '_' . $x] = '';
        }

        $id = $request['db']['add_course'];
        $get_query_query = $this->model->courseID($id);
        if ($get_query_query instanceof \mysqli_result && $get_query_query->num_rows > 0) {
            $get_query = $get_query_query->fetch_assoc();
            $course_count = intval($get_query['course_count'] ?? 0);

            $form = $this->view->renderAddCourse($id, $course_count, $text_field_validation);

            if ($form->isFilled()) {
                //change page 40 to studiengang_overview
                //$page = 40;
                $page = 'studiengang_overview';

                $get_query_query = $this->model->courseID($id);
                if (!($get_query_query instanceof \mysqli_result)) {
                    $this->view->renderCourseError();
                    return;
                }

                $get_query	= $get_query_query->fetch_assoc();
                if (!is_array($get_query)) {
                    $this->view->renderCourseError();
                    return;
                }
                $course_count = intval($get_query['course_count'] ?? 0);

                for ($x = 0; $x < 1; $x++) {
                    $course_contents[$this->course_fields[0].'_'.$x] = $_POST[$this->course_fields[0].'_'.$x] ?? $course_contents[$this->course_fields[0].'_'.$x];
                    $course_contents[$this->course_fields[1].'_'.$x] = $_POST[$this->course_fields[1].'_'.$x] ?? $course_contents[$this->course_fields[1].'_'.$x];
                    $course_contents[$this->course_fields[2].'_'.$x] = $_POST[$this->course_fields[2].'_'.$x] ?? $course_contents[$this->course_fields[2].'_'.$x];
                    $course_contents[$this->course_fields[3].'_'.$x] = $_POST[$this->course_fields[3].'_'.$x] ?? $course_contents[$this->course_fields[3].'_'.$x];
                    $course_contents[$this->course_fields[4].'_'.$x] = $_POST[$this->course_fields[4].'_'.$x] ?? $course_contents[$this->course_fields[4].'_'.$x];

                    $gen_id_query = $this->model->genrateID();
                    if (!($gen_id_query instanceof \mysqli_result)) {
                        $this->view->renderCourseError();
                        return;
                    }

                    $gen_id	= $gen_id_query->fetch_assoc();
                    if (!is_array($gen_id) || !isset($gen_id['max'])) {
                        $this->view->renderCourseError();
                        return;
                    }

                    $j	= intval($gen_id['max']);
                    $id_course = $j + 1;

                    $this->model->insertCourse($id_course, $course_contents, $this->course_fields, $x);
                }

                $course_ids = $get_query['course_id'];
                $course_ids = $course_ids.','.$id_course;
                $course_ids = ltrim($course_ids, ',');
                $course_count = $course_count + 1;

                $this->model->updateCourse($course_ids, $course_count, $page, $id);

                redirect($this->url_lang.$this->file_url.'courses_overview/'.$id);

            }

        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function deleteCourse(array $request): void
    {
        $id = $request['db']['delete_course'];
        $course_id_del = $request['db']['course_id'];

        if (!is_numeric($id) || !is_numeric($course_id_del)) {
            $this->view->renderCourseError();
            return;
        }

        $get_query_query = $this->model->courseID((int)$id);

        if (!($get_query_query instanceof \mysqli_result)) {
            $this->view->renderCourseError();
            return;
        }

        $get_query	= $get_query_query->fetch_assoc();
        if (!is_array($get_query) || !isset($get_query['course_id'], $get_query['course_count'])) {
            $this->view->renderCourseError();
            return;
        }

        $course_ids = (string) $get_query['course_id'];
        $course_ids_a = explode(',', $course_ids);

        if (($key = array_search($course_id_del, $course_ids_a)) !== false) {
            unset($course_ids_a[$key]);
        }
        $course_ids = implode(",", $course_ids_a);
        $course_count = intval($get_query['course_count']);
        $course_count = $course_count - 1;

        $this->model->editCourse($course_ids, $course_count, (int) $id);

        $this->model->updateCourseID((int)$course_id_del);

        redirect($this->url_lang.$this->file_url.'courses_overview/'.$id);
    }

    /**
     * @param string $entryIds
     * @return bool
     */
    public function checkAolForEntries(string $entryIds): bool
    {

        if (empty($entryIds)) {
            return false; // Return false if $entryIds is empty or invalid.
        }

        // Sanitize and validate entry IDs
        $ids = array_filter(array_map('intval', explode(',', (string)$entryIds)));
        if (empty($ids)) {
            return false;
        }

        return $this->model->hasNoAolEntries($ids);

    }


    /**
     * @param array<string, mixed> $request
    */
    public function questionnaireAol(array $request): void
    {
        $id = $request['db']['questionnaire_aol'];
        $get_query_query = $this->model->courseID($id);
        if (!$get_query_query instanceof \mysqli_result) {
            return;
        }

        $get_query = $get_query_query->fetch_assoc();

        $q_ids_array = [];
        $studiengang_entry_ids = '';
        // query to get appropriate question ids.
        if (is_array($get_query)) {
            $studiengang_entry_ids = $get_query['studiengang_entry'];
        }
        $studiengang_entry_ids_a = explode(',', (string) $studiengang_entry_ids);

        // CHECK #1 if AOL=0 for all studiengang in the module.
        if ($this->checkAolForEntries((string) $studiengang_entry_ids)) {
            redirect($this->url_lang. $this->file_url. 'review_page/'. $id);
        }

        foreach ($studiengang_entry_ids_a as $studiengang_entry_id) {
            // Validate and sanitize $studiengang_entry_id
            $studiengang_entry_id = intval($studiengang_entry_id); // Ensure it is an integer
            if ($studiengang_entry_id > 0) { // Proceed only if the ID is valid

                $get_q_ids_query = $this->model->getQuestionID($studiengang_entry_id);

                $q_ids_temp = $get_q_ids_query['aol_questions'] ?? '';
                if ($q_ids_temp !== '') {
                    $q_ids_temp_a = explode(',', (string) $q_ids_temp);
                    foreach ($q_ids_temp_a as $value) {
                        if (!in_array($value, $q_ids_array)) {
                            $q_ids_array[] = $value;
                        }
                    }
                }
            }
        }

        $q_ids_imploded = implode(',', $q_ids_array);

        // CHECK #2
        // REDIRECT if AOL set but no questions.
        if ($q_ids_imploded == '') {
            $this->model->updateQueFilled($id);
            redirect($this->url_lang.$this->file_url. 'review_page/'. $id);
        } else {
            //$questions_req = $db->query("SELECT t.id, t.question FROM modules__questionnaire_questions t WHERE t.active ORDER BY t.id ASC");

            $questions_req = $this->model->getQuestion($q_ids_imploded);

            if ($questions_req instanceof \mysqli_result && $questions_req->num_rows == 0) {
                $this->model->updateQueFilled($id);
                redirect($this->url_lang.$this->file_url. 'review_page/'. $id);
            } else {
                $this->model->updateQuestion($id);
            }

            // Questionnaire form

            $module_id = $id;

            $answers_req = $this->model->getAnswer($module_id);
            $answers = [];
            if ($answers_req instanceof \mysqli_result) {
                while ($answers_tmp = $answers_req->fetch_assoc()) {
                    $answers[$answers_tmp['question_id']]['answer'] = $answers_tmp['answer'];
                    $answers[$answers_tmp['question_id']]['yesno'] = $answers_tmp['yesno'];
                }
            }

            /**
             * @var array<int, array<string, mixed>> $answers
             */

            $questionnaire_form = $this->view->renderQuestionAol($module_id, $q_ids_imploded, $questions_req, $answers);

            if (is_array($get_query) && $get_query['nachhaltigkeit'] == 0) {
                //echo '<a href="'.$url_lang.$file_url.'new7/'.$id.'" class="btn btn-primary" role="button"> '.vars('back').'</a>';
                $questionnaire_form->transact(vars('Next'), $this->url_lang.$this->file_url, null, null, null, $this->url_lang.$this->file_url.'module_content/'.$id, 'back');
            } else {
                //echo '<a href="'.$url_lang.$file_url.'new71/'.$id.'" class="btn btn-primary" role="button"> '.vars('back').'</a>';
                $questionnaire_form->transact(vars('Next'), $this->url_lang.$this->file_url, null, null, null, $this->url_lang.$this->file_url.'add_sdg/'.$id, 'back');
            }

            if ($questionnaire_form->isFilled()) {
                //change page 2 to general_add
                //$page = 2;
                $page = 'general_add';
                $error = 0;
                //$id = $request['db']['submit8'];
                $insertstring = '';

                $q_ids_imploded = $_POST['q_ids_imploded'];

                //$questions_req = $db->query("SELECT t.id, t.question FROM modules__questionnaire_questions t WHERE t.active ORDER BY t.id ASC");

                $questions_req = $this->model->activeQuestions($q_ids_imploded);
                if ($questions_req instanceof \mysqli_result) {
                    while ($question_tmp = $questions_req->fetch_assoc()) {
                        if (!isset($request['post']['option' . $question_tmp['id']]) || !isset($request['post']['yesno' . $question_tmp['id']])) {
                            $error++;
                        } else {
                            if (strlen($insertstring) > 0) {
                                $insertstring .= ',';
                            }
                            // field values: module_id, question_id, answer, yesno
                            $insertstring .= '(' . $id . ', ' . $question_tmp['id'] . ', ' . $request['post']['option' . $question_tmp['id']] . ', ' . $request['post']['yesno' . $question_tmp['id']] . ')';
                        }
                    }
                }
                if ($error > 0) {
                    $_SESSION['error'] = vars('unfilled_form');
                    redirect($this->url_lang . $this->file_url . 'questionnaire_aol/'. $id);
                } else {
                    // $db->query("DELETE FROM modules__questionnaire_answers WHERE module_id='" . $id . "'");
                    $this->model->delAnswer($id);
                    //$db->query("INSERT INTO modules__questionnaire_answers (module_id, question_id, answer, yesno) VALUES " . $insertstring);
                    $this->model->insertAnswer($insertstring);
                }
                //change page 21 to general_edit
                //$db->query("UPDATE modules__module SET questionnaire_filled=1, page = 21 WHERE id='" . $id . "'");
                // $db->query("UPDATE modules__module SET questionnaire_filled=1, page = 'general_edit' WHERE id='" . $id . "'");
                $this->model->updateFirstQuestion($id);
                redirect($this->url_lang.$this->file_url. 'review_page/'. $id);
            }
        }

    }

    /**
     * @param array<string, mixed> $request
    */
    public function studiengang_overview(array $request): void
    {
        $id = $request['get']['studiengang_overview'];
        $module = $this->model->getModuleByID($id);
        if ($module == null) {
            $this->view->render_empty();
        } else {
            $entries = $this->model->getStudiengangEntryDataStudiengangOverview((string) $module['studiengang_entry']);
            $this->view->renderHeaderStudiengangOverview();
            $this->view->renderTableStudiengangOverview($id, $entries, $module);
            $this->view->renderNavigationStudiengangOverview($id, !empty($entries));
            require_once $this->url_ftp . 'templates/bottom.php';
        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function module_degree_type(array $request): void
    {

        $id = $request['db']['module_degree_type'];
        $level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];
        $this->view->renderModuleDegreeType($id, $level_of_degree);

    }

    /**
     * @param array<string, mixed> $request
    */
    public function module_specialization(array $request): void
    {
        $degreelevel = '';
        $level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];
        $studiengang_list = [];


        $id = $request['db']['module_specializations'];

        $degreelevel = $_POST['degree_level'] ?? $degreelevel;

        $lms = $this->model->getLmsByDegreeLevel($degreelevel);

        $studiengang_query_execution = $this->model->getStudiengangByDegreeLevel($degreelevel);


        if (empty($studiengang_query_execution)) {
            $_SESSION['error'] = vars('empty_studiengang_modulmanagement');
            redirect($this->url_lang . $this->file_url . 'module_degree_type/'.$id);
        }
        // create id=>name;
        foreach ($studiengang_query_execution as $study) {
            $studiengang_name = $study['name'] . ' (' . $level_of_degree[$study['degreelevel']] . ')';
            $studiengang_list[$study['id']] = $studiengang_name;
        }

        $this->view->renderModuleSpecialization($id, $level_of_degree, $degreelevel, $studiengang_list);

    }

    /**
     * @param array<string, mixed> $request
    */
    public function specialization(array $request): void
    {
        $page = 'exams_overview';
        $id = $request['db']['specialization'];
        $studiengang_list = [];



        if (!isset($_POST['all_studiengänge'])) {
            if (!(isset($request['post']['studiengang_list_id']))) {
                $_SESSION['error'] = vars('unfilled_form').' : '.vars('studiengang');
                redirect($this->url_lang.$this->file_url.'module_degree_type/'.$id);
            } else {
                $studiengang_list = (array)$request['post']['studiengang_list_id'];
            }
        } else {
            $studiengang_list = (array)$request['post']['all_studiengänge']; //[ids] of lms table
        }

        if (isset($request['post']['submit4'])) {
            $error = 0;
            $studiengang_name_list = explode(',', (string) $_POST['studiengang_name_list']); // name of studiengangs lms
            $studiengang_list_id = explode(',', (string) $_POST['studiengang_list_id']); // ids of studiengagns lms

            $lms_entry_ids = ''; // lms entry table entry and this string is sent to LM main table.

            foreach ($studiengang_name_list as $studiengang_name_temp) {
                if (!isset($request['post'][$studiengang_name_temp])) {
                    $_SESSION['error'] = vars('unfilled_form').' '.vars('specialization');
                    redirect($this->url_lang.$this->file_url.'module_degree_type/'.$id);
                }
            }

            // deactivate previous entries
            $get_module = $this->model->getModuleByID($id);

            if (is_array($get_module) && $get_module['studiengang_entry'] != '') {
                $old_lms_entry_ids = $get_module['studiengang_entry'];
                $old_lms_entry_ids_array = array_map('intval', explode(',', (string) $old_lms_entry_ids));
                $old_lms_entry_ids_clean = implode(',', $old_lms_entry_ids_array);
                $update_lms_entry_result = $this->model->updateStudiengangEntries($old_lms_entry_ids_clean);

                // Check for errors
                if (!$update_lms_entry_result) {
                    echo "Error updating records: " . $this->model->dbError();
                }
            }
            // insertion process
            for ($i = 0; $i < count($studiengang_list_id); $i++) {


                $j	= $this->model->getMaxModulesStudiengang();
                $lms_entry_id = $j + 1;

                $lms_entry_specialization = implode(',', $request['post'][$studiengang_name_list[$i]]);
                $lms_entry_studiengang = $studiengang_list_id[$i];

                $insert_lms = $this->model->addModlesStudiengangEntry($lms_entry_id, $lms_entry_studiengang, $lms_entry_specialization);

                $lms_entry_ids = $lms_entry_ids.$lms_entry_id.',';
            }

            $lms_entry_ids = rtrim($lms_entry_ids, ',');

            $updateStudiengang = $this->model->updateStudiengangEntry($id, $lms_entry_ids);

            if (!$updateStudiengang) {
                echo "Error updating records: " . $this->model->dbError();
            }

            redirect($this->url_lang.$this->file_url.'studiengang_overview/'.$id);
        }

        if (!isset($request['post']['submit4'])) {
            $form = $this->view->renderSpecializationheader($id);

            $count = 0;
            $studiengang_name_list = '';

            foreach ($studiengang_list as $studiengang) {
                $specializations_name_list = [];

                $get_studiengang = $this->model->getStudiengangDetailsById($studiengang);
                // get specialization from lms table
                $get_specialization = $this->model->getSpecialization($studiengang);
                if ($get_specialization) {
                    if ($get_specialization['specialisation'] != '') {

                        $specializations_a = explode(',', (string) $get_specialization['specialisation']);

                        foreach ($specializations_a as $specialization) {
                            $get_name = $this->model->getSpecializationDetailsById($specialization);
                            if (is_array($get_name)) {
                                $specializations_name_list[$get_name['id']] = $get_name['specialisation'];
                            }
                        }
                        if (is_array($get_studiengang)) {
                            $studiengang_name_temp = str_replace(' ', '', $get_studiengang['name']);
                            $this->view->renderSpecializationCheckbox($form, $studiengang_name_temp, $specializations_name_list);
                            $studiengang_name_list = $studiengang_name_list . $studiengang_name_temp . ',';
                        }
                        $count = $count + 1;
                    }
                }
            }
            $studiengang_name_list = rtrim($studiengang_name_list, ','); // names of the seudiengang
            $studiengang_list_id = implode(',', $studiengang_list); // Ids of the studiengang

            $this->view->renderSpecializationMain($id, $form, $studiengang_name_list, $studiengang_list_id);

        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function delete_module_execute(array $request): void
    {
        $id = $request['get']['deleted1'];
        $this->model->deleteModule($id);
        redirect($this->url_lang.$this->file_url);
    }
    /**
     * @param array<string, mixed> $request
    */
    public function delete_module(array $request): void
    {
        $id = $request['get']['delete1'];
        $module = $this->model->getModuleByID($id);
        if ($module == null) {
            $this->view->render_empty();
        } else {
            $this->view->render_delete($id);
        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function module_content(array $request): void
    {
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;
        $id = $request['get']['module_content'];
        $module = $this->model->getModuleByID($id);
        if ($module == null) {
            $this->view->render_empty();
        } else {
            $form = $this->view->render_module_content($module, $text_field_validation);
            if ($form->isFilled()) {
                $data = [
                    'target_audience' => $request['post']['target_audience'] ?? '',
                    'prerequisites' => $request['post']['prerequisites'] ?? '',
                    'application_process' => $request['post']['application_process'] ?? '',
                    'course_info' => $request['post']['course_info'] ?? '',
                    'teaching_learning_methods' => $request['post']['teaching_learning_methods'] ?? '',
                    'knowledge_skills' => $request['post']['knowledge_skills'] ?? '',
                    'preliminary_schedule' => $request['post']['preliminary_schedule'] ?? '',
                    'media' => $request['post']['media'] ?? '',
                    'reading_material' => $request['post']['reading_material'] ?? '',
                    'sustainability' => $request['post']['sustainability'] ?? ''
                ];
                $this->model->moduleContentInsert($id, $data);
                $this->model->updateSdgStatus($id, $data['sustainability']);
                $redirectPath = $data['sustainability'] == '0'
                    ? 'questionnaire_aol/'
                    : 'add_sdg/';
                redirect($this->url_lang . $this->file_url . $redirectPath . $id);
            }
        }
    }
    /**
     * @param array<string, mixed> $request
    */
    public function organizational_data(array $request): void
    {
        $numeric_field_validation = fn ($value) => (empty($value) || !is_numeric($value)) ? vars('enter_valid_data') : 0;
        $email_validation = fn ($value) => (!preg_match('/^[a-zA-Z0-9._-]+@(my)?tum\.de$/', (string)$value)) ? vars('enter_valid_data') : 0;


        $id = $request['get']['organizational_data'];
        $module = $this->model->getModuleByID($id);
        if ($module == null) {
            $this->view->render_empty();
        } else {
            $form = $this->view->render_organizational_data($module, $numeric_field_validation, $email_validation);
            if ($form->isFilled()) {
                $fields = [];
                $fields['module_duration'] = $request['post']['module_duration'] ?? null;
                $fields['total_hours'] = $request['post']['total_hours'] ?? null;
                $fields['contact_hours'] = $request['post']['contact_hours'] ?? null;
                $fields['self_study_hours'] = $request['post']['self_study_hours'] ?? null;
                $fields['tel'] = $request['post']['tel'] ?? null;
                $fields['email'] = $request['post']['email'] ?? null;
                $this->model->organizationalDataInsert($fields, $id);
                redirect($this->url_lang.$this->file_url.'module_content/'.$id);
            }
        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function exams_overview(array $request): void
    {
        $id = $request['get']['exams_overview'];
        $module = $this->model->getModuleByID($id);
        if ($module == null) {
            $this->view->render_empty();
        } else {
            $this->view->renderExamOverviewHeader();
            $this->view->renderExamOverviewAddButton($id);
            $this->view->renderExamOverviewTableHeader();
            if ($module['pruefung_id']) {
                $exam_count = 1;
                foreach (explode(',', (string) $module['pruefung_id']) as $exam_id) {
                    $exam_data = $this->model->getExamData($exam_id);
                    if ($exam_data instanceof \mysqli_result && $exam_data->num_rows > 0) {
                        $exam = $exam_data->fetch_assoc();
                        if (is_array($exam) && isset($exam['exam_type'])) {
                            echo '<tr><td>' . $exam_count++ . '</td>';

                            $examType = $this->model->getExamType((string)$exam['exam_type']);
                            $examProperties = $this->model->getExamProperties($exam);

                            if ($examType !== null) {
                                $this->view->renderExamOverviewType($examType);
                            }

                            if (is_array($examProperties)) {
                                $this->view->renderExamOverviewProperties($examProperties);
                            }

                            $this->view->renderExamOverviewActions($id, $exam_id);
                            echo '</tr>';
                        }
                    }
                }
            }
            echo '</table>';
            $this->view->renderExamOverviewNavigation($id, !empty($module['pruefung_id']));
            require_once $this->url_ftp . 'templates/bottom.php';
        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function edit_exam(array $request): void
    {
        $id = $request['db']['edit_exam'];
        $exam_id_edit = $request['db']['exam_id'];

        $numeric_field_validation = fn ($value) => (empty($value) || !is_numeric($value)) ? vars('enter_valid_data') : 0;

        $exam_data = $this->model->getExamData($exam_id_edit);
        if ($exam_data instanceof \mysqli_result && $exam_data->num_rows > 0) {
            $exam = $exam_data->fetch_assoc();
            if (is_array($exam)) {
                $exam_type = $exam['exam_type'];
                $chosen_properties_a = explode(',', (string)$exam['property_ids']);
                $get_exam_type = $this->model->getExamTypeById((int)$exam_type);
                $exam_properties_id_list = [];
                if (is_array($get_exam_type)) {
                    $exam_properties_varchar = $get_exam_type['properties'];
                    $exam_properties_id_list = explode(',', (string)$exam_properties_varchar);
                }

                $fields_exam_types = [];

                $form = $this->view->renderEditExamHeader($id, $exam_id_edit);
                foreach ($exam_properties_id_list as $exam_property_id) {
                    $exam_property = $this->model->getExamPropertiesById($exam_property_id);
                    if (is_array($exam_property)) {
                        if ($exam_property['type'] == 1) {
                            $fields_exam_types[$exam_property['id']] = vars($exam_property['name']);
                        } elseif ($exam_property['type'] == 2) {
                            $this->view->renderEditExamForm($form, $numeric_field_validation, $exam);
                        }
                    }
                }


                if (!empty($fields_exam_types)) {
                    $this->view->renderEditExamProperties($form, $fields_exam_types, $chosen_properties_a);
                }

                $form->transact(
                    vars('Next'),
                    $this->url_lang . $this->file_url,
                    null,
                    null,
                    null,
                    $this->url_lang . $this->file_url . 'exams_overview/' . $id,
                    'back'
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function edited_exam(array $request): void
    {
        $exam_id = $request['db']['edited_exam'];
        $id = $request['post']['module_id'];

        if (isset($request['post']['duration'])) {
            if ($request['post']['duration'] == '' or !is_numeric($request['post']['duration'])) {
                $_SESSION['error'] = vars('unfilled_form').' '.vars('duration');
                redirect($this->url_lang.$this->file_url.'edit_exam/'.$id.'/'.$exam_id);
            } else {
                $duration = $request['post']['duration'];
                $this->model->updateExamDuration((string) $duration, $exam_id);

            }

        } else {
            if (empty($request['post']['exam_properties'])) {
                $exam_properties_imploded = 0;
            } else {
                $exam_properties_imploded = implode(',', $request['post']['exam_properties']);
            }
            $this->model->updateExamPropertyIds((string) $exam_properties_imploded, $exam_id);
        }



        redirect($this->url_lang.$this->file_url.'exams_overview/'.$id);

    }

    /**
     * @param array<string, mixed> $request
    */
    public function delete_exam(array $request): void
    {
        $id = $request['db']['delete_exam'];
        $exam_id_delete = $request['db']['exam_id'];

        $get_module = $this->model->getModuleByID($id);
        if (is_array(($get_module))) {
            $pruefung_ids = $get_module['pruefung_id'];
            $pruefung_ids_a = explode(',', (string)$pruefung_ids);

            if (($key = array_search($exam_id_delete, $pruefung_ids_a)) !== false) {
                unset($pruefung_ids_a[$key]);
            }

            $pruefung_ids = implode(",", $pruefung_ids_a);

            $this->model->updateExamsByIds($pruefung_ids, $id);
            $this->model->deleteExamById($exam_id_delete);
            redirect($this->url_lang . $this->file_url . 'exams_overview/' . $id);
        }
    }

    /**
     * @param array<string, mixed> $request
    */
    public function add_exam(array $request): void
    {
        $id = $request['db']['add_exam'];
        $examination_type_name = [];
        $getModule = $this->model->getModuleByID($id);
        $exams = $this->model->getAllActiveExams();

        foreach ($exams as $exam) {
            $examination_type_name[$exam['id']] = vars($exam['name']);
        }
        $this->view->renderAddExams($id, $examination_type_name);
    }

    /**
     * @param array<string, mixed> $request
    */
    public function add_exam2(array $request): void
    {
        $id = $request['db']['add_exam2'];
        $module_id = $request['db']['add_exam2'];
        $exam_type = '';
        if (!isset($_POST['format'])) {
            if (isset($_POST['format2'])) {
                $exam_type = $_POST['format2'];
            } else {
                redirect($this->url_lang.$this->file_url.'exams_overview/'.$id);
            }
        } else {
            $exam_type = intval($_POST['format']);
        }
        $getModule = $this->model->getModuleByID($id);
        $getExamType = $this->model->getExamType($exam_type);
        if (is_array($getExamType)) {
            $exam_properties_varchar = $getExamType['properties'];
            $exam_properties_id_list = explode(',', (string)$exam_properties_varchar);
            $form = $this->view->renderAddExam2Header($id);
            $no_yes_options = [0 => vars('no'), 1 => vars('yes')];
            $numeric_field_validation = fn ($value) => (empty($value) || !is_numeric($value)) ? vars('enter_valid_data') : 0;


            foreach ($exam_properties_id_list as $exam_properties_id) {
                $exam_property = $this->model->getExamPropertiesById($exam_properties_id);

                /**
                 * @var array{name: string, type: int} $exam_property
                 */

                $this->view->renderAddExam2Form($form, $exam_property, $no_yes_options, $numeric_field_validation);
            }
            $this->view->renderAddExam2InputHidden($id, $form, $exam_type, $exam_properties_varchar);

            if ($form->isFilled()) {
                //change page 6 to organizational_data
                //$page = 6;
                $page = 'organizational_data';
                $exam_properties_varchar = $_POST['exam_properties_varchar'];
                $exam_properties_id_list = explode(',', (string)$exam_properties_varchar);

                $get_query_query = $this->model->getModuleByID($module_id);
                if (is_array(($get_query_query))) {
                    $pruefung_ids = $get_query_query['pruefung_id'];
                    $format = '';
                    $format = $_POST['format2'] ?? $format;

                    $gen_id_query_el = $this->model->getExamMaxId();
                    $j = $gen_id_query_el['max'];
                    $pruefung_id = $j + 1;
                    $duration = 0;

                    $exam_properties_to_db = '';

                    foreach ($exam_properties_id_list as $exam_property_id) {

                        $exam_property = $this->model->getExamPropertiesById($exam_property_id);
                        if (is_array($exam_property)) {
                            if ($exam_property['type'] == 1) {
                                if ($_POST[$exam_property['name']] == 1) {
                                    $exam_properties_to_db = $exam_properties_to_db . $exam_property['id'] . ',';
                                }
                            } elseif ($exam_property['type'] == 2) {
                                $duration = $_POST[$exam_property['name']];
                                if (is_numeric($duration)) {
                                    $exam_properties_to_db = $exam_properties_to_db . $exam_property['id'] . ',';
                                } else {
                                    $_SESSION['error'] = vars('unfilled_form') . ' ' . vars($exam_property['name']);
                                    redirect($this->url_lang . $this->file_url . 'exams_overview/' . $module_id);
                                }
                            }
                        }
                    }
                    $exam_properties_to_db = rtrim($exam_properties_to_db, ',');
                    // insert the exam
                    $this->model->addExamData($pruefung_id, $format);

                    // insert the duration
                    $this->model->updateExamDuration($duration, $pruefung_id);
                    // insert the exam properties
                    if ($exam_properties_to_db == '') {
                        $exam_properties_to_db = '0';
                    }
                    $this->model->updateExamPropertyIds($exam_properties_to_db, $pruefung_id);
                    // insert the exam ids into modul table.
                    $pruefung_ids = $pruefung_ids . ',' . $pruefung_id;
                    $pruefung_ids = rtrim($pruefung_ids, ',');

                    $this->model->updateExamIds($pruefung_ids, $page, $module_id);

                    redirect($this->url_lang . $this->file_url . 'exams_overview/' . $module_id);
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $request
     */
    public function reviewPage(array $request): void
    {
        $id = $request['db']['review_page'];
        $module = $this->model->getModuleByID($id);
        if (!$module) {
            $_SESSION['error'] = vars('data_404');
            return;
        }

        // Prepare exam data in controller
        $exams = $this->model->getExamsWithDetails((string) $module['pruefung_id']);

        $course_ids = explode(",", (string) $module['course_id']);

        $form = $this->view->renderReviewPageHeader($id, $module, $this->credits_options, $this->language_options);

        foreach ($course_ids as $index => $course_id) {
            $course = $this->model->getCourseById($course_id);
            $this->view->renderCourseInReview($form, $this->course_fields, $index, $course, $module, $this->cycle, $this->type);
        }

        // Pass prepared exam data to view
        $this->view->renderExamInReview($exams);

        $this->view->renderAllInReview(
            $id,
            $form,
            $module,
            $this->semester_duration,
            $this->fields_4_course_instructor,
            $this->sustainability_type
        );

        if ($form->isFilled()) {
            $this->model->updateModuleAfterSubmit($id);
            $get_query = $this->model->getModuleByID($id);
            if (is_array($get_query) && isset($get_query['user_id'])) {
                $username = $this->model->getUsernameByUserId((int)$get_query['user_id']);

                // EMAIL TO school office AFTER SUBMIT
                $msg_recipient = 'testgraduate@tum.de';
                (new StudymodulSubmitMailtoAdmin($msg_recipient, $get_query))->send();

                // send it to user
                $msg_recipient = $username . "@mytum.de";
                (new StudymodulSubmittoUser($msg_recipient, $get_query))->send();

                $_SESSION['success'] = vars('module_submitted');

                redirect($this->url_lang . $this->file_url);
            }
        }
    }




    /**
     * @param array<string, mixed> $request
    */
    public function new(array $request): void
    {
        $form = $this->view->render_new();
        if ($form->isFilled()) {
            $modul_typ = $request['post']['modul_typ'];
            if ($modul_typ == 1) {
                redirect($this->url_lang . $this->file_url . 'general_add/');
            } else {
                $_SESSION['error'] = vars('contact_responsible_person');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    /**
     * @param array<string, mixed> $request
     * @throws DateMalformedStringException
     */
    public function overview(array $request): void
    {
        global $userdata;

        $all_round_names = $this->model->getAllRounds() ;
        $ongoing_modules = $this->model->getOngoingModuleOverview();
        $ongoing_modules_own = $this->model->getOngoingModuleOverviewOwn();
        $completed_modules = $this->model->getCompletedModuleOverview();
        $completed_modules_own = $this->model->getCompletedModuleOverviewOwn();

        $display_own = isset($request['sess']['display_own']) && $request['sess']['display_own'];
        if (isset($request['get']['display_own'])) {
            if ($request['get']['display_own'] == 'true') {
                $display_own = true;
                $_SESSION['display_own'] = true;
            } else {
                $display_own = false;
                $_SESSION['display_own'] = false;
            }
        }

        $show_options = ["ongoing", "finished"];
        $show = (isset($request['sess']['show']) and in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'ongoing';
        if (isset($request['get']['show']) and in_array($request['get']['show'], $show_options)) {
            $show = $request['get']['show'];
            $_SESSION['show'] = $request['get']['show'];
        }


        $active_rounds = $this->model->getActiveRounds();

        require_once($this->url_ftp . 'templates/top.php');
        $this->view->render_overview(
            $ongoing_modules,
            $ongoing_modules_own,
            $completed_modules,
            $completed_modules_own,
            $all_round_names,
            $active_rounds,
            $display_own,
            $show
        );
    }


}
