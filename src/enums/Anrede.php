<?php

namespace koinon\enums;

// [-1 => vars('preselect_option'), 0 => vars('gender_not_defined'), 1 => vars('gender_male'), 2 => vars('gender_female')];
enum Anrede: int
{
    case Preselect = -1;
    case Undef = 0;
    case Male = 1;
    case Female = 2;

    public static function selections(): array
    {
        return [
            self::Preselect->value => vars('preselect_option'),
            self::Undef->value => vars('gender_not_defined'),
            self::Male->value => vars('gender_male'),
            self::Female->value => vars('gender_female'),
        ];
    }
}
