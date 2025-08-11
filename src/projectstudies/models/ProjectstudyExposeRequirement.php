<?php

namespace koinon\projectstudies\models;

use koinon\models\common\Language;

enum ProjectstudyExposeRequirement: int
{
    case None = 0;
    case Confirmation = 1;
    case Upload = 2;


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
                ProjectstudyExposeRequirement::None => 'expose_none',
                ProjectstudyExposeRequirement::Confirmation => 'expose_confirmation',
                ProjectstudyExposeRequirement::Upload => 'expose_upload',
            },
            $language == Language::German ? 'de' : 'en'
        );
    }
}
