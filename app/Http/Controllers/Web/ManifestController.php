<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Localization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Web App Manifest: cho phép "Thêm vào Màn hình chính" / "Cài đặt ứng dụng".
 * Mở từ biểu tượng => không có thanh trình duyệt (display: standalone).
 * Ngôn ngữ theo ?lang= (layout tự gắn theo trang đang xem).
 */
class ManifestController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $locale = in_array($request->query('lang'), Localization::locales(), true)
            ? $request->query('lang')
            : Localization::default();
        app()->setLocale($locale);

        $start = lroute('home', [], $locale, false);
        $icon = fn (string $file, int $size, string $purpose = 'any') => [
            'src' => "/icons/{$file}", 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => $purpose,
        ];

        return response()->json([
            'id' => '/',
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'description' => __('Hàng trăm game HTML5 miễn phí, chơi ngay không cần cài đặt, trên máy tính và điện thoại.'),
            'lang' => $locale,
            'dir' => 'ltr',
            'start_url' => $start.(str_contains($start, '?') ? '&' : '?').'source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#15110f',
            'theme_color' => '#15110f',
            'categories' => ['games', 'entertainment'],
            'icons' => [
                $icon('icon-192.png', 192),
                $icon('icon-512.png', 512),
                $icon('icon-maskable-192.png', 192, 'maskable'),
                $icon('icon-maskable-512.png', 512, 'maskable'),
            ],
            'shortcuts' => [
                ['name' => __('Game mới'), 'url' => lroute('games.new', [], $locale, false).'?source=pwa', 'icons' => [$icon('icon-192.png', 192)]],
                ['name' => __('Chơi nhiều'), 'url' => lroute('games.popular', [], $locale, false).'?source=pwa', 'icons' => [$icon('icon-192.png', 192)]],
            ],
        ], 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
