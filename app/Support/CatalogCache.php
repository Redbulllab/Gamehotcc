<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache dữ liệu danh mục (trang chủ, danh sách danh mục...) có "phiên bản":
 * khi game/danh mục thay đổi chỉ cần tăng số phiên bản => mọi key cũ tự hết hiệu lực,
 * không phải nhớ xóa từng key.
 */
class CatalogCache
{
    private const VERSION_KEY = 'catalog:version';

    public static function remember(string $key, int $seconds, Closure $callback): mixed
    {
        $version = Cache::rememberForever(self::VERSION_KEY, fn () => 1);

        return Cache::remember("catalog:{$version}:".app()->getLocale().":{$key}", $seconds, $callback);
    }

    public static function flush(): void
    {
        if (! Cache::has(self::VERSION_KEY)) {
            Cache::forever(self::VERSION_KEY, 1);
        }
        Cache::increment(self::VERSION_KEY);
    }
}
