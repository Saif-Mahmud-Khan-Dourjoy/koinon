<?php

namespace koinon\models\common\questionnaire;

use koinon\models\common\CacheAll;
use Override;

class QuestionnaireGoal extends CacheAll
{
    /**
     * @var array<QuestionnaireObjective>
     */
    public array $objectives = [];

    public function __construct(
        public int    $id,
        public string $name
    ) {

    }

    /**
     * @return QuestionnaireGoal[]
     */
    #[Override]
    public static function fetchAll(): array
    {
        global $db, $aol_goals_table;
        $result = [];
        $query_result = $db->execute_query("SELECT * FROM $aol_goals_table WHERE active");
        while ($row = $query_result->fetch_assoc()) {
            $goal = new QuestionnaireGoal(
                $row['id'],
                $row['goal'],
            );
            $goal->objectives = QuestionnaireObjective::forGoal($goal);
            $result[$goal->id] = $goal;
        }
        return $result;
    }

    public static function create(string $goal): void
    {
        global $db, $aol_goals_table;
        $db->execute_query("INSERT INTO $aol_goals_table (goal) VALUES (?)", [$goal]);
    }

    public static function byId(int $goal_id): ?QuestionnaireGoal
    {
        return static::all()[$goal_id] ?? null;
    }

    public function update(string $goal): void
    {
        global $db, $aol_goals_table;
        $db->execute_query("UPDATE $aol_goals_table SET goal=? WHERE id=?", [$goal, $this->id]);
    }

    public function delete(): void
    {
        global $db, $aol_goals_table;

        $db->execute_query("UPDATE $aol_goals_table SET active=0 WHERE active AND id=?", [$this->id]);
        foreach ($this->objectives as $objective) {
            $objective->delete();
        }
    }
}
