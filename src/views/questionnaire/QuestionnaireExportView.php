<?php

namespace koinon\views\questionnaire;

use DateInput;
use koinon\models\common\questionnaire\QuestionnaireQuestion;
use PolyForm;
use Select;

class QuestionnaireExportView
{
    /**
     * @param string[] $study_type
     * @return PolyForm
     */
    public static function render(array $study_type): PolyForm
    {
        global $base_url;
        $add_date = new PolyForm();
        $add_date->initialize($base_url, 'step1');
        echo content(106);
        echo '<h2>' . vars('timeframe_d') . '</h2>';
        $add_date->add(new DateInput('date_start'));
        $validateEnd = function ($data) {
            global $request;
            if ($start = valid_date($request['post']['date_start'])) {
                return $start > valid_date($data) ? vars('end_time_must_be_greater_than_start_time') : 0;
            }
            return 0;
        };
        $add_date->add((new DateInput('date_end'))->setValidation($validateEnd));
        $add_date->add(new Select('study_type', $study_type, true));
        $add_date->transact(vars('submit'), $base_url);
        return $add_date;
    }

    /**
     * @param QuestionnaireQuestion[] $questions
     * @param string[] $answers
     * @return PolyForm
     */
    public static function renderExport(array $questions, array $answers): PolyForm
    {
        global $base_url, $request;
        $export_form = new PolyForm();
        $export_form->initialize($base_url, 'export');

        echo content(106);

        echo '<h2>' . vars('corresp_traits') . '</h2>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>' . vars('question') . '</th><th>' . vars('average') . '</th></tr></thead>';
        foreach ($questions as $question) {
            echo '<tr><td>' . $question->name . '</td>';
            echo '<td>' . $answers[$question->id] . '</td>';
            echo '</tr>';
        }
        echo '</table>';

        $export_form->input_hidden('step1', 'true');
        $export_form->input_hidden('csrf_token_step1', $request['db']['csrf_token_step1']);
        $export_form->input_hidden('date_start', $request['db']['date_start']);
        $export_form->input_hidden('date_end', $request['db']['date_end']);
        $export_form->input_hidden('study_type', $request['db']['study_type']);
        $export_form->transact('Export');
        return $export_form;
    }
}
