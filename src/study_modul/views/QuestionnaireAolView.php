<?php

class QuestionnaireAolView
{
    public function renderAssign(string $url_lang, string $file_url): void
    {
        echo '<h1>'.vars('assign').' '.vars('objective').'</h1>';
        echo content('3006');

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu active" href="' . $url_lang . $file_url . 'assign">'.vars('assign').' '.vars('objective').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $url_lang . $file_url . '?objective">'.vars('objective').'</a></li>';
        echo '</ul>';
        echo '<p></p>';

    }

    /**
     * @param array<int, string> $study_type
     * @param string $url_lang
     * @param string $file_url
     * @param array<int|string, list<string>> $trait_selected
     * @param array<int, string> $stu_objective
     * @param array<string, bool> $repair
     */
    public function renderAssignForm(array $study_type, string $url_lang, string $file_url, array $trait_selected, array $stu_objective, array $repair): void
    {

        global $request;
        $round_select = new Form();

        $round_select->switch_round($study_type, $request['db']['r']);


        $st_q = new Form();
        $st_q->initialize($url_lang . $file_url .'assign/?r='.$request['db']['r'], 'submit');

        if ($request['db']['r'] > 0) {
            $st_q->checkbox('objective', $stu_objective, $trait_selected[$request['db']['r']], $repair['objective']);
            $st_q->transact(vars('submit'), $url_lang . $file_url);

        }

        echo '</table>';
        echo '<p><a href="'.$url_lang.$file_url.'" class="btn btn-secondary" role="button"> '.vars('back').'</a></p>';

    }

    /**
     * @param array<int, string> $level_of_degree
     * @param array<string, mixed> $lms_query
     * @param string $url_lang
     * @param string $file_url
     * @param int|string $id
     * @param array<int, string> $questions
     * @param array<string, bool> $repair
     */
    public function renderSubmit(array $level_of_degree, array $lms_query, string $url_lang, string $file_url, int|string $id, array $questions, array $repair): void
    {
        echo '<h1>'.vars('assign').' '.vars('objective').'</h1>';
        echo '<h2>'.$level_of_degree[$lms_query['degreelevel']].'-'.$lms_query['name'].'</h2>';

        // get all the questions that belong to our current LMS. and use it as my value.
        $form = new Form();
        $form->initialize($url_lang . $file_url . 'edit_assignment/'.$id, 'submit');
        $form->checkbox('objective', $questions, explode(',', (string) $lms_query['aol_questions']), $repair['objective']);

        $form->transact('Next');

        echo '<p><a href="'.$url_lang.$file_url.'assign" class="btn btn-secondary" role="button"> '.vars('back').'</a></p>';

    }

    /**
     * @param array<int, array<string, mixed>> $get_questions_query
     * @param string $url_lang
     * @param string $file_url
     */
    public function render(array $get_questions_query, string $url_lang, string $file_url): void
    {
        echo '<h1>'.vars('lehre_questionnaire_mgmt').'</h1>';
        echo content(3005);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="' . $url_lang . $file_url . 'assign">'.vars('assign').' '.vars('objective').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link active amenu" href="' . $url_lang . $file_url . '?objective">'.vars('objective').'</a></li>';
        echo '<div class="ms-auto"><a href="' . $url_lang . $file_url . 'question" class="btn btn-sm btn-primary" role="button"><span  aria-hidden="true" class="glyphicon glyphicon-plus"></span> '.vars('add_objectives').' </a></div>';
        echo '</ul>';
        echo '<p></p>';

        //echo '<a href="' . $url_lang . $file_url . 'question/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('Add Objective') . '</a>';
        //echo '<a href="' . $url_lang . $file_url . 'assign/" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-link" aria-hidden="true"></span> ' . vars('assign') . '</a>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th class="col-lg-10">'.vars('objective').'</th><th class="col-lg-2">'.vars('Action').'</th></tr></thead>';

        foreach ($get_questions_query as $objective_row) {
            echo '<tr>';
            echo '<td>'. htmlspecialchars((string) $objective_row['question']) . '</td>';
            echo '<td>';
            echo '<a class="btn btn-primary" href="' . $url_lang . $file_url. 'edit_question/' . $objective_row['id'] . '"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . ' </a>';
            echo '<a class="btn btn-danger" href="' . $url_lang . $file_url. 'delete_question/' . $objective_row['id'] . '"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . ' </a>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }

}
