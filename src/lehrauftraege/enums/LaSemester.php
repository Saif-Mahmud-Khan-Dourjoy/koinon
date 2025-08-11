<?php

namespace koinon\lehrauftraege\enums;

// what enum represents:
//$semester_options = [-1 => vars('preselect_option'), 'ws' => 'WS', 'ss' => 'SS', 'wsss' => vars('both')];
//$sem_switch = ['ws' => 'WS', 'ss' => 'SS', 'wsss' => 'WS & SS', '' => '( - )'];
enum LaSemester: string
{
    case Preselect = '-1';
    case WS = 'ws';
    case SS = 'ss';
    case Both = 'wsss';
    case NA = '';
    public static function selections(): array
    {
        return [
            self::Preselect->value => vars('preselect_option'),
            self::WS->value => 'WS',
            self::SS->value => 'SS',
            self::Both->value => vars('both'),
        ];
    }
    public static function options(): array
    {
        return [
            self::NA->value => ('-'),
            self::WS->value => 'WS',
            self::SS->value => 'SS',
            self::Both->value => vars('both'),
        ];
    }
}
