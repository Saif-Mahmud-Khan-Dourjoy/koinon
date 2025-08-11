<?php

namespace koinon\models\common\questionnaire;

use koinon\models\common\CacheAll;
use Override;

class QuestionnaireObjective extends CacheAll
{
    /**
     * @var array<int, QuestionnaireQuestion>
     */
    public array $questions = [];

    public function __construct(
        public int    $id,
        public string $name,
    ) {
    }

    /**
     * @param QuestionnaireGoal $goal
     * @return QuestionnaireObjective[]
     */
    public static function forGoal(QuestionnaireGoal $goal): array
    {
        global $db, $aol_objectives_table;
        $result = [];
        $query_result = $db->execute_query("SELECT * FROM $aol_objectives_table WHERE active AND goal=?", [$goal->id]);
        while ($row = $query_result->fetch_assoc()) {
            $objective = new QuestionnaireObjective(
                $row['id'],
                $row['objective']
            );
            $objective->questions = QuestionnaireQuestion::forObjective($objective);
            $result[$objective->id] = $objective;
        }
        return $result;
    }

    public static function create(QuestionnaireGoal $goal, string $objective): void
    {
        global $db, $aol_objectives_table;
        $db->execute_query("INSERT INTO $aol_objectives_table (goal, objective) VALUES (?, ?)", [$goal->id, $objective]);
    }

    /**
     * @return QuestionnaireObjective[]
     */
    #[Override]
    protected static function fetchAll(): array
    {
        $objectives = [];
        foreach (QuestionnaireGoal::all() as $goal) {
            foreach ($goal->objectives as $objective) {
                $objectives[$objective->id] = $objective;
            }
        }
        return $objectives;
    }

    public function delete(): void
    {
        global $db, $aol_objectives_table;
        $db->execute_query("UPDATE $aol_objectives_table SET active=0 WHERE id=?", [$this->id]);
        foreach ($this->questions as $question) {
            $question->delete();
        }
    }

    public function update(QuestionnaireGoal $goal, string $objective): void
    {
        global $db, $aol_objectives_table;
        $db->execute_query("UPDATE $aol_objectives_table SET goal=?, objective=? WHERE id=?", [$goal->id, $objective, $this->id]);
    }
}
