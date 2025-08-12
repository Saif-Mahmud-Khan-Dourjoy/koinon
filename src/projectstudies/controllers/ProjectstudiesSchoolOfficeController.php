<?php

namespace koinon\projectstudies\controllers;

use koinon\controllers\QuestionnaireController;
use koinon\models\common\exams\ImportedExamCourse;
use koinon\models\common\Semester;
use koinon\models\common\user\Chair;
use koinon\projectstudies\mails\ProjectstudyStudentReminderMail;
use koinon\projectstudies\models\Projectstudy;
use koinon\projectstudies\models\ProjectstudyConfiguration;
use koinon\projectstudies\models\ProjectstudyExposeRequirement;
use koinon\projectstudies\models\ProjectstudyStatus;
use koinon\projectstudies\models\ProjectstudyStudent;
use koinon\projectstudies\views\chair\ProjectstudyDeleteView;
use koinon\projectstudies\views\chair\ProjectstudySendReminderView;
use koinon\projectstudies\views\school_office\ProjectstudiesExportView;
use koinon\projectstudies\views\school_office\ProjectstudiesSchoolOfficeInfo;
use koinon\projectstudies\views\school_office\ProjectstudiesSchoolOfficeOverview;
use koinon\projectstudies\views\school_office\ProjectstudyConfigurationEditView;
use koinon\projectstudies\views\school_office\ProjectstudyConfigurationOverview;
use koinon\projectstudies\views\school_office\ProjectstudyDeleteConfigurationView;
use koinon\projectstudies\views\school_office\ProjectstudyDetailView;
use koinon\projectstudies\views\school_office\ProjectstudyEditView;
use koinon\projectstudies\views\school_office\ProjectstudyManualCommentView;
use koinon\projectstudies\views\school_office\ProjectstudySchoolOfficeRejectView;
use koinon\projectstudies\views\school_office\ProjectstudyTumonlineView;

class ProjectstudiesSchoolOfficeController
{
    public const string aol_goals_table = 'lehre__questionnaire_ps_goals';
    public const string aol_objectives_table = 'lehre__questionnaire_ps_objectives';
    public const string aol_question_table = 'lehre__questionnaire_ps_questions';
    public const string aol_studiengang_table = 'lehre__project_studies_studiengang';
    public const string aol_answers_table = 'lehre__questionnaire_ps_answers';

    public function index(string $action): void
    {
        global $base_url, $request;
        if (str_starts_with($action, 'aol')) {
            global $filename, $dir, $subdir, $file_url, $base_url, $url_lang;
            $filename = 'lehre_questionnaire_ps_mgmt';
            $dir = 'project_studies';
            $subdir = 'project_mgmt';
            $file_url = 'Projectstudies/Verwaltung/AoL/';

            if ($action == 'aol_results') {
                $filename = 'lehre_questionnaire_ps_results';
                $file_url = 'Projectstudies/Verwaltung/AoL/Results/';
            }
            $base_url = $url_lang . $file_url;
            global $aol_goals_table, $aol_objectives_table, $aol_question_table, $aol_studiengang_table, $aol_answers_table, $aol_table;
            $aol_goals_table = static::aol_goals_table;
            $aol_objectives_table = static::aol_objectives_table;
            $aol_question_table = static::aol_question_table;
            $aol_studiengang_table = static::aol_studiengang_table;
            $aol_answers_table = static::aol_answers_table;
            $aol_table = 'lehre__project_studies';
            $relevant_configurations = array_filter(
                ProjectstudyConfiguration::all(),
                fn (ProjectstudyConfiguration $configuration) => $configuration->questionnaire
            );

            (new QuestionnaireController(
                array_map(fn (ProjectstudyConfiguration $configuration) => $configuration->toString(), $relevant_configurations),
                array_map(fn (ProjectstudyConfiguration $configuration) => $configuration->questions, $relevant_configurations),
            ))->index($action);
        } else {
            match ($action) {
                'accept' => $this->accept($request['db']['projectstudy_id']),
                'reject' => $this->reject($request['db']['projectstudy_id']),
                'reset' => $this->reset($request['db']['projectstudy_id']),
                'details' => $this->details($request['db']['projectstudy_id']),
                'edit' => $this->edit($request['db']['projectstudy_id']),
                'tumonline' => $this->tumonline($request['db']['projectstudy_id']),
                'delete' => $this->delete($request['db']['projectstudy_id']),
                'overview' => $this->overview(),
                'info' => $this->info(),
                'export' => $this->export(),
                'title' => $this->updateTitle($request['db']['exam_code']),
                'settings_delete' => $this->deleteConfiguration($request['db']['configuration']),
                'settings_edit' => $this->editConfiguration($request['db']['configuration']),
                'settings_new' => $this->newConfiguration(),
                'settings_overview' => $this->configurationOverview(),
                'download_expose' => $this->download_expose($request['db']['projectstudy_id']),
                'comment' => $this->comment($request['db']['projectstudy_id']),
                'reminder' => $this->reminder($request['db']['projectstudy_id']),
                default => redirect($base_url),
            };
        }
    }

    private function accept(int $projectstudy_id): void
    {
        global $base_url;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->status != ProjectstudyStatus::WaitingForSchoolOfficeApproval) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $projectstudy->school_office_accept();
        $_SESSION['success'] = vars('success_acceptmail');
        redirect($base_url);
    }

    private function reject(int $projectstudy_id): void
    {
        global $base_url, $request;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->status != ProjectstudyStatus::WaitingForSchoolOfficeApproval) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudySchoolOfficeRejectView::render($projectstudy);
        if (!$form->isFilled()) {
            return;
        }
        $projectstudy->school_office_reject($request['db']['denial_reason'] ?? "");
        $_SESSION['success'] = vars('success_rejectmail');
        redirect($base_url);
    }

    private function reset(int $projectstudy_id): void
    {
        global $base_url;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $projectstudy->reset();
        $_SESSION['success'] = vars('success_editpstudy');
        redirect($base_url);
    }

    private function details(int $projectstudy_id): void
    {
        global $base_url;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        ProjectstudyDetailView::render($projectstudy, $projectstudy->fetchLogs());
    }

    private function edit(int $projectstudy_id): void
    {
        global $base_url, $request;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyEditView::render($projectstudy);
        if ($form->isFilled()) {
            $changed = $projectstudy->applyChanges($request['db']);
            $_SESSION['success'] = $changed ? vars('ps_updated') : vars('ps_no_changes');
            redirect($base_url);
        }
    }

    private function tumonline(int $projectstudy_id): void
    {
        global $base_url, $request, $url_ftp;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->status != ProjectstudyStatus::Graded) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyTumonlineView::render($projectstudy);
        if ($form->isFilled()) {
            if (isset($request['post']['finalize_data_without_sending_to_tum'])) {
                $projectstudy->enterGradeManual();
                $_SESSION['success'] = vars('success_editedthesis');
            } else {
                require_once($url_ftp . 'projectstudies/controllers/ProjectstudiesAPI.php');
            }
            redirect($base_url);
        }
    }

    private function delete(int $projectstudy_id): void
    {
        global $base_url;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyDeleteView::render($projectstudy);
        if ($form->isFilled()) {
            $projectstudy->delete();
            $_SESSION['success'] = vars('ps_success_delete');
            redirect($base_url);
        }
    }

    private function overview(): void
    {
        global $request, $config;
        if (isset($_SESSION['open_windows'])) {
            $config['js'] .= '<script>window.onload = function () {';
            foreach ($_SESSION['open_windows'] as $url) {
                $config['js'] .= 'window.open("' . $url . '", "_blank");';
            }
            $config['js'] .= '}</script>';
            unset($_SESSION['open_windows']);
        }

        // TODO: filter with due date in the past, take into account date_due = NULL
        $post_filters = [];
        $filters = [];
        $filter_parameters = [];

        $view_sess_array = ["ps_view_type", "ps_view_chair", 'ps_view_supervisor', 'ps_view_examiner',
            'ps_view_semester', 'ps_view_matrikel'];
        foreach ($view_sess_array as $item) {
            $request['sess'][$item] ??= 0;
        }

        if (isset($request['get']['status']) and
            ($request['get']['status'] == '0' or ProjectstudyStatus::tryFrom((int)$request['get']['status']) != null)) {
            $_SESSION['ps_view_status'] = $request['sess']['ps_view_status'] = (int)$request['db']['status'];
        } elseif (!isset($request['sess']['ps_view_status'])) {
            $_SESSION['ps_view_status'] = $request['sess']['ps_view_status'] = 1;
        }
        $filter_status = ProjectstudyStatus::tryFrom((int)$request['sess']['ps_view_status']);
        if ($filter_status != null) {
            $post_filters[] = fn (Projectstudy $projectstudy) => $projectstudy->status == $filter_status;
            $filters[] = match ($filter_status) {
                ProjectstudyStatus::Denied => 'status=-1',
                ProjectstudyStatus::WaitingForStudentApproval, ProjectstudyStatus::WaitingForSchoolOfficeApproval => 'status=1',
                ProjectstudyStatus::InProgress, ProjectstudyStatus::WaitingForGradeConfirmation => 'status=2',
                ProjectstudyStatus::Graded => 'status=3',
                ProjectstudyStatus::Archived => 'status=4',
            };
        }

        if (isset($request['get']['type']) and
            (array_key_exists($request['get']['type'], ProjectstudyConfiguration::all()) or
                $request['get']['type'] == 0)) {
            $_SESSION['ps_view_type'] = $request['sess']['ps_view_type'] = $request['db']['type'];
        }
        if ($request['sess']['ps_view_type'] != 0) {
            $post_filters[] = fn (Projectstudy $projectstudy) => count(array_filter($projectstudy->students, fn (ProjectstudyStudent $student) => $student->type->id == $request['sess']['ps_view_type'])) > 0;
        }

        if (isset($request['get']['chair'])) {
            if (array_key_exists($request['get']['chair'], Chair::all())) {
                $_SESSION['ps_view_chair'] = $request['sess']['ps_view_chair'] = $request['db']['chair'];
            } else {
                $_SESSION['ps_view_chair'] = $request['sess']['ps_view_chair'] = 0;
            }
        }
        if ($request['sess']['ps_view_chair'] != 0) {
            $filters[] = "chair=?";
            $filter_parameters[] = $request['sess']['ps_view_chair'];
        }

        $supervisors = Projectstudy::getAllSupervisors();
        if (isset($request['get']['supervisor'])) {
            if (array_key_exists($request['get']['supervisor'], $supervisors)) {
                $_SESSION['ps_view_supervisor'] = $request['sess']['ps_view_supervisor'] = $request['get']['supervisor'];
            } else {
                $_SESSION['ps_view_supervisor'] = $request['sess']['ps_view_supervisor'] = 0;
            }
        }
        if ($request['sess']['ps_view_supervisor'] != 0) {
            $filters[] = "(betreuer_1=? OR betreuer_2=?)";
            $filter_parameters[] = $request['sess']['ps_view_supervisor'];
            $filter_parameters[] = $request['sess']['ps_view_supervisor'];
        }

        $examiners = Projectstudy::getAllExaminers();
        if (isset($request['get']['examiner'])) {
            if (array_key_exists($request['get']['examiner'], $examiners)) {
                $_SESSION['ps_view_examiner'] = $request['sess']['ps_view_examiner'] = $request['get']['examiner'];
            } else {
                $_SESSION['ps_view_examiner'] = $request['sess']['ps_view_examiner'] = 0;
            }
        }
        if ($request['sess']['ps_view_examiner'] != 0) {
            $filters[] = "(pruefer_1=? OR pruefer_2=?)";
            $filter_parameters[] = $request['sess']['ps_view_examiner'];
            $filter_parameters[] = $request['sess']['ps_view_examiner'];
        }

        $matrikels = Projectstudy::getAllMatriculationNumbers();
        if (isset($request['get']['matrikel'])) {
            if (array_key_exists($request['get']['matrikel'], $matrikels)) {
                $_SESSION['ps_view_matrikel'] = $request['sess']['ps_view_matrikel'] = $request['db']['matrikel'];
            } else {
                $_SESSION['ps_view_matrikel'] = $request['sess']['ps_view_matrikel'] = 0;
            }
        }
        if (isset($request['sess']['ps_view_matrikel']) and $request['sess']['ps_view_matrikel'] != 0) {
            $post_filters[] = fn (Projectstudy $projectstudy) => count(
                array_filter(
                    $projectstudy->students,
                    fn (ProjectstudyStudent $student) => $student->matrikel == $matrikels[$request['sess']['ps_view_matrikel']]
                )
            ) > 0;
        }

        if (isset($request['get']['semester']) and array_key_exists($request['get']['semester'], Semester::all())) {
            $_SESSION['ps_view_semester'] = $request['sess']['ps_view_semester'] = $request['db']['semester'];
        }
        if ($filter_status?->value >= ProjectstudyStatus::Archived->value) {
            if (isset($request['sess']['ps_view_semester']) && array_key_exists($request['sess']['ps_view_semester'], Semester::all())) {
                $semester = $request['sess']['ps_view_semester'];
            } else {
                $semester = max(array_keys(Semester::all()));
            }
            $filters[] = "date_abgabe<=(SELECT enddate FROM semester WHERE semesterid=?) AND " .
                "date_abgabe>=(SELECT startdate FROM semester WHERE semesterid=?)";
            $filter_parameters[] = $semester;
            $filter_parameters[] = $semester;
        }
        if (count($filters) == 0) {
            $filters[] = '1=1';
        }
        $projectstudies = Projectstudy::byQuery(join(' AND ', $filters), $filter_parameters);
        foreach ($post_filters as $filter) {
            $projectstudies = array_filter($projectstudies, $filter);
        }
        ProjectstudiesSchoolOfficeOverview::render($projectstudies, $supervisors, $examiners, $matrikels, $filter_status);
    }

    private function info(): void
    {
        global $filename, $subdir;
        $filename = 'projectstudies_mgmt_options';
        $subdir = 'project_mgmt';
        ProjectstudiesSchoolOfficeInfo::render();
    }

    private function export(): void
    {
        global $filename, $request, $base_url;
        $filename = 'lehre_projectstudies_export';
        $base_url .= 'Export/';

        $form = ProjectstudiesExportView::render();
        if (!$form->isFilled()) {
            return;
        }
        $filters = [];
        $filter_parameters = [];
        $post_filters = [];
        if (isset($request['db']['date_start']) && $date_start = valid_date($request['db']['date_start'])) {
            $filters[] = "date_beginn>=?";
            $filter_parameters[] = $date_start->format('Y-m-d');
        }
        if (isset($request['db']['date_end']) && $date_end = valid_date($request['db']['date_end'])) {
            $filters[] = "date_grading<=?";
            $filter_parameters[] = $date_end->format('Y-m-d');
        }
        if (isset($request['db']['type']) && $request['db']['type']) {
            $post_filters[] = fn (Projectstudy $projectstudy) => count(array_filter(
                $projectstudy->students,
                fn (ProjectstudyStudent $student) => $student->type->id == $request['db']['type']
            )) > 0;
        }
        $filter_status = ProjectstudyStatus::tryFrom((int)($request['db']['status'] ?? 0));
        if ($filter_status != null) {
            $post_filters[] = fn (Projectstudy $projectstudy) => $projectstudy->status == $filter_status;
            $filters[] = match ($filter_status) {
                ProjectstudyStatus::Denied => 'status=-1',
                ProjectstudyStatus::WaitingForStudentApproval, ProjectstudyStatus::WaitingForSchoolOfficeApproval => 'status=1',
                ProjectstudyStatus::InProgress, ProjectstudyStatus::WaitingForGradeConfirmation => 'status=2',
                ProjectstudyStatus::Graded => 'status=3',
                ProjectstudyStatus::Archived => 'status=4',
            };
        }
        if (count($filters) == 0) {
            $filters[] = '1=1';
        }
        $projectstudies = Projectstudy::byQuery(join(' AND ', $filters), $filter_parameters);
        foreach ($post_filters as $filter) {
            $projectstudies = array_filter($projectstudies, $filter);
        }
        $columns = explode(',', (string)$request['db']['columns']);
        $student_columns = array_filter($columns, fn (string $column) => str_starts_with($column, 'student_'));
        $student_columns = array_map(fn (string $column) => str_replace('student_', '', $column), $student_columns);
        $general_columns = array_filter($columns, fn (string $column) => !str_starts_with($column, 'student_'));

        $resulting_columns = ['#'];
        if ($request['db']['handle_group'] == 1) {
            for ($i = 0; $i < 5; $i++) {
                foreach ($student_columns as $column) {
                    if ($column == 'approved') {
                        $column = 'student_approved';
                    }
                    $resulting_columns[] = 'Student ' . ($i + 1) . ' - ' . vars($column);
                }
            }
            foreach ($general_columns as $column) {
                if ($column == 'date_presentation') {
                    $column = 'date_vortrag';
                } elseif ($column == 'date_grading') {
                    $column = 'date_beurteilung';
                } elseif ($column == 'grade_confirmed') {
                    $column = 'grade_confirmation';
                } elseif ($column == 'main_language') {
                    $column = 'language_thesis';
                } elseif ($column == 'ext_uni_sup_name') {
                    $column = 'ext_sup_name';
                } elseif ($column == 'ext_uni_sup_mail') {
                    $column = 'ext_sup_mail';
                }
                $resulting_columns[] = vars($column);
            }
            export(/**
             * @param Projectstudy $projectstudy
             * @return string[]
             */ "project_studies_export",
                $resulting_columns,
                $projectstudies,
                function (Projectstudy $projectstudy) use ($general_columns, $student_columns): array {
                    /** @var string[] $result */
                    $result = [strval($projectstudy->id)];
                    for ($i = 0; $i < 5; $i++) {
                        foreach ($student_columns as $column) {
                            $result[] = (array_values($projectstudy->students)[$i] ?? null)?->value($column) ?: 'N/A';
                        }
                    }
                    foreach ($general_columns as $column) {
                        $result[$column] = $projectstudy->value($column) ?: 'N/A';
                    }
                    return $result;
                }
            );
        } else {
            foreach ($student_columns as $column) {
                if ($column == 'approved') {
                    $column = 'student_approved';
                }
                $resulting_columns[] = vars($column);
            }
            foreach ($general_columns as $column) {
                if ($column == 'date_presentation') {
                    $column = 'date_vortrag';
                } elseif ($column == 'date_grading') {
                    $column = 'date_beurteilung';
                } elseif ($column == 'grade_confirmed') {
                    $column = 'grade_confirmation';
                } elseif ($column == 'main_language') {
                    $column = 'language_thesis';
                } elseif ($column == 'ext_uni_sup_name') {
                    $column = 'ext_sup_name';
                } elseif ($column == 'ext_uni_sup_mail') {
                    $column = 'ext_sup_mail';
                }
                $resulting_columns[] = vars($column);
            }
            $data = [];
            foreach ($projectstudies as $projectstudy) {
                foreach ($projectstudy->students as $student) {
                    $data[] = ['projectstudy' => $projectstudy, 'student' => $student];
                }
            }
            export(/**
             * @param array{projectstudy: Projectstudy, student: ProjectstudyStudent} $data
             * @return string[]
             */ "project_studies_export",
                $resulting_columns,
                $data,
                function (array $data) use ($general_columns, $student_columns): array {
                    $projectstudy = $data['projectstudy'];
                    $student = $data['student'];
                    /** @var string[] $result */
                    $result = [strval($student->id)];
                    foreach ($student_columns as $column) {
                        $result[] = $student->value($column) ?: 'N/A';
                    }
                    foreach ($general_columns as $column) {
                        $result[] = $projectstudy->value($column) ?: 'N/A';
                    }
                    return $result;
                },
            );
        }
    }

    private function updateTitle(string $exam_code): void
    {
        // highest uid should be the last created one
        $data = ImportedExamCourse::getTitlesFromCode($exam_code);
        if ($data == null) {
            echo '{"error":"' . vars('not_found') . '"}';
        } else {
            // these columns can often contain some weird characters, like Umlaute, ' or " , so
            // just urlencode them and decode them on the client side
            $title_de = rawurlencode((string)$data['title_de']);
            $title_en = rawurlencode((string)$data['title_en']);
            echo '{"title_de":"' . $title_de . '", "title_en":"' . $title_en . '"}';
        }
    }

    private function deleteConfiguration(int $configuration_id): void
    {
        global $filename, $base_url;
        $filename = 'lehre_projectstudies_mgmt_config';
        $base_url .= 'Einstellungen/';
        $configuration = ProjectstudyConfiguration::byId($configuration_id);
        if ($configuration == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyDeleteConfigurationView::render($configuration);
        if ($form->isFilled()) {
            $configuration->delete();
            $_SESSION['success'] = vars('entry_deleted');
            redirect($base_url);
        }
    }

    private function editConfiguration(int $configuration_id): void
    {
        global $filename, $base_url, $request;
        $filename = 'lehre_projectstudies_mgmt_config';
        $base_url .= 'Einstellungen/';
        $configuration = ProjectstudyConfiguration::byId($configuration_id);
        if ($configuration == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url);
            return;
        }
        $view = new ProjectstudyConfigurationEditView();
        $form = $view->renderEdit($configuration);
        if ($form->isFilled()) {
            $configuration->update(
                $request['db']
            );
            $_SESSION['success'] = vars('success_entriesupd');
            redirect($base_url);
        }
    }

    private function newConfiguration(): void
    {
        global $base_url, $request, $filename;
        $filename = 'lehre_projectstudies_mgmt_config';
        $base_url .= 'Einstellungen/';
        $view = new ProjectstudyConfigurationEditView();
        $form = $view->renderNew();
        if ($form->isFilled()) {
            ProjectstudyConfiguration::new(
                $request['db']
            );
            $_SESSION['success'] = vars('success_entriesupd');
            redirect($base_url);
        }

    }

    private function configurationOverview(): void
    {
        global $base_url, $filename;
        $filename = 'lehre_projectstudies_mgmt_config';
        $base_url .= 'Einstellungen/';
        ProjectstudyConfigurationOverview::render(ProjectstudyConfiguration::all());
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

    private function comment(int $projectstudy_id): void
    {
        global $base_url, $request;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null) {
            $_SESSION['error'] = vars('ps_not_found');
            redirect($base_url);
            return;
        }
        $form = ProjectstudyManualCommentView::render($projectstudy);
        if (!$form->isFilled()) {
            return;
        }
        $projectstudy->log('manual_comment', null, 'Kommentar: ' . $request['db']['comment'], 'Comment: ' . $request['db']['comment']);
        redirect($base_url . 'Details/' . $projectstudy->id);
    }

    private function reminder(int $projectstudy_id): void
    {
        global $base_url;
        $projectstudy = Projectstudy::byId($projectstudy_id);
        if ($projectstudy == null || $projectstudy->status != ProjectstudyStatus::WaitingForStudentApproval) {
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
}


/**
 * @param string $field
 * @param string $from
 * @param string $to
 * @param array<string> $comment_de
 * @param array<string> $comment_en
 * @return void
 */
function addChangedComment(string $field, string $from, string $to, array &$comment_de, array &$comment_en): void
{
    $comment_de[] = vars($field, 'de') . ' wurde geändert von "' . $from . '" nach "' . $to . '".';
    $comment_en[] = vars($field, 'en') . ' was changed from "' . $from . '" to "' . $to . '".';
}

/**
 * @param ProjectstudyStudent $student
 * @param string $field
 * @param string $from
 * @param string $to
 * @param array<string> $comment_de
 * @param array<string> $comment_en
 * @return void
 */
function addChangedCommentStudent(
    ProjectstudyStudent $student,
    string              $field,
    string              $from,
    string              $to,
    array               &$comment_de,
    array               &$comment_en
): void {
    $comment_de[] = 'Für ' . $student->firstname . ' ' . $student->lastname .
        ' (' . $student->matrikel . ') wurde ' . vars($field, 'de') . ' geändert von "' . $from . '" zu "' . $to . '"';
    $comment_en[] = 'For ' . $student->firstname . ' ' . $student->lastname .
        ' (' . $student->matrikel . ') the field ' . vars($field, 'en') . ' was changed from "' . $from . '" to "' . $to . '"';
}
