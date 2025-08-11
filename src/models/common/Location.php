<?php

namespace koinon\models\common;

enum Location: string
{
    case Bavaria = "BY";
    case BadenWuerttemberg = "BW";

    /**
     * @param Language|null $language
     * @return array<string, string>
     */
    public static function selections(?Language $language = null): array
    {
        $result = [];
        foreach (self::cases() as $location) {
            $result[$location->value] = $location->toString($language);
        }
        return $result;
    }

    public function toString(?Language $language): string
    {
        global $user_lang;
        if ($language == null) {
            $language = Language::from_string($user_lang);
        }
        if ($language == null) {
            $language = Language::English;
        }
        assert($language != null);
        return match($this) {
            Location::Bavaria => 'Bayern',
            Location::BadenWuerttemberg => 'Baden-Württemberg',
        };
    }
}
