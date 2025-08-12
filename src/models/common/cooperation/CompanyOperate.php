<?php

namespace koinon\models\common\cooperation;

enum CompanyOperate: string
{
    case National = 'national';
    case International = 'international';

    /**
     * @return array<string, string>
     */
    public static function selections(): array
    {
        $result = [];
        foreach (self::cases() as $companyOperate) {
            $result[$companyOperate->value] = vars($companyOperate->value);
        }
        return $result;
    }
}
