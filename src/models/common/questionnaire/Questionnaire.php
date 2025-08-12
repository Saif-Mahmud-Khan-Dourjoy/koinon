<?php

namespace koinon\models\common\questionnaire;

class Questionnaire
{
    /**
     * @param QuestionnaireGoal[] $goals
     * @param array<int, int> $selected_answers
     */
    public function __construct(
        public array $goals,
        public array $selected_answers,
    ) {

    }
}
