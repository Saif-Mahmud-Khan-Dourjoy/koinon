<?php

namespace koinon\models\common\duration;

use koinon\models\common\Language;

enum DurationUnit: string
{
    case Month = 'month';
    case Week = 'week';

    /**
     * @param Language|null $language
     * @return array<string, string>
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
            $language = Language::English;
        }
        return vars($this->value, $language == Language::German ? 'de' : 'en');
    }
}
