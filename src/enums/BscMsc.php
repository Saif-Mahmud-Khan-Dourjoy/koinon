<?php

namespace koinon\enums;

// [-1 => vars('preselect_option'), 0 => vars('undefined'), 1 => 'B.Sc.', 2 => 'M.Sc.'];

enum BscMsc: int
{
    case Preselect = -1;
    case Undef = 0;
    case Bsc = 1;
    case Msc = 2;

    public static function selections(): array
    {
        return [
            self::Preselect->value => vars('preselect_option'),
            self::Undef->value => vars('undefined'),
            self::Bsc->value => 'B.Sc.',
            self::Msc->value => 'M.Sc.',
        ];
    }
}
