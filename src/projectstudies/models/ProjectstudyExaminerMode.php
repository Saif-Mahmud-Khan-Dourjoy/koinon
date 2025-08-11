<?php

namespace koinon\projectstudies\models;

use koinon\models\common\Language;

enum ProjectstudyExaminerMode: int
{
    case NoExaminer = 1;
    case OptionalExaminer = 2;
    case ExactlyOneExaminer = 3;
    case OneOrTwoExaminer = 4;
    case TwoExaminers = 5;

    /**
     * @param Language|null $language
     * @return array<int, string>
     */
    public static function selections(?Language $language = null): array
    {
        $result = [];
        foreach (self::cases() as $mode) {
            $result[$mode->value] = $mode->toString($language);
        }
        return $result;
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
        return vars(
            match ($this) {
                ProjectstudyExaminerMode::NoExaminer => 'examiner_none',
                ProjectstudyExaminerMode::OptionalExaminer => 'examiner_optional',
                ProjectstudyExaminerMode::ExactlyOneExaminer => 'examiner_exactly_one',
                ProjectstudyExaminerMode::OneOrTwoExaminer => 'examiner_min_one',
                ProjectstudyExaminerMode::TwoExaminers => 'examiner_two',
            },
            $language == Language::German ? 'de' : 'en'
        );
    }

    /**
     * @return int[]
     */
    public function compatible_counts(): array
    {
        return match ($this) {
            ProjectstudyExaminerMode::NoExaminer => [0],
            ProjectstudyExaminerMode::OptionalExaminer => [0, 1],
            ProjectstudyExaminerMode::ExactlyOneExaminer => [1],
            ProjectstudyExaminerMode::OneOrTwoExaminer => [1, 2],
            ProjectstudyExaminerMode::TwoExaminers => [2]
        };
    }
}
