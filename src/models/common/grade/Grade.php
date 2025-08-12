<?php

namespace koinon\models\common\grade;

use koinon\models\common\CacheAll;
use koinon\models\common\Language;
use Override;
use Stringable;

class Grade extends CacheAll implements Stringable
{
    public function __construct(
        public int          $id,
        public float        $order,
        public string       $key,
        public string       $grade_en,
        public string       $grade_de,
        public GradingScale $grading_scale,
        public ?string      $grade_comment_key,
        public GradeType    $grade_type,
    ) {
    }

    public static function byId(?int $id): ?Grade
    {
        return $id ? Grade::all()[$id] ?? null : null;
    }

    /**
     * @return Grade[]
     */
    #[Override]
    protected static function fetchAll(): array
    {
        global $db;
        $query_result = $db->execute_query("SELECT * FROM grading_sys WHERE abschlussid = ?", [16]);
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $grading_scale = new GradingScale(
                $row['grading_scale_key'],
                $row['grading_scale_name'],
            );
            $grade = new Grade(
                $row['id'],
                floatval($row['order']),
                $row['key'],
                $row['grade_en'],
                $row['grade_de'],
                $grading_scale,
                $row['grade_comment_key'],
                GradeType::from($row['grade_type']),
            );
            $result[$grade->id] = $grade;
        }
        return $result;
    }

    #[Override]
    public function __toString(): string
    {
        return $this->toString();
    }

    public function toString(?Language $language = null): string
    {
        global $user_lang;
        if ($language == null) {
            $language = Language::from_string($user_lang);
        }
        if ($language == null) {
            // absolute fall back
            $language = Language::German;
        }
        return match ($language) {
            Language::German => $this->grade_de,
            Language::English => $this->grade_en,
        };
    }
}
