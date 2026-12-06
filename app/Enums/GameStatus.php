<?php

namespace App\Enums;

/** Trạng thái hiển thị của game */
enum GameStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Hidden = 'hidden';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
