<?php

namespace koinon\lehrauftraege\enums;

//$vl_type_options = [-1 => vars('preselect_option'), 1 => vars('vorlesung'), 2 => vars('Exercise'), 3 => 'Seminar', 4 => vars('tutorial'), 5 => vars('practical')];
//db column 'type'
enum LaVlTypes: int
{
    case Preselect = -1;
    case All = 0;
    case Lecture = 1;
    case Exercise = 2;
    case Seminar = 3;
    case Tutorial = 4;
    case Practica = 5;
    case Project = 6;
    public static function selections(): array
    {
        return [
            self::Preselect->value => vars('preselect_option'),
            self::Lecture->value => vars('vorlesung'),
            self::Exercise->value => vars('Exercise'),
            self::Seminar->value => 'Seminar',
            self::Tutorial->value => vars('tutorial'),
            self::Practica->value => vars('practical'),
            self::Project->value => vars('Project'),
        ];
    }
    public static function options(): array
    {
        return [
            self::All->value => vars('all_course_types'),
            self::Lecture->value => vars('vorlesung'),
            self::Exercise->value => vars('Exercise'),
            self::Seminar->value => 'Seminar',
            self::Tutorial->value => vars('tutorial'),
            self::Practica->value => vars('practical'),
            self::Project->value => vars('Project'),
        ];
    }
}
