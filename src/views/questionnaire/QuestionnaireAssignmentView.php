<?php

namespace koinon\views\questionnaire;

use koinon\models\common\questionnaire\QuestionnaireQuestion;
use PolyForm;
use Select;

class QuestionnaireAssignmentView
{
    /**
     * @param string[] $studiengang_types
     * @param int[][] $selected_questions
     * @return PolyForm
     */
    public static function render(
        array $studiengang_types,
        array $selected_questions,
    ): PolyForm {
        global $base_url, $request;
        $form = new PolyForm();
        $form->initialize($base_url . 'Zuweisung/');

        echo content(114);

        echo '<br>';
        echo '<nav class="nav nav-tabs">';
        echo '<a class="nav-link active amenu" href="' . $base_url . 'Zuweisung">' . vars('assign_traits') . '</a>';
        echo '<a class="nav-link amenu" href="' . $base_url . 'Fragen">' . vars('question') . '</a>';
        echo '<a class="nav-link amenu" href="' . $base_url . 'Zielsetzungen">' . vars('objective') . '</a>';
        echo '<a class="nav-link amenu" href="' . $base_url . 'Ziele">' . vars('goal') . '</a>';
        echo '</nav>';
        echo '<p></p>';

        $form->add((new Select('study_type', $studiengang_types, true, onchange: "document.forms[0].submit();", ))
            ->setDefaultValue($request['db']['study_type'] ?? '')->setRequired(false));

        if ($request['db']['study_type'] ?? false) {
            $form->input_hidden("go", "true");
            $form->checkbox(
                'questions',
                array_map(fn (QuestionnaireQuestion $question) => $question->name, QuestionnaireQuestion::all()),
                $selected_questions[$request['db']['study_type']] ?? []
            );
        }
        if ((!isset($request['db']['go']) && !isset($request['db']['questions'])) || !isset($_SESSION['study_type_store'])
            || !isset($request['db']['study_type']) || $_SESSION['study_type_store'] != $request['db']['study_type']) {
            if (isset($request['db']['study_type'])) {
                // the session just prevents the form from submitting when the user selects another study_type
                $_SESSION['study_type_store'] = $request['db']['study_type'];
            }
            $form->invalidate_silently();
        }

        $form->transact(vars('submit'), $base_url . 'Fragen');
        return $form;
    }
}
