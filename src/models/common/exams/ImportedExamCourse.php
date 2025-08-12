<?php

namespace koinon\models\common\exams;

class ImportedExamCourse
{
    /**
     * @param string $exam_code
     * @return array{title_de: string, title_en: string}|null
     */
    public static function getTitlesFromCode(string $exam_code): ?array
    {
        global $db;
        $result = $db->execute_query(
            "SELECT title_de, title_en FROM source__exam_courses WHERE exam_code=? ORDER BY uid DESC",
            [$exam_code]
        );
        if ($result->num_rows == 0) {
            return null;
        }
        return $result->fetch_assoc();
    }
}
