<?php

namespace koinon\controllers;

use koinon\models\common\questionnaire\QuestionnaireGoal;
use koinon\models\common\questionnaire\QuestionnaireObjective;
use koinon\models\common\questionnaire\QuestionnaireQuestion;
use koinon\views\questionnaire\QuestionnaireAssignmentView;
use koinon\views\questionnaire\QuestionnaireChooseObjectiveView;
use koinon\views\questionnaire\QuestionnaireDeleteGoalView;
use koinon\views\questionnaire\QuestionnaireEditGoalView;
use koinon\views\questionnaire\QuestionnaireExportView;
use koinon\views\questionnaire\QuestionnaireGoalsOverviewView;
use koinon\views\questionnaire\QuestionnaireNewGoalView;
use koinon\views\questionnaire\QuestionnaireObjectiveDeleteView;
use koinon\views\questionnaire\QuestionnaireObjectiveEditView;
use koinon\views\questionnaire\QuestionnaireObjectiveNewView;
use koinon\views\questionnaire\QuestionnaireObjectiveOverviewView;
use koinon\views\questionnaire\QuestionnaireQuestionsDeleteView;
use koinon\views\questionnaire\QuestionnaireQuestionsEditView;
use koinon\views\questionnaire\QuestionnaireQuestionsNewView;
use koinon\views\questionnaire\QuestionnaireQuestionsOverviewView;

class QuestionnaireController
{
    /**
     * @var int[][]
     */
    private array $configuration_questions;
    /**
     * @param string[] $configuration_names
     * @param (string|int)[][] $configuration_questions
     */
    public function __construct(
        private array $configuration_names,
        array $configuration_questions,
    ) {
        $this->configuration_questions = [];
        foreach ($configuration_questions as $studiengang_id => $questions) {
            $this->configuration_questions[$studiengang_id] = array_map(
                fn ($question_id) => (int) $question_id,
                $questions
            );
        }
    }

    public function index(string $action): void
    {
        global $base_url, $request;
        match ($action) {
            'aol_goals_overview' => $this->questionnaireGoalsOverview(),
            'aol_goals_new' => $this->questionnaireNewGoal(),
            'aol_goals_edit' => $this->questionnaireEditGoal($request['db']['goal_id']),
            'aol_goals_delete' => $this->questionnaireDeleteGoal($request['db']['goal_id']),
            'aol_objectives_overview' => $this->questionnaireObjectivesOverview(),
            'aol_objectives_new' => $this->questionnaireObjectivesNew(),
            'aol_objectives_edit' => $this->questionnaireObjectivesEdit($request['db']['objective_id']),
            'aol_objectives_delete' => $this->questionnaireObjectivesDelete($request['db']['objective_id']),
            'aol_questions_overview' => $this->questionnaireQuestionsOverview(),
            'aol_questions_new' => $this->questionnaireQuestionsNew(),
            'aol_questions_edit' => $this->questionnaireQuestionsEdit($request['db']['question_id']),
            'aol_questions_delete' => $this->questionnaireQuestionsDelete($request['db']['question_id']),
            'aol_choose_objective' => $this->questionnaireChooseObjective($request['db']['goal_id']),
            'aol_assignment' => $this->questionnaireAssignment(),
            'aol_results' => $this->aolExport(),
            default => redirect($base_url . 'Fragen'),
        };
    }

    private function questionnaireGoalsOverview(): void
    {
        $goals = QuestionnaireGoal::all();
        QuestionnaireGoalsOverviewView::render($goals);
    }

    private function questionnaireNewGoal(): void
    {
        global $request, $base_url;
        $form = QuestionnaireNewGoalView::render();
        if (!$form->isFilled()) {
            return;
        }
        QuestionnaireGoal::create($request['db']['goal']);
        $_SESSION['success'] = vars('goal_entered');
        redirect($base_url . 'Ziele');
    }

    private function questionnaireEditGoal(int $goal_id): void
    {
        global $request, $base_url;
        $goal = QuestionnaireGoal::byId($goal_id);
        if (!$goal) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url . 'Ziele');
            return;
        }
        $form = QuestionnaireEditGoalView::render($goal);
        if (!$form->isFilled()) {
            return;
        }
        $goal->update($request['db']['goal']);
        $_SESSION['success'] = vars('success_entriesupd');
        redirect($base_url . 'Ziele');
    }

    private function questionnaireDeleteGoal(int $goal_id): void
    {
        global $base_url;
        $goal = QuestionnaireGoal::byId($goal_id);
        if (!$goal) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url . 'Ziele');
            return;
        }
        $form = QuestionnaireDeleteGoalView::render($goal);
        if (!$form->isFilled()) {
            return;
        }
        $goal->delete();
        $_SESSION['success'] = vars('success_goaldel');
        redirect($base_url . 'Ziele');
    }

    private function questionnaireObjectivesOverview(): void
    {
        global $request;
        $request['sess']['view_g'] ??= 0;

        $goals = [
            0 => vars('goal_all'),
        ];
        foreach (QuestionnaireGoal::all() as $goal) {
            $goals[$goal->id] = $goal->name;
        }
        if (isset($request['get']['g']) && array_key_exists($request['get']['g'], $goals)) {
            $_SESSION['view_g'] = $request['sess']['view_g'] = $request['db']['g'];
        }
        $goal = QuestionnaireGoal::all()[$request['sess']['view_g']] ?? null;
        $objectives = $goal ? $goal->objectives : QuestionnaireObjective::all();
        QuestionnaireObjectiveOverviewView::render($objectives, $goals, $goal?->id ?? 0);
    }

    private function questionnaireObjectivesNew(): void
    {
        global $request, $base_url;
        $form = QuestionnaireObjectiveNewView::render(QuestionnaireGoal::all());
        if (!$form->isFilled()) {
            return;
        }
        QuestionnaireObjective::create(QuestionnaireGoal::all()[$request['db']['goal']], $request['db']['objective']);
        $_SESSION['info'] = vars('info_obj');
        $_SESSION['success'] = vars('success_objsubm');

        redirect($base_url . 'Zielsetzungen');
    }

    private function questionnaireObjectivesEdit(int $objective_id): void
    {
        global $base_url, $request;
        /** @var QuestionnaireObjective $objective */
        $objective = QuestionnaireObjective::all()[$objective_id] ?? null;
        if ($objective == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url . 'Zielsetzungen');
            return;
        }
        $form = QuestionnaireObjectiveEditView::render($objective);
        if (!$form->isFilled()) {
            return;
        }
        $goal = QuestionnaireGoal::byId($request['db']['goal']);
        assert($goal != null);
        $objective->update($goal, $request['db']['objective']);

        foreach ($objective->questions as $question) {
            $question->setObjective(QuestionnaireObjective::all()[$request['db']['question_' . $question->id]]);
        }

        $_SESSION['info'] = vars('info_obj');
        $_SESSION['success'] = vars('success_entriesupd');

        redirect($base_url . 'Zielsetzungen');
    }

    private function questionnaireObjectivesDelete(int $objective_id): void
    {
        global $base_url;
        $objective = QuestionnaireObjective::all()[$objective_id] ?? null;
        if ($objective == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url . 'Zielsetzungen');
            return;
        }
        $form = QuestionnaireObjectiveDeleteView::render($objective);
        if (!$form->isFilled()) {
            return;
        }
        $objective->delete();
        $_SESSION['success'] = vars('success_objdel');
        redirect($base_url . 'Zielsetzungen');
    }

    private function questionnaireQuestionsOverview(): void
    {
        global $request;
        foreach (["view_t", "view_st", "view_g", "view_ob"] as $item) {
            $request['sess'][$item] ??= 0;
        }

        $configurations = [
            0 => vars('all_studiengänge'),
            ...$this->configuration_names,
        ];
        if (isset($request['get']['st']) && array_key_exists($request['get']['st'], $configurations)) {
            $_SESSION['view_st'] = $request['sess']['view_st'] = $request['db']['st'];
        }

        $goals = [
            0 => vars('goal_all'),
        ];
        foreach (QuestionnaireGoal::all() as $goal) {
            $goals[$goal->id] = $goal->name;
        }
        if (isset($request['get']['g']) && array_key_exists($request['get']['g'], $goals)) {
            $_SESSION['view_g'] = $request['sess']['view_g'] = $request['db']['g'];
        }
        $goal = QuestionnaireGoal::all()[$request['sess']['view_g']] ?? null;

        if ($goal) {
            $objectives = [
                0 => vars('obj_all'),
                ...array_map(fn (QuestionnaireObjective $objective) => $objective->name, $goal->objectives)
            ];
            if (isset($request['get']['ob']) && array_key_exists($request['get']['ob'], $objectives)) {
                $_SESSION['view_ob'] = $request['sess']['view_ob'] = $request['db']['ob'];
            }
            $objective = $goal->objectives[$request['sess']['view_ob']] ?? null;
        } else {
            unset($_SESSION['view_ob']);
            unset($request['sess']['view_ob']);
            $objectives = [];
            $objective = null;
        }

        $relevant_goals = $goal ? [$goal] : QuestionnaireGoal::all();
        /** @var QuestionnaireObjective[] $relevant_objectives */
        $relevant_objectives = [];
        foreach ($relevant_goals as $current_goal) {
            $relevant_objectives = [...$relevant_objectives, ...$current_goal->objectives];
        }
        $questions = [];
        foreach ($relevant_objectives as $current_objective) {
            foreach ($current_objective->questions as $current_question) {
                $questions[$current_question->id] = $current_question;
            }
        }
        if (isset($request['sess']['view_st']) && array_key_exists($request['sess']['view_st'], $this->configuration_questions)) {
            $questions = array_filter($questions, fn (QuestionnaireQuestion $question) => array_search($question->id, $this->configuration_questions[$request['sess']['view_st']]) != null);
        }
        QuestionnaireQuestionsOverviewView::render($configurations, $request['sess']['view_st'] ?? null, $goals, $goal, $objectives, $objective, $questions);
    }

    private function questionnaireQuestionsNew(): void
    {
        global $request, $base_url, $aol_studiengang_table, $db;
        $current_goal = QuestionnaireGoal::byId($request['db']['goal'] ?? -1);
        $form = QuestionnaireQuestionsNewView::render($this->configuration_names, QuestionnaireGoal::all(), $current_goal);
        if (!$form->isFilled()) {
            return;
        }
        $question = QuestionnaireQuestion::create(
            QuestionnaireObjective::all()[$request['db']['objective']],
            $request['db']['question'],
            $request['db']['option0'],
            $request['db']['option1'],
            $request['db']['option2'],
            $request['db']['option3'],
            $request['db']['option4'],
        );
        foreach ($request['db']['t'] ?? [] as $key) {
            $db->execute_query("UPDATE $aol_studiengang_table SET questions=IF(questions IS NULL, ?, CONCAT(questions,',',?)) WHERE id=?", [
                $question->id, $question->id, $key
            ]);
        }
        $_SESSION['success'] = vars('question_entered');
        $_SESSION['info'] = vars('traits_entered');
        redirect($base_url . 'Fragen');
    }

    private function questionnaireQuestionsEdit(int $question_id): void
    {
        global $base_url, $request;
        $question = QuestionnaireQuestion::byId($question_id);
        if ($question == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url . 'Fragen');
            return;
        }
        $form = QuestionnaireQuestionsEditView::render($question, QuestionnaireObjective::all());
        if (!$form->isFilled()) {
            return;
        }
        $question->update(
            QuestionnaireObjective::all()[$request['db']['objective']],
            $request['db']['question'],
            $request['db']['option0'],
            $request['db']['option1'],
            $request['db']['option2'],
            $request['db']['option3'],
            $request['db']['option4'],
        );
        $_SESSION['success'] = vars('success_traitupdt');
        redirect($base_url . 'Fragen');
    }

    private function questionnaireQuestionsDelete(int $question_id): void
    {
        global $base_url;
        $question = QuestionnaireQuestion::byId($question_id);
        if ($question == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url . 'Fragen');
            return;
        }
        $form = QuestionnaireQuestionsDeleteView::render($question);
        if (!$form->isFilled()) {
            return;
        }
        $question->delete();
        $_SESSION['success'] = vars('success_traitdel');
        redirect($base_url . 'Fragen');
    }

    private function questionnaireChooseObjective(int $goal_id): void
    {
        global $base_url;
        $goal = QuestionnaireGoal::byId($goal_id);
        if ($goal == null) {
            $_SESSION['error'] = vars('not_found');
            redirect($base_url . 'Fragen');
            return;
        }
        QuestionnaireChooseObjectiveView::render($goal);
    }

    private function questionnaireAssignment(): void
    {
        global $request, $base_url, $db, $aol_studiengang_table;
        $form = QuestionnaireAssignmentView::render($this->configuration_names, $this->configuration_questions);
        if (!$form->isFilled()) {
            return;
        }
        $db->execute_query("UPDATE $aol_studiengang_table SET questions=? WHERE id=?", [
            join(",", $request['db']['questions'] ?? []), $request['db']['study_type']
        ]);
        $_SESSION['success'] = vars('goals_assigned');
        redirect($base_url . 'Fragen');
    }

    private function aolExport(): void
    {
        // remove configuration without any questions as there is nothing to export.
        foreach ($this->configuration_names as $studiengang_id => $_) {
            if (count($this->configuration_questions[$studiengang_id]) == 0) {
                unset($this->configuration_questions[$studiengang_id]);
                unset($this->configuration_names[$studiengang_id]);
            }
        }

        global $db, $request, $aol_studiengang_table, $aol_table, $aol_answers_table, $base_url;
        $add_date = QuestionnaireExportView::render($this->configuration_names);

        if ($add_date->isFilled()) {
            $date_start = valid_date($request['post']['date_start']);
            $date_end = valid_date($request['post']['date_end']);
            $date_start_db = $date_start->format('Y-m-d');
            $date_end_db = $date_end->format('Y-m-d');

            $questions = array_filter(array_map(
                fn ($question_id) => QuestionnaireQuestion::byId($question_id),
                $this->configuration_questions[$request['db']['study_type']]
            ));

            if ($aol_table === 'lehre__project_studies') {
                $sql = "
                SELECT 
                    an.question_id, 
                    AVG(an.answer) AS average 
                FROM 
                    $aol_answers_table an 
                WHERE 
                    thesis_id IN (
                        SELECT 
                            a.id 
                        FROM 
                            $aol_table p
                            JOIN lehre__project_studies_link a ON FIND_IN_SET(p.studentid, a.students)
                            JOIN $aol_studiengang_table s ON s.id = p.type
                        WHERE 
                            a.active = 1 AND 
                            s.id = ? AND 
                            p.questionnaire_filled = 1 AND 
                            a.status = 4 AND 
                            a.date_abgabe >= ? AND 
                            a.date_abgabe <= ?
                    ) 
                GROUP BY 
                    an.question_id";
            } else {
                // For `lehre__abschlussarbeiten`
                $sql = "
                SELECT 
                    an.question_id, 
                    AVG(an.answer) AS average 
                FROM 
                    $aol_answers_table an 
                WHERE 
                    thesis_id IN (
                        SELECT 
                            a.id 
                        FROM 
                            $aol_table a
                            JOIN $aol_studiengang_table s ON s.id = a.type
                        WHERE 
                            a.active = 1 AND 
                            s.id = ? AND 
                            a.questionnaire_filled = 1 AND 
                            a.status = 4 AND 
                            a.date_abgabe >= ? AND 
                            a.date_abgabe <= ?
                    ) 
                GROUP BY 
                    an.question_id";
            }

            $params = [
                $request['db']['study_type'],
                $date_start_db,
                $date_end_db,
            ];

            $answers_req = $db->execute_query($sql, $params);

            if ($answers_req->num_rows == 0) {
                $_SESSION['error'] = vars('aol_no_answers');
                redirect($base_url);
            }
            $average_answers = [];
            while ($answ_tmp = $answers_req->fetch_assoc()) {
                $average_answers[$answ_tmp['question_id']] = $answ_tmp['average'];
            }

            foreach ($questions as $question) {
                if (!isset($average_answers[$question->id])) {
                    $average_answers[$question->id] = vars('unknown');
                }
            }

            $export_form = QuestionnaireExportView::renderExport($questions, $average_answers);
            if ($export_form->isFilled()) {
                $submission_dates = [];
                if ($aol_table == 'lehre__project_studies') {
                    $exp_answers_req = $db->execute_query("SELECT 
                        an.thesis_id,
                        ps.date_abgabe,
                        an.question_id, 
                        an.answer, 
                        an.student_id 
                    FROM 
                        `lehre__questionnaire_ps_answers` an 
                    JOIN (SELECT a.id, a.date_abgabe FROM lehre__project_studies p JOIN `lehre__project_studies_link` a ON FIND_IN_SET (p.studentid, a.students) JOIN lehre__project_studies_studiengang s ON s.id=p.type WHERE p.active AND p.questionnaire_filled AND a.status=4 AND s.id= ? AND a.date_abgabe>= ? AND a.date_abgabe<= ?) ps
                    ON 
                        an.thesis_id=ps.id
                    ", [
                        $request['db']['study_type'],
                        $date_start_db,
                        $date_end_db,
                    ]);

                    $answers = [];
                    while ($exp_tmp = $exp_answers_req->fetch_assoc()) {
                        $answers[$exp_tmp['student_id']][$exp_tmp['question_id']] = $exp_tmp['answer'];
                        $submission_dates[$exp_tmp['student_id']] = $exp_tmp['date_abgabe'];
                    }
                } else {
                    $exp_answers_req = $db->execute_query("SELECT 
                            an.thesis_id,
                            la.date_abgabe,
                            an.question_id, 
                            an.answer 
                        FROM 
                            `lehre__questionnaire_answers` an 
                        JOIN 
                            (SELECT a.id, a.date_abgabe FROM `lehre__abschlussarbeiten` a JOIN lehre__abschlussarbeiten_studiengang s ON s.id=a.type WHERE a.active AND a.questionnaire_filled AND a.status=4 AND s.id= ? AND a.date_abgabe>= ? AND a.date_abgabe<= ?) la 
                        ON 
                            an.thesis_id=la.id
                        ", [
                        $request['db']['study_type'],
                        $date_start_db,
                        $date_end_db,
                    ]);
                    $answers = [];
                    while ($exp_tmp = $exp_answers_req->fetch_assoc()) {
                        $answers[$exp_tmp['thesis_id']][$exp_tmp['question_id']] = $exp_tmp['answer'];
                        $submission_dates[$exp_tmp['thesis_id']] = $exp_tmp['date_abgabe'];
                    }
                }
                $data = [];
                foreach ($answers as $id => $ps_data) {
                    $row = [
                        'thesis_id' => $id,
                        'date' => format_date($submission_dates[$id]),
                    ];
                    foreach ($questions as $question) {
                        $row['answers'][$question->id] = $ps_data[$question->id] ?? vars('unknown');
                    }
                    $data[] = $row;
                }


                $filename = 'questionnaire_' . $this->configuration_names[$request['db']['study_type']] . '_' . $date_start_db . '-' . $date_end_db;
                $columns = ['Thesis ID', 'Date', ...array_map(fn (QuestionnaireQuestion $question) => $question->name, $questions)];

                $mapping = fn (array $entry): array => [
                    $entry['thesis_id'],
                    format_date($entry['date']),
                    ...$entry['answers']
                ];

                export($filename, $columns, $data, $mapping);
            }
        }
    }
}
