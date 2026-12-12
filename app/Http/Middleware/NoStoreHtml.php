<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trang HTML: "no-store" => trình duyệt không khôi phục bản cũ khi bấm Quay lại (back/forward cache).
 *
 * Kèm header bảo mật (HSTS, nosniff, Referrer-Policy, chống nhúng trang vào iframe site khác).
 *
 * Bản cũ mang mã CSRF + trạng thái đăng nhập của LÚC TRƯỚC: vừa đăng nhập xong bấm Quay lại sẽ thấy
 * như bị đăng xuất, gửi form thì lỗi 419. Trang của chúng ta luôn sinh động nên không mất gì.
 */
class NoStoreHtml
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }
        // Header bảo mật cho website chính (tên miền game không qua nhóm "web" => không ảnh hưởng iframe game)
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $response;
    }
}
