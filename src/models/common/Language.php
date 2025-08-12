<?php

namespace koinon\models\common;

enum Language: int
{
    case German = 1;
    case English = 2;

    public static function from_string(?string $value): ?Language
    {
        if (!$value) {
            return null;
        }
        return match ($value) {
            'de', 'DE', 'german', 'German', 'Deutsch' => Language::German,
            'en', 'EN', 'english', 'English' => Language::English,
            default => null,
        };
    }

    public static function toString(?Language $value, ?Language $language = null): ?string
    {
        return match ($value) {
            Language::German => vars('german'),
            Language::English => vars('english'),
            default => null,
        };
    }

    /**
     * @param Language|null $language
     * @return array<int, string>
     */
    public static function selections(?Language $language = null): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $asString = Language::toString($case, $language);
            assert($asString != null);
            $result[$case->value] = $asString;
        }
        return $result;
    }
}
