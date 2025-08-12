<?php

namespace koinon\time_tracking\enums;

enum LeaveStatusEnum: int
{
    case Pending = 0;
    case Approved = 1;
    case Rejected = 2;

    public function getLabel(): string
    {
        return match($this) {
            self::Pending => vars('pending_requests'),
            self::Approved => vars('approved_requests'),
            self::Rejected => vars('rejected_requests'),
        };
    }

    public function canBeModified(): bool
    {
        return $this === self::Pending;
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
