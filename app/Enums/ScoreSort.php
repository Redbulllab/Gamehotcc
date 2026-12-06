<?php

namespace App\Enums;

/** Điểm cao tốt hơn (desc) hay thấp tốt hơn (asc, ví dụ đua thời gian) */
enum ScoreSort: string
{
    case Desc = 'desc';
    case Asc = 'asc';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
