<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trang KHÔNG có tiền tố ngôn ngữ (đăng nhập, tài khoản, quản trị...) dùng ngôn ngữ
 * người dùng xem gần nhất (SetLocale lưu vào session). Trang có tiền tố sẽ ghi đè sau đó.
 */
class UseSessionLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->hasSession() ? $request->session()->get('locale') : null;

        // Chưa xem trang nào (chưa có session) => ngôn ngữ mặc định của website; trang quản trị giữ APP_LOCALE
        if (! $locale && ! $request->is('admin', 'admin/*')) {
            $locale = Localization::default();
        }

        if ($locale && in_array($locale, Localization::locales(), true)) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
        }

        return $next($request);
    }
}
