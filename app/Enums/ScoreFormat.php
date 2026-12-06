<?php

namespace App\Enums;

/** Cách hiển thị điểm */
enum ScoreFormat: string
{
    case Number = 'number';
    case TimeMs = 'time_ms';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
