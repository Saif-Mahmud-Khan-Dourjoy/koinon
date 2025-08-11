<?php

namespace koinon\time_tracking\enums;

enum LeaveReasonEnum: int
{
    case SickLeave = 0;
    case Vacation = 1;
    case FlexTime = 2;

    public function getLabel(): string
    {
        return match($this) {
            self::SickLeave => vars('sickness'),
            self::Vacation => vars('holiday'),
            self::FlexTime => vars('extra'),
        };
    }

    public static function selections(): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $result[$case->value] = $case->getLabel();
        }
        return $result;
    }
}
