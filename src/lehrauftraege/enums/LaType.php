<?php

namespace koinon\lehrauftraege\enums;

//$this->la_types = [1 => vars('la_all'), 2 => vars('la_not_renewal'), 3 => vars('la_renewal')];

enum LaType: int
{
    case All = 1;
    case NotRenewal = 2;
    case Renewal = 3;

    public static function options(): array
    {
        return [
            self::All->value => vars('la_all'),
            self::NotRenewal->value => vars('la_not_renewal'),
            self::Renewal->value => vars('la_renewal'),
        ];
    }
}
