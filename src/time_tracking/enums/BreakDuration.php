<?php

namespace koinon\time_tracking\enums;

enum BreakDuration: int
{
    case SHORT = 30;
    case LONG = 45;

    public function getLabel(): string
    {
        return match($this) {
            self::SHORT => 'Short Break',
            self::LONG => 'Long Break'
        };
    }

    public static function fromWorkingHours(float $working_hours): int
    {
        return match(true) {
            $working_hours > 6 && $working_hours < 9 => self::SHORT->value,
            $working_hours >= 9 => self::LONG->value,
            default => 0,
        };
    }

    public function getMinutes(): int
    {
        return $this->value;
    }

    public function getSeconds(): int
    {
        return $this->value * 60;
    }
}
