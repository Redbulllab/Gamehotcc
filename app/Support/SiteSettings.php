<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SiteSettings
{
    public static function current(): array
    {
        return once(fn () => json_decode(DB::table('site_settings')->where('id', 1)->value('settings'), true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Nội dung theo ngôn ngữ hiện tại: giá trị đã lưu ở quản trị ({key}_{locale}),
     * chưa lưu thì dùng mặc định trong lang/{locale}/website.php. :tên trong $replace được thay như __().
     */
    public static function text(string $key, array $replace = []): string
    {
        $saved = self::current()[$key.'_'.app()->getLocale()] ?? null;

        return filled($saved) ? strtr($saved, Arr::prependKeysWith($replace, ':')) : __('website.'.$key, $replace);
    }
}
