<?php

namespace koinon\models\common\user;

enum UserType: int
{
    case Guest = 0;
    case Student = 1;
    case Employee = 2;
    case Manager = 3;
    case Administrator = 4;
    case CentralAdminEmployee = 5;
    case Superadmin = 6;
    case ITAdmin = 7;

    public static function from_db(float $type): UserType
    {
        if ($type >= 6.0) {
            return self::ITAdmin;
        }
        if ($type >= 5.0) {
            return self::Superadmin;
        }
        if ($type >= 4.5) {
            return self::CentralAdminEmployee;
        }
        if ($type >= 4.0) {
            return self::Administrator;
        }
        if ($type >= 3.0) {
            return self::Manager;
        }
        if ($type >= 2.0) {
            return self::Employee;
        }
        if ($type >= 1.0) {
            return self::Student;
        }
        return self::Guest;
    }
}
