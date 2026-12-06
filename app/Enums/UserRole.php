<?php

namespace App\Enums;

/** Vai trò tài khoản */
enum UserRole: string
{
    case User = 'user';
    case Admin = 'admin';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
