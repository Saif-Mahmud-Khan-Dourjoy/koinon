<?php

namespace koinon\models\common\cooperation;

enum CompanyType: string
{
    case Startup = 'startup';
    case Established = 'established';
    case NGO = 'ngo';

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
