<?php

namespace koinon\projectstudies\models;

use koinon\models\common\Language;

enum ProjectstudyPresentationOptions: int
{
    case NoPresentation = 1;
    case UngradedPresentation = 2;
    case GradedPresentation = 3;


    /**
     * @param Language|null $language
     * @return array<int, string>
     */
    public static function selections(?Language $language = null): array
    {
        $result = [];
        foreach (self::cases() as $option) {
            $result[$option->value] = $option->toString($language);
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
                ProjectstudyPresentationOptions::NoPresentation => 'presentation_none',
                ProjectstudyPresentationOptions::UngradedPresentation => 'presentation_without_grade',
                ProjectstudyPresentationOptions::GradedPresentation => 'presentation_with_grade',
            },
            $language == Language::German ? 'de' : 'en'
        );
    }
}
