<?php

namespace App\Enums;

/** Trạng thái xử lý một phiên bản game (ZIP) */
enum VersionStatus: string
{
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
