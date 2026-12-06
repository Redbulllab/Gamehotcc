<?php

namespace App\Enums;

/** Loại báo cáo lỗi game */
enum ReportType: string
{
    case NotLoading = 'not_loading';
    case Bug = 'bug';
    case Performance = 'performance';
    case Inappropriate = 'inappropriate';
    case Other = 'other';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
