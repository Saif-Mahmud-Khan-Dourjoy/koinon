<?php

namespace koinon\models\common\questionnaire;

use koinon\models\common\CacheAll;

class QuestionnaireQuestion extends CacheAll
{
    /**
     * @param int $id
     * @param string $name
     * @param string[] $answers
     */
    public function __construct(
        public int    $id,
        public string $name,
        public array  $answers = [],
    ) {

    }

    /**
     * @param QuestionnaireObjective $objective
     * @return QuestionnaireQuestion[]
     */
    public static function forObjective(QuestionnaireObjective $objective): array
    {
        global $db, $aol_question_table;
        $result = [];
        $query_result = $db->execute_query(
            "SELECT * FROM $aol_question_table WHERE active AND objective_id=?",
            [$objective->id]
        );
        while ($row = $query_result->fetch_assoc()) {
            $question = new QuestionnaireQuestion(
                $row['id'],
                $row['question'],
                [
                    $row['option0'],
                    $row['option1'],
                    $row['option2'],
                    $row['option3'],
                    $row['option4'],
                ]
            );
            $result[$question->id] = $question;
        }
        return $result;
    }

    public static function create(
        QuestionnaireObjective $objective,
        string                 $question,
        string                 $option0,
        string                 $option1,
        string                 $option2,
        string                 $option3,
        string                 $option4
    ): QuestionnaireQuestion {
        global $db, $aol_question_table;
        $db->execute_query("INSERT INTO $aol_question_table
        (objective_id, question, option0, option1, option2, option3, option4) VALUES (?, ?, ?, ?, ?, ?, ?)", [
            $objective->id,
            $question,
            $option0,
            $option1,
            $option2,
            $option3,
            $option4,
        ]);
        $id = $db->insert_id;
        static::invalidateCache();
        QuestionnaireObjective::invalidateCache();
        QuestionnaireGoal::invalidateCache();
        $result = static::all()[$id];
        assert($result != null);
        return $result;
    }

    public static function byId(int $question_id): ?QuestionnaireQuestion
    {
        return static::all()[$question_id] ?? null;
    }

    /**
     * @return QuestionnaireQuestion[]
     */
    #[\Override]
    protected static function fetchAll(): array
    {
        $result = [];
        foreach (QuestionnaireObjective::all() as $objective) {
            foreach ($objective->questions as $question) {
                $result[$question->id] = $question;
            }
        }
        return $result;
    }

    public function delete(): void
    {
        global $db, $aol_question_table, $aol_studiengang_table;
        $db->execute_query("UPDATE $aol_question_table SET active=0 WHERE id=?", [$this->id]);
        $db->execute_query("UPDATE $aol_studiengang_table
            SET questions = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', questions, ','), CONCAT(',', ?, ','), ','))
            WHERE FIND_IN_SET(?, questions)", [$this->id, $this->id]);

    }

    public function setObjective(QuestionnaireObjective $objective): void
    {
        global $db, $aol_question_table;
        $db->execute_query("UPDATE $aol_question_table SET objective_id=? WHERE id=?", [$objective->id, $this->id]);
    }

    public function update(
        QuestionnaireObjective $objective,
        string                 $question,
        string                 $option0,
        string                 $option1,
        string                 $option2,
        string                 $option3,
        string                 $option4
    ): void {
        global $db, $aol_question_table;
        $db->execute_query(
            "UPDATE $aol_question_table SET
            objective_id=?, question=?, option0=?, option1=?, option2=?, option3=?, option4=? WHERE id=?",
            [
                $objective->id,
                $question,
                $option0,
                $option1,
                $option2,
                $option3,
                $option4,
                $this->id,
            ]
        );
    }
}
