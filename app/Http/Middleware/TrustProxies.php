<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

/**
 * Tin cậy proxy/CDN (Cloudflare...) theo config('worldgame.trusted_proxies') – đọc LÚC CHẠY
 * nên vẫn đúng khi đã `php artisan config:cache` (env() trong bootstrap thì không).
 *   TRUSTED_PROXIES=*                 tin mọi proxy (chỉ khi server CHỈ nhận traffic qua CDN)
 *   TRUSTED_PROXIES=10.0.0.1,10.0.0.2 danh sách IP
 *   để trống                          không tin proxy nào (truy cập trực tiếp)
 */
class TrustProxies extends Middleware
{
    protected function proxies()
    {
        $value = (string) config('worldgame.trusted_proxies');

        return match (true) {
            $value === '' => null,
            $value === '*' => '*',
            default => array_values(array_filter(array_map('trim', explode(',', $value)))),
        };
    }
}
