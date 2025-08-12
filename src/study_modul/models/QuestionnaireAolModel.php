<?php

class QuestionnaireAolModel
{
    public function __construct(protected mysqli_ext $db)
    {
    }


    /**
     * @param array<string, mixed> $request
     * @return bool True if the insert was successful, false otherwise.
    */
    public function saveQuetion(array $request): bool
    {
        if (!isset($request['db']['objective'])) {
            return false;
        }

        return (bool) $this->db->execute_query(
            "INSERT INTO modules__questionnaire_questions (question) VALUES (?)",
            [$request['db']['objective']]
        );
    }


    /**
     * @param array<string, mixed> $request
     * @return array<string, mixed>|false
    */
    public function getQuestions(array $request): array | false
    {
        if (!isset($request['get']['edit_question'])) {
            return false;
        }

        $result = $this->db->execute_query("SELECT * FROM `modules__questionnaire_questions` WHERE `active` = '1' and `id` = ?", [$request['get']['edit_question']]);

        if (!$result instanceof \mysqli_result || $result->num_rows !== 1) {
            return false;
        }

        $row = $result->fetch_assoc();
        return is_array($row) ? $row : false;
    }

    /**
     * @param array<string, mixed> $request
    */
    public function updateQuestion(array $request): bool
    {
        return (bool) $this->db->execute_query(
            "UPDATE `modules__questionnaire_questions` SET `question` = ? WHERE `id` = ?",
            [$request['post']['objective'], (int) $request['get']['edit_question']]
        );
    }

    public function deleteQuestion(int|string $id): bool
    {
        return (bool) $this->db->execute_query(
            "UPDATE `modules__questionnaire_questions` SET `active` = 0 WHERE `id` = ?",
            [$id]
        );
    }

    public function getAssignarr(): bool|mysqli_result
    {
        return $this->db->execute_query("SELECT sg.name, lms.* FROM `studiengang` sg INNER JOIN `modules__studiengang` lms ON sg.id = lms.studiengang WHERE lms.active = '1' and lms.aol = '1'", []);
    }

    /**
     * @param array<string, mixed> $request
     * @param string $aol_questions
     * @return bool
     */
    public function updateObjective(array $request, string $aol_questions): bool
    {
        return (bool) $this->db->execute_query("UPDATE `modules__studiengang` SET `aol_questions` = ? WHERE `id`=?", [$aol_questions, $request['db']['r']]);
    }

    /**
     * @return array<int, array<string, mixed>>
    */
    public function studyObjective(): array
    {
        $result = $this->db->execute_query("SELECT * FROM `modules__questionnaire_questions` where `active` = 1", []);

        if (!$result instanceof \mysqli_result) {
            return []; // Return an empty array on failure
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function activeQuestions(): bool|mysqli_result
    {
        return $this->db->execute_query("SELECT * FROM `modules__questionnaire_questions` where `active` = 1", []);
    }

    public function updateQuestionsId(string $question_ids, int|string $id): bool
    {
        return (bool) $this->db->execute_query("UPDATE `modules__studiengang` SET `aol_questions` = ? WHERE `id` = ?", [$question_ids, $id]);
    }


    /**
     * @param int|string $id
     * @return array<string, mixed>
    */
    public function getStudeingang(int|string $id): array
    {
        $result = $this->db->execute_query("SELECT sg.name, lms.* FROM `studiengang` sg INNER JOIN `modules__studiengang` lms ON sg.id = lms.studiengang WHERE lms.active = '1' and lms.id =?", [$id]);

        if (!$result instanceof \mysqli_result) {
            return [];
        }

        $row = $result->fetch_assoc();

        return is_array($row) ? $row : [];
    }
}
