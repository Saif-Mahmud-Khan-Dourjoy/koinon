<?php

use koinon\controllers\QuestionnaireController;

class ThesisGradingController
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;

    /**
     * @var array{
     * id: int,
     * user_type?: int,
     * lastname: string,
     * study_responsible: array<int|string>,
     * study_responsible_str: string,
     * username: string,
     * ip: string
     * }
     */
    public array $userdata;
    /** @var array<int, string> */
    public array $ab_type;
    /** @var array<int, string> */
    public array $ab_lang;
    /** @var array<int, string> */
    public array $userright_cat;
    /** @var array<int|string, array<int|string>> */
    public array $study_type_questions = [];
    /** @var array<int, string> */
    public array $filtered_ab_lang;
    /** @var array<int, string> */
    public array $ab_status;
    /** @var array<int, string> */
    public array $yesno;
    /** @var array<int, string> */
    public array $yesno_options;
    /** @var array<int, string> */
    public array $verlaengerung_typ;
    public string $study_responsible_str;
    /** @var array<int|string, string> */
    public array $abschlussid_sel;
    /** @var array<int|string, string> */
    public array $study_type_select;
    /** @var array<int|string> */
    public array $study_type;
    /** @var array<int|string, string> */
    public array $as_kennzahl;
    /** @var array<int|string, string> */
    public array $study_type_email;
    /** @var array<int|string, string> */
    public array $study_type_by_id;
    /** @var array<int|string, string> */
    public array $study_type_contact;
    /** @var array<int|string, string> */
    public array $ab_type_def;
    /** @var array<int|string, string> */
    public array $study_program_id;
    /** @var array<int|string, int> */
    public array $ab_type_duration;
    /** @var array<int|string, string> */
    public array $ab_duration_unit;
    /** @var array<int|string, bool> */
    public array $meldung_required;
    /** @var array<int|string, bool> */
    public array $zulassung_required;
    /** @var array<int|string, bool> */
    public array $graded_presentation;
    /** @var array<int|string, bool> */
    public array $presentation_req;
    /** @var array<int|string, bool> */
    public array $questionnaire_required;
    /** @var array<int|string, string> */
    public array $ansprechpartner_mail;
    /** @var array<int|string, array<int|string, array<int>>> */
    public array $ab_tumonline_ref;
    /** @var array<int|string, array<int|string, bool>> */
    public array $study_to_type;
    /** @var array<int|string, string> */
    public array $org_tumonline;
    /** @var array<int|string, int> */
    public array $abschluss_type_id;
    /** @var mixed */
    public mixed $url;
    /** @var array<string, mixed> */
    private array $config;
    /** @var array<int|string, string> */
    private array $ab_study_type;


    private const string HTTP_METHOD_POST = 'POST';

    /**
     * @param ThesisGradingModel $model
     * @param ThesisGradingView $view
     */
    public function __construct(private readonly ThesisGradingModel $model, private readonly ThesisGradingView $view)
    {
        global $url_lang, $file_url, $url, $url_ftp, $userdata, $userright_cat, $config;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->url = $url;
        $this->userdata = $userdata;
        $this->userright_cat = $userright_cat;
        $this->config = $config;

        $this->loadData();
    }

    public function loadData(): void
    {
        $js_datalist = '<link href="' . $this->url . 'css/select2.min.css" rel="stylesheet" />
                    <link href="' . $this->url . 'css/select2-bootstrap.css" rel="stylesheet" />
                    <script src="' . $this->url . 'js/select2.min.js"></script>
                    <script> $(document).ready(function() {
                        $("#chair").select2();
                    });
                                </script>';

        $this->ab_type = [0 => vars('preselect_option'), 1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
        $this->ab_lang = [0 => vars('not_defined'), 1 => vars('german'), 2 => vars('english')];
        $this->filtered_ab_lang = array_filter($this->ab_lang, fn ($value, $key) => $key !== 0, ARRAY_FILTER_USE_BOTH);
        $this->ab_status = [-2 => vars('thesis_returned'), -1 => vars('zulassung_nicht'), 0 => vars('gemeldet_confstu'), 1 => vars('gemeldet_varaussetzung'), 2 => vars('zulassungsvoraussetzungen_gep'), -4 => vars('thesis_uploaded_grade'), -3 => vars('not_confirmed_thesis'), 3 => vars('bewertet'), 4 => vars('online_eintragen'), 5 => vars('alle_abschlussarbeiten')];
        $this->yesno = [0 => vars('no'), 1 => vars('yes')];
        $this->yesno_options = [1 => vars('yes'), 2 => vars('no')];
        $this->verlaengerung_typ = [0 => vars('preselect_option'), 1 => vars('sickness'), 2 => vars('other')];


        # If $userdata['study_responsible_str'] is an empty string, we use '' instead so that `IN ('')` stays valid SQL (`IN ()` would be invalid).
        # If it is not empty, we do not want quotes (because `IN ('1,2,3')` get interpreted as though 1,2,3 was some kind of float)
        $this->study_responsible_str = $this->userdata['study_responsible_str'];
        if ($this->study_responsible_str == '') {
            $this->study_responsible_str = "''";
        }

        $this->abschlussid_sel = $this->model->fetchDegreeOptions();

        $study_req = $this->model->getStudyRequirements();
        $this->study_type_select[0] = vars('preselect_option');

        //        if ($study_req instanceof mysqli_result) {
        //            while ($study_tmp = $study_req->fetch_assoc()) {
        //                error_log("--- New Row ---");
        //                error_log("id: " . gettype($study_tmp['id']));
        //                error_log("exchange_prog: " . gettype($study_tmp['exchange_prog']));
        //                error_log("ab_name: " . gettype($study_tmp['ab_name']));
        //                error_log("type: " . gettype($study_tmp['type']));
        //                error_log("name: " . gettype($study_tmp['name']));
        //                error_log("studiengangid: " . gettype($study_tmp['studiengangid']));
        //                error_log("kennzahl: " . gettype($study_tmp['kennzahl']));
        //                error_log("ansprechpartner: " . gettype($study_tmp['ansprechpartner']));
        //                error_log("type_duration: " . gettype($study_tmp['type_duration']));
        //                error_log("duration_unit: " . gettype($study_tmp['duration_unit']));
        //                error_log("meldung: " . gettype($study_tmp['meldung']));
        //                error_log("zulassung: " . gettype($study_tmp['zulassung']));
        //                error_log("graded_presentation: " . gettype($study_tmp['graded_presentation']));
        //                error_log("presentation_req: " . gettype($study_tmp['presentation_req']));
        //                error_log("questionnaire: " . gettype($study_tmp['questionnaire']));
        //                error_log("ansprechpartner_mail: " . gettype($study_tmp['ansprechpartner_mail']));
        //                error_log("abschlussid: " . gettype($study_tmp['abschlussid']));
        //                error_log("tumonline_id: " . gettype($study_tmp['tumonline_id']));
        //                error_log("questions: " . gettype($study_tmp['questions']));
        //                error_log("--- End Row ---");
        //                if ($study_tmp['exchange_prog'] == 1) {
        //                    $addon_erasmus = ' (' . $study_tmp['ab_name'] . ')';
        //                } else {
        //                    $addon_erasmus = '';
        //                }
        //                $this->study_type_select[$study_tmp['id']] = $this->ab_type[$study_tmp['type']] . $addon_erasmus . ' ' . $study_tmp['name'];
        //                if (in_array($study_tmp['studiengangid'], $this->userdata['study_responsible'])) {
        //                    $this->study_type[$study_tmp['studiengangid']] = $study_tmp['name'];
        //                }
        //                $this->ab_study_type[$study_tmp['id']] = $study_tmp['name'];
        //                $this->as_kennzahl[$study_tmp['id']] = $study_tmp['kennzahl'];
        //                $this->study_type_email[$study_tmp['id']] = $study_tmp['name'];
        //                $this->study_type_by_id[$study_tmp['id']] = $study_tmp['name'];
        //                $this->study_type_contact[$study_tmp['id']] = $study_tmp['ansprechpartner'];
        //                $this->ab_type_def[$study_tmp['id']] = $this->ab_type[$study_tmp['type']] . $addon_erasmus;
        //                $this->study_program_id[$study_tmp['id']] = $study_tmp['studiengangid'];
        //                $this->ab_type_duration[$study_tmp['id']] = $study_tmp['type_duration'];
        //                $this->ab_duration_unit[$study_tmp['id']] = $study_tmp['duration_unit'];
        //                $this->meldung_required[$study_tmp['id']] = $study_tmp['meldung'] == 1;
        //                $this->zulassung_required[$study_tmp['id']] = $study_tmp['zulassung'] == 1;
        //                $this->graded_presentation[$study_tmp['id']] = $study_tmp['graded_presentation'] == 1;
        //                $this->presentation_req[$study_tmp['id']] = $study_tmp['presentation_req'] == 1;
        //                $this->questionnaire_required[$study_tmp['id']] = $study_tmp['questionnaire'] == 1;
        //                $this->ansprechpartner_mail[$study_tmp['id']] = $study_tmp['ansprechpartner_mail'];
        //                $this->ab_tumonline_ref[$study_tmp['kennzahl']][$study_tmp['abschlussid']][] = $study_tmp['id'];
        //                $this->study_to_type[$study_tmp['studiengangid']][$study_tmp['type']] = true;
        //                $this->org_tumonline[$study_tmp['id']] = $study_tmp['tumonline_id'];
        //                $this->abschluss_type_id[$study_tmp['id']] = $study_tmp['type'];
        //                if ($this->questionnaire_required[$study_tmp['id']]) {
        //                    $this->study_type_questions[$study_tmp['id']] =
        //                        (isset($study_tmp['questions']) && strlen($study_tmp['questions']) > 0)
        //                            ? explode(",", (string)($study_tmp['questions'])) : [];
        //
        //                }
        //            }
        //        }
        if ($study_req instanceof mysqli_result) {
            while ($study_tmp = $study_req->fetch_assoc()) {

                $addon_erasmus = ($study_tmp['exchange_prog'] == 1) ? ' (' . (string)$study_tmp['ab_name'] . ')' : '';

                $this->study_type_select[$study_tmp['id']] = (string) ($this->ab_type[$study_tmp['type']] . $addon_erasmus . ' ' . $study_tmp['name']);

                if (in_array((int)$study_tmp['studiengangid'], $this->userdata['study_responsible'])) {
                    $this->study_type[$study_tmp['studiengangid']] = (string) $study_tmp['name'];
                }

                $this->ab_study_type[$study_tmp['id']] = (string) $study_tmp['name'];
                $this->as_kennzahl[$study_tmp['id']] = (string) $study_tmp['kennzahl'];
                $this->study_type_email[$study_tmp['id']] = (string) $study_tmp['name'];
                $this->study_type_by_id[$study_tmp['id']] = (string) $study_tmp['name'];
                $this->study_type_contact[$study_tmp['id']] = (string) $study_tmp['ansprechpartner'];
                $this->ab_type_def[$study_tmp['id']] = (string) ($this->ab_type[$study_tmp['type']] . $addon_erasmus);
                $this->study_program_id[$study_tmp['id']] = (string) $study_tmp['studiengangid'];
                $this->ab_type_duration[$study_tmp['id']] = (int) $study_tmp['type_duration'];
                $this->ab_duration_unit[$study_tmp['id']] = (string) $study_tmp['duration_unit'];
                $this->meldung_required[$study_tmp['id']] = ($study_tmp['meldung'] == 1);
                $this->zulassung_required[$study_tmp['id']] = ($study_tmp['zulassung'] == 1);
                $this->graded_presentation[$study_tmp['id']] = ($study_tmp['graded_presentation'] == 1);
                $this->presentation_req[$study_tmp['id']] = ($study_tmp['presentation_req'] == 1);
                // --- AoL Annotation --- 1156
                // This property determines if a questionnaire (AoL) is required for a specific thesis type.
                // It is populated from the 'questionnaire' column in the 'lehre__abschlussarbeiten_studiengang' table.
                // This is a key configuration point for enabling AoL.
                $this->questionnaire_required[$study_tmp['id']] = ($study_tmp['questionnaire'] == 1);
                $this->ansprechpartner_mail[$study_tmp['id']] = (string) $study_tmp['ansprechpartner_mail'];
                $this->ab_tumonline_ref[$study_tmp['kennzahl']][$study_tmp['abschlussid']][] = (int) $study_tmp['id'];
                $this->study_to_type[$study_tmp['studiengangid']][$study_tmp['type']] = true;
                $this->org_tumonline[$study_tmp['id']] = (string) $study_tmp['tumonline_id'];
                $this->abschluss_type_id[$study_tmp['id']] = (int) $study_tmp['type'];

                if ($this->questionnaire_required[$study_tmp['id']]) {
                    // --- AoL Annotation --- 1156
                    // If a questionnaire is required, this code populates an array with the specific question IDs
                    // that are associated with this thesis type. This links a thesis type to its specific AoL instrument.
                    // This data likely comes from a linking table or a comma-separated list in the database.
                    $this->study_type_questions[$study_tmp['id']] =
                        (isset($study_tmp['questions']) && strlen((string)$study_tmp['questions']) > 0)
                            ? explode(",", (string)($study_tmp['questions'])) : [];

                }
            }
        }
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    public function handleRequest(array $request): void
    {
        if (isset($request['get']['done'])) {
            $this->thesisGradingDone($request);
        }
        if (isset($request['get']['finished'])) {
            $this->thesisGradingFinished($request);
        }
        if (isset($request['get']['reminder'])) {
            $this->thesisGradingReminderOverview($request);
        }
        if (isset($request['get']['reminder_student'])) {
            $this->reminder($request);
        }

        if (isset($request['get']['edit'])) {
            $this->thesisGradingEditOverview($request);
        }

        if (isset($request['get']['delete'])) {
            $this->thesisGradingDelete($request);
        }

        if (isset($request['get']['details'])) {
            $this->thesisDetails($request);
        }
        if (isset($request['get']['zul'])) {
            $this->thesisZulassung($request);
        }

        if (isset($request['get']['verlaengerung'])) {
            $this->verlaengerung($request);
        }

        if (isset($request['get']['verlaengerung_verwaltung'])) {
            $this->verlaengerungVerwaltung();
        }

        if (isset($request['get']['abbruch_verwaltung'])) {
            $this->abbruchVerwaltung();
        }

        if (isset($request['get']['nicht_abgegeben'])) {
            echo $this->handleNotSubmitted($request['get']['nicht_abgegeben']);
        }

        if (isset($request['get']['rueckgabe'])) {
            echo $this->handleReturnRequest($request);
        }

        // --- AoL Annotation --- 1156
        // This is the main entry point for all Assurance of Learning (AoL) related actions.
        // It acts as a router, delegating the request to a dedicated QuestionnaireController.
        // This is a good design pattern, as it separates the AoL logic from the main grading workflow.
        // Future extraction should focus on this block and the QuestionnaireController it invokes.
        if (isset($request['db']['action'])) {
            //error_log("==================== AOL Entered ========================");
            global $filename, $dir, $subdir, $file_url, $base_url, $url_lang;

            // --- AoL Annotation --- 1156
            // The following lines reconfigure global path variables to point to the AoL/Questionnaire management section.
            // This is a procedural approach that could be refactored into a more object-oriented routing system.
            $filename = 'lehre_questionnaire_mgmt';
            $dir = 'thesis';
            $subdir = 'thesis_management';
            $file_url = 'Theses/Verwaltung/AoL/';
            if ($request['db']['action'] == 'aol_results') {
                $file_url = 'Theses/Verwaltung/AoL/Results/';
                $filename = 'lehre_questionnaire_results';
            }
            $base_url = $url_lang . $file_url;

            // --- AoL Annotation --- 1156
            // These global variables define the database table names used by the AoL system.
            // In a future refactoring, this configuration should be moved into a dedicated configuration file
            // or injected as dependencies rather than using globals.
            global $aol_goals_table, $aol_objectives_table, $aol_question_table, $aol_studiengang_table, $aol_table, $aol_answers_table;
            $aol_goals_table = 'lehre__questionnaire_goals';
            $aol_objectives_table = 'lehre__questionnaire_objectives';
            $aol_question_table = 'lehre__questionnaire_questions';
            $aol_studiengang_table = 'lehre__abschlussarbeiten_studiengang';
            $aol_answers_table = 'lehre__questionnaire_answers';
            $aol_table = 'lehre__abschlussarbeiten';

            // --- AoL Annotation --- 1156
            // This logic filters the list of study types to only include those for which a questionnaire is required.
            // This ensures that the AoL management interface only shows relevant programs.
            unset($this->study_type_select[0]);
            foreach ($this->questionnaire_required as $key => $required) {
                if (!$required) {
                    unset($this->study_type_select[$key]);
                }
            }

            // --- AoL Annotation --- 1156
            // This is the core delegation step. It instantiates and calls the QuestionnaireController,
            // passing the necessary data (list of relevant study types and their associated questions).
            // This is the primary candidate for extraction into a separate, self-contained AoL module.
            (new QuestionnaireController(
                $this->study_type_select,
                $this->study_type_questions,
            ))
                ->index($request['db']['action']);
        }

        if (!isset($request['get']['details']) and !isset($request['get']['rueckgabe']) and !isset($request['get']['edit']) and !isset($request['get']['stats'])
            and !isset($request['get']['delete']) and !isset($request['get']['zul']) and !isset($request['get']['done']) and !isset($request['get']['finished'])
            and !isset($request['get']['verlaengerung']) and !isset($request['get']['reminder']) and !isset($request['get']['reminder_student']) and !isset($request['get']['verlaengerung_verwaltung'])
            and !isset($request['get']['nicht_abgegeben']) and !isset($request['get']['abbruch_verwaltung']) and !isset($request['db']['action'])) {
            $this->thesisGradingOverview();
        }
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    public function thesisGradingReminderOverview(array $request): void
    {
        global $config, $ab, $ab_type_def, $studiengang, $chair, $date_beginn, $date_final, $url_ftp, $request;
        $ab_type_def = $this->ab_type_def;

        $chair = $this->model->getChairs();
        $studiengang = $this->model->getActiveStudiengang();

        $ab_req = $this->model->getAbschlussarbeitenById($request['db']['reminder']);


        if (!$ab_req || $ab_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            $ab = $ab_req->fetch_assoc();
            // 1. First, confirm you have a valid array from the database.
            if (!is_array($ab)) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
                return; // Stop execution
            }
            // 2. Now, check for the essential 'date_beginn' before creating a DateTime object.
            if (!isset($ab['date_beginn']) || !is_string($ab['date_beginn']) || $ab['date_beginn'] === '') {
                $_SESSION['error'] = 'Invalid begin date.';
                redirect($this->url_lang . $this->file_url);
                return;
            }
            $date_beginn = new DateTime($ab['date_beginn']);
            $date_now = new DateTime();
            //$date_final = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $this->ab_type_duration[$ab['type']], $this->ab_duration_unit[$ab['type']]);
            // 3. Handle 'date_final'. The `modify_date_regulations` function is assumed to return a DateTime object.
            if (isset($ab['date_end']) && is_string($ab['date_end']) && $ab['date_end'] !== '') {
                $date_final = new DateTime($ab['date_end']);
            } else {
                $date_final = modify_date_regulations($date_beginn, $this->ab_type_duration[$ab['type']], $this->ab_duration_unit[$ab['type']]);
            }
            $verl = false;
            //if (!is_null($ab['verlaengerung_final'])) {
            // 4. Handle 'verlaengerung_final' only if it's a non-empty string.
            if (isset($ab['verlaengerung_final']) && is_string($ab['verlaengerung_final']) && $ab['verlaengerung_final'] !== '') {
                $date_verl = new DateTime($ab['verlaengerung_final']);
                if ($date_verl > $date_final) {
                    $verl = true;
                    $date_final = $date_verl;
                }
            }

            $ab_form = $this->view->renderReminder($request['db']['reminder'], $ab);

            if ($ab_form->isFilled()) {
                #send reminder to student ONLY #issue 527 - 07/2024
                $msg = require($url_ftp . 'content/thesis_reminder_deadline.php');
                $msg_title = $config['school'] . '-Portal | Reminder/Erinnerung: Deadline Abgabetermin Thesis am ' . $date_final->format('d.m.Y');

                $mail = new MyMailer($msg, $msg_title, (string)$ab['student_mail']);

                if (!$mail->sendMyMail()) {
                    $request['sess']['error'] = MyMailer::$errorqueue;
                    unset($request['post']['do']);
                }

                $_SESSION['success'] = vars('mail_sent');
                redirect($this->url_lang . $this->file_url);
            }


        }
    }

    public function handleNotSubmitted(string $thesisId): string
    {
        $thesis = $this->model->getThesisGradingById($thesisId);
        if (!$thesis) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);

            return '';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            /** @var array{id: int, type: int|string} $thesis */
            return $this->processNotSubmittedForm($thesis);
        }

        $typeId = $this->abschluss_type_id[$thesis['type']] ?? 0;
        $gradeList = $this->model->fetchGradeList($typeId);


        if (empty($gradeList)) {
            $_SESSION['error'] = vars('grade_list_error');
            redirect($this->url_lang . $this->file_url);

            return '';
        }


        return $this->view->renderNotSubmittedForm(
            $thesis,
            $gradeList,
            $this->ab_type_def,
            $this->study_type_by_id,
            $this->ab_lang,
            $this->ab_type_duration,
            $this->ab_duration_unit
        );
    }

    /**
     * @param array{id: int, type: int|string} $thesis
     */
    private function processNotSubmittedForm(array $thesis): string
    {
        global $request;
        $gradeList = $this->model->fetchGradeList($this->abschluss_type_id[$thesis['type']] ?? 0);

        if (empty($gradeList)) {
            $_SESSION['error'] = vars('grade_list_error');
            redirect($this->url_lang . $this->file_url);

            return '';
        }

        $hasGradedPresentation = isset($this->graded_presentation[$thesis['type']]) &&
            $this->graded_presentation[$thesis['type']];
        $gradePresentation = $hasGradedPresentation && isset($request['post']['grade_presentation'])
            ? $request['post']['grade_presentation']
        : null;

        $thesisData = [
            'id' => $thesis['id'],
            'grade' => $request['post']['grade'],
            'grade_presentation' => $gradePresentation,
            'language' =>  $request['post']['language_thesis'],
            'handed_in' => 2,
           'change_history' => $this->createChangeString($thesis, $request['post']['grade'], $request['post']['grade_presentation'] ?? null)
        ];

        if ($this->model->updateNotSubmittedThesis($thesisData)) {
            $this->logThesisAction($thesis, 'nicht_abgegeben');
            $_SESSION['success'] = vars('edited');
            redirect($this->url_lang . $this->file_url);
            return '';
        }

        return $this->view->renderMessage('Error updating thesis', 'error');
    }

    /**
     * @param array{type: int|string} $thesis
     */
    private function createChangeString(array $thesis, string $grade, ?string $presentationGrade = null): string
    {
        global $userdata, $date_today, $time, $ip;

        $timestamp = $date_today . ' ' . $time;
        $username = $userdata['username'];

        $changeStr = ";grade $grade";
        if ($presentationGrade !== null && $this->graded_presentation[$thesis['type']]) {
            $changeStr .= " (presentation $presentationGrade)";
        }

        return "$changeStr entered by $username on $timestamp from $ip";
    }

    /**
     * @param array{id: int, type: int|string, firstname?: string, lastname?: string, pruefer_1?: string, pruefer_2?: string, grade?: float|int|null, grade_presentation?: float|int|null} $thesis
     */
    private function logThesisAction(array $thesis, string $action): void
    {
        require_once($this->url_ftp . 'entities/thesis.php');

        if (class_exists('Thesis')) {

            $thesisEntity = new Thesis($thesis);
            $thesisEntity->logAction($action);
        }
    }

    //rueckgabe

    /**
     * Handles the return request flow (GET or POST).
     *
     * @param array{
     *     get?: array<string, string>,
     *     post?: array<string, mixed>,
     *     db?: array<string, mixed>,
     *     sess?: array<string, mixed>
     * } $request
     * @throws Exception
     */
    private function handleReturnRequest(array $request): string
    {
        $thesisId = $this->extractThesisId($request);
        if ($thesisId === null) {
            return '';
        }
        $thesis = $this->model->getThesisGradingById((string)$thesisId);

        if (!$thesis) {
            return '';
        }

        /**
         * @var array{
         * id: int,
         * type: int,
         * lastname: string,
         * firstname: string,
         * matrikel: string,
         * title_temp: string,
         * language: int,
         * pruefer_1: string,
         * pruefer_2?: string,
         * betreuer: string,
         * betreuer_2?: string,
         * student_mail: string
         * } $thesis
         */
        if ($this->isPostRequest()) {
            if (!isset($request['db']['approve_return']) || !is_string($request['db']['approve_return'])) {
                return $this->view->renderMessage('Invalid form submission.', 'error');
            }
            return $this->processReturnForm($thesis, $request);
        }


        return $this->view->renderReturnForm(
            $thesis,
            $this->ab_type_def,
            $this->yesno,
            $this->yesno_options,
            $this->ab_type_duration,
            $this->ab_duration_unit
        );
    }

    /**
     * @param array{
     *     db?: array{sid?: int|string},
     *     sid?: int|string
     * } $request
     */
    private function extractThesisId(array $request): ?int
    {

        $possibleIds = [
            $request['db']['sid'] ?? null,
            $request['sid'] ?? null,
            $_GET['sid'] ?? null,
            $_POST['sid'] ?? null
        ];

        foreach ($possibleIds as $id) {
            if (is_numeric($id) && $id > 0) {
                return (int)$id;
            }
        }

        return null;
    }

    private function isPostRequest(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === self::HTTP_METHOD_POST;
    }

    /**
     * @param array{
     * id: int,
     * type: int,
     * lastname: string,
     * firstname: string,
     * matrikel: string,
     * title_temp: string,
     * language: int,
     * pruefer_1: string,
     * pruefer_2?: string,
     * betreuer: string,
     * betreuer_2?: string,
     * student_mail: string
     * } $thesis
     *
     * @param array{
     *     db: array{
     *         approve_return: string
     *     }
     * } $request
     * @throws Exception
     */
    private function processReturnForm(array $thesis, array $request): string
    {
        if ($request['db']['approve_return'] == '1') {
            return $this->approveReturn($thesis);
        } elseif ($request['db']['approve_return'] == '2') {
            return $this->rejectReturn($thesis);
        } else {
            return $this->view->renderMessage('Invalid thesis data', 'error');
        }
    }

    /**
     * @param array{
     * id: int,
     * type: int,
     * lastname: string,
     * firstname: string,
     * matrikel: string,
     * title_temp: string,
     * language: int,
     * pruefer_1: string,
     * pruefer_2?: string,
     * betreuer: string,
     * betreuer_2?: string,
     * student_mail: string
     * } $thesis
     * @throws \PHPMailer\PHPMailer\Exception
     */
    private function approveReturn(array $thesis): string
    {
        $this->deleteAttestFile($thesis['id']);

        $changeStr = "<br />return_topic allowed by " . $this->userdata['id'] .
            " (" . $this->userdata['lastname'] . ") at " . date('Y-m-d H:i:s');

        //approve return and reject return
        if ($this->model->updateStatus($thesis['id'], -2, $changeStr)) {
            $this->sendReturnApprovalEmail($thesis);
            $this->logThesisAction($thesis, 'return_approved');
            $_SESSION['success'] = vars('success_mail');
        } else {
            $_SESSION['error'] = vars('update_failed');
        }
        redirect($this->url_lang . $this->file_url);
        return '';
    }

    /**
     * Sends an approval email for a thesis return request.
     *
     * @param array{
     * lastname: string,
     * firstname: string,
     * matrikel: string,
     * type: int,
     * title_temp: string,
     * language: int,
     * pruefer_1: string,
     * pruefer_2?: string,
     * betreuer: string,
     * betreuer_2?: string,
     * student_mail: string
     * } $thesis
     *
     * @throws RuntimeException if student_mail is missing
     * @throws \PHPMailer\PHPMailer\Exception
     * @return void
     */
    private function sendReturnApprovalEmail(array $thesis): void
    {
        $defaultFields = [
            'lastname' => '',
            'firstname' => '',
            'matrikel' => '',
            'type' => 0,
            'title_temp' => '',
            'language' => 0,
            'pruefer_1' => '',
            'pruefer_2' => '',
            'betreuer' => '',
            'betreuer_2' => '',
            'student_mail' => ''
        ];

        $typeDefinitions = [
            0 => 'Not defined',
            1 => "Bachelor's Thesis",
            2 => "Master's Thesis",
            3 => "Studienarbeit"
        ];

        $languageDefinitions = [
            0 => 'Not defined',
            1 => 'German',
            2 => 'English'
        ];

        $thesis = array_merge($defaultFields, $thesis);
        global $ab_type_def, $study_type_email, $ab_lang;

        $ab_type_def ??= $typeDefinitions;
        $study_type_email ??= [];
        $ab_lang ??= $languageDefinitions;

        $msg = $this->generateEmailContent($thesis);

        if (empty($thesis['student_mail'])) {
            throw new RuntimeException('Student email address is missing');
        }

        $msgTitle = sprintf(
            'Abbruch der Abschlussarbeit von/Cancellation of the final thesis of: %s %s',
            htmlspecialchars($thesis['firstname']),
            htmlspecialchars($thesis['lastname'])
        );

        $mail = new MyMailer($msg, $msgTitle, $thesis['student_mail']);
        $this->addThesisRecipients($mail, $thesis);
        $this->sendMail($mail);
    }

    /**
     * @param array{
     * lastname: string,
     * firstname: string,
     * matrikel: string,
     * type: int,
     * title_temp: string,
     * language: int,
     * pruefer_1: string,
     * pruefer_2?: string,
     * betreuer: string,
     * betreuer_2?: string
     * } $thesis
     */
    private function generateEmailContent(array $thesis): string
    {
        global $ab_type_def, $study_type_email, $ab_lang;

        $msg = '<h2>Folgende Abschlussarbeit wurde auf Antrag der/des Studierenden vorzeitig abgebrochen.</h2>';
        $msg .= '<h2>The following thesis has been cancelled upon request of the student before completion.</h2>';

        $emailData = [
            'Nachname/Family Name' => htmlspecialchars($thesis['lastname']),
            'Vorname/Given Name' => htmlspecialchars($thesis['firstname']),
            'Matrikelnummer/Student ID' => htmlspecialchars($thesis['matrikel']),
            'Art/Type' => htmlspecialchars($ab_type_def[$thesis['type']] ?? ''),
            'Studiengang/Study Program' => htmlspecialchars($study_type_email[$thesis['type']] ?? ''),
            'Vorläufiger Titel/Temporary Title' => htmlspecialchars($thesis['title_temp']),
            'Sprache/Language' => htmlspecialchars($ab_lang[$thesis['language']] ?? '')
        ];

        $msg .= '<table class="table table-bordered">';
        foreach ($emailData as $label => $value) {
            $msg .= sprintf(
                '<tr><td>%s</td><td>%s</td></tr>',
                htmlspecialchars($label),
                $value
            );
        }

        $msg .= '<tr><td>Prüfer*in/Examiner(s)</td><td>';
        $msg .= htmlspecialchars((string) getFullNameByUsername($thesis['pruefer_1']));
        if (!empty($thesis['pruefer_2']) && $thesis['pruefer_2'] !== $thesis['pruefer_1']) {
            $msg .= '; ' . htmlspecialchars((string) getFullNameByUsername($thesis['pruefer_2']));
        }
        $msg .= '</td></tr>';

        $msg .= '<tr><td>Betreuer*in/Supervisor(s)</td><td>';
        $msg .= htmlspecialchars((string) getFullNameByUsername($thesis['betreuer']));
        if (!empty($thesis['betreuer_2']) && $thesis['betreuer_2'] !== $thesis['betreuer']) {
            $msg .= '; ' . htmlspecialchars((string) getFullNameByUsername($thesis['betreuer_2']));
        }
        $msg .= '</td></tr>';

        $msg .= '</table>';

        return $msg;
    }

    /**
     * @param array{id: int, type: int|string, firstname?: string, lastname?: string, pruefer_1?: string, pruefer_2?: string, grade?: float|int|null, grade_presentation?: float|int|null} $thesis
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    private function rejectReturn(array $thesis): string
    {
        global $thesis_db, $url_ftp;

        $changeStr = "<br />return_topic allowed by " . $this->userdata['id'] .
            " (" . $this->userdata['lastname'] . ") at " . date('Y-m-d H:i:s');


        $thesis_db = $this->model->getThesisById($thesis['id']);

        // Add a check to ensure the database query returned a valid array
        if (!is_array($thesis_db)) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return '';
        }

        if ($this->model->updateThesisReturnStatus((string)$thesis['id'], 2, $changeStr)) {
            $msg = require($url_ftp . 'content/abschlussarbeit_rueckgabe_ablehnung_student+betreuer.php');

            if (empty($msg)) {
                throw new Exception('Failed to generate email content');
            }

            $msgTitle = 'Ablehnung des Abbruchs der Abschlussarbeit von/Refusal of Termination of the thesis of: ' .
                $thesis_db['firstname'] . ' ' . $thesis_db['lastname'];


            $mail = new MyMailer($msg, $msgTitle, $thesis_db['student_mail']);


            $mail->addCC($thesis_db['betreuer'] . '@mytum.de');
            if (isset($thesis_db['betreuer_2']) && $thesis_db['betreuer_2'] != $thesis_db['betreuer']) {
                $mail->addCC($thesis_db['betreuer_2'] . '@mytum.de');
            }


            $mail->addCC($thesis_db['pruefer_1'] . '@mytum.de');
            if (isset($thesis_db['pruefer_2']) && $thesis_db['pruefer_1'] != $thesis_db['pruefer_2']) {
                $mail->addCC($thesis_db['pruefer_2'] . '@mytum.de');
            }

            if (!$mail->sendMyMail()) {
                $_SESSION['error'] = MyMailer::$errorqueue;
            } else {
                $_SESSION['success'] = vars('success_mail');
            }

            $this->logThesisAction($thesis, 'return_rejected');
        } else {
            $_SESSION['error'] = vars('update_failed');
        }


        redirect($this->url_lang . $this->file_url);

        return '';
    }
    private function deleteAttestFile(int|string $thesisId): void
    {
        $attest = $this->model->getAttestFile((string)$thesisId);
        if ($attest && !empty($attest['verlaengerung_attest'])) {
            $filePath = $this->config['thesis_dir'] . $thesisId . '/' .
                $attest['verlaengerung_attest'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
    }

    /**
     * @param array{
     * betreuer: string,
     * pruefer_1: string,
     * betreuer_2?: string,
     * pruefer_2?: string
     * } $thesis
     * @throws \PHPMailer\PHPMailer\Exception
     */
    private function addThesisRecipients(MyMailer $mail, array $thesis): void
    {
        $mail->addCC($thesis['betreuer'] . '@mytum.de');
        $mail->addCC($thesis['pruefer_1'] . '@mytum.de');

        if (isset($thesis['betreuer_2']) && $thesis['betreuer_2'] != $thesis['betreuer']) {
            $mail->addCC($thesis['betreuer_2'] . '@mytum.de');
        }

        if (isset($thesis['pruefer_2']) && $thesis['pruefer_1'] != $thesis['pruefer_2']) {
            $mail->addCC($thesis['pruefer_2'] . '@mytum.de');
        }
    }


    /**
     * @throws \PHPMailer\PHPMailer\Exception
     */
    private function sendMail(MyMailer $mail): void
    {
        if (!$mail->sendMyMail()) {
            $_SESSION['error'] = MyMailer::$errorqueue;
        } else {
            $_SESSION['success'] = vars('success_mail');
        }
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    public function thesisGradingEditOverview(array $request): void
    {
        global $user_type, $userrights, $time, $ip, $config, $url_ftp;


        $editId = $request['db']['edit'] ?? null;

        if ($editId === null) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $req_ab = $this->model->getDetailedAbschlussarbeitenById($editId);

        $fields = ['uploaded_file', 'verlaengerung_attest'];

        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = false;
        }

        if ($req_ab === null) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url . 'Details/');
        } else {

            $studiengangid = $req_ab['studiengangid'];

            $pruefberechtigte = [];
            $examiner_req = $this->model->getExaminersByStudiengangId($studiengangid);
            if (!($examiner_req instanceof mysqli_result) || $examiner_req->num_rows < 1) {
                $_SESSION['error'] = vars('keine_pruefberechtigte');
                redirect($this->url_lang . $this->file_url);
                return;
            }
            while ($row = $examiner_req->fetch_assoc()) {
                $pruefberechtigte[$row['username']] = (string)$row['fullname'];
            }

            $chairs = $this->model->getActiveLehrstuhl();

            $date_beginn = new DateTime($req_ab['date_beginn']);

            $valid_supervisor = function ($value) {
                $supervisor_data = get_tum_credentials($value);
                if (!$supervisor_data) {
                    return vars('valid_mail');
                } else {
                    return 0;
                }
            };
            $valid_supervisor_2 = function ($value) {
                $supervisor_data_2 = get_tum_credentials($value);
                if (!$supervisor_data_2) {
                    return vars('valid_mail');
                } else {
                    return 0;
                }
            };


            $old_b1 = $req_ab['betreuer'];
            $old_b2 = $req_ab['betreuer_2'];
            $old_p1 = $req_ab['pruefer_1'];
            $old_p2 = $req_ab['pruefer_2'];

            $getFullNameByUsername = function ($username) {

                if (!empty($username)) {
                    $query = $this->model->getUserFullNameByUsername($username);
                    if ($query instanceof mysqli_result) {
                        $row = $query->fetch_assoc();
                        if (is_array($row) && isset($row['name'])) {
                            return $row['name'];
                        }
                    }
                    return $username;
                } else {
                    return '';
                }
            };

            $getEmailByTUMuserId = function ($userId) {

                if ($userId) {
                    $query = $this->model->getUserEmailByUserId($userId);
                    if ($query instanceof mysqli_result) {
                        $row = $query->fetch_assoc();
                        if (is_array($row) && isset($row['email'])) {
                            return $row['email'];
                        }
                    }
                    return $userId;
                } else {
                    return '';
                }
            };

            //Select chair validation
            $valid_chair_selection = fn ($value) => $value == 0 ? vars('valid_chair') : 0;

            //Company cooperation block validation functions
            $valid_comp_name = function ($data, $name) {
                $data = htmlspecialchars(strip_tags(trim((string)$data)), ENT_QUOTES, 'UTF-8');
                if (strlen($data) > 255) {
                    return vars('too_long_max_255');
                }
                return 0;
            };


            // external uni block validation functions
            $valid_email = function ($data) {
                if (!filter_var($data, FILTER_VALIDATE_EMAIL)) {
                    return vars('enter_valid_email');
                } else {
                    return 0;
                }
            };
            $valid_ext_name = function ($data) {
                global $request;
                if (isset($request['post']['ext_uni']) and $request['post']['ext_uni'] == 1) {
                    $data = htmlspecialchars(strip_tags(trim((string)$data)), ENT_QUOTES, 'UTF-8');
                    if (strlen($data) > 255) {
                        return vars('too_long_max_255');
                    }
                }
                return 0;
            };

            $reqiredCondition = isset($request['post']['comp_coll']) && ((($request['post']['ext_uni'] == 1) ? true : false));

            //if external uni is choosen yes
            $reqiredCondition = isset($request['post']['ext_uni']) && ((($request['post']['ext_uni'] == 1) ? true : false));


            $ab_edit = $this->view->renderEditThesisGrading(
                $editId,
                $req_ab,
                $this->filtered_ab_lang,
                $chairs,
                $valid_supervisor,
                $valid_supervisor_2,
                $pruefberechtigte,
                $date_beginn,
                $repair,
                $valid_chair_selection,
                $valid_comp_name,
                $valid_ext_name,
                $valid_email,
                $getFullNameByUsername,
                $getEmailByTUMuserId,
                $reqiredCondition
            );


            if ($ab_edit->isFilled()) {

                // if data is in db than it should be entred and not empty.
                $error = 0; // for file fields, because they are not from polyforms
                $newValues = [];

                $myFiles = ['uploaded_file' => null, 'verlaengerung_attest' => null];

                if ($user_type > 5 || in_array(13, $userrights)) {
                    $this->validateAndProcessSuperAdminData($request, $req_ab, $error, $newValues);

                    $error_messages = [];

                    $extension = $this->validateAndProcessFiles($config, $error, $repair, $error_messages);

                    if ($error > 0) {
                        unset($request['post']['submit']);
                        $_SESSION['error'] = implode('<br>', $error_messages);
                        //redirect($this->url_lang . $this->file_url . 'Edit/' . $request['db']['edit']);
                        redirect($this->url_lang . $this->file_url . 'Edit/' . $editId);
                    }

                    //no errors => creating files
                    $myFiles = $this->handleFileUploads($extension, $config, $req_ab, $time);

                } else {
                    $this->validateAndProcessRegularUserData($request, $req_ab, $error, $newValues);
                }
                if ($error > 0) {
                    unset($request['post']['submit']);
                    $_SESSION['error'] = vars('correct_entries');
                    //redirect($this->url_lang . $this->file_url . 'Edit/' . $request['db']['edit']);
                    redirect($this->url_lang . $this->file_url . 'Edit/' . $editId);
                }

                //calculate dates
                //$date_beginn_db = $this->calculateDateBegin($newValues['date_beginn'] ?? $request['db']['date_beginn']);
                $date_beginn_db = $this->calculateDateBegin($newValues['date_beginn'] ?? $req_ab['date_beginn']);
                $date_end_db = $this->calculateDateEnd($date_beginn_db, $req_ab['type']);

                // Prepare data for update
                $change_str_update = addslashes("edited by " . $this->userdata['username'] . " on " . $time . " from " . $ip);
                $newValues['date_beginn'] = $date_beginn_db;
                $newValues['date_end'] = $date_end_db;
                $newValues['change_history'] = $change_str_update;


                if ($newValues['betreuer_2'] === $newValues['betreuer'] or $newValues['betreuer_2'] == '') {
                    $newValues['betreuer_2'] = null;
                }
                if ($newValues['pruefer_2'] === $newValues['pruefer_1'] or $newValues['pruefer_2'] == '') {
                    $newValues['pruefer_2'] = null;
                }

                $newValues['edited_by'] = $this->userdata['id'];

                if ($myFiles['uploaded_file']) {
                    $newValues['thesis_version'] = 1;
                    $newValues['last_upload'] = $time;
                }

                //Edit superpower only for super admin
                if ($user_type > 5 || in_array(13, $userrights)) {
                    //$stmt = $this->model->updateAbschlussarbeit($myFiles['uploaded_file'], $myFiles['verlaengerung_attest'], $newValues, $request['db']['edit']);
                    $stmt = $this->model->updateAbschlussarbeit($myFiles['uploaded_file'] ?? '', $myFiles['verlaengerung_attest'] ?? '', $newValues, $editId);
                    $newValue = [
                        "uploaded_file" => $myFiles['uploaded_file'],
                        "verlaengerung_attest" => $myFiles['verlaengerung_attest'],
                        "title_de" => $newValues['title_de'],
                        "title_en" => $newValues['title_en'],
                        "title_temp" => $newValues['title_temp'],
                        "firstname" => $newValues['firstname'],
                        "lastname" => $newValues['lastname'],
                        "language" => $newValues['language'],
                        "lehrstuhl" => $newValues['lehrstuhl'],
                        "betreuer" => $newValues['betreuer'],
                        "betreuer_2" => $newValues['betreuer_2'],
                        "pruefer_1" => $newValues['pruefer_1'],
                        "pruefer_2" => $newValues['pruefer_2'],
                        "date_beginn" => $newValues['date_beginn'],
                        "date_end" => $newValues['date_end'],
                        "additional_data_link" => $newValues['additional_data_link'], // Assumed "new_sync_n_share" maps to "additional_data_link"
                        "cooperative" => $newValues['cooperative'],
                        "company_name" => $newValues['company_name'],
                        "company_operate" => $newValues['company_operate'],
                        "company_type" => $newValues['company_type'],
                        "comp_sup_name" => $newValues['comp_sup_name'],
                        "comp_sup_mail" => $newValues['comp_sup_mail'],
                        "external_uni" => $newValues['external_uni'],
                        "ext_uni_name" => $newValues['ext_uni_name'],
                        "ext_sup_name" => $newValues['ext_sup_name'],
                        "ext_sup_mail" => $newValues['ext_sup_mail'],
                    ];

                } else {
                    // edit power with accessright

                    $stmt = $this->model->updateBetreuerDetails(
                        $newValues,
                        //$request['db']['edit']
                        $editId
                    );

                    $newValue = [
                        "betreuer" => $newValues['betreuer'],
                        "betreuer_2" => $newValues['betreuer_2'],
                        "pruefer_1" => $newValues['pruefer_1'],
                        "pruefer_2" => $newValues['pruefer_2'],
                        "date_beginn" => $newValues['date_beginn'],
                        "date_end" => $newValues['date_end'],
                        "change_history" => $newValues['change_history'],
                    ];
                }

                // getting existing data
                //$oldValues = $this->model->fetchOldThesisValues($request['db']['edit']);
                $oldValues = $this->model->fetchOldThesisValues($editId);
                $myid = null;
                if ($stmt instanceof mysqli_stmt) {
                    $stmt->execute();
                    if ($stmt->affected_rows === 1) {
                        $myid = (int)$editId;
                        //$myid = $request['db']['edit'];
                    } else {
                        echo vars('update_failed');
                    }
                    $stmt->close();
                } else {
                    // This handles the case where $stmt was null (prepare failed)
                    echo vars('update_failed');
                }
                // comparing old and new values afetr edit
                $differences = [];
                if (is_array($oldValues)) {
                    foreach ($newValue as $key => $value) {
                        if (!array_key_exists($key, $oldValues) || $oldValues[$key] !== $value) {
                            $differences[$key] = $value;
                        }
                    }
                }

                if (!isset($myid) or $myid < 1) {
                    $_SESSION['error'] = vars('valid_data');
                    //redirect($this->url_lang . $this->file_url . 'Edit/' . $request['db']['edit']);
                    redirect($this->url_lang . $this->file_url . 'Edit/' . $editId);
                    return;
                }


                if (isset($request['db']) && ($request['db']['pruefer_1_edit'] !== '' or $request['db']['pruefer_2_edit'] !== '' or $request['db']['betreuer_arbeit_edit'] !== '' or $request['db']['betreuer_2_arbeit_edit'] !== '' or $request['db']['date_beginn_edit'] !== '' or $request['db']['sync_n_share_edit'] !== '')) {
                    #log entry
                    $get_thesis_query = $this->model->getThesisDetailsById($myid);

                    $thesis_db = $get_thesis_query ? $get_thesis_query->fetch_assoc() : null;

                    // If thesis data is not found, stop everything.
                    if (!$thesis_db) {
                        $_SESSION['error'] = vars('update_failed'); // Optional: give user feedback
                        redirect($this->url_lang . $this->file_url);
                        return;
                    }

                    require_once($url_ftp . 'entities/thesis.php');
                    $thesis = new Thesis($thesis_db);

                    if (count($differences) > 0) {
                        $statement_de = 'Abschlussarbeiten bearbeitet: ';
                        $statement_en = 'Thesis Edited: ';

                        foreach ($differences as $key => $value) {
                            //$old = !$oldValues[$key] ? 'empty' : $oldValues[$key];
                            $value_from_old = is_array($oldValues) ? ($oldValues[$key] ?? null) : null;
                            $old = !$value_from_old ? 'empty' : $value_from_old;
                            $oldTime = strtotime((string)$old);
                            $valueTime = strtotime((string)$value);
                            $oldName = getFullNameByUsername((string)$old);
                            $valueName = getFullNameByUsername((string)$value);

                            //#714 - check if old/value is a time then convert to d.m.Y or getFullNameByUsername is not '' then pass lastname,firstname
                            if ($oldName !== '') {
                                $old = $oldName;
                            }
                            if ($valueName !== '') {
                                $value = $valueName;
                            }
                            if ($oldTime !== false) {
                                $oldDateTime = DateTime::createFromFormat('Y-m-d ', $old);
                                if ($oldDateTime !== false) {
                                    $old = $oldDateTime->format('d.m.Y');
                                }
                            }
                            if ($valueTime !== false) {
                                $valDateTime = DateTime::createFromFormat('Y-m-d', $value);
                                if ($valDateTime !== false) {
                                    $value = $valDateTime->format('d.m.Y');
                                }
                            }
                            $field_name_de = vars($key, 'de');
                            $field_name_en = vars($key, 'en');
                            $changed_from_de = vars('changed_from', 'de');
                            $changed_from_en = vars('changed_from', 'en');
                            $to_the_de = vars('to', 'de');
                            $to_the_en = vars('to', 'en');

                            $statement_de .= ' ' . $field_name_de . ' ' . $changed_from_de . ' ' . htmlspecialchars_decode((string)'"' . $old . '"') . ' ' . $to_the_de . ' ' . htmlspecialchars_decode((string)'"' . $value . '". ');
                            $statement_en .= ' ' . $field_name_en . ' ' . $changed_from_en . ' ' . htmlspecialchars_decode((string)'"' . $old . '"') . ' ' . $to_the_en . ' ' . htmlspecialchars_decode((string)'"' . $value . '". ');


                            //$statement .=  "vars('{$key}').' '.vars('changed_from').' '. {$old}.' '.vars('to_the').' '.{$value}";
                        }
                        $thesis->logAction('thesis_edited');
                        $latest_id = $this->model->getLatestLogId();

                        if ($latest_id !== null) {
                            $this->model->updateLogStatements($latest_id, $statement_de, $statement_en);
                        }
                    }

                    $_SESSION['success'] = vars('thesis_edited');
                    $msg = require($url_ftp . 'content/abschlussarbeit_edited.php');

                    $msg_title = 'Änderungen für Abschlussarbeit/Edit for thesis: ' . htmlspecialchars_decode((string)$thesis_db['title_temp']);

                    $mail = new MyMailer($msg, $msg_title, $thesis_db['betreuer'] . '@mytum.de');
                    $mail->AddCC($thesis_db['pruefer_1'] . '@mytum.de');
                    if (!empty($thesis_db['betreuer_2'])) {
                        $mail->AddCC($thesis_db['betreuer_2'] . '@mytum.de');
                    }

                    //The email must be sent to the student, Supervisor(s) (old and new) and Examiner(s) (old and new).
                    //$mail->AddCC($thesis_db['student_mail']);
                    if (!empty($thesis_db['student_mail']) && is_string($thesis_db['student_mail'])) {
                        $mail->AddCC($thesis_db['student_mail']);
                    }
                    if ($old_b1 != $thesis_db['betreuer']) {
                        $mail->AddCC($old_b1 . '@mytum.de');
                    }
                    if ($old_b2 !== '' and $old_b2 != $thesis_db['betreuer_2']) {
                        $mail->AddCC($old_b2 . '@mytum.de');
                    }
                    if ($old_p1 != $thesis_db['pruefer_1']) {
                        $mail->AddCC($old_p1 . '@mytum.de');
                    }
                    if ($old_p2 !== '' and $old_p2 != $thesis_db['pruefer_2']) {
                        $mail->AddCC($old_p2 . '@mytum.de');
                    }
                    // -----------

                    if (isset($pruefer_2_edit)) {
                        $mail->AddCC($thesis_db['pruefer_2'] . '@mytum.de');
                    }
                    if (!$mail->sendMyMail()) {
                        $request['sess']['error'] = MyMailer::$errorqueue;
                        unset($request['post']['apply']);
                    }
                }
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @param array<string, mixed> $req_ab
     * @param int $error
     * @param array<string, mixed> $newValues
     */
    private function validateAndProcessSuperAdminData(array $request, array $req_ab, int &$error, array &$newValues): void
    {
        $fields = [
            'firstname' => 'firstname',
            'lastname' => 'lastname',
            'title_de' => 'title_de',
            'title_en' => 'title_en',
            'title_temp' => 'title_temp',
            'language' => 'sprache',
            'lehrstuhl' => 'lehrstuhl',
            'betreuer' => 'betreuer_arbeit_edit',
            'pruefer_1' => 'pruefer_1_edit',
            'date_beginn' => 'date_beginn',
            'cooperative' => 'comp_coll',
            'external_uni' => 'ext_uni'
        ];

        foreach ($fields as $req_field => $db_field) {
            //if ($req_ab[$req_field] != '' && $request['db'][$db_field] == '') {
            if ($req_ab[$req_field] != '' && empty($request['db'][$db_field])) {
                $error++;
            }
        }

        $newValues['firstname'] = $request['db']['firstname'] ?? '';
        $newValues['lastname'] = $request['db']['lastname'] ?? '';
        $newValues['title_de'] = $request['db']['title_de'] ?? '';
        $newValues['title_en'] = $request['db']['title_en'] ?? '';
        $newValues['title_temp'] = $request['db']['title_temp'] ?? '';


        // Special case for 'language' (default to 0 if empty)
        $newValues['language'] = $request['db']['sprache'] ?? 0;

        $newValues['lehrstuhl'] = $request['db']['lehrstuhl'] ?? null;

        // Process 'betreuer' and 'pruefer_1' fields
        $betreuer = isset($request['db']['betreuer_arbeit_edit']) ? get_tum_credentials($request['db']['betreuer_arbeit_edit']) : '';
        $newValues['betreuer'] = $betreuer['id'] ?? '';

        $betreuer_2 = isset($request['db']['betreuer_2_arbeit_edit']) ? get_tum_credentials($request['db']['betreuer_2_arbeit_edit']) : '';
        $newValues['betreuer_2'] = $betreuer_2['id'] ?? '';

        $newValues['pruefer_1'] = $request['db']['pruefer_1_edit'] ?? '';
        $newValues['pruefer_2'] = $request['db']['pruefer_2_edit'] ?? '';

        // Set $new_date_beginn from 'date_beginn_edit'
        $newValues['date_beginn'] = $request['db']['date_beginn_edit'] ?? '';

        // Process additional fields
        $newValues['additional_data_link'] = $request['db']['sync_n_share_edit'] ?? '';
        $newValues['cooperative'] = $request['db']['comp_coll'] ?? '';
        $newValues['company_name'] = $newValues['cooperative'] == 1 ? ($request['db']['comp_name'] ?? '') : '';
        $newValues['company_operate'] = $newValues['cooperative'] == 1 ? ($request['db']['comp_op'] ?? '') : '';
        $newValues['company_type'] = $newValues['cooperative'] == 1 ? ($request['db']['comp_type'] ?? '') : '';
        $newValues['comp_sup_name'] = $newValues['cooperative'] == 1 ? ($request['db']['comp_sup_name'] ?? '') : '';
        $newValues['comp_sup_mail'] = $newValues['cooperative'] == 1 ? ($request['db']['comp_sup_mail'] ?? '') : '';
        $newValues['external_uni'] = $request['db']['ext_uni'] ?? '';
        $newValues['ext_uni_name'] = $newValues['external_uni'] == 1 ? ($request['db']['ext_uni_name'] ?? '') : '';
        $newValues['ext_sup_name'] = $newValues['external_uni'] == 1 ? ($request['db']['ext_sup_name'] ?? '') : '';
        $newValues['ext_sup_mail'] = $newValues['external_uni'] == 1 ? ($request['db']['ext_sup_mail'] ?? '') : '';
    }

    /**
     * @param array<string, mixed> $config
     * @param int $error
     * @param array<string, bool> $repair
     * @param list<string> $error_messages
     * @return array<string, string>
     */
    private function validateAndProcessFiles(array $config, int &$error, array &$repair, array &$error_messages): array
    {
        $extension = [];
        $all_files = ['uploaded_file', 'verlaengerung_attest'];
        foreach ($all_files as $file) {
            if (!empty($_FILES[$file]["name"])) {
                if (!isset($_FILES[$file])) {
                    $error++;
                    $repair[$file] = true;
                } else {
                    $temp = explode(".", (string) $_FILES[$file]["name"]);
                    $extension[$file] = strtolower(end($temp));
                    if (!in_array($_FILES[$file]["type"], $config['mime_pdf'])
                        || ($_FILES[$file]["size"] > $config['max_filesize'])
                        || !in_array($extension[$file], $config['allowed_extensions'])
                    ) {
                        $error++;
                        $repair[$file] = true;
                    }
                }
            }
        }

        foreach ($all_files as $individual_file) {
            if (isset($_FILES[$individual_file]) && !empty($_FILES[$individual_file]["name"])) {
                $uploadedFile = $_FILES[$individual_file]["tmp_name"];
                $fileType = mime_content_type($uploadedFile);

                $fileHandle = fopen($uploadedFile, 'rb');
                // Check if the file could be opened before trying to read it.
                if ($fileHandle === false) {
                    $error++;
                    $repair[$individual_file] = true;
                    $error_messages[] = sprintf(vars('error_file_open'), vars($individual_file)); // Assuming you have a specific error message
                    continue;
                }
                $header = fread($fileHandle, 4);
                fclose($fileHandle);

                if ($header === false || !str_starts_with($header, '%PDF')) {
                    $error++;
                    $repair[$individual_file] = true;
                    $error_messages[] = sprintf(vars('error_invalid_pdf'), vars($individual_file));
                }
                /**
                 * disabled malicious content check
                 */
                //                $contents = file_get_contents($uploadedFile);
                //                if (preg_match('/\/JavaScript|\/JS|\/AA|\/OpenAction|\/RichMedia/i', $contents)) {
                //                    $error++;
                //                    $repair[$individual_file] = true;
                //                    $error_messages[] = sprintf(vars('error_malicious_content'), vars($individual_file));
                //                }
            }
        }
        return $extension;
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @param array<string, mixed> $req_ab
     * @param int $error
     * @param array<string, mixed> $newValues
     */
    private function validateAndProcessRegularUserData(array $request, array $req_ab, int &$error, array &$newValues): void
    {
        //if (($req_ab['betreuer'] != '' && $request['db']['betreuer_arbeit_edit'] == '') || ($req_ab['pruefer_1'] != '' && $request['db']['pruefer_1_edit'] == '')) {
        if (($req_ab['betreuer'] != '' && empty($request['db']['betreuer_arbeit_edit'])) || ($req_ab['pruefer_1'] != '' && empty($request['db']['pruefer_1_edit']))) {
            $error++;
        }
        $betreuer = isset($request['db']['betreuer_arbeit_edit']) ? get_tum_credentials($request['db']['betreuer_arbeit_edit']) : '';
        $newValues['betreuer'] = $betreuer['id'] ?? '';

        $betreuer_2 = isset($request['db']['betreuer_2_arbeit_edit']) ? get_tum_credentials($request['db']['betreuer_2_arbeit_edit']) : '';
        $newValues['betreuer_2'] = $betreuer_2['id'] ?? '';

        $newValues['pruefer_1'] = $request['db']['pruefer_1_edit'] ?? '';
        $newValues['pruefer_2'] = $request['db']['pruefer_2_edit'] ?? '';

        // Set $new_date_beginn from 'date_beginn_edit'
        //$newValues['date_beginn'] = $request['db']['date_beginn_edit'] ?? $request['db']['date_beginn'];
        $newValues['date_beginn'] = $request['db']['date_beginn_edit'] ?? $request['db']['date_beginn'] ?? '';
    }

    /**
     * @param array<string, string> $extension
     * @param array<string, mixed> $config
     * @param array<string, mixed> $req_ab
     * @param string $time
     * @return array{'uploaded_file': string|null, 'verlaengerung_attest': string|null}
     */
    private function handleFileUploads(array $extension, array $config, array $req_ab, String $time): array
    {
        $thesis_dir = $config['thesis_dir'] . $req_ab['id'] . '/';
        if (!file_exists($thesis_dir)) {
            mkdir($thesis_dir, 0777, true);
        }

        //$files = [];
        $files = [
            'uploaded_file' => null,
            'verlaengerung_attest' => null,
        ];
        $all_files = ['uploaded_file', 'verlaengerung_attest'];

        foreach ($all_files as $individual_file) {
            if (isset($_FILES[$individual_file]) && !empty($_FILES[$individual_file]["name"])) {
                $files[$individual_file] = $time . '_' . gen_code(30) . '.' . $extension[$individual_file];
                while (file_exists($thesis_dir . $files[$individual_file])) {
                    $files[$individual_file] = $time . '_' . gen_code(30) . '.' . $extension[$individual_file];
                }
                move_uploaded_file($_FILES[$individual_file]["tmp_name"], $thesis_dir . $files[$individual_file]);
            } else {
                //$files[$individual_file] = $req_ab[$individual_file];
                $files[$individual_file] = isset($req_ab[$individual_file]) ? (string) $req_ab[$individual_file] : null;
            }
        }
        return $files;
    }

    /**
     * @param string $date_beginn A date/time string.
     * @return string
     * @throws Exception if the date string is invalid.
     */
    private function calculateDateBegin(String $date_beginn): string
    {
        $date_beginn_DT = new DateTime($date_beginn);
        return $date_beginn_DT->format('Y-m-d');
    }

    /**
     * @param string $new_date_begin A date/time string.
     * @param int|string $type The key for the thesis type.
     * @return string
     * @throws Exception if the date string is invalid.
     */
    private function calculateDateEnd(String $new_date_begin, int|string $type): string
    {
        $date_begin_DT = new DateTime($new_date_begin);
        $date_end_DT = modify_date_regulations($date_begin_DT, $this->ab_type_duration[$type], $this->ab_duration_unit[$type]);
        $date_end_adj = adjust_thesis_date_to_working_day($date_end_DT, $type);
        return $date_end_adj ? $date_end_adj->format('Y-m-d') : $date_end_DT->format('Y-m-d');
    }


    public function thesisGradingOverview(): void
    {
        global $url, $date_today, $url_ftp, $request, $userdata, $config;

        if (isset($_SESSION['open_windows'])) {
            $config['js'] .= '<script>window.onload = function () {';
            foreach ($_SESSION['open_windows'] as $newWindowUrl) {
                $config['js'] .= 'window.open("' . $newWindowUrl . '", "_blank");';
            }
            $config['js'] .= '}</script>';
            unset($_SESSION['open_windows']);
        }

        // Manage session and request data
        $display_due_date_past = isset($request['sess']['due_date_past']) && $request['sess']['due_date_past'];
        if (isset($request['get']['due_date_past'])) {
            $display_due_date_past = $request['get']['due_date_past'] === 'true';
            $_SESSION['due_date_past'] = $display_due_date_past;
        }
        $query_filter_due_date_past = $display_due_date_past ? "AND IFNULL(a.verlaengerung_final, a.date_end) < CURDATE()" : "";

        // Fetch Filter dropdown data from the model
        $chairs = $this->model->getChairs();
        $supervisors = $this->model->getSupervisors();
        $examiners = $this->model->getExaminers();
        $matriculation_numbers = $this->model->getMatrikels();
        $semesters = $this->model->getSemesters($date_today);
        $this->study_type[0] = vars('all_studiengänge');

        // Initialize filter variables
        $this->model->initiateFilterVariableForOverview($this->ab_type, $this->study_type, $this->ab_status);

        // Prepare selected filter for the query
        $selected_supervisor = (isset($request['sess']['view_b']) and $request['sess']['view_b'] != 0) ? "AND (a.betreuer = '" . $request['sess']['view_b'] . "' OR a.betreuer_2='" . $request['sess']['view_b'] . "')" : '';
        $selected_examinor = (isset($request['sess']['view_p']) and $request['sess']['view_p'] != 0) ? "AND (a.pruefer_1= '" . $request['sess']['view_p'] . "' OR a.pruefer_2='" . $request['sess']['view_p'] . "')" : '';
        $selected_matriculation = (isset($request['sess']['view_m']) and $request['sess']['view_m'] != 0) ? 'AND a.matrikel=' . $request['sess']['view_m'] : '';
        $selected_chair = (isset($request['sess']['view_c']) and $request['sess']['view_c'] != 0) ? 'AND a.lehrstuhl=' . $request['sess']['view_c'] : '';
        $selected_type = (isset($request['sess']['view_t']) and $request['sess']['view_t'] != 0) ? 'AND s.type=' . $request['sess']['view_t'] : '';
        $selected_studytype = (isset($request['sess']['view_st']) and $request['sess']['view_st'] != 0) ? 'AND s.studiengang=' . $request['sess']['view_st'] : '';
        //$selected_sem = (isset($request['get']['s']) and array_key_exists($request['get']['s'], $semesters)) ? $request['get']['s'] : max(array_keys($semesters));
        // First, safely determine the default semester, avoiding max() on an empty array.
        $default_sem = !empty($semesters) ? max(array_keys($semesters)) : '';
        // Then, use this safe default in your selection logic.
        $selected_sem = (isset($request['get']['s']) and array_key_exists($request['get']['s'], $semesters)) ? $request['get']['s'] : $default_sem;
        // Add javascript
        $config['js'] .= '<link href="' . $url . 'css/select2.min.css" rel="stylesheet" />
                    <script src="' . $url . 'js/select2.min.js"></script>
                    <script src="' . $url . 'js/jquery.tablesorter.min.js"></script>
                    <link href="' . $url . 'css/select2.css" rel="stylesheet">
                    <link href="' . $url . 'css/select2-bootstrap.css" rel="stylesheet">
                    <script> $(document).ready(function() {
                        $(".select_searchable").select2();
                    });
                   </script>';

        $view_status = $request['sess']['view_status'];
        $no_theses = vars('no_workrep');
        $add_req = '';
        $titleThesis = vars('alle_abschlussarbeiten');
        if ($view_status == 0) { #updated status vars to match dropdown vars
            $titleThesis = vars('gemeldet_confstu');
            $add_req = 'AND a.student_approved=0 AND a.status=1';
            $add_req .= ' ' . $query_filter_due_date_past;
            $no_theses = vars('no_workrep');
        } elseif ($view_status == 1) {
            $titleThesis = vars('gemeldet_varaussetzung');
            $add_req = 'AND a.student_approved AND a.status=1';
            $add_req .= ' ' . $query_filter_due_date_past;
            $no_theses = vars('no_workrep');
        } elseif ($view_status == 2) {
            $titleThesis = vars('zulassungsvoraussetzungen_gep');
            $add_req = 'AND a.student_approved AND a.status=2 AND IFNULL(a.thesis_version,0) = 0';
            $add_req .= ' ' . $query_filter_due_date_past;
            $no_theses = vars('current_noongoing');
        } elseif ($view_status == 3) {
            $titleThesis = vars('bewertet');
            $no_theses = vars('keine_sem');
        } elseif ($view_status == 4) {
            $titleThesis = vars('online_eintragen');
            $no_theses = vars('no_worksem');
        } elseif ($view_status == -1) {
            $titleThesis = vars('zulassung_nicht');
            $add_req = 'AND a.status=-1';
            $no_theses = vars('no_rejworkavailable');
        } elseif ($view_status == -2) {
            $titleThesis = vars('thesis_returned');
            $add_req = 'AND a.status=-2';
            $no_theses = vars('no_returned_theses_available');
        } elseif ($view_status == -3) {
            $titleThesis = vars('not_confirmed_thesis');
            $add_req = 'AND a.status<3 AND (a.grade>0 OR a.grade_tumonline>0)';
            $no_theses = vars('no_workrep');
        } elseif ($view_status == -4) {
            $titleThesis = vars('thesis_uploaded_grade');
            $add_req = 'AND a.status<3 AND thesis_version=1 AND (a.grade = 0.0 OR a.grade IS NULL) AND a.grade_tumonline IS NULL';
            $no_theses = vars('no_workrep');
        }

        // Theses data preparation and pagination for all thesis
        if ($view_status == 5) {
            $limit = 30;

            // Get the current page number from the URL parameter or session variable
            $page = $request['get']['page'] ?? 1;

            // Calculate the offset based on the page and limit
            $offset = ($page - 1) * $limit;

            //map index of table clmn to db column name
            //            $map_column_index_to_db = [1 => "a.date_beginn", 2 => "a.lastname", 3 => "a.status", 4 => "l.name", 5 => "u_betreuer.lastname", 6 => "u_pruefer_1.lastname" ];
            //            if (!isset($request['sess']['sort_column'])) {//if previously was set => not return to default
            //                $_SESSION['sort_column'] = 1;
            //            } // default
            //            if (!isset($request['sess']['sort_order'])) {
            //                $_SESSION['sort_order'] = 'desc';
            //            }
            //            //get new from request or old/default from session
            //            $sort_column_index = $request['get']['sort_column'] ?? $_SESSION['sort_column'];
            //            $sort_order = $request['get']['sort_order'] ?? $_SESSION['sort_order'];
            //            $_SESSION['sort_column'] = $sort_column_index;
            //            $_SESSION['sort_order'] = $sort_order;
            //            $sort_column_db = $map_column_index_to_db[$sort_column_index];
            //
            //            $theses = $this->model->query("SELECT a.*, a.lastname as student_lastname, u_betreuer.lastname, u_pruefer_1.lastname, l.name" .
            //                " FROM lehre__abschlussarbeiten a" .
            //                " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
            //                " JOIN lehrstuhl l ON a.lehrstuhl = l.id" .
            //                " JOIN user u_betreuer ON a.betreuer = u_betreuer.username" .
            //                " JOIN user u_pruefer_1 ON a.pruefer_1 = u_pruefer_1.username" .
            //                " WHERE a.active AND s.active $selected_supervisor $selected_examinor $selected_matriculation $selected_chair $selected_type $selected_studytype AND s.studiengang IN (" . $this->study_responsible_str . ")" .
            //                " ORDER BY $sort_column_db $sort_order" .
            //                " LIMIT $limit OFFSET $offset")->fetch_all(MYSQLI_ASSOC);
            // Prepare filters for the model.
            $filters = [];
            if (!empty($request['sess']['view_b'])) {
                $filters['supervisor'] = $request['sess']['view_b'];
            }
            if (!empty($request['sess']['view_p'])) {
                $filters['examiner'] = $request['sess']['view_p'];
            }
            if (!empty($request['sess']['view_m'])) {
                $filters['matriculation'] = $request['sess']['view_m'];
            }
            if (!empty($request['sess']['view_c'])) {
                $filters['chair'] = $request['sess']['view_c'];
            }
            if (!empty($request['sess']['view_t'])) {
                $filters['type'] = $request['sess']['view_t'];
            }
            if (!empty($request['sess']['view_st'])) {
                $filters['studytype'] = $request['sess']['view_st'];
            }

            // This logic ensures the sorting parameters are safe.
            $map_column_index_to_db = [1 => "a.date_beginn", 2 => "a.lastname", 3 => "a.status", 4 => "l.name", 5 => "u_betreuer.lastname", 6 => "u_pruefer_1.lastname" ];
            if (!isset($request['sess']['sort_column'])) {
                $_SESSION['sort_column'] = 1;
            }
            if (!isset($request['sess']['sort_order'])) {
                $_SESSION['sort_order'] = 'desc';
            }
            $sort_column_index = $request['get']['sort_column'] ?? $_SESSION['sort_column'];
            $sort_order = $request['get']['sort_order'] ?? $_SESSION['sort_order'];
            $_SESSION['sort_column'] = $sort_column_index;
            $_SESSION['sort_order'] = $sort_order;

            $sort_column_db = $map_column_index_to_db[$sort_column_index] ?? 'a.date_beginn';

            // Call the new model function.
            $theses = $this->model->getPaginatedTheses(
                $filters,
                $this->study_responsible_str,
                $sort_column_db,
                $sort_order,
                $limit,
                $offset
            );

            $pagination = '';
            // Count the total number of rows without pagination
            //            $countQuery = "SELECT COUNT(*) as total FROM lehre__abschlussarbeiten a" .
            //                " JOIN lehre__abschlussarbeiten_studiengang s ON a.type=s.id" .
            //                " WHERE a.active AND s.active $selected_supervisor $selected_examinor $selected_matriculation $selected_chair $selected_type $selected_studytype AND s.studiengang IN (" . $this->study_responsible_str . ")";
            //            $totalResult = $this->model->query($countQuery)->fetch_assoc();
            //            $totalItems = $totalResult['total'];
            // Get the total count by calling the new model function.
            $totalItems = $this->model->getTotalThesesCount(
                $filters,
                $this->study_responsible_str
            );

            // Calculate the total number of pages
            $totalPages = ceil($totalItems / $limit);
            // Pagination links
            if ($totalPages > 1) {
                $pagination .= '<nav aria-label="Page navigation " class="pagination">';
                $pagination .= '<ul class="pagination">';
                // Previous button
                if ($page > 1) {
                    $pagination .= '<li class="page-item"><a class="page-link" href="' . $this->url_lang . $this->file_url . '?view_status=5&page=' . '1' . '"><span aria-hidden="true">&laquo;</span></a></li>';
                }
                // Determine the range of pages to display
                $range = 4; // Number of pages to show before and after the current page
                $start = $page - $range;
                $end = $page + $range;

                // Adjust the start and end values if they go beyond the total page range
                if ($start < 1) {
                    $start = 1;
                    $end = min($start + ($range * 2), $totalPages);
                }
                if ($end > $totalPages) {
                    $end = $totalPages;
                    $start = max($end - ($range * 2), 1);
                }
                for ($i = $start; $i <= $end; $i++) {
                    $active = ($i == $page) ? "active bg-light" : "";
                    $pagination .= '<li class=" page-item ' . $active . '"><a class="page-link ' . $active . '" href="' . $this->url_lang . $this->file_url . '?view_status=5&page=' . $i . '">' . $i . '</a></li>';
                }
                //Next Button
                if ($page < $totalPages) {
                    $pagination .= '<li class="page-item"><a class="page-link" href="' . $this->url_lang . $this->file_url . '?view_status=5&page=' . $totalPages . '"><span aria-hidden="true">&raquo;</span></a></li>';
                }
                $pagination .= '</ul>';
                $pagination .= '</nav>';
            }
        } elseif ($view_status < 3 and $view_status >= -4) {
            $theses = $this->model->getActiveThesesFiltered(
                $add_req,
                $selected_supervisor,
                $selected_examinor,
                $selected_matriculation,
                $selected_chair,
                $selected_type,
                $selected_studytype,
                $this->study_responsible_str
            );
            $pagination = '';
        } else {
            $whereClause = "";

            if ($view_status == 4) {
                $whereClause = " AND a.date_abgabe <= (SELECT enddate FROM semester WHERE semesterid='" . $selected_sem . "') 
                     AND a.date_abgabe >= (SELECT startdate FROM semester WHERE semesterid='" . $selected_sem . "')";
            }

            $query = "SELECT a.id, a.lastname, a.firstname, a.type, a.matrikel, a.betreuer, a.betreuer_2, a.title_de, a.date_abgabe, a.pruefer_1, a.pruefer_2" .
                " FROM lehre__abschlussarbeiten a" .
                " JOIN lehre__abschlussarbeiten_studiengang s ON a.type = s.id WHERE a.active AND a.status = $view_status" .
                $whereClause .
                " $selected_supervisor $selected_examinor $selected_matriculation $selected_chair $selected_type $selected_studytype AND s.studiengang IN (" . $this->study_responsible_str . ")" .
                " ORDER BY a.date_beginn DESC";

            $result = $this->model->query($query);
            $theses = ($result instanceof mysqli_result) ? $result->fetch_all(MYSQLI_ASSOC) : [];
            $pagination = '';
        }


        require_once($url_ftp . 'templates/top.php');
        # TOP ACTIONS - EXPORT, EXTENSION
        $this->view->renderTopActions();

        # FILTERING
        $this->view->printFilter($this->ab_status, $this->study_type, $this->ab_type, $chairs, $supervisors, $examiners, $titleThesis, $view_status, $semesters, $selected_sem, $matriculation_numbers, $display_due_date_past);

        # TABLE HEADER
        $this->view->renderTableHeader($view_status);

        # TABLE SORTER
        $this->view->addTableSorterJS($view_status);

        # TABLE VIEW
        $this->view->renderOverviewTable($theses, $pagination, $view_status, $no_theses, $this->study_type_select, $this->ab_status, $chairs, $this->ab_type_duration, $this->ab_duration_unit);
        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    public function reminder(array $request): void
    {
        global $url_ftp;
        $reminderId = $request['db']['reminder_student'] ?? null;
        $ab = $this->model->getThesisById($reminderId);
        if (!$ab) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            $date_beginn_DT = new DateTime($ab['date_beginn']);
            $date_due_DT = new DateTime($ab['date_end']);
            if (isset($request['post']['do'])) {
                #send reminder to student
                $ab_type_def = $this->ab_type_def; // for email content scope
                $study_type = $this->ab_study_type;
                $msg = require $url_ftp . 'content/reminder_student.php';
                $new_msg_title = 'Please confirm - ' . $this->ab_type_def[$ab['type']] . ' registration in ' . $this->ab_study_type[$ab['type']] . ' for ' . $ab['firstname'] . ' ' . $ab['lastname'];

                $mail = new MyMailer($msg, $new_msg_title, $ab['student_mail']);
                $mailSuccess = $mail->sendMyMail();
                if (!$mailSuccess) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                }
                $_SESSION['success'] = vars('mail_sent');
                redirect($this->url_lang . $this->file_url);
            }
            if (!isset($request['post']['do'])) {
                $this->view->renderReminderForm($reminderId, $ab['lastname'], $ab['firstname'], $ab['title_temp']);
            }
        }
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     */
    private function thesisGradingDone(array $request): void
    {
        //$thesisId = (int) $request['db']['done'];
        $thesisId = (int) ($request['db']['done'] ?? 0);
        $thesis = $this->model->getThesisStatus($thesisId);
        if ($thesis) {
            $reset = isset($request['get']['reset']) && $thesis['status'] == 3;
            $this->model->updateThesisStatus($thesisId, $reset);
            $_SESSION['success'] = vars('success_editedthesis');
        } else {
            $_SESSION['error'] = vars('not_found');
        }
        redirect($this->url_lang . $this->file_url);


    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     */
    private function thesisGradingFinished(array $request): void
    {

        global $url_ftp;
        if (!isset($request['db']['finished'])) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        $thesisId = (int) ($request['db']['finished'] ?? 0);
        $thesis = $this->model->getThesisDetails($thesisId);

        if (!$thesis) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }
        $ab_lehrstuhl_orgid[$thesis['lehrstuhl']] = htmlspecialchars_decode((string) $thesis['tumonline_orgid']);

        // Determine the thesis type
        $typenConfig = ($thesis['abschlussid'] == 17) ? "Bachelor' Thesis" : "Master' Thesis";
        if ($thesis['presentation_req'] == 1 && $thesis['graded_presentation'] == 0) {
            $typenConfig .= " mit Zusatzleistung";
        }

        // Final date logic
        $date_final = $thesis['verlaengerung_final'] ?? $thesis['date_end'];

        // Render View
        $thesis_transmit = $this->view->renderThesisDetails($thesis, $request, $typenConfig, $date_final, $ab_lehrstuhl_orgid, $this->ab_lang, $this->as_kennzahl, $this->ab_type_def, $this->org_tumonline);
        if ($thesis_transmit->isFilled()) {
            /* Case for thesis - Gitlab Task #540
            * case 1 : finalize without submit (employee of School Office wants to enter the data manually in TUMOnline)
            * case 2 : finalize with submit (data has been successfully uploaded to TUMOnline)
            * case 3 : finalize with submit and error (due to an error the data was not uploaded to TUMOnline.)
            */
            $status = 4;
            // case 1
            if (isset($request['post']['finalize_data_without_sending_to_tum'])) {
                $this->model->logAction($thesisId, $this->userdata['id'], 'finalize_without_submit', $this->userdata['ip']);

                $_SESSION['success'] = vars('success_without_thesis_api');
            } else {

                if (empty($request['post']['org_tumonline'])) {
                    $_SESSION['error'] = vars('no_tumonline_id');
                    redirect($this->url_lang . $this->file_url);
                }

                $_SESSION['api_error'] = 0;
                $_SESSION['api_error_message'] = '';
                require_once($url_ftp . 'tumapi.php');

                // case 3
                if ($_SESSION['api_error'] > 0) {
                    $status = 3;
                    $this->model->logAction($thesisId, $this->userdata['id'], 'finalize_submit_with_failure', $this->userdata['ip']);
                    $_SESSION['error'] = vars('submit_and_finalize_error') . ' Error: ' . $_SESSION['api_error_message'];
                } else {
                    // Case 2
                    global $config;
                    $attest = $this->model->getVerlaengerungAttest($thesisId);
                    if ($attest && !empty($attest['verlaengerung_attest'])) {
                        //$file_path = $config['thesis_dir'] . $request['db']['finished'] . '/' . $attest['verlaengerung_attest'];
                        $file_path = $config['thesis_dir'] . $thesisId . '/' . $attest['verlaengerung_attest'];
                        // Check if the file exists
                        if (file_exists($file_path)) {
                            // Delete the file from the filesystem
                            unlink($file_path);
                        }
                    }
                    $this->model->clearVerlaengerungAttest($thesisId);
                    $this->model->logAction($thesisId, $this->userdata['id'], 'finalize_submit_with_success', $this->userdata['ip']);

                    $_SESSION['success'] = vars('success_sentdata_to_tumonline');
                }
                unset($_SESSION['api_error']);
                unset($_SESSION['api_error_message']);
            }
            // Update status for all case
            $this->model->updateThesisWithStatus($thesisId, $status);
            redirect($this->url_lang . $this->file_url);
        }


    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function thesisGradingDelete(array $request): void
    {
        global $ab, $url_ftp;

        if (!isset($request['db']['delete'])) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $thesisId = (int) $request['db']['delete'];
        $thesis = $this->model->getThesisById($thesisId);
        $ab = $thesis;

        if (!$thesis) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        if (isset($request['post']['do'])) {

            $userId = $this->userdata['id'];
            $userIp = $this->userdata['ip'];

            $changeStr = "<br />thesis deleted by $userId (" . $this->userdata['lastname'] . ") at " . date("Y-m-d");

            if ($this->model->deleteThesis($thesisId, $userId, $changeStr)) {
                $this->model->logDeletion($thesisId, $userId, $userIp);

                $ab = $thesis;
                // Sending notification emails
                $msg = require($url_ftp . 'content/thesis_deleted.php');
                $msgTitle = 'Abschlussarbeit gelöscht: ' . htmlspecialchars_decode((string) $thesis['title_temp']);

                $mail = new MyMailer($msg, $msgTitle, $thesis['betreuer'] . '@mytum.de');
                $mail->AddCC($thesis['pruefer_1'] . '@mytum.de');
                if (!empty($thesis['betreuer_2'])) {
                    $mail->AddCC($thesis['betreuer_2'] . '@mytum.de');
                }
                if (!empty($thesis['pruefer_2'])) {
                    $mail->AddCC($thesis['pruefer_2'] . '@mytum.de');
                }
                if (!$mail->sendMyMail()) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                    unset($request['post']['do']);
                }

                $_SESSION['success'] = vars('success_withdrawn');
                redirect($this->url_lang . $this->file_url);
            }
        } else {
            $this->view->showDeleteConfirmation($thesis);
        }
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function thesisZulassung(array $request): void
    {
        global $ab_type_def, $study_type_email, $ab_lang, $ab, $url_ftp;
        $ab_type_def = $this->ab_type_def;
        $study_type_email = $this->study_type_email;
        $ab_lang = $this->ab_lang;

        if (!isset($request['db']['sid']) || !isset($request['db']['zul'])) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }
        $thesisId = (int) ($request['db']['sid'] ?? 0);
        $ab = $this->model->getThesisDetailForZul($thesisId);
        if (!$ab) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return; // Add return to stop execution
        }

        require_once($url_ftp . 'entities/thesis.php');
        $thesis = new Thesis($ab);
        $secondary_recipient = $ab['betreuer'] . '@mytum.de';
        $tertiary_recipient = $ab['pruefer_1'] . '@mytum.de';
        require_once($url_ftp . 'entities/thesis.php');
        $thesis = new Thesis($ab);

        //        if (!$ab) {
        //            $_SESSION['error'] = vars('not_found');
        //            redirect($this->url_lang . $this->file_url);
        //        }

        if ($ab['status'] == 1) {
            if (($request['get']['zul'] ?? null) == 1) {
                $this->model->approveAdmissionReqCheck($thesisId);

                $msg = require($url_ftp . 'content/thesis_acceptance_student.php');
                $msgtitle = ' Anmeldung Ihrer Abschlussarbeit / Registration of Your Thesis';
                $new_msgtitle = 'Anmeldung der Abschlussarbeit genehmigt/Registration of thesis approved: ' . $ab['firstname'] . ' ' . $ab['lastname'];
                $msg_recipient = $ab['student_mail'];
                $mail = new MyMailer($msg, $new_msgtitle, $msg_recipient);
                $mail->AddCC($secondary_recipient);
                if (!empty($ab['betreuer_2'])) {
                    $mail->AddCC($ab['betreuer_2'] . '@mytum.de');
                }
                $mail->AddCC($tertiary_recipient);
                if (!empty($ab['pruefer_2'])) {
                    $mail->AddCC($ab['pruefer_2'] . '@mytum.de');
                }
                if (!$mail->sendMyMail()) {
                    $request['sess']['error'] = MyMailer::$errorqueue;
                    unset($request['post']['apply']);
                }
                $this->model->logAction($thesisId, $this->userdata['id'], 'thesis_pre_check', $this->userdata['ip']);

                $_SESSION['success'] = vars('success_acceptmail');
                redirect($this->url_lang . $this->file_url);
            }
            if (($request['get']['zul'] ?? null) == 2) {
                $date_begin = new DateTime($ab['date_beginn']);
                $form = $this->view->renderDisapproveThesisConfirmation($ab, $request, $date_begin);

                if ($form->isFilled()) {
                    //$this->model->denyThesis($request['post']['denial_reason'], $thesisId);
                    $denial_reason = $request['post']['denial_reason'] ?? '';
                    $this->model->denyThesis($denial_reason, $thesisId);

                    $msg = require($url_ftp . 'content/abschlussarbeit_rejection_student.php');
                    $msg_title = 'Zulassungsvoraussetzungen nicht erfüllt/Admission requirements not met: ' . $ab['firstname'] . ' ' . $ab['lastname'];

                    $msg_recipient = $ab['student_mail'];
                    $mail = new MyMailer($msg, $msg_title, $msg_recipient);
                    $mail->AddCC($secondary_recipient);
                    // adding examiner in CC
                    $mail->AddCC($tertiary_recipient);

                    if (!$mail->sendMyMail()) {
                        $request['sess']['error'] = MyMailer::$errorqueue;
                        unset($request['post']['apply']);
                    }

                    $this->model->logAction($thesisId, $this->userdata['id'], 'thesis_rejected', $this->userdata['ip']);
                    $_SESSION['success'] = vars('success_rejectmail');
                    redirect($this->url_lang . $this->file_url);
                }
            }
        } else {
            // Reset returned thesis/ongoing work to status = 1
            $_SESSION['success'] = vars('success_editedthesis');
            $this->model->resetThesisToAdmissionReqCheck($thesisId);
            redirect($this->url_lang . $this->file_url);
        }
    }

    public function verlaengerungVerwaltung(): void
    {
        global $userrights, $study_responsible_str, $userright_cat;
        $study_responsible_str = $this->study_responsible_str;
        if (!in_array(21, $userrights)) {
            $_SESSION['error'] = sprintf(vars('page_need_user_right'), $userright_cat[21]);
            redirect($this->url);
        }

        $chair_req = $this->model->getActiveChairs();
        $chair[0] = vars('all_chairs');

        if ($chair_req instanceof mysqli_result) {
            while ($chairtmp = $chair_req->fetch_assoc()) {
                $chair[$chairtmp['id']] = $chairtmp['name'];
            }
        }

        $ab_req1 = $this->model->getSickVerlaengerung($study_responsible_str);
        $ab_req2 = $this->model->getNonSickVerlaengerung($study_responsible_str);

        if (!($ab_req1 instanceof mysqli_result) || !($ab_req2 instanceof mysqli_result)) {
            $_SESSION['error'] = vars('error');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $this->view->renderRequestedExtension($ab_req1, $ab_req2, $this->study_type_by_id, $chair);
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     * @throws \PHPMailer\PHPMailer\Exception
     * @throws Exception
     */
    public function verlaengerung(array $request): void
    {
        error_log("=====================================================================================================================");
        error_log("=====================================================================================================================");
        error_log("=====================================================================================================================");
        global $userrights, $userdata, $userright_cat, $date_today, $ab_type_def, $study_type_email, $study_type_select, $request, $url_ftp;
        $verlaengerung_typ = $this->verlaengerung_typ;
        $ab_type_def = $this->ab_type_def;
        $study_type_email = $this->study_type_email;
        $study_type_select = $this->study_type_select;

        if (!in_array(21, $userrights)) {
            $_SESSION['error'] = sprintf(vars('page_need_user_right'), $userright_cat[21]);
            redirect($this->url);
        }

        if (!isset($request['db']['verlaengerung'])) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        }

        $thesisId = (int) $request['db']['verlaengerung'];
        $ab_req = $this->model->getVerlaengerungIfNotEvaluated($thesisId);
        /* PREPARE FIELDS */
        $fields = ['verlaengerung_final'];
        foreach ($fields as $tmp_arr) {
            $request['post'][$tmp_arr] ??= '';
            $repair[$tmp_arr] = false;
        }

        if (!($ab_req instanceof mysqli_result) || $ab_req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            $ab = $ab_req->fetch_assoc();
            require_once($url_ftp . 'entities/thesis.php');
            $thesis = new Thesis($ab);

            if (empty($ab['date_beginn']) || !is_string($ab['date_beginn'])) {
                $_SESSION['error'] = vars('not_found'); // Or a more specific error message
                redirect($this->url_lang . $this->file_url);
                return;
            }

            $date_beginn = new DateTime($ab['date_beginn']);
            //$date_end = $ab['date_end'] ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $this->ab_type_duration[$ab['type']], $this->ab_duration_unit[$ab['type']]);
            $date_end = (!empty($ab['date_end']) && is_string($ab['date_end'])) ? new DateTime($ab['date_end']) : modify_date_regulations($date_beginn, $this->ab_type_duration[$ab['type']], $this->ab_duration_unit[$ab['type']]);
            //if ($ab['verlaengerung_final'] != null) {
            if (!empty($ab['verlaengerung_final']) && is_string($ab['verlaengerung_final'])) {
                $date_end = new DateTime($ab['verlaengerung_final']);
            }
            $req_date = '';
            //if ($ab['verlaengerung_req_date'] != null) {//condition to deal with legacy data
            if (!empty($ab['verlaengerung_req_date']) && is_string($ab['verlaengerung_req_date'])) {//condition to deal with legacy data
                $extension_date = new Datetime($ab['verlaengerung_req_date']);
                $req_date = $extension_date->format('d.m.Y');
            }

            if (isset($request['post']['do'])) {
                $error = 0;
                if (isset($request['post']['reject_action'])) {
                    $extension = " Extension:0$" . $ab['verlaengerung_req_date'] .'$-$' . $ab['verlaengerung_req']  .'$'. $ab['verlaengerung_begruendung'] .'$'.(int)$request['post']['verlaengerung_typ']
                                .'$'.$userdata['username'].'$'.htmlspecialchars((string) $request['post']['verlaengerung_comment']).'$'.htmlspecialchars((string) $request['post']['verlaengerung_begruendung_gradeoffice']);
                    $change_str = "<br />rejected by " . $userdata['id'] . " (" . $userdata['lastname'] . ") remains " . $ab['date_end'] . " at " . $date_today . $extension;
                    //$this->model->rejectVerlaengerungReq($thesisId, $change_str, $ab['verlaengerung_begruendung']);
                    $verlaengerung_begruendung = (string) ($ab['verlaengerung_begruendung'] ?? '');
                    $this->model->rejectVerlaengerungReq($thesisId, $change_str, $verlaengerung_begruendung);

                    $this->model->logAction($thesisId, $this->userdata['id'], 'thesis_extend_rejected', $this->userdata['ip']);
                    $_SESSION['success'] = vars('reject_extapp');

                    #send mail ONLY to student #issue527 - 07/2024
                    $msg = require($url_ftp . 'content/thesis_extension_rejection_student.php');

                    $msg_title = 'Antrag auf Verlängerung der Abschlussarbeit abgelehnt // Thesis Extension Request Denied: ' . $ab['firstname'] . ' ' . $ab['lastname'];
                    //$mail = new MyMailer($msg, $msg_title, $ab['student_mail']);
                    $student_mail = isset($ab['student_mail']) ? (string)$ab['student_mail'] : null;
                    $mail = new MyMailer($msg, $msg_title, $student_mail);

                    if (!$mail->sendMyMail()) {
                        $request['sess']['error'] = MyMailer::$errorqueue;
                        unset($request['post']['apply']);
                    }

                    redirect($this->url_lang . $this->file_url);
                } else {
                    # DATE FORMATTING
                    $verlaengerung_final = valid_date($request['db']['verlaengerung_final']);
                    $date_due = valid_date($request['db']['date_due']);

                    if (!$verlaengerung_final or $verlaengerung_final <= $date_due) { //should be due_date not date_abgabe
                        $repair['verlaengerung_final'] = true;
                        $request['sess']['error'] = vars('enter_valid_data');
                        unset($request['post']['do']);
                        $this->view->renderExtensionForm($ab, $thesisId, $request, $req_date, $verlaengerung_typ, $date_beginn, $date_end, $request['post'], $repair);
                    } else {
                        $adjusted_date = adjust_thesis_date_to_working_day($verlaengerung_final, $ab['type']);
                        if ($adjusted_date) { // if function returns date => use it
                            $verlaengerung_final = $adjusted_date;
                        }
                        $extension = " Extension:1$" . $ab['verlaengerung_req_date'] .'$'.$verlaengerung_final->format('Y-m-d') .'$' . $ab['verlaengerung_req']  .'$'. $ab['verlaengerung_begruendung'] .'$'.(int)$request['post']['verlaengerung_typ']
                            .'$'.$userdata['username'].'$'.htmlspecialchars((string) $request['post']['verlaengerung_comment']).'$'.htmlspecialchars((string) $request['post']['verlaengerung_begruendung_gradeoffice']);
                        $change_str = "<br />extended by " . $userdata['id'] . " (" . $userdata['lastname'] . ") to " . $verlaengerung_final->format('Y-m-d') . " at " . $date_today
                        .$extension;
                        //   . " student reason - " . $ab['verlaengerung_begruendung'];
                        //$this->model->approveVerlaengerungReq($thesisId, $change_str, $ab['verlaengerung_begruendung'], $verlaengerung_final->format('Y-m-d'));
                        $verlaengerung_begruendung = (string) ($ab['verlaengerung_begruendung'] ?? '');
                        $this->model->approveVerlaengerungReq($thesisId, $change_str, $verlaengerung_begruendung, $verlaengerung_final->format('Y-m-d'));
                        $this->model->logAction($thesisId, $this->userdata['id'], 'thesis_extended', $this->userdata['ip']);
                        $_SESSION['success'] = vars('success_extapp');

                        #send mail to student & betreuer
                        $msg = require($url_ftp . 'content/abschlussarbeit_verlaengerung_student+betreuer.php'); //create new content file extension approval .php

                        $new_msg_title = $study_type_select[$ab['type']] . 'Antrag auf Verlängerung der Abschlussarbeit genehmigt//Thesis Extension Request Approved: ' . $ab['firstname'] . ' ' . $ab['lastname'];
                        //$mail = new MyMailer($msg, $new_msg_title, $ab['student_mail']);
                        $student_mail = isset($ab['student_mail']) ? (string)$ab['student_mail'] : null;
                        $mail = new MyMailer($msg, $new_msg_title, $student_mail);
                        $mail->AddAddress($ab['betreuer'] . '@mytum.de');
                        if (!empty($ab['betreuer_2'])) {
                            $mail->AddCC($ab['betreuer_2'] . '@mytum.de');
                        }
                        $mail->AddCC($ab['pruefer_1'] . '@mytum.de');
                        if (!empty($ab['pruefer_2'])) {
                            $mail->AddCC($ab['pruefer_2'] . '@mytum.de');
                        }

                        if (!$mail->sendMyMail()) {
                            $request['sess']['error'] = MyMailer::$errorqueue;
                            unset($request['post']['apply']);
                        }

                        redirect($this->url_lang . $this->file_url);
                    }
                }
            } else {
                if (isset($request['db']['extension_history'])) {
                    $change_history_arr = explode('<br />', (string)$ab['change_history']);
                    $extension_history = array_filter($change_history_arr, fn ($item) => str_contains((string)$item, "Extension"));
                    $extensions = [];
                    foreach ($extension_history as $index => $item) {// db stores in format "rejected by 4 (Superadmin) remains 2025-06-30 at 2025-03-19 Extension:1$testing$2$2025-03-19$2$go46tum"
                        $extensions[] = explode('$', substr($item, strpos($item, "Extension:") + strlen("Extension:")));
                    }
                    if (!$extensions) {
                        $_SESSION['error'] = vars('not_found');
                        redirect($this->url_lang . $this->file_url);
                    }
                    $this->view->renderThesisExtensionHistory((string)$ab['title_temp'], $extensions);
                } else {
                    $this->view->renderExtensionForm($ab, $thesisId, $request, $req_date, $verlaengerung_typ, $date_beginn, $date_end, $request['post'], $repair);
                }
            }
        }
    }

    public function abbruchVerwaltung(): void
    {
        global $study_responsible_str;
        $study_responsible_str = $this->study_responsible_str;

        $chair_req = $this->model->getActiveChairs();
        $chair[0] = vars('all_chairs');
        if ($chair_req instanceof mysqli_result) {
            while ($chairtmp = $chair_req->fetch_assoc()) {
                $chair[$chairtmp['id']] = $chairtmp['name'];
            }
        }

        $ab_req = $this->model->getThesisRequestReturn($study_responsible_str);
        if (!($ab_req instanceof mysqli_result)) {
            $_SESSION['error'] = vars('error_loading_data');
            redirect($this->url);
            return;
        }
        $this->view->renderRequestedReturn($ab_req, $this->study_type_by_id, $chair);
    }

    /**
     * @param array{get?: array<string, mixed>, post?: array<string, mixed>, db?: array<string, mixed>} $request
     */
    public function thesisDetails(array $request): void
    {
        global $ab;

        if (!isset($request['db']['details'])) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $thesisId = (int) $request['db']['details'];

        if (isset($request['post']['comment'])) {
            if (!isset($request['post']['csrf_token'], $_SESSION['csrf_token']) || $request['post']['csrf_token'] !== $_SESSION['csrf_token']) {
                $_SESSION['error'] = vars('invalid_token');
                redirect($this->url_lang . $this->file_url . '?details=' . $thesisId);
                return;
            }
            //$userType = $this->userdata['user_type'] ?? 0;
            $userType = (int)($this->userdata['user_type'] ?? 0);
            if ($userType >= 4) { // Only school office can add comments
                $comment = trim((string) $request['post']['comment']);
                if (empty($comment)) {
                    $_SESSION['error'] = vars('comment_required');
                    redirect($this->url_lang . $this->file_url . '?details=' . $thesisId);
                    return;
                }
                $userId = $this->userdata['id'];
                $ip = $this->userdata['ip'];
                $this->model->addComment($thesisId, $comment, $userId, $ip);
                redirect($this->url_lang . $this->file_url . '?details=' . $thesisId);
                return;
            }
        }

        $thesis = $this->model->getThesisDetailsByIdForView($thesisId);
        $logs = $this->model->getThesisLogs($thesisId);

        if (!$thesis) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $data = [
            'thesis' => $thesis,
            'logs' => $logs,
            'yesno' => $this->yesno,
            'ab_type' => $this->ab_type,
            'study_type_select' => $this->study_type_select,
            'graded_presentation' => $this->graded_presentation,
            'ab_lang' => $this->ab_lang,
            'ab_type_duration' => $this->ab_type_duration,
            'ab_duration_unit' => $this->ab_duration_unit,
        ];

        $this->view->showThesisDetails($data);

    }
}
