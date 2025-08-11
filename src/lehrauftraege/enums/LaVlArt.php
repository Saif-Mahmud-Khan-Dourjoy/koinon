<?php

namespace koinon\lehrauftraege\enums;

//[0 => vars('all_vl_art'), 1 => vars('compulsory'), 2 => vars('elective_comp'), 3 => vars('elective'),
// 4 => vars('others')];
enum LaVlArt: int
{
    case All = 0;
    case Compulsory = 1;
    case Elective_comp = 2;
    case Elective = 3;
    case Other = 4;
    public static function options(): array
    {
        return [
            self::All->value => vars('all_vl_art'),
            self::Compulsory->value => vars('compulsory'),
            self::Elective_comp->value => vars('elective_comp'),
            self::Elective->value => vars('elective'),
            self::Other->value => vars('others'),
        ];
    }
}
