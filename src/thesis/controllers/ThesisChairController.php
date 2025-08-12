<?php

namespace App\thesis\controllers;

use App\thesis\models\ThesisModel;
use App\thesis\models\ThesisOverviewStatus;
use App\thesis\views\ThesisChairView;
use DateMalformedStringException;
use mysqli_result;
use DateTime;
use MyMailer;
use PHPMailer\PHPMailer\Exception;
//use Rector\CodeQuality\NodeAnalyzer\VariableDimFetchAssignResolver;
//use PhpParser\Node\Scalar\String_;
use RuntimeException;
use Thesis;
use PolyForm;
use Throwable;

class ThesisChairController
{
    /** @var array<string, int> */
    private array $abschluss_type_id;
    /** @var array<int, string> */
    private array $study_type_select;
    /** @var array<int, string> */
    private array $study_type;
    /** @var array<int, string> */
    private array $ab_type_def;
    /** @var array<int, int> */
    private array $ab_type_duration;
    /** @var array<int, string> */
    private array $ab_duration_unit;
    /** @var array<int, bool> */
    private array $zulassung_required;
    /** @var array<int, bool> */
    private array $meldung_required;

    /** @var array<int, string> */
    private array $ab_type;
    /** @var array<int, bool> */
    private array $questionnaire_required;
    /** @var array<int, bool> */
    private array $ab_central_upload;
    /** @var array<int, bool> */
    private array $expose_required;
    /** @var array<int, bool> */
    private array $graded_presentation;

    /** @var array<int, string> */
    private array $ansprechpartner_mail;

    /** @var array<int, string> */
    private array $extension_mail;

    /** @var array<int, bool> */
    private array $presentation_req;
    /** @var array<int, int> */
    private array $study_program_id;


    /** @var array<int, bool> */
    public array $double_title;
    /** @var array<int, bool> */
    public array $sperrvermerk;
    /** @var array<int, bool> */
    public array $initial_language;
    /** @var array<int, int> */
    public array $two_examiners;
    /** @var array<int, array<int, array<int>>> */
    public array $ab_tumonline_ref;

    public function __construct(protected ThesisChairView $view, protected ThesisModel $model, protected String $url_lang, protected String $file_url)
    {
        //global $config;
        $this->ab_type = [1 => "Bachelor's Thesis", 2 => "Master's Thesis", 3 => "Studienarbeit"];
        $this->setUpGlobals($model->getAllThesesStudies());
        //$config['box_right'] = content(92);
    }

    /**
     * Handles incoming requests for deleting a thesis or managing the questionnaire process.
     *
     * This method handles various routes based on GET parameters (e.g., `delete`, `questionnaire`)
     * and coordinates interactions with the model and view layers.
     *
     * @throws DateMalformedStringException If any date fields retrieved from the database are malformed.
     * @throws Exception If instantiating DateTime or other core functions fail.
     * @throws RuntimeException If questionnaire logic fails due to unmet conditions (e.g., no goals found).
     * @throws Throwable If any unhandled error occurs during rendering or data operations.
     *
     * @return void
     */
    public function handleRequest(): void
    {
        global $url_lang, $file_url, $url_ftp, $userdata,$request;
        if (isset($request['get']['delete'])) {
            $delete_data = $this->model->queryDelete($request, $userdata, 1);
            if ($delete_data == 'error' || !is_array($delete_data)) {
                $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('not_found'));
            } else {
                if ($delete_data['status'] != 1 && $delete_data['status'] != 3) {
                    $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('error_admitted'));
                } else {
                    $deleteForm = $this->view->renderDelete($url_lang, $file_url, $url_ftp, $request, $delete_data);
                    if ($deleteForm->isFilled()) {
                        if ($delete_data['status'] == 3) {
                            $newstatus = $this->zulassung_required[$delete_data['type']] ? 2 : 1;
                            $this->model->queryDelete($request, $userdata, 2, $newstatus);
                        } else {
                            $this->model->queryDelete($request, $userdata, 3);
                        }
                        $this->view->sessionRedirect($url_lang, $file_url, 'success', vars('success_withdrawn'));
                    }
                }
            }
        }

        // --- AoL Annotation --- 1156
        // This block handles the entire workflow for filling out an AoL questionnaire for a specific thesis.
        // It acts as the primary entry point for the chair/supervisor to interact with the AoL system.
        // Future extraction should consider moving this entire block into a dedicated AoL service or controller.
        if (isset($request['get']['questionnaire']) && isset($request['get']['studentid'])) {
            $thesis_data = $this->model->queryThesis($request, $userdata, 1);
            if ($thesis_data == 'error' || !is_array($thesis_data)) {
                $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('not_found'));
                return;
            } else {
                $goals = [];
                $objectives = [];
                $questions = [];
                $answers = [];
                $existing_answers = [];
                $selected_answers = [];

                // --- AoL Annotation --- 1156
                // This check ensures that the questionnaire is only accessible if it's configured as required
                // for this specific thesis type. This enforces the business rule defined in the configuration.
                if (!$this->questionnaire_required[$thesis_data['type']]) {
                    $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('fill_questionnaire_first'));
                    return;
                }

                // --- AoL Annotation --- 1156
                // Fetches the structure of the questionnaire (goals, objectives, questions, and answers) from the model.
                // This populates the data needed to render the form.
                $question_data = $this->model->queryQuestionnaire($request, $userdata, 1, $thesis_data['type']);
                if ($question_data instanceof mysqli_result) {
                    //                    while ($question = $question_data->fetch_assoc()) {
                    //                        $goals[$question['goalid']] = $question['goal'];
                    //                        $objectives[$question['goalid']][$question['objectiveid']] = $question['objective'];
                    //                        $questions[$question['goalid']][$question['objectiveid']][$question['questionid']] = $question['question'];
                    //                        $answers[$question['goalid']][$question['objectiveid']][$question['questionid']] = [$question['option0'], $question['option1'], $question['option2'], $question['option3'], $question['option4']];
                    //                    }
                    while ($question = $question_data->fetch_assoc()) {
                        $goals[$question['goalid']] = (string)$question['goal'];
                        $objectives[$question['goalid']][$question['objectiveid']] = (string)$question['objective'];
                        $questions[$question['goalid']][$question['objectiveid']][$question['questionid']] = (string)$question['question'];
                        $answers[$question['goalid']][$question['objectiveid']][$question['questionid']] = [
                            (string)$question['option0'],
                            (string)$question['option1'],
                            (string)$question['option2'],
                            (string)$question['option3'],
                            (string)$question['option4']
                        ];
                    }
                }

                if (count($goals) == 0) {
                    $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('add_goals_first'));
                }

                // --- AoL Annotation --- 1156
                // Fetches any previously saved answers for this thesis to pre-populate the form.
                $answers_req = $this->model->queryQuestionnaire($request, $userdata, 2, $thesis_data['id']);
                if ($answers_req instanceof mysqli_result) {
                    while ($answers_tmp = $answers_req->fetch_assoc()) {
                        $selected_answers[$answers_tmp['question_id']] = $answers_tmp['answer'];
                    }
                }

                // --- AoL Annotation --- 1156
                // Renders the questionnaire form view.
                $questionnaire_form = $this->view->renderQuestionnaireForm($url_lang, $file_url, $thesis_data, $goals, $objectives, $questions, $answers, $selected_answers);
                if ($questionnaire_form->isFilled()) {
                    $insert_rows = [];
                    foreach ($goals as $goal_id => $goal) {
                        foreach ($objectives[$goal_id] as $objective_key => $objective) {
                            foreach ($questions[$goal_id][$objective_key] as $question_key => $question) {
                                $answer = $request['db'][$question_key];
                                $insert_rows[] = '(' . $thesis_data['id'] . ', ' . $question_key . ', ' . $answer . ')';
                            }
                        }
                    }

                    // --- AoL Annotation --- 1156
                    // The model is called multiple times to handle the database operations:
                    // 1. Delete existing answers (query 3).
                    // 2. Insert the new answers (query 4).
                    // 3. Update the thesis status to mark the questionnaire as filled.
                    $this->model->queryQuestionnaire($request, $userdata, 3, $thesis_data['id']);
                    $this->model->queryQuestionnaire($request, $userdata, 4, $insert_rows);
                    $this->model->queryThesis($request, $userdata, 2, $thesis_data['id']);
                    $this->model->queryThesis($request, $userdata, 3, $thesis_data['id']);
                    $this->view->sessionRedirect($url_lang, $file_url, 'success', vars('success_obj'));
                }
            }
        }

        if (isset($request['get']['confirm_expose']) && isset($request['get']['studentid'])) {
            $expose_data = $this->model->queryThesis($request, $userdata, 4);
            if ($expose_data == 'error' || !is_array($expose_data)) {
                $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('not_found'));
                return;
            } else {
                require_once($url_ftp. 'entities/thesis.php');
                $thesis = new Thesis($expose_data);
                if (!$expose_data['exposeconfirmation'] == 1) {
                    $exposeForm = $this->view->renderExposeForm($url_lang, $file_url, $url_ftp, $expose_data);
                    if ($exposeForm->isFilled()) {
                        $stmt = $this->model->queryThesis($request, $userdata, 5, $request['db']['studentid']);
                        if ($stmt) {
                            $thesis->logAction('expose_confirmed');
                            $_SESSION['success'] = vars('expose_confirmed');
                        } else {
                            $_SESSION['error'] = "A database error occurred. Please try again later.";
                        }
                        redirect($url_lang . $file_url);
                    }
                } else {
                    redirect($url_lang . $file_url);
                }
            }
        }

        if (isset($request['get']['download_thesis'])) {
            $this->downloadThesis();
            return;
        }
        if (isset($request['get']['reminder'])) {
            $this->reminder();
            return;
        }
        if (isset($request['get']['reject_grade'])) {
            $this->rejectGrade();
            return;
        }
        if (isset($request['get']['confirm_grade'])) {
            $this->GradeManagement();
            return;
        }
        if (isset($request['get']['report_new'])) {
            $deputat_data = $this->model->queryDeputat($userdata);
            $yesno_options = [1 => vars('yes'), 2 => vars('no')];
            $comp_op = ['national' => 'National', 'international' => 'International'];
            $comp_type = ['startup' => vars('startup'), 'established' => vars('established'), 'ngo' => 'NGO'];
            $ab_lang = [0 => vars('not_defined'), 1 => vars('german'), 2 => vars('english')];
            $filtered_ab_lang = array_filter($ab_lang, fn ($value, $key) => $key !== 0, ARRAY_FILTER_USE_BOTH);
            $yesno = [0 => vars('no'), 1 => vars('yes')];

            if (is_array($deputat_data) && $deputat_data['deputat_req'] == 0) {
                $request['sess']['warning'] = vars('abschlussarbeit_no_deputat');
            }
            if (isset($request['get']['studentid'])) {
                $thesis_data = $this->model->queryThesis($request, $userdata, 6, $request['db']['studentid']);
                if ($thesis_data == 'error' || !is_array($thesis_data)) {
                    $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('not_found'));
                    return;
                } else {
                    if (!$this->meldung_required[$thesis_data['type']]) {
                        $this->view->sessionRedirect($url_lang, $file_url, 'info', vars('info_arbeit'), 'Note-melden/' . $thesis_data['id']);
                    } else {
                        $this->view->renderReportNewTable($url_lang, $file_url, $url_ftp, $this->study_type, $this->ab_type_def, $ab_lang, $userdata, $this->ab_type_duration, $this->ab_duration_unit, $yesno, $thesis_data);
                    }
                }
            } else {
                if (empty($request['post']['betreuer_arbeit'])) {
                    $request['post']['betreuer_arbeit'] = $userdata['firstname'] . ' ' . $userdata['lastname'];
                }
                $thesis_form1 = $this->view->renderCreateThesisForm($request, $url_lang, $file_url, $userdata, 1);
                if ($thesis_form1 instanceof PolyForm && $thesis_form1->isFilled()) {
                    $student_found = get_data_by_matriculation((int)$request['db']['matrikel']);
                    if (!$student_found) {
                        $session_error_vars =  sprintf(vars('student_not_found'), $request['db']['matrikel']);
                        $this->view->sessionRedirect($url_lang, $file_url, 'error', $session_error_vars, 'melden/');
                    } else {
                        $student_current_studies = $this->checkStudentCurrentStudies($url_lang, $file_url, $student_found, $this->study_program_id, $this->ab_tumonline_ref);
                        if (!is_array($student_current_studies)) {
                            return;
                        }
                        $pruefberechtigte = $this->model->queryPruefberechtigte($student_current_studies['student_current_studies_string']);
                        if (!is_array($pruefberechtigte)) {
                            $_SESSION['error'] = vars('no_pruefberechtigte');
                            redirect($this->url_lang.$this->file_url);
                            return;
                        }
                        $request['sess']['success'] = vars('success_datafound');
                        $thesis_form2 = $this->view->renderCreateThesisForm($request, $url_lang, $file_url, $userdata, 2, $student_found, $student_current_studies['student_current_studies_array'], $this->study_type_select);
                        if ($thesis_form2 instanceof PolyForm && $thesis_form2->isFilled()) {
                            $request['sess']['success'] = vars('success');
                            $thesis_form3 = $this->view->renderCreateThesisForm(
                                $request,
                                $url_lang,
                                $file_url,
                                $userdata,
                                3,
                                $student_found,
                                $student_current_studies['student_current_studies_array'],
                                $this->study_type_select,
                                $thesis_form2,
                                $this->double_title,
                                $this->initial_language,
                                $filtered_ab_lang,
                                $this->two_examiners,
                                $pruefberechtigte,
                                $this->sperrvermerk,
                                $yesno_options,
                                $comp_op,
                                $comp_type
                            );
                            if ($thesis_form3 instanceof PolyForm && $thesis_form3->isFilled()) {
                                $form_3_data = $this->model->queryThesisCreateForm(
                                    $request,
                                    $userdata,
                                    $this->ab_type_duration,
                                    $this->ab_duration_unit,
                                    $student_found,
                                    $this->meldung_required[$request['db']['type']],
                                    $this->zulassung_required[$request['db']['type']]
                                );

                                if ($form_3_data === 'error' || !is_array($form_3_data) || !isset($form_3_data['id'])) {
                                    $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('valid_data'));
                                    return;
                                }

                                $form_3_data_myid = $form_3_data['id'];
                                $log_data = $this->model->queryThesisLog($form_3_data_myid);
                                if (!is_array($log_data)) {
                                    $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('error_loading_data'));
                                    return;
                                }
                                require_once($url_ftp . 'entities/thesis.php');
                                $thesis = new Thesis($log_data);
                                $thesis->logAction('thesis_registered');


                                if ($this->meldung_required[$request['db']['type']] or $this->zulassung_required[$request['db']['type']]) {
                                    $this->sendEmailsAfterThesisRegistered(
                                        $request,
                                        $userdata,
                                        $this->ab_type_def,
                                        $this->study_type,
                                        $this->study_type_select,
                                        $student_found,
                                        is_array($form_3_data['supervisor_data']) ? $form_3_data['supervisor_data'] : [], // this data is an example of how to retrieve data from the query and pass it in the function
                                        is_array($form_3_data['supervisor_data_2']) ? $form_3_data['supervisor_data_2'] : [], // this data is an example of how to retrieve data from the query and pass it in the function
                                        $log_data['id'],
                                        $url_lang,
                                        $file_url,
                                        $ab_lang,
                                        $log_data['date_beginn'],
                                        $log_data['date_end'],
                                        $form_3_data['external_uni'], // this data is an example of how to retrieve data from the query and pass it in the function
                                        $form_3_data['pruefer_2'], // this data is an example of how to retrieve data from the query and pass it in the function
                                        $log_data['cooperative'],
                                        $log_data['comp_sup_name'],
                                        $log_data['comp_sup_mail'],
                                        $log_data['ext_sup_mail'],
                                    );
                                    $this->view->sessionRedirect($url_lang, $file_url, 'success', $this->meldung_required[$request['db']['type']] ? vars('thesis_registered') : vars('success_thesis_approval_req'));
                                } else {
                                    $this->view->sessionRedirect($url_lang, $file_url, 'info', vars('no_report_direct_grading'), 'Note-melden/' . $form_3_data_myid);
                                }
                            }
                        }
                    }
                }

            }
        }
        if (isset($request['get']['verlaengerung'])) {
            $this->thesisExtension();
            return;
        }
        if (isset($request['get']['verlaengerung_other'])) {
            $this->thesisExtensionOther();
            return;
        }
        if (isset($request['get']['report_grade']) && isset($request['get']['studentid'])) {
            $this->reportGrade();
            return;
        }
        if (
            !isset($request['get']['report_new']) &&
            !isset($request['get']['reminder']) &&
            !isset($request['get']['download_thesis']) &&
            !isset($request['get']['questionnaire']) &&
            !isset($request['get']['report_grade']) &&
            !isset($request['get']['confirm_grade']) &&
            !isset($request['get']['delete']) &&
            !isset($request['get']['thesis_handin_check']) &&
            !isset($request['get']['comp_collab_check']) &&
            !isset($request['get']['confirm_expose']) &&
            !isset($request['get']['reject_grade'])
        ) {
            $this->chairView();
        }
    }

    /**
     * Handles the logic for reporting a thesis grade.
     *
     * This method validates that required prerequisites like questionnaire and expose confirmation
     * are fulfilled. It renders the evaluation form if a grade is already set, or otherwise shows
     * the form to submit grades. It also handles redirect logic and logs grading actions.
     *
     * @throws DateMalformedStringException If any date input is malformed.
     * @throws Exception If DateTime instantiation or formatting fails.
     * @throws RuntimeException If grading logic or data loading from the Thesis entity fails.
     * @throws Throwable If any unexpected error occurs during rendering or data processing.
     *
     * @return void
     */

    public function reportGrade(): void
    {
        global $request, $url_ftp;
        $thesis = $this->model->getThesisById($request['db']['studentid']);
        if (!$thesis) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        // --- AoL Annotation --- 1156
        // This is a critical business rule enforcement. Before a grade can be reported,
        // the system checks if an AoL questionnaire is required AND if it has been filled out.
        // If not, it redirects the user, preventing them from proceeding with the grading process.
        // This tightly couples the grading workflow with the AoL process.
        if ($thesis['questionnaire_filled'] == 0 && $this->questionnaire_required[$thesis['type']]) {
            $_SESSION['error'] = vars('fill_questionnaire_first');
            redirect($this->url_lang . $this->file_url . 'Questionnaire/' . $thesis['id']);
        }
        if ($thesis['exposeconfirmation'] != 1 && $this->expose_required[$thesis['type']]) {
            $_SESSION['error'] = vars('thesis_expose_not_confirmed');
            redirect($this->url_lang . $this->file_url . 'Confirm-Expose/' . $thesis['id']);
        }
        $date_beginn = new DateTime($thesis['date_beginn']);
        //evaluation form
        if ($thesis['grade'] > 0 or $thesis['grade_tumonline'] > 0 and !isset($request['get']['deputat'])) {
            $grade_presentation_db_check = (isset($thesis['grade_presentation']) && $thesis['grade_presentation'] > 0) ? $thesis['grade_presentation'] : grade($thesis['grade_presentation_tumonline']);
            $presentation_grade = $this->graded_presentation[$thesis['type']] ? $grade_presentation_db_check : null;
            $grade_db_check = (isset($thesis['grade']) && $thesis['grade'] > 0) ? $thesis['grade'] : grade($thesis['grade_tumonline']);
            $date_abgabe = (new DateTime($thesis['date_abgabe']))->format('d.m.Y');
            $date_vortrag = $thesis['date_vortrag'] != null ? (new DateTime($thesis['date_vortrag']))->format('d.m.Y') : vars('not_necessary');
            $date_beurteilung = (new DateTime($thesis['date_beurteilung']))->format('d.m.Y');

            $this->view->renderEvaluationForm(
                thesis: $thesis,
                thesis_type: $this->ab_type_def[$thesis['type']],
                thesis_studiengang: $this->study_type[$thesis['type']],
                thesis_grade: $grade_db_check,
                date_beginn: $date_beginn->format('d.m.Y'),
                date_abgabe: $date_abgabe,
                date_vortrag: $date_vortrag,
                date_beurteilung: $date_beurteilung,
                grade_presentation: $presentation_grade
            );
        } else {
            if (isset($request['get']['deputat'])) {
                //moving to Lehrdeputat
                /**
                 * @var array{
                 * id: int,
                 * date_abgabe: string,
                 * grade?: float|int|null,
                 * grade_tumonline?: float|int|null,
                 * grade_presentation?: float|int|null,
                 * grade_presentation_tumonline?: float|int|null,
                 * pruefer_1?: string,
                 * pruefer_2?: string,
                 * type?: int
                 * } $thesis
                 */
                $this->handleMoveThesisToLD($thesis);
            } else {
                require_once($url_ftp . 'entities/thesis.php');
                $thesis_obj = new Thesis($thesis);
                $grade_list = fetchGradeList($this->model->getDb(), $this->abschluss_type_id[$thesis['type']]);
                $date_vortrag = null;
                $date_beurteilung = null;
                $date_abgabe = null;

                $form = $this->view->renderFormReportThesisGrade(
                    studentid: $request['db']['studentid'],
                    thesis: $thesis,
                    thesis_obj: $thesis_obj,
                    ab_type: $this->ab_type_def[$thesis['type']],
                    thesis_studiengang: $this->study_type[$thesis['type']],
                    graded_presentation: $this->graded_presentation[$thesis['type']],
                    ab_central_upload: $this->ab_central_upload[$thesis['type']],
                    presentation_req: $this->presentation_req[$thesis['type']],
                    date_beginn: $date_beginn->format('d.m.Y'),
                    ab_type_duration: $this->ab_type_duration,
                    ab_duration_unit: $this->ab_duration_unit,
                    grade_list: $grade_list,
                    date_vortrag: $date_vortrag,
                    date_beurteilung: $date_beurteilung,
                    date_abgabe: $date_abgabe
                );
                if ($form->isFilled()) {
                    /**
                     * @var array{
                     * id: int,
                     * firstname: string,
                     * lastname: string,
                     * pruefer_1: string,
                     * pruefer_2?: string,
                     * type: int,
                     * grade?: float|int|null,
                     * grade_presentation?: float|int|null
                     * } $thesis
                     */
                    $this->handleFilledFormReportGrade($thesis, $date_abgabe, $date_beurteilung, $date_vortrag);
                    $thesis_obj->logAction('thesis_graded');
                    $this->sendEmailsAfterReportGrade($thesis, $date_abgabe, $date_beurteilung);
                }
            }
        }
    }

    /**
     * Sends email notifications after a thesis grade is reported.
     *
     * @param array{
     * id: int,
     * firstname: string,
     * lastname: string,
     * pruefer_1: string,
     * pruefer_2?: string,
     * type: int,
     * grade?: float|int|null,
     * grade_presentation?: float|int|null
     * } $thesis
     * @param DateTime|null $date_abgabe Date of submission, may be null.
     * @param DateTime|null $date_beurteilung Date of evaluation.
     *
     * @return void
     * @throws Exception
     */
    private function sendEmailsAfterReportGrade(array $thesis, ?DateTime $date_abgabe, ?DateTime $date_beurteilung): void
    {
        global $userdata, $url_ftp, $url, $file_url, $request, $ab_lang;
        $ab_type_def = $this->ab_type_def;
        $study_type = $this->study_type;
        $graded_presentation = $this->graded_presentation;
        //$ab_lang = [0 => vars('not_defined'), 1 => vars('german'), 2 => vars('english')];

        $date_abgabe_db = $date_abgabe ? $date_abgabe->format('Y-m-d') : $date_beurteilung?->format('Y-m-d');
        if (!empty($thesis['pruefer_2']) or $userdata['username'] != $thesis['pruefer_1']) {
            $new_msg_title = 'Bestätigung der Abschlussarbeits-Note nötig/Confirmation of thesis grade needed: ' . $thesis['firstname'] . ' ' . $thesis['lastname'];
            $ab = $this->model->getThesisForConfirmGrade($thesis['id'], "");

            $content = require($url_ftp . 'content/thesis_note_confirmation_examiner.php');
            $mail = new MyMailer($content, $new_msg_title, $thesis['pruefer_1'] . '@mytum.de');
            if (!empty($thesis['pruefer_2']) && $thesis['pruefer_1'] != $thesis['pruefer_2']) {
                $mail->addCC($thesis['pruefer_2'] . '@mytum.de');
            }
            $mailSuccess = $mail->sendMyMail();
            if (!$mailSuccess) {
                $_SESSION['error'] = MyMailer::$errorqueue;
            }
            $_SESSION['success'] = vars('mail_sent');
        } else {
            $thesis_db = $this->model->getThesisForConfirmGrade($thesis['id'], "");
            if (!is_array($thesis_db)) {
                $_SESSION['error'] = vars('not_found');
                return;
            }
            # MAIL STUDENT - 14-2-24 - Mails to both parties combined
            $msg = require($url_ftp . 'content/abschlussarbeit_note_bestaetigt_betreuer+pruefer+student.php');
            $msg_title = 'Abschlussarbeit wurde bewertet / Thesis has been graded: ' . $thesis_db['firstname']. ' '. $thesis_db['lastname'] ;
            $mail = new MyMailer($msg, $msg_title, $thesis_db['student_mail']);

            // New requirement - only send to student and school office
            /*$mail->addCC($thesis_db['betreuer'].'@mytum.de');
            if($thesis_db['betreuer_2']) $mail->addCC($thesis_db['betreuer_2'].'@mytum.de');
            if($thesis_db['pruefer_1']) $mail->addCC($thesis_db['pruefer_1'].'@mytum.de');
            if($thesis_db['pruefer_2']) $mail->addCC($thesis_db['pruefer_2'].'@mytum.de');*/

            $mailSuccess = $mail->sendMyMail();
            if (!$mailSuccess) {
                $_SESSION['error'] = MyMailer::$errorqueue;
            } else {
                $_SESSION['success'] = vars('mail_sent');
            }

            $thesis_content = new Thesis($thesis_db);
            # MAIL EXAMINATION OFFICE - 14-2-24 - Mails to both parties combined - 26-3-2025 - reverted back to this file
            $msg2 = require($url_ftp . 'content/thesis_note_confirmed_examination-office.php'); // mails combined to the same file. Previously thesis_note_confirmed_examination-office.php
            $msg_title2 = 'Neue Abschlussarbeit benotet';
            $msg_recipient = $this->ansprechpartner_mail[$thesis_db['type']];
            $mail2 = new MyMailer($msg2, $msg_title2, $msg_recipient);
            $mailSuccess2 = $mail2->sendMyMail();
            if (!$mailSuccess2) {
                $_SESSION['error'] = MyMailer::$errorqueue;
            } else {
                $_SESSION['success'] = vars('mail_sent');
            }
        }

        # DEPUTATSMELDUNG
        if ($date_abgabe_db === null) {
            // If there's no date, we cannot proceed.
            redirect($this->url_lang . $this->file_url);
            return;
        }
        $sem = $this->model->getLDroundForThesis($date_abgabe_db);
        $ld_usr_def = false;
        if (is_array($sem) && isset($sem['id'])) {
            $check_user_req = $this->model->getLDusersByRound($sem['id']);
            $check_submission = $this->model->getLDsubmittedByRound($sem['id']);
            if ($check_user_req and !$check_submission) {
                $ld_usr_def = true;
                redirect($this->url_lang . $this->file_url . 'Note-melden/Deputate/' . $thesis['id']);
            }
        }

        if (!$sem or !$ld_usr_def) {
            $_SESSION['success'] = vars('success_graderep');
            $_SESSION['info'] = vars('info_deputatsmeldung');
            redirect($this->url_lang . $this->file_url . 'Note-melden/' . $thesis['id']);
        }

    }
    /**
     * @param array{
     *     id: int,
     *     firstname: string,
     *     lastname: string,
     *     pruefer_1: string,
     *     pruefer_2?: string,
     *     type: int,
     *     grade?: float|int|null,
     *     grade_presentation?: float|int|null
     * } $thesis
     * @param DateTime|null $date_abgabe
     * @param DateTime|null $date_beurteilung
     * @param DateTime|null $date_vortrag
     * @return void
     */
    private function handleFilledFormReportGrade(array $thesis, ?DateTime $date_abgabe, ?DateTime $date_beurteilung, ?DateTime $date_vortrag): void
    {
        global $request, $userdata, $time, $ip;

        if ($date_beurteilung === null) {
            $_SESSION['error'] = vars('evaluation_date_required');
            redirect($this->url_lang . $this->file_url);
            return;
        }

        $grade_presentation = '';
        if ($this->graded_presentation[$thesis['type']]) {
            $grade_presentation = "grade_presentation_tumonline='" . $request['db']['grade_presentation'] . "',";
        }
        /*$set_pruef_2 = '';
        if(!empty($request['db']['pruefer_2']) and $request['db']['pruefer_2'] != $request['db']['pruefer_1']) {
            $set_pruef_2 = "pruefer_2='".$request['db']['pruefer_2']."',";
        }
        */
        $date_abgabe_db = $date_abgabe ? $date_abgabe->format('Y-m-d') : $date_beurteilung->format('Y-m-d');
        $date_vortrag_db = $date_vortrag?->format('Y-m-d');
        # directly confirm grade if examiner equals grade reporter
        if ($userdata['username'] == $thesis['pruefer_1']) {
            $who_confirmed = 1;
        } elseif ((!empty($thesis['pruefer_2']) and $userdata['username'] == $thesis['pruefer_2'])) {
            $who_confirmed = 2;
        } else {
            $who_confirmed = 0;
        }
        $set_status = '';
        if (empty($thesis['pruefer_2']) && $userdata['username'] == $thesis['pruefer_1']) {
            $set_status = 'status=3,';
        }

        $change_str_pres = $this->graded_presentation[$thesis['type']] ? " (presentation " . $request['db']['grade_presentation'] . ")" : "";
        $change_str_submit = ";grade " . $request['db']['grade'] . $change_str_pres . " entered by " . $userdata['username'] . " on " . $time . " from " . $ip;
        $handed_in_value = ($request['post']['thesis_handed_in']) ? 1 : 2;
        $this->model->reportGrade(
            $thesis['id'],
            $request['db']['title_de'],
            $request['db']['title_en'],
            $request['db']['grade'],
            $grade_presentation,
            $set_status,
            $date_abgabe_db,
            $date_vortrag_db,
            $date_beurteilung->format('Y-m-d'),
            $request['db']['language_thesis'],
            (string)$handed_in_value,
            $change_str_submit,
            (string)$who_confirmed
        );

    }

    /**
     * Handles the logic for moving a graded thesis to the Lehrdeputat system.
     *
     * @param array{
     *     id: int,
     *     date_abgabe: string,
     *     grade?: float|int|null,
     *     grade_tumonline?: float|int|null,
     *     grade_presentation?: float|int|null,
     *     grade_presentation_tumonline?: float|int|null,
     *     pruefer_1?: string,
     *     pruefer_2?: string,
     *     type?: int
     * } $thesis The thesis data array.
     *
     * @return void
     * @throws \Exception
     */

    private function handleMoveThesisToLD(array $thesis): void
    {
        global $request;
        if (empty($thesis['grade']) and empty($thesis['grade_tumonline'])) {
            $_SESSION['error'] = vars('deputat_only_for_graded');
            redirect($this->url_lang . $this->file_url . 'Note-melden/' . $thesis['id']);
        }
        $date_abgabe = new DateTime($thesis['date_abgabe']);
        $sem = $this->model->getLDroundForThesis($date_abgabe->format('Y-m-d'));
        if (!is_array($sem) || !isset($sem['id'])) {
            $_SESSION['info'] = vars('info_deputatsmeldung');
            redirect($this->url_lang . $this->file_url . 'Note-melden/' . $thesis['id']);
            return;
        }
        $ld_user = $this->model->getLDusersByRound($sem['id']);
        $check_submission = $this->model->getLDsubmittedByRound($sem['id']);
        if (!$ld_user or $check_submission) {
            $_SESSION['info'] = vars('info_deputatsmeldung');
            redirect($this->url_lang . $this->file_url . 'Note-melden/' . $thesis['id']);
            return;
        }
        $ld_user_dropdown = [];
        foreach ($ld_user as $user) {
            $ld_user_dropdown[$user['id']] = $user['lastname'] . ', ' . $user['firstname'];
        }
        if (!isset($thesis['type'])) {
            $_SESSION['error'] = vars('thesis_type_missing');
            redirect($this->url_lang . $this->file_url . 'Note-melden/' . $thesis['id']);
            return;
        }
        $ldtype_details = $this->model->getLDcategoryByLAstudiengangId($thesis['type']);
        if (!is_array($ldtype_details)) {
            $_SESSION['error'] = vars('category_not_found');
            redirect($this->url_lang . $this->file_url . 'Note-melden/' . $thesis['id']);
            return;
        }
        $form = $this->view->renderFormTransportThesisToLD($thesis, $sem['name'], $ldtype_details['art'], $ldtype_details['faktor'], $ld_user_dropdown);
        if ($form->isFilled()) {
            $this->model->insertThesisToLDarbeiten($request['db']['lehrverpflichteter'], $sem['id'], $thesis, $ldtype_details['id']);
            $_SESSION['info'] = vars('info_deputatrep');
            $_SESSION['success'] = vars('success_graderep');
            redirect($this->url_lang . $this->file_url . 'Note-melden/' . $thesis['id']);
        }
    }

    /**
     * @throws Exception
     */
    public function GradeManagement(): void
    {
        global $request, $userdata, $time, $ip, $url_ftp;
        require_once($url_ftp . 'entities/thesis.php');
        $thesis_db = $this->model->getThesisForConfirmGrade($request['db']['confirm_grade']);
        if (!$thesis_db) {
            $_SESSION['error'] = vars('grading_not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }
        $which_examiner_am_i = null;
        if ($thesis_db['pruefer_1'] == $userdata['username']) {
            $which_examiner_am_i = 1;
        } elseif ($thesis_db['pruefer_2'] == $userdata['username']) {
            $which_examiner_am_i = 2;
        } else {
            $_SESSION['error'] = vars('grading_not_found');
            redirect($this->url_lang . $this->file_url);
            return;
        }
        if (((int)$thesis_db['grade_confirmed']) == $which_examiner_am_i) {
            $_SESSION['error'] = vars('grade_already_confirmed');
            redirect($this->url_lang . $this->file_url);
        }
        $thesis = new Thesis($thesis_db);
        if (isset($request['get']['change_grade'])) {
            $grade_list = fetchGradeList($this->model->getDb(), $this->abschluss_type_id[$thesis_db['type']]);
            $form = $this->view->renderChangeGradeForm($this->ab_type_def, $thesis_db, $thesis, $this->study_type, $this->graded_presentation, $request['db']['confirm_grade'], $grade_list);
            if ($form->isFilled()) {
                $graded_pres_addon = $this->graded_presentation[$thesis_db['type']] ? '&grade_presentation=' . $request['db']['new_grade_presentation'] : '';
                redirect($this->url_lang . $this->file_url . '?confirm_grade=' . $request['db']['confirm_grade'] . '&grade=' . $request['db']['new_grade'] . $graded_pres_addon . '&title_de=' . $request['db']['title_de'] . '&title_en=' . $request['db']['title_en']);
            }
        } else {
            $existing_grade = ($thesis_db['grade'] > 0) ? $thesis_db['grade'] : $thesis_db['grade_tumonline'];
            $existing_grade_presentation = ($thesis_db['grade_presentation'] > 0) ? $thesis_db['grade_presentation'] : $thesis_db['grade_presentation_tumonline'];
            $new_grade = $request['db']['grade'] ?? (($thesis_db['grade'] > 0) ? $thesis_db['grade'] : $thesis_db['grade_tumonline']);

            $grade_changed = ($new_grade != $existing_grade);
            $new_grade_presentation = 0;
            $grade_presentation_changed = false;
            if ($this->graded_presentation[$thesis_db['type']]) {
                $new_grade_presentation = $request['db']['grade_presentation'] ?? (($thesis_db['grade_presentation'] > 0) ? $thesis_db['grade_presentation'] : $thesis_db['grade_presentation_tumonline']);
                $grade_presentation_changed = ($new_grade_presentation != $existing_grade_presentation);
            }

            // Track changes for title_de and title_en
            $new_title_de = $request['db']['title_de'] ?? $thesis_db['title_de'];
            $new_title_en = $request['db']['title_en'] ?? $thesis_db['title_en'];
            $title_de_changed = ($new_title_de != $thesis_db['title_de']);
            $title_en_changed = ($new_title_en != $thesis_db['title_en']);

            $is_last_validation_needed = false;
            if (empty($thesis_db['pruefer_2'])) {
                $is_last_validation_needed = true;
            } elseif ($which_examiner_am_i == 1 and !$grade_changed and !$grade_presentation_changed and !$title_de_changed and !$title_en_changed and ($thesis_db['grade_confirmed'] == 2)) {
                $is_last_validation_needed = true;
            } elseif ($which_examiner_am_i == 2 and !$grade_changed and !$grade_presentation_changed and !$title_de_changed and !$title_en_changed and ($thesis_db['grade_confirmed'] == 1)) {
                $is_last_validation_needed = true;
            }

            $confirmGradeForm = $this->view->renderConfirmGradeMenu(
                $request['get']['confirm_grade'],
                $thesis,
                $thesis_db,
                $grade_changed,
                $grade_presentation_changed,
                $title_de_changed,
                $title_en_changed,
                $new_grade,
                $this->graded_presentation,
                $new_grade_presentation,
                $new_title_de,
                $new_title_en
            );

            if ($confirmGradeForm->isFilled()) {
                if ($grade_changed || $grade_presentation_changed || $title_de_changed || $title_en_changed) {
                    $grade_column = "";
                    $grade_presentation_column = "";

                    if ($thesis_db['grade'] > 0) {
                        $grade_column = "grade=";
                        $grade_presentation_column = ", grade_presentation=";
                    } else {
                        $grade_column = "grade_tumonline=";
                        $grade_presentation_column = ", grade_presentation_tumonline=";
                    }
                    //$grade_presentation_value = $this->graded_presentation[$thesis_db['type']] ? $new_grade_presentation : null;
                    $grade_presentation_query = $this->graded_presentation[$thesis_db['type']] ? $grade_presentation_column . $new_grade_presentation : '';
                    $this->model->updateThesisGrade(
                        $request['get']['confirm_grade'],
                        $grade_column,
                        $new_grade,
                        $new_title_en,
                        $new_title_de,
                        $grade_presentation_query
                    );
                    $thesis->logAction('grade_changed');

                    $thesis_db = $this->model->getThesisForConfirmGrade($request['get']['confirm_grade']);
                    if (!is_array($thesis_db)) {
                        $_SESSION['error'] = vars('grading_not_found');
                        redirect($this->url_lang . $this->file_url);
                        return;
                    }
                    $thesis = new Thesis($thesis_db);
                }
                $change_str_pres = $this->graded_presentation[$thesis_db['type']] ? " (presentation " . $new_grade_presentation . ")" : "";
                $ab_type_def = $this->ab_type_def; // for email scope
                $study_type = $this->study_type;
                $graded_presentation = $this->graded_presentation;
                if ($is_last_validation_needed) {
                    $change_str_submit = ";grade " . $new_grade . $change_str_pres . " finally confirmed by " . $userdata['username'] . " on " . $time . " from " . $ip;
                    $this->model->finalizeThesisGrade($which_examiner_am_i, $change_str_submit, $request['db']['confirm_grade']);
                    if (empty($thesis_db['pruefer_2'])) {
                        $thesis->logAction('thesis_grade_confirmed');
                    } else {
                        ($which_examiner_am_i == 1) ? $thesis->logAction('thesis_grade_confirmed_1') : $thesis->logAction('thesis_grade_confirmed_2');

                    }
                    # MAIL STUDENT - 14-2-24 - Mails to both parties combined
                    $msg = require($url_ftp . 'content/abschlussarbeit_note_bestaetigt_betreuer+pruefer+student.php');
                    $msg_title = 'Abschlussarbeit wurde bewertet / Thesis has been graded: ' . $thesis_db['firstname'] . ' ' . $thesis_db['lastname'];
                    $mail = new MyMailer($msg, $msg_title, $thesis_db['student_mail']);

                    $mailSuccess = $mail->sendMyMail();
                    if (!$mailSuccess) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                    } else {
                        $_SESSION['success'] = vars('mail_sent');
                    }

                    $thesis_content = new Thesis($thesis_db);
                    # MAIL EXAMINATION OFFICE
                    $msg2 = require($url_ftp . 'content/thesis_note_confirmed_examination-office.php');
                    $new_msg_title2 = 'Abschlussarbeit wurde bewertet / Thesis has been graded: ' . $thesis_db['firstname'] . ' ' . $thesis_db['lastname'];
                    $msg_recipient = $this->ansprechpartner_mail[$thesis_db['type']];
                    $mail2 = new MyMailer($msg2, $new_msg_title2, $msg_recipient);
                    $mailSuccess2 = $mail2->sendMyMail();
                    if (!$mailSuccess2) {
                        $_SESSION['error'] = MyMailer::$errorqueue;
                    } else {
                        $_SESSION['success'] = vars('mail_sent');
                    }
                } else {
                    $change_str_confirmed = ";grade " . $new_grade . $change_str_pres . " confirmed by " . $userdata['username'] . " on " . $time . " from " . $ip;
                    $this->model->updateWhoConfirmThesisGrade($which_examiner_am_i, $change_str_confirmed, $request['db']['confirm_grade']);
                    if (empty($thesis_db['pruefer_2'])) {
                        $thesis->logAction('thesis_grade_confirmed');
                    } else {
                        ($which_examiner_am_i == 1) ? $thesis->logAction('thesis_grade_confirmed_1') : $thesis->logAction('thesis_grade_confirmed_2');

                    }

                    if ($grade_changed) {
                        $msg = require($url_ftp . 'content/abschlussarbeit_note_teil_bestaetigt_betreuer+pruefer.php');
                        $msg_title = 'Neue Note für Abschlussarbeit/New Grade for thesis:' . $thesis_db['firstname'] . ' ' . $thesis_db['lastname'];
                        //If the grade changed, notify the examiner who has not confirmed
                        if ($which_examiner_am_i == 2) {
                            $mail = new MyMailer($msg, $msg_title, $thesis_db['pruefer_1'] . '@mytum.de');
                            $mail->addCC($thesis_db['pruefer_2'] . '@mytum.de');
                        } else {
                            $mail = new MyMailer($msg, $msg_title, $thesis_db['pruefer_2'] . '@mytum.de');
                            $mail->addCC($thesis_db['pruefer_1'] . '@mytum.de');
                        }
                        $mailSuccess = $mail->sendMyMail();
                        if (!$mailSuccess) {
                            $_SESSION['error'] = MyMailer::$errorqueue;
                        } else {
                            $_SESSION['success'] = vars('mail_sent');
                        }
                    }
                }
                $_SESSION['success'] = !empty($_SESSION['success']) ? $_SESSION['success'] . '<br />' . vars('thesis_grade_confirmed') : vars('thesis_grade_confirmed');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    public function rejectGrade(): void
    {
        global $request;
        // Fetch the necessary data from the database
        $thesis = $this->model->getThesisForRejectingGrade($request['db']['reject_grade']);
        if (!$thesis) {
            $_SESSION['error'] = vars('thesis_not_found');
            redirect($this->url_lang . $this->file_url . 'Note-melden/' . $request['get']['reject_grade']);
        } else {
            $thesis_log = new Thesis($thesis);

            if (isset($request['get']['confirm_reject'])) {
                //$new_status = 0;
                if ($thesis['thesis_upload']) {
                    // Thesis uploaded: move from -3 to -4
                    $new_status = -4;
                } else {
                    // Thesis not uploaded: move from -3 to 2
                    $new_status = 2;
                }
                $this->model->rejectThesis($request['db']['reject_grade']);
                $thesis_log->logAction('grade_rejected');
                $_SESSION['success'] = vars('grade_rejected_success');
                // Redirect to the main page
                redirect($this->url_lang . $this->file_url . '?status=' . $new_status);
            }
            $this->view->renderRejectThesisConfirmation($request['db']['reject_grade']);
        }
    }

    /**
     * @throws Exception
     * @throws \Exception
     */
    public function reminder(): void
    {
        global $request, $url_ftp;
        $ab = $this->model->getThesisById($request['db']['reminder']);
        if (!$ab) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            $date_beginn_DT = new DateTime($ab['date_beginn']);
            $date_due_DT = new DateTime($ab['date_end']);
            $reminderForm = $this->view->renderReminderForm($request['db']['reminder'], $ab['lastname'], $ab['firstname'], $ab['title_temp']);
            if ($reminderForm->isFilled()) {
                #send reminder to student
                $ab_type_def = $this->ab_type_def; // for email content scope
                $study_type = $this->study_type;
                $msg = require $url_ftp . 'content/reminder_student.php';
                $new_msg_title = 'Please confirm - ' . $this->ab_type_def[$ab['type']] . ' registration in ' . $this->study_type[$ab['type']] . ' for ' . $ab['firstname'] . ' ' . $ab['lastname'];

                $mail = new MyMailer($msg, $new_msg_title, $ab['student_mail']);
                $mailSuccess = $mail->sendMyMail();
                if (!$mailSuccess) {
                    $_SESSION['error'] = MyMailer::$errorqueue;
                }
                $_SESSION['success'] = vars('mail_sent');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    public function downloadThesis(): void
    {
        global $request, $config;
        $file = $this->model->getThesisById($request['db']['download_thesis']);
        if (!$file) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            $filename = $config['thesis_dir'] . $request['db']['download_thesis'] . '/' . $file['uploaded_file'];
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=" . $file['firstname'] . '_' . $file['lastname'] . '_' . vars('thesis') . '.pdf');
            header("Content-Type: application/pdf");
            readfile($filename);
        }
    }

    /**
     * @throws DateMalformedStringException
     */
    public function chairView(): void
    {
        global $request, $userdata, $date_today;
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
        $display_only_thesis_supervisor_examinor = isset($request['sess']['display_only_thesis_supervisor_examinor']) && $request['sess']['display_only_thesis_supervisor_examinor'];
        if (isset($request['get']['display_only_thesis_supervisor_examinor'])) {
            if ($request['get']['display_only_thesis_supervisor_examinor'] == 'true') {
                $display_only_thesis_supervisor_examinor = true;
                $_SESSION['display_only_thesis_supervisor_examinor'] = true;
            } else {
                $display_only_thesis_supervisor_examinor = false;
                $_SESSION['display_only_thesis_supervisor_examinor'] = false;
            }
        }
        $show_options = ["ongoing", "pending", "finished"];
        $show = (isset($request['sess']['show']) and in_array($request['sess']['show'], $show_options)) ? $request['sess']['show'] : 'ongoing';
        if (isset($request['get']['show']) and in_array($request['get']['show'], $show_options)) {
            $show = $request['get']['show'];
            $_SESSION['show'] = $request['get']['show'];
        }
        $show = ThesisOverviewStatus::from($show);

        $this->view->setStudyTypeSelect($this->study_type_select);

        if ($show == ThesisOverviewStatus::Ongoing) {
            $ongoingTheses = $this->model->getThesesByOverview(ThesisOverviewStatus::Ongoing, $display_own, display_only_thesis_supervisor_examinor:$display_only_thesis_supervisor_examinor);
            $this->view->renderOngoing(
                $display_own,
                $display_only_thesis_supervisor_examinor,
                $show,
                $ongoingTheses,
                $this->zulassung_required,
                $this->meldung_required,
                $this->questionnaire_required,
                $this->ab_central_upload,
                $this->expose_required,
                $this->ab_type_duration,
                $this->ab_duration_unit
            );
        }
        if ($show == ThesisOverviewStatus::Pending) {
            $pendingThesesUserChair = $this->model->getThesesByOverview(ThesisOverviewStatus::Pending, $display_own, display_only_thesis_supervisor_examinor:$display_only_thesis_supervisor_examinor);
            $pendingThesesNotUserChair = $this->model->getThesesByOverview(ThesisOverviewStatus::Pending, $display_own, false, display_only_thesis_supervisor_examinor:$display_only_thesis_supervisor_examinor);
            $this->view->renderPending($display_own, $show, $pendingThesesUserChair, $pendingThesesNotUserChair, display_only_thesis_supervisor_examinor:$display_only_thesis_supervisor_examinor);
        }
        if ($show == ThesisOverviewStatus::Finished) {
            $req_sem = $this->model->getDb()->query("SELECT * FROM semester WHERE startdate<'" . $date_today . "' ORDER BY enddate DESC LIMIT 6");
            $sem = [];
            if ($req_sem instanceof mysqli_result) {
                while ($semtmp = $req_sem->fetch_assoc()) {
                    $sem[(int)$semtmp['semesterid']] = (string)$semtmp['title'];
                }
            }
            $default_sem = !empty($sem) ? max(array_keys($sem)) : '';
            $selected_sem = (isset($request['sess']['s']) and array_key_exists($request['sess']['s'], $sem)) ? $request['sess']['s'] : $default_sem;
            //$selected_sem = (isset($request['sess']['s']) and array_key_exists($request['sess']['s'], $sem)) ? $request['sess']['s'] : max(array_keys($sem));
            if (isset($request['get']['s']) and array_key_exists($request['get']['s'], $sem)) {
                $selected_sem = $request['get']['s'];
                $_SESSION['s'] = $request['get']['s'];
            }
            $selected_sem = (int)$selected_sem;
            $thesesMTK_deputat = [];
            $result = $this->model->getDb()->query("SELECT a.matrikel FROM lehrdeputat__arbeiten a JOIN lehrdeputat__round r ON a.round_id = r.id WHERE a.active AND a.lehrstuhl_id = '" . $userdata['org'] . "' AND r.semesterid = '" . $selected_sem . "'");
            if ($result instanceof mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $thesesMTK_deputat[] = (string)$row['matrikel'];
                }
            }
            $finishedTheses = $this->model->getThesesByOverview(ThesisOverviewStatus::Finished, $display_own, selected_sem: $selected_sem, display_only_thesis_supervisor_examinor:$display_only_thesis_supervisor_examinor);
            $this->view->renderFinished($sem, $selected_sem, $finishedTheses, $thesesMTK_deputat, $display_own, display_only_thesis_supervisor_examinor:$display_only_thesis_supervisor_examinor);
        }
    }

    /**
     * @throws DateMalformedStringException
     * @throws Exception
     */
    public function thesisExtension(): void
    {
        global $request, $url_ftp;
        $req = $this->model->getThesesChair();
        if (!($req instanceof mysqli_result) || $req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            require_once($url_ftp . 'entities/thesis.php');
            $data = $req->fetch_assoc();
            if (!is_array($data)) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
                return;
            }
            $thesis = new Thesis($data);
            $form = new PolyForm();
            $this->view->renderExtension($form, $data, $this->ab_type_duration, $this->ab_duration_unit);
            if ($form->isFilled()) {
                $this->model->updateExtensionChair();
                $thesis->logAction('extension_requested');
                #send mail to dekanat
                $student_url = getStudentTUMOnlineURLViaThesis($data['matrikel'], $data['id']);
                $msg = require($url_ftp . 'content/abschlussarbeit_antrag_verlaengerung_dekanat.php');
                $msg_title = $this->study_type_select[$data['type']] . ' Antrag auf Verlängerung der Bearbeitungszeit für ' . $data['lastname'] . ', ' . $data['firstname'];
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $this->extension_mail[$data['type']]);

                #send mail to student
                $student_url = $data['matrikel']; // change it back to matrikel without link when sending to student
                $msg = require $url_ftp . 'content/abschlussarbeit_antrag_verlaengerung_betreuer.php';
                $msg_title = $this->study_type_select[$data['type']] . ' Antrag auf Verlängerung der Bearbeitungszeit für ' . $data['lastname'] . ', ' . $data['firstname'];
                $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $data['student_mail']);

                if (!$mailSuccess) {
                    unset($request['post']['apply']);
                }

                $_SESSION['success'] = vars('success_extension');
                redirect($this->url_lang . $this->file_url);
            }
        }
    }

    /**
     * @throws DateMalformedStringException
     * @throws Exception
     */
    public function thesisExtensionOther(): void
    {
        //global $request, $userdata, $url_lang, $url_ftp;
        global $request, $userdata, $url_lang, $ab_type_duration, $ab_duration_unit, $ab_type_def, $study_type, $url_ftp;
        $req = $this->model->getThesesOther();
        if (!($req instanceof mysqli_result) || $req->num_rows != 1) {
            $_SESSION['error'] = vars('not_found');
            redirect($this->url_lang . $this->file_url);
        } else {
            $ab = $req->fetch_assoc();
            if (!is_array($ab)) {
                $_SESSION['error'] = vars('not_found');
                redirect($this->url_lang . $this->file_url);
                return;
            }
            require_once($url_ftp . 'entities/thesis.php');
            $thesis = new Thesis($ab);

            if (!is_null($ab['verlaengerung_comment'])) {
                $_SESSION['error'] = vars('comment_exists');
                redirect($this->url_lang . $this->file_url);
            } else {
                $form = new PolyForm();
                $this->view->renderExtensionOther($form, $ab, $this->ab_type_duration, $this->ab_duration_unit);
                if ($form->isFilled()) {
                    $this->model->updateExtensionOther();
                    $thesis->logAction('comment_on_extension');

                    #send mail to dekanat
                    $msg = require($url_ftp . 'content/thesis_application_comment_supervisor.php');
                    $msg_title = $this->study_type_select[$ab['type']] . ' Lehrstuhl-Kommentar zu Verlängerungsantrag der Bearbeitungszeit für ' . $ab['lastname'] . ', ' . $ab['firstname'];
                    $mailSuccess = MyMailer::simpleSendMail($msg, $msg_title, $this->extension_mail[$ab['type']]);

                    if (!$mailSuccess) {
                        unset($request['post']['apply']);
                    }

                    $_SESSION['success'] = vars('comment_sent');
                    redirect($this->url_lang . $this->file_url);
                }
            }
        }
    }

    public function setUpGlobals(mysqli_result $studiesObj): void
    {
        $this->study_type_select[0] = vars('preselect_option');
        //        while ($study_tmp = $studiesObj->fetch_assoc()) {
        //            $this->abschluss_type_id[$study_tmp['id']] = $study_tmp['type'];
        //            $addon_erasmus = $study_tmp['abschlussid'] == 98 ? ' (Exchange)' : '';
        //            $this->study_type_select[(int)$study_tmp['id']] = $this->ab_type[$study_tmp['type']] . $addon_erasmus . ' ' . $study_tmp['name'];
        //            $this->study_type[$study_tmp['id']] = $study_tmp['name'];
        //            $study_type_contact[$study_tmp['id']] = $study_tmp['anschrift'];
        //            $this->study_program_id[$study_tmp['id']] = $study_tmp['studiengangid'];
        //            $this->ab_type_def[$study_tmp['id']] = $this->ab_type[$study_tmp['type']] . $addon_erasmus;
        //            $this->ab_type_duration[$study_tmp['id']] = $study_tmp['type_duration'];
        //            $this->ab_central_upload[$study_tmp['id']] = $study_tmp['central_upload'];
        //            $this->ab_duration_unit[$study_tmp['id']] = $study_tmp['duration_unit'];
        //            $this->meldung_required[$study_tmp['id']] = $study_tmp['meldung'] == 1;
        //            $this->zulassung_required[$study_tmp['id']] = $study_tmp['zulassung'] == 1;
        //            $this->questionnaire_required[$study_tmp['id']] = $study_tmp['questionnaire'] == 1;
        //            $this->expose_required[$study_tmp['id']] = $study_tmp['mandatory_expose'] == 1;
        //            $this->presentation_req[$study_tmp['id']] = $study_tmp['presentation_req'] == 1;
        //            $this->graded_presentation[$study_tmp['id']] = $study_tmp['graded_presentation'] == 1;
        //            $this->double_title[$study_tmp['id']] = $study_tmp['double_title'] == 1;
        //            $this->sperrvermerk[$study_tmp['id']] = $study_tmp['sperrvermerk'] == 1;
        //            $this->initial_language[$study_tmp['id']] = $study_tmp['initial_language'] == 1;
        //            $this->two_examiners[$study_tmp['id']] = $study_tmp['two_examiners'];
        //            $this->ansprechpartner_mail[$study_tmp['id']] = $study_tmp['ansprechpartner_mail'];
        //            $this->extension_mail[$study_tmp['id']] = $study_tmp['extension_mail'];
        //            $this->ab_tumonline_ref[$study_tmp['kennzahl']][$study_tmp['abschlussid']][] = $study_tmp['id'];
        //        }
        while ($study_tmp = $studiesObj->fetch_assoc()) {
            $id = (int)$study_tmp['id'];
            $this->abschluss_type_id[(string)$study_tmp['id']] = (int)$study_tmp['type'];
            $addon_erasmus = (int)$study_tmp['abschlussid'] === 98 ? ' (Exchange)' : '';
            $this->study_type_select[$id] = $this->ab_type[(int)$study_tmp['type']] . $addon_erasmus . ' ' . (string)$study_tmp['name'];
            $this->study_type[$id] = (string)$study_tmp['name'];
            $study_type_contact[$id] = (string)$study_tmp['anschrift'];
            $this->study_program_id[$id] = (int)$study_tmp['studiengangid'];
            $this->ab_type_def[$id] = $this->ab_type[(int)$study_tmp['type']] . $addon_erasmus;
            $this->ab_type_duration[$id] = (int)$study_tmp['type_duration'];
            $this->ab_central_upload[$id] = (int)$study_tmp['central_upload'] === 1;
            $this->ab_duration_unit[$id] = (string)$study_tmp['duration_unit'];
            $this->meldung_required[$id] = (int)$study_tmp['meldung'] === 1;
            $this->zulassung_required[$id] = (int)$study_tmp['zulassung'] === 1;
            // --- AoL Annotation --- 1156
            // This property is populated from the database and determines whether a questionnaire is mandatory for a given thesis type.
            // It is a key piece of configuration for the AoL system.
            $this->questionnaire_required[$id] = (int)$study_tmp['questionnaire'] === 1;
            $this->expose_required[$id] = (int)$study_tmp['mandatory_expose'] === 1;
            $this->presentation_req[$id] = (int)$study_tmp['presentation_req'] === 1;
            $this->graded_presentation[$id] = (int)$study_tmp['graded_presentation'] === 1;
            $this->double_title[$id] = (int)$study_tmp['double_title'] === 1;
            $this->sperrvermerk[$id] = (int)$study_tmp['sperrvermerk'] === 1;
            $this->initial_language[$id] = (int)$study_tmp['initial_language'] === 1;
            $this->two_examiners[$id] = (int)$study_tmp['two_examiners'];
            $this->ansprechpartner_mail[$id] = (string)$study_tmp['ansprechpartner_mail'];
            $this->extension_mail[$id] = (string)$study_tmp['extension_mail'];
            $this->ab_tumonline_ref[(int)$study_tmp['kennzahl']][(int)$study_tmp['abschlussid']][] = $id;
        }
    }

    /**
     * @param string $url_lang
     * @param string $file_url
     * @param array<string, mixed> $student_found
     * @param array<int, int> $study_program_id
     * @param array<int, array<int, array<int>>> $ab_tumonline_ref
     * @return array{student_current_studies_array: array<int, int>, student_current_studies_string: string}|bool|int
     */
    public function checkStudentCurrentStudies(String $url_lang, String $file_url, array $student_found, array $study_program_id, array $ab_tumonline_ref): array|bool|int
    {
        $student_current_studies = [];
        $student_current_studies_string = '';
        if ($student_found['studies']['count'] > 0) {
            for ($i = 0; $i < $student_found['studies']['count']; $i++) {
                $this_study = explode('$', (string)$student_found['studies'][$i]);
                $this_studiengang = explode('!', $this_study[2]);
                if ($this_study[4] == '0000-00-00' and isset($ab_tumonline_ref[(int)$this_studiengang[2]][(int)$this_study[0]])) {
                    foreach ($ab_tumonline_ref[(int)$this_studiengang[2]][(int)$this_study[0]] as $item) {
                        $student_current_studies[] = $item;
                        $student_current_studies_string = empty($student_current_studies_string) ? (string)$study_program_id[$item] : $student_current_studies_string . ',' . (string)$study_program_id[$item];
                        //$student_current_studies_string = empty($student_current_studies_string) ? $study_program_id[$item] : $student_current_studies_string . ',' . $study_program_id[$item];
                    }
                }
            }
        }
        if (count($student_current_studies) < 1) {
            $this->view->sessionRedirect($url_lang, $file_url, 'error', vars('student_found_no_ab'));
        } else {
            return [
                'student_current_studies_array' => $student_current_studies,
                'student_current_studies_string' => $student_current_studies_string
            ];
        }
        return 0;
    }

    /**
     * Sends confirmation emails after thesis registration.
     *
     * @param array{
     *     db: array{
     *         type: int,
     *         pruefer_1?: string,
     *         pruefer_2?: string
     *     },
     *     post?: array{ apply?: mixed },
     *     sess?: array{ error?: string }
     * } $request
     * @param array{ username: string } $userdata
     * @param array<int, string> $ab_type_def
     * @param array<int, string> $study_type
     * @param array<int, string> $study_type_select
     * @param array<string, mixed> $student_found
     * @param array<string, mixed> $supervisor_data
     * @param array<string, mixed> $supervisor_data_2
     * @param int $log_data_id
     * @param string $url_lang
     * @param string $file_url
     * @param array<int, string> $ab_lang
     * @param string $date_beginn
     * @param string $date_end
     * @param bool|int $external_uni
     * @param ?string $request_pruefer_2
     * @param bool|int $cooperative
     * @param string $log_data_comp_sup_name
     * @param string $log_data_comp_sup_mail
     * @param string $log_data_ext_sup_mail
     *
     * @return void
     * @throws Exception
     */
    public function sendEmailsAfterThesisRegistered(
        array $request,
        array $userdata,
        array $ab_type_def,
        array $study_type,
        array $study_type_select,
        array $student_found,
        array $supervisor_data,
        array $supervisor_data_2,
        int $log_data_id,
        string $url_lang,
        string $file_url,
        array $ab_lang,
        string $date_beginn,            // or DateTime if parsed already
        string $date_end,               // or DateTime if parsed already
        bool|int $external_uni,         // depending on your source data (likely int 0/1)
        ?string $request_pruefer_2,     // can be null
        bool|int $cooperative,          // likely 0/1
        string $log_data_comp_sup_name,
        string $log_data_comp_sup_mail,
        string $log_data_ext_sup_mail
    ): void {
        global $url_ftp;
        if ($this->meldung_required[$request['db']['type']]) {
            $msg = require $url_ftp.'content/abschlussarbeit_meldung_student.php';
            $new_msg_title = ' Please Confirm - ' . $ab_type_def[$request['db']['type']] . ' Registration in ' . $study_type[$request['db']['type']] . ' for ' . $student_found['firstname'] . ' ' . $student_found['lastname'];
            $msg_title = 'Bitte bestätigen! Meldung einer ' . $study_type_select[$request['db']['type']] . ' für ' . $student_found['lastname'] . ', ' . $student_found['firstname'];

            $mailSuccess = MyMailer::simpleSendMail($msg, $new_msg_title, $student_found['mail']);
            if (!$mailSuccess) {
                unset($request['post']['apply']);
            }
        }
        $student_url = getStudentTUMOnlineURLViaThesis($student_found['matrikel'], $log_data_id);
        #send mail to supervisors
        $msg2 = require $url_ftp.'content/thesis_announcement_supervisor.php';
        $new_msg_title2 = 'Anmeldung einer Abschlussarbeit mit Ihnen als Betreuer und/oder Prüfer / Registration of a thesis with you as supervisor and/or examiner';

        //$mail2 = new MyMailer($msg2, $new_msg_title2, $request['db']['pruefer_1']);
        $mail2 = new MyMailer($msg2, $new_msg_title2, $request['db']['pruefer_1'] ?? null);
        if (isset($supervisor_data['id'])) {
            $mail2->AddCC($supervisor_data['id'] . '@mytum.de');
        } else {
            $mail2->AddCC($userdata['username'] . '@mytum.de');
        }
        if (isset($supervisor_data_2['id'])) {
            $mail2->AddCC($supervisor_data_2['id'] . '@mytum.de');
        }
        if (isset($supervisor_data_2['id'])) {
            $mail2->AddCC($supervisor_data_2['id'] . '@mytum.de');
        }
        // Meldung Examiner Mail
        if (isset($request['db']['pruefer_1'])) {
            $mail2->AddCC($request['db']['pruefer_1'] . '@mytum.de');
        }
        if (isset($request['db']['pruefer_2'])) {
            $mail2->AddCC($request['db']['pruefer_2'] . '@mytum.de');
        }

        if (!$mail2->sendMyMail()) {
            $request['sess']['error'] = MyMailer::$errorqueue;
            unset($request['post']['apply']);
        }
    }
}
