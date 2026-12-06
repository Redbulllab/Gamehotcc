<?php

namespace App\Enums;

/** Trạng thái một bản ghi điểm */
enum ScoreStatus: string
{
    case Valid = 'valid';
    case Flagged = 'flagged';
    case Removed = 'removed';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
