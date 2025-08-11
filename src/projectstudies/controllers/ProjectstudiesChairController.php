<?php

namespace koinon\projectstudies\controllers;

use DateMalformedStringException;
use DateTime;
use Exception;
use koinon\models\common\cooperation\CompanyCooperation;
use koinon\models\common\cooperation\CompanyOperate;
use koinon\models\common\cooperation\CompanyType;
use koinon\models\common\cooperation\UniversityCooperation;
use koinon\models\common\duration\Duration;
use koinon\models\common\duration\DurationUnit;
use koinon\models\common\grade\Grade;
use koinon\models\common\Language;
use koinon\models\common\Location;
use koinon\models\common\Semester;
use koinon\models\common\user\Organization;
use koinon\projectstudies\mails\ProjectstudyGradeChangedMail;
use koinon\projectstudies\mails\ProjectstudyGradeConfirmationRequiredMail;
use koinon\projectstudies\mails\ProjectstudyRegistrationPersonsMail;
use koinon\projectstudies\mails\ProjectstudyRegistrationSchoolOfficeMail;
use koinon\projectstudies\mails\ProjectstudyRegistrationStudentMail;
use koinon\projectstudies\mails\ProjectstudyStudentReminderMail;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyExposeRequirement;
use koinon\projectstudies\models\ProjectstudyGradeConfirmationStatus;
use koinon\projectstudies\models\ProjectstudyStatus;
use koinon\projectstudies\models\ProjectstudyStudent;
use koinon\projectstudies\views\chair\ProjectstudiesChairInfo;
use koinon\projectstudies\views\chair\ProjectstudiesChairOverview;
use koinon\projectstudies\views\chair\ProjectstudiesChairOverviewMode;
use koinon\projectstudies\views\chair\ProjectstudyAddNewView;
use koinon\projectstudies\views\chair\ProjectstudyChairEditView;
use koinon\projectstudies\views\chair\ProjectstudyDeleteView;
use koinon\projectstudies\views\chair\ProjectstudyExposeConfirmationView;
use koinon\projectstudies\views\chair\ProjectstudyGradingView;
use koinon\projectstudies\views\chair\ProjectstudyQuestionnaireView;
use koinon\projectstudies\views\chair\ProjectstudyRemoveStudentView;
use koinon\projectstudies\views\chair\ProjectstudySendReminderView;
use PolyForm;

class ProjectstudiesChairController
{
    public function index(string $action): void
    {
        global $base_url, $request;

        match ($action) {
            'info' => $this->info(),
            'overview' => $this->overview(),
            'edit' => $this->edit($request['db']['projectstudy_id']),
            'remove-student' => $this->remove_student($request['db']['projectstudy_id'], $request['db']['student_id']),
            'reminder' => $this->send_reminder($request['db']['projectstudy_id']),
            'add_new' => $this->add_new(),
            'update_due_date' => $this->updateDueDate(
                $request['db']['date'],
                $request['db']['locations'],
                $request['db']['unit'],
                $request['db']['value']
            ),
            'delete' => $this->delete($request['db']['projectstudy_id']),
            'questionnaire' => $this->questionnaire($request['db']['projectstudy_id']),
            'report_grade' => $this->report_grade($request['db']['projectstudy_id']),
            'download' => $this->download($request['db']['projectstudy_id']),
            'expose' => $this->expose($request['db']['projectstudy_id']),
            'download_expose' => $this->download_expose($request['db']['projectstudy_id']),
            default => redirect($base_url),
        };
    }

    private function info(): void
    {
        global $filename, $dir, $file_url;
        $filename = 'lehre_projectstudies_info';
        $dir = 'project_studies';
        $file_url = 'Projectstudies/Info';
        ProjectstudiesChairInfo::render();
    }

    private function overview(): void
    {
        global $request, $userdata;
        $display_own = false;
        if (isset($request['get']['display_own'])) {
            $display_own = $request['get']['display_own'] == 'true';
            $_SESSION['display_own'] = $display_own;
        }

        $show = ProjectstudiesChairOverviewMode::tryFromSafe($request['sess']['show'] ?? null) ??
            ProjectstudiesChairOverviewMode::Ongoing;
        if (isset($request['get']['show'])) {
            $show = ProjectstudiesChairOverviewMode::tryFromSafe($request['get']['show']) ?? $show;
        }
        $_SESSION['show'] = $show->value;

        $selected_semester = (isset($request['sess']['s']) && array_key_exists($request['sess']['s'], Semester::all())) ? $request['sess']['s'] : max(array_keys(Semester::all()));
        if (isset($request['get']['s']) && array_key_exists($request['get']['s'], Semester::all())) {
            $selected_semester = $request['get']['s'];
            $_SESSION['s'] = $request['get']['s'];
        }
        ProjectstudiesChairOverview::renderTop($display_own, $show);
        switch ($show) {
            case ProjectstudiesChairOverviewMode::Ongoing:
                $projectstudies = Projectstudy::byQuery(
                    'projectstudy.chair=? AND (projectstudy.status=1 OR projectstudy.status=2) AND date_grading IS NULL' .
                    ($display_own ? " AND created_by=?" : "") . ' ORDER BY date_beginn DESC',
                    $display_own ? [$userdata['org'], $userdata['id']] : [$userdata['org']]
                );
                ProjectstudiesChairOverview::renderOngoing($projectstudies);
                break;
            case ProjectstudiesChairOverviewMode::PendingReview:
                $own_chair_projectstudies = Projectstudy::byQuery(
                    'projectstudy.chair=? AND projectstudy.status=2 AND projectstudy.date_grading IS NOT NULL ORDER BY projectstudy.date_beginn DESC',
                    [$userdata['org']]
                );
                $other_chairs_projectstudies = Projectstudy::byQuery(
                    'projectstudy.chair!=? AND projectstudy.status=2 AND projectstudy.date_grading IS NOT NULL ORDER BY projectstudy.date_beginn DESC',
                    [$userdata['org']]
                );
                ProjectstudiesChairOverview::renderPending($own_chair_projectstudies, $other_chairs_projectstudies);
                break;
            case ProjectstudiesChairOverviewMode::Finished:
                $parameters = [$selected_semester, $selected_semester, $userdata['org']];
                if ($display_own) {
                    $parameters[] = $userdata['id'];
                }
                $projectstudies = Projectstudy::byQuery(
                    "projectstudy.date_abgabe<=(SELECT enddate FROM semester WHERE semesterid=?) AND
                    projectstudy.date_abgabe>=(SELECT startdate FROM semester WHERE semesterid=?) AND
                    projectstudy.status>2 AND projectstudy.chair=?" . ($display_own ? " AND created_by=?" : "") .
                    ' ORDER BY projectstudy.date_abgabe DESC',
                    $parameters
                );
                ProjectstudiesChairOverview::renderFinished($selected_semester, $projectstudies);
        }
    }

    private function edit(int $projectstudy_id): void
    {
        global $base_url, $userdata;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->chair_id != $userdata['org']) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        ProjectstudyChairEditView::render($projectstudy);
    }

    private function remove_student(int $projectstudy_id, int $student_id): void
    {
        global $base_url, $userdata;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if (!$projectstudy || $projectstudy->chair_id != $userdata['org']) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        if (count($projectstudy->students) < 2) {
            $_SESSION['error'] = vars('ps_only_one_student');
            redirect($base_url);
            return;
        }
        $student = array_filter($projectstudy->students, fn ($student) => $student->id == $student_id);
        if (count($student) != 1) {
            $_SESSION['error'] = vars('student_not_found');
            redirect($base_url);
            return;
        }
        $student = array_values($student)[0];
        $form = ProjectstudyRemoveStudentView::render($projectstudy, $student);
        if ($form->isFilled()) {
            $projectstudy->removeStudent($student);
            $_SESSION['success'] = vars('ps_succes_deletestu');
            redirect($base_url);
        }
    }

    private function send_reminder(int $projectstudy_id): void
    {
        global $base_url, $userdata;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->chair_id != $userdata['org']) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudySendReminderView::render($projectstudy);
        if (!$form->isFilled()) {
            return;
        }
        foreach ($projectstudy->students as $student) {
            if (!$student->type->student_approval_required || $student->student_approved) {
                continue;
            }
            (new ProjectstudyStudentReminderMail($projectstudy, $student))->send();
        }
        $projectstudy->log('reminder_sent');
        $_SESSION['success'] = vars('mail_sent');
        redirect($base_url);
    }

    private function add_new(): void
    {
        global $base_url, $request, $js_optional_section, $config, $userdata;
        $step1 = new PolyForm();
        $step1->initialize($base_url . 'Melden', 'step1');

        $students = ProjectstudyAddNewView::renderStep1($step1);
        if (!$step1->isFilled()) {
            return;
        }
        $step2 = new PolyForm();
        $step2->initialize($base_url . 'Melden', 'step2');
        echo '<h2>' . vars('projekt_melden') . '</h2>';
        $fields = ["matrikel", "csrf_token_step1"];
        $step2->input_hidden('step1', 'true');

        foreach ($fields as $key) {
            $step2->input_hidden($key, $request['post'][$key]);
        }
        $results = ProjectstudyAddNewView::renderStep2($step2, $students);
        $available_examiner_counts = $results['available_examiner_counts'];
        $students = $results['students'];
        $step2->transact(vars('continue'), $base_url);

        if (!$step2->isFilled()) {
            return;
        }
        $config['js'] .= $js_optional_section;
        $step3 = new PolyForm();
        $step3->initialize($base_url . 'Melden', 'step3');
        $step3->input_hidden('step1', 'true');
        $step3->input_hidden('step2', 'true');
        $fields = ["matrikel", "csrf_token_step1", "csrf_token_step2"];
        foreach ($fields as $key) {
            $step3->input_hidden($key, $request['db'][$key]);
        }
        foreach ($students as $key => $student) {
            $step2->input_hidden('type_' . $key, $request['db']['type_' . $key]);
        }

        $results = ProjectstudyAddNewView::renderStep3($step3, $students, $available_examiner_counts);
        if (!$step3->isFilled()) {
            return;
        }
        assert($results['date_beginn'] != null);
        /** @var ProjectstudyStudent[] $projectstudy_students */
        $projectstudy_students = [];
        foreach ($students as $matrikel => $student) {
            $projectstudy_students[] = ProjectstudyStudent::new($matrikel, $student['firstname'], $student['lastname'], $student['mail'], $student['configuration'], $userdata['id']);
        }
        $companyCooperation = $request['db']['comp_coll'] ? new CompanyCooperation(
            $request['db']['comp_name'],
            CompanyOperate::from($request['db']['comp_op']),
            CompanyType::from($request['db']['comp_type']),
        ) : null;
        $universityCooperation = $request['db']['ext_uni'] ? new UniversityCooperation(
            $request['db']['ext_uni_name'],
            $request['db']['ext_sup_name'],
            $request['db']['ext_sup_mail'] ?? null,
        ) : null;
        $projectstudy = Projectstudy::new(
            new Organization($userdata['org']),
            $results['betreuer_1'],
            $results['betreuer_2'],
            $results['pruefer_1'],
            $results['pruefer_2'],
            $projectstudy_students,
            $request['db']['title_temp'],
            $results['date_beginn'],
            $results['date_due'],
            $companyCooperation,
            $universityCooperation,
        );

        $_SESSION['success'] = vars('ps_entered');

        foreach ($projectstudy->students as $student) {
            if (!$student->type->student_approval_required) {
                continue;
            }
            (new ProjectstudyRegistrationStudentMail($projectstudy, $student))->send();
        }
        (new ProjectstudyRegistrationPersonsMail($projectstudy))->send();

        if ($projectstudy->all_students_approved) {
            (new ProjectstudyRegistrationSchoolOfficeMail($projectstudy))->send();
            if (!$projectstudy->needs_school_office_approval) {
                $projectstudy->school_office_accept();
            }
        }
        $projectstudy->log('created');
        redirect($base_url);
    }

    private function updateDueDate(string $date, string $locations_list, string $unit, int $value): void
    {
        /** @var Location[] $locations */
        $locations = array_filter(array_map(
            fn (string $location) => Location::tryFrom($location),
            explode(",", $locations_list)
        ));
        $duration = new Duration(DurationUnit::from($unit), $value);
        $start = DateTime::createFromFormat("d.m.Y", $date);
        if (!$start) {
            return;
        }
        try {
            $result = ProjectstudiesChairController::applyDueDate($start, $duration, $locations);
            echo $result->format('d.m.Y');
        } catch (Exception) {
        }
    }

    /**
     * @param DateTime $entered_begin_date
     * @param Duration $duration
     * @param Location[] $locations
     * @return DateTime
     * @throws DateMalformedStringException
     */
    public static function applyDueDate(DateTime $entered_begin_date, Duration $duration, array $locations): DateTime
    {
        $date_due = modify_date_regulations($entered_begin_date, $duration->duration, $duration->unit->value);
        $year = $date_due->format('Y');
        $holidays = [];
        foreach ($locations as $location) {
            $new_holidays = getHolidays($year, $location->value);
            if ($new_holidays) {
                $holidays = array_merge($holidays, $new_holidays);
            }
        }
        $holidays = array_unique($holidays);
        $formatted = $date_due->format('Y-m-d');
        while (array_key_exists($formatted, $holidays) || $date_due->format('N') >= 6) {
            $date_due->modify('+1 day');
            $formatted = $date_due->format('Y-m-d');
        }
        return $date_due;
    }

    private function delete(int $projectstudy_id): void
    {
        global $base_url, $userdata;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->status != ProjectstudyStatus::WaitingForStudentApproval || $projectstudy->chair_id != $userdata['org']) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyDeleteView::render($projectstudy);
        if (!$form->isFilled()) {
            return;
        }
        $projectstudy->delete();
        $_SESSION['success'] = vars('ps_success_delete');
        redirect($base_url);
    }

    private function questionnaire(int $projectstudy_id): void
    {
        global $base_url, $request, $userdata;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->status != ProjectstudyStatus::InProgress || $projectstudy->chair_id != $userdata['org']) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $questionnaires = $projectstudy->fetchQuestionnaireData();
        $form = ProjectstudyQuestionnaireView::render($projectstudy, $questionnaires);
        if (!$form->isFilled()) {
            return;
        }
        $projectstudy->fillQuestionnaire($request['db'], $questionnaires);
        redirect($base_url);
    }

    private function report_grade(int $projectstudy_id): void
    {
        global $base_url, $request, $userdata;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        if (module_active('aol') && $projectstudy->waiting_for_questionnaire) {
            $_SESSION['error'] = vars('fill_questionnaire_first');
            redirect($base_url . 'Questionnaire/' . $projectstudy->id);
            return;
        }
        if ($projectstudy->waiting_for_expose_confirmation) {
            $_SESSION['error'] = vars('thesis_expose_not_confirmed');
            redirect($base_url . 'Expose/' . $projectstudy->id);
            return;
        }
        if ($projectstudy->expose_required == ProjectstudyExposeRequirement::Upload && $projectstudy->expose_file == null) {
            $_SESSION['error'] = vars('expose_upload_required');
            redirect($base_url);
            return;
        }
        if ($projectstudy->status->value >= ProjectstudyStatus::Graded->value) {
            // project study was already graded, show the grading sheet / evaluation form
            ProjectstudyGradingView::renderEvaluationForm($projectstudy);
        } elseif ($projectstudy->status == ProjectstudyStatus::WaitingForGradeConfirmation) {
            if ($projectstudy->pruefer_1 == null) {
                // old data without an examiner, just advance here, should not really happen
                $projectstudy->confirmGrade();
                redirect($base_url);
            }
            // projectstudy was graded, confirmation page for the examiner
            if ($projectstudy->pruefer_1?->username == $userdata['username']) {
                $current_examiner = ProjectstudyGradeConfirmationStatus::FirstExaminerConfirmed;
            } elseif ($projectstudy->pruefer_2?->username == $userdata['username']) {
                $current_examiner = ProjectstudyGradeConfirmationStatus::SecondExaminerConfirmed;
            } else {
                $_SESSION['error'] = vars('grading_not_found');
                redirect($base_url);
                return;
            }
            if ($current_examiner == $projectstudy->grade_confirmed) {
                $_SESSION['error'] = vars('grade_already_confirmed');
                redirect($base_url);
            }
            if (isset($request['get']['change_grade'])) {
                $form = ProjectstudyGradingView::renderChangeGrade($projectstudy);
                if ($form->isFilled()) {
                    foreach ($projectstudy->students as $student) {
                        $grade = Grade::byId($request['db']['grade_' . $student->matrikel]);
                        assert($grade != null);
                        $presentation_grade = Grade::byId(
                            $request['db']["presentation_grade_" . $student->matrikel] ?? null
                        );
                        $student->setGrade($grade, $presentation_grade);
                    }
                    $projectstudy = Projectstudy::byId($projectstudy->id);
                    assert($projectstudy != null);
                    $projectstudy->log('grade_changed');
                    $projectstudy->grade_confirmed = ProjectstudyGradeConfirmationStatus::NoConfirmation;
                    $projectstudy->addConfirmation($current_examiner);
                    if ($projectstudy->status != ProjectstudyStatus::Graded) {
                        // still need confirmation from examiners
                        (new ProjectstudyGradeChangedMail($projectstudy))->send();
                        $_SESSION['success'] = vars('mail_sent');
                    }
                    redirect($base_url);
                }
            } else {
                if ($projectstudy->date_due != null && $projectstudy->date_due < $projectstudy->date_abgabe) {
                    $request['sess']['warning'] = vars('ps_due_date_warning');
                    $_SESSION['warning'] = vars('ps_due_date_warning');
                }
                $form = ProjectstudyGradingView::confirmGrade($projectstudy);
                if ($form->isFilled()) {
                    $projectstudy->addConfirmation($current_examiner);
                    $_SESSION['success'] = !empty($_SESSION['success']) ? $_SESSION['success'] . '<br />' . vars('ps_grade_confirmed') : vars('ps_grade_confirmed');
                    redirect($base_url);
                }
            }
        } else {
            if ($projectstudy->chair_id != $userdata['org']) {
                $_SESSION['error'] = vars('ps_not_found');
                redirect($base_url);
                return;
            }
            $form = ProjectstudyGradingView::renderGrading($projectstudy);
            if (!$form->isFilled()) {
                return;
            }
            foreach ($projectstudy->students as $student) {
                $grade = Grade::byId($request['db']['grade_' . $student->matrikel]);
                assert($grade != null);
                $presentation_grade = Grade::byId(
                    $request['db']["presentation_grade_" . $student->matrikel] ?? null
                );
                $student->setGrade($grade, $presentation_grade);
            }

            $date_abgabe = valid_date($request['post']['date_abgabe']);
            assert($date_abgabe !== false);
            $date_grading = valid_date($request['post']['date_grading']);
            assert($date_grading !== false);
            $language = Language::from_string($request['db']['language']);
            assert($language != null);

            $projectstudy->addGradingInformation(
                $request['db']['title_de'],
                $request['db']['title_en'],
                $language,
                $date_abgabe,
                $date_grading,
                valid_date($request['db']['date_presentation'] ?? '') ?: null
            );

            if ($projectstudy->pruefer_1?->username == $userdata['username']) {
                $current_examiner = ProjectstudyGradeConfirmationStatus::FirstExaminerConfirmed;
            } elseif ($projectstudy->pruefer_2?->username == $userdata['username']) {
                $current_examiner = ProjectstudyGradeConfirmationStatus::SecondExaminerConfirmed;
            } else {
                $current_examiner = ProjectstudyGradeConfirmationStatus::NoConfirmation;
            }

            $projectstudy->addConfirmation($current_examiner);
            if ($projectstudy->status == ProjectstudyStatus::WaitingForGradeConfirmation) {
                assert($projectstudy->pruefer_1 != null);
                // still need confirmation from examiners
                (new ProjectstudyGradeConfirmationRequiredMail($projectstudy))->send();
            }
            redirect($base_url);
        }
    }

    public function download(int $projectstudy_id): void
    {
        global $base_url, $config;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        if ($projectstudy->uploaded_file == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }

        $filename = $config['projectstudy_dir'] . $projectstudy->id . '/' . $projectstudy->uploaded_file;
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header("Content-Disposition: attachment; filename=" . vars('projectstudy') . '_' . $projectstudy->title_temp . '.pdf');
        header("Content-Type: application/pdf");
        readfile($filename);
    }

    private function expose(int $projectstudy_id): void
    {
        global $base_url, $userdata;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || !$projectstudy->waiting_for_expose_confirmation || $projectstudy->chair_id != $userdata['org']) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyExposeConfirmationView::render($projectstudy);
        if (!$form->isFilled()) {
            return;
        }
        $projectstudy->confirmExpose();
        $_SESSION['success'] = vars('expose_confirmed');
        redirect($base_url);
    }

    private function download_expose(int $projectstudy_id): void
    {
        global $base_url, $config;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->expose_required != ProjectstudyExposeRequirement::Upload || $projectstudy->expose_file == null) {
            $_SESSION['error'] = vars('ps_no_related');
            redirect($base_url);
            return;
        }
        $filename = $config['projectstudy_dir'] . $projectstudy->id . '/' . $projectstudy->expose_file;
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        header("Content-Disposition: attachment; filename=expose_" . $projectstudy->title_temp . '.pdf');
        header("Content-Type: application/pdf");
        readfile($filename);
    }
}
