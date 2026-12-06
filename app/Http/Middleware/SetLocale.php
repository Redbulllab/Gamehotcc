<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Đặt ngôn ngữ theo nhóm route (tham số middleware), không đoán theo trình duyệt để URL ổn định cho SEO */
class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale): Response
    {
        app()->setLocale($locale);
        \Carbon\Carbon::setLocale($locale);
        $request->attributes->set('locale', $locale);
        // Ghi nhớ cho các trang không có tiền tố ngôn ngữ (đăng nhập, tài khoản...)
        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        return $next($request);
    }
}
