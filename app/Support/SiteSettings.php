<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class SiteSettings
{
    public static function current(): array
    {
        return once(fn () => json_decode(DB::table('site_settings')->where('id', 1)->value('settings'), true, 512, JSON_THROW_ON_ERROR));
    }
}
