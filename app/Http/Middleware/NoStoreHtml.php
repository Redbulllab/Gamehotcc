<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trang HTML: "no-store" => trình duyệt không khôi phục bản cũ khi bấm Quay lại (back/forward cache).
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

        return $response;
    }
}
