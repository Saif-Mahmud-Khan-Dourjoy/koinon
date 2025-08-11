<?php

class QuestionnaireAolController
{
    public function __construct(protected QuestionnaireAolView $view, protected QuestionnaireAolModel $model, protected string $url_lang, protected string $file_url, protected mysqli_ext $db, protected string $url_ftp)
    {
    }


    /**
     * @param array<string, mixed> $request
    */
    public function handleRequest($request): void
    {
        global $request;
        $level_of_degree = [1 => "B.Sc", 2 => "M.Sc"];

        if (isset($request['get']['question'])) {
            $fields = ['objective'];
            foreach ($fields as $tmp_arr) {
                $request['db'][$tmp_arr] ??= '';
            }

            $add_obj_form = new PolyForm();

            echo '<h1>'.vars('lehre_questionnaire_mgmt').'</h1>';
            echo '<h2>'.vars('Add Objective').'</h2>';

            $add_obj_form->initialize($this->url_lang . $this->file_url . 'question/', 'submit');

            //validation function

            $objective_validation = fn ($value) => strlen((string)$value) === 0 ? vars('enter_valid_data') : 0;

            //add fields
            $add_obj_form->add(
                (new TextArea('objective'))
                    ->setDefaultValue($request['db']['objective'])
                    ->setValidation($objective_validation)
            );
            $add_obj_form->transact(vars('Next'), $this->url_lang . $this->file_url);

            if ($add_obj_form->isFilled()) {

                $insert_query = $this->model->saveQuetion($request);
                $_SESSION['success'] = vars('success_objsubm');
                redirect($this->url_lang . $this->file_url);
            }

        }

        if (isset($request['get']['edit_question'])) {
            if ((int)$request['get']['edit_question'] > 0) {
                $question = $this->model->getQuestions($request);

                if (!$question) {
                    $_SESSION['error'] = vars('not found');
                    redirect($this->url_lang . $this->file_url);
                }
                $request['db']['objective'] ??= $question['question'];
            }

            $edit_obj_form = new PolyForm();

            echo '<h1>'.vars('lehre_questionnaire_mgmt').'</h1>';
            echo '<h2>'.vars('edit').' '.vars('objective').'</h2>';

            $edit_obj_form->initialize($this->url_lang . $this->file_url . 'edit_question/'.$request['get']['edit_question'], 'submit');
            $edit_obj_validation = fn ($value) => strlen((string)$value) === 0 ? vars('enter_valid_data') : 0;

            $edit_obj_form->add(
                (new TextArea('objective'))
                    ->setDefaultValue($request['db']['objective'])
                    ->setValidation($edit_obj_validation)
            );

            $edit_obj_form->transact(vars('Next'), $this->url_lang . $this->file_url);

            if ($edit_obj_form->isFilled()) {
                $edit_query = $this->model->updateQuestion($request);

                $_SESSION['success'] = vars('success_objsubm');
                redirect($this->url_lang . $this->file_url);
            }

        }

        if (isset($request['get']['delete_question'])) {

            $id = $request['get']['delete_question'];
            $edit_query = $this->model->deleteQuestion($id);
            $_SESSION['success'] = vars('delete');
            redirect($this->url_lang . $this->file_url);
        }


        if (isset($request['get']['assign'])) {
            $all_lms_query = $this->model->getAssignarr();
            $fields = ['r', 'objective'];
            foreach ($fields as $tmp_arr) {
                $request['db'][$tmp_arr] ??= '';
                $repair[$tmp_arr] = false;
            }
            if (isset($request['post']['submit'])) {
                $error = 0;
                if (empty($request['db']['r'])) {
                    $error++;
                    $error_append = ' Please Select Study ';
                    $repair['studies'] = true;
                }

                if (empty($request['post']['objective'])) {
                    $error++;
                    $error_append = ' Please Select Objective ';
                    $repair['objective'] = true;
                }

                if ($error > 0) {
                    unset($request['post']['submit']);
                    $request['sess']['error'] = vars('enter_valid_data');
                    //$request['sess']['error'] .= $error_append;
                } else {
                    $aol_questions = implode(',', $request['post']['objective']);
                    $update_query = $this->model->updateObjective($request, $aol_questions);
                    $_SESSION['success'] = vars('objective').' '.vars('edit');
                    redirect($this->url_lang . $this->file_url.'assign?r='.$request['db']['r']);
                }

            }

            if (!isset($request['post']['submit'])) {


                $trait_selected = [];

                $study_type['0'] = vars('preselect_option');
                while ($lms_row = $all_lms_query->fetch_assoc()) {
                    $study_type[$lms_row['id']] = $level_of_degree[$lms_row['degreelevel']].'-'.$lms_row['name'];
                    $qids = '';
                    $qids = $lms_row['aol_questions'] ?? '';
                    $trait_selected[$lms_row['id']] = explode(',', (string) $qids);
                }

                $stu_objective_query = $this->model->activeQuestions();
                $stu_objective = [];
                while ($question_row = $stu_objective_query->fetch_assoc()) {
                    $stu_objective[$question_row['id']] = $question_row['question'];
                }

                if ($request['db']['r'] > 0) {
                    if (empty($stu_objective)) {
                        $_SESSION['error'] = vars('empty_learning_objective');
                        redirect($this->url_lang . $this->file_url . 'assign');
                    }
                }
                global $userdata;
                require_once($this->url_ftp . 'templates/top.php');
                $this->view->renderAssign($this->url_lang, $this->file_url);

                $this->view->renderAssignForm($study_type, $this->url_lang, $this->file_url, $trait_selected, $stu_objective, $repair);
            }

            require_once($this->url_ftp . 'templates/bottom.php');

        }

        if (isset($request['get']['edit_assignment'])) {
            $id = $request['get']['edit_assignment']; // lms id

            $fields = ['objective'];
            foreach ($fields as $tmp_arr) {
                $request['db'][$tmp_arr] ??= '';
                $repair[$tmp_arr] = false;
            }

            if (isset($request['post']['submit'])) {
                $error = 0;
                if (!isset($request['post']['objective']) || $request['post']['objective'] == '') {
                    $error++;
                    $repair['objective'] = true;
                }
                if ($error > 0) {
                    $request['sess']['error'] = vars('enter_valid_data');
                    unset($request['post']['submit']);
                } else {

                    $question_ids_a = $request['post']['objective'];
                    $question_ids = '';
                    foreach ($question_ids_a as $question_id) {
                        if ($question_id != '') {
                            $question_ids = $question_ids . $question_id . ',';
                        }
                    }
                    $question_ids = rtrim($question_ids, ',');
                    $update_query = $this->model->updateQuestionsId($question_ids, $id);
                    $_SESSION['success'] = vars('edit').' '.vars('objective');

                    redirect($this->url_lang . $this->file_url. 'assign');
                }

            }

            if (!isset($request['post']['submit'])) {
                global $userdata;
                require_once($this->url_ftp . 'templates/top.php');

                $questions = [];

                $lms_query = $this->model->getStudeingang($id);

                $get_questions_query = $this->model->studyObjective();

                foreach ($get_questions_query as $question_row) {
                    $questions[$question_row['id']] = $question_row['question'];
                }

                $this->view->renderSubmit($level_of_degree, $lms_query, $this->url_lang, $this->file_url, $id, $questions, $repair);

                require_once($this->url_ftp . 'templates/bottom.php');
            }

        }

        if (
            !isset($request['get']['question']) && !isset($request['get']['edit_question'])
            && !isset($request['get']['delete_question']) && !isset($request['get']['assign'])
            && !isset($request['get']['edit_assignment'])
        ) {
            global $userdata;
            require_once($this->url_ftp . 'templates/top.php');

            $get_questions_query = $this->model->studyObjective();
            $this->view->render($get_questions_query, $this->url_lang, $this->file_url);

            require_once($this->url_ftp . 'templates/bottom.php');
        }

    }
}
