<?php

namespace App\Enums;

/** Hướng màn hình game */
enum Orientation: string
{
    case Landscape = 'landscape';
    case Portrait = 'portrait';
    case Any = 'any';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
