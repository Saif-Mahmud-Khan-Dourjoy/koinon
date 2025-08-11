<?php

namespace koinon\projectstudies\views\chair;

use koinon\models\common\questionnaire\Questionnaire;
use koinon\projectstudies\models\Projectstudy;
use PolyForm;
use Radio;

class ProjectstudyQuestionnaireView
{
    /**
     * @param Projectstudy $projectstudy
     * @param array<string, Questionnaire> $questionnaires
     * @return PolyForm
     */
    public static function render(Projectstudy $projectstudy, array $questionnaires): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . "Questionnaire/" . $projectstudy->id);

        echo '<h1>' . vars('questionnaire') . '</h1>';
        foreach ($projectstudy->students as $student) {
            if (!isset($questionnaires[$student->matrikel])) {
                continue;
            }
            echo '<h2>' . $projectstudy->title_temp . ' - ' . $student->lastname . ', ' . $student->firstname . '</h2>';
            $questionnaire = $questionnaires[$student->matrikel];
            foreach ($questionnaire->goals as $goal) {
                echo '<br>';
                echo '<h3>' . vars('goal') . ': ' . $goal->name . '</h3>';
                foreach ($goal->objectives as $objective) {
                    echo '<h4>' . vars('objective') . ': ' . $objective->name . '</h4>';
                    echo '<br>';
                    foreach ($objective->questions as $question) {
                        $options = [];
                        foreach ($question->answers as $option_number => $answer) {
                            $options[$option_number] = vars("option" . $option_number) . ' - ' . $answer;
                        }
                        $select = new Radio($student->matrikel . '_' . $question->id, $options);
                        if (isset($questionnaire->selected_answers[$question->id])) {
                            $select->setDefaultValue($questionnaire->selected_answers[$question->id]);
                        }
                        $select->setTitle($question->name);
                        $form->add($select);
                    }
                }
            }
        }
        $form->transact(vars('submit'), $base_url);
        return $form;
    }
}
