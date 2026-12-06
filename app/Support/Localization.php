<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Đa ngôn ngữ theo URL (ngôn ngữ mặc định = phần tử đầu của config worldgame.locales):
 *   - Ngôn ngữ mặc định (en) không có tiền tố:  /category/action
 *   - Ngôn ngữ khác có tiền tố:                 /vi/the-loai/hanh-dong
 * Tên route: "home" (en) và "vi.home" (vi).
 * URL cũ (trước 11/2026 tiếng Việt ở gốc, tiếng Anh ở /en) được chuyển hướng 301 – xem routes/web.php.
 */
class Localization
{
    /** Đoạn URL dịch theo ngôn ngữ (tốt cho SEO từng thị trường) */
    private const SEGMENTS = [
        'vi' => ['game' => 'game', 'category' => 'the-loai', 'tag' => 'tag', 'search' => 'tim-kiem', 'new' => 'game-moi', 'popular' => 'choi-nhieu', 'leaderboard' => 'bang-xep-hang', 'contact' => 'lien-he', 'privacy' => 'chinh-sach-bao-mat', 'terms' => 'dieu-khoan-su-dung', 'sitemap' => 'so-do-trang', 'about' => 'gioi-thieu', 'blog' => 'blog'],
        'en' => ['game' => 'game', 'category' => 'category', 'tag' => 'tag', 'search' => 'search', 'new' => 'new', 'popular' => 'popular', 'leaderboard' => 'leaderboard', 'contact' => 'contact', 'privacy' => 'privacy-policy', 'terms' => 'terms-of-service', 'sitemap' => 'site-map', 'about' => 'about', 'blog' => 'blog'],
    ];

    /** Đoạn URL của 1 ngôn ngữ (dùng cho chuyển hướng URL cũ) @return array<string,string> */
    public static function segments(string $locale): array
    {
        return self::SEGMENTS[$locale] ?? [];
    }

    /** @return list<string> */
    public static function locales(): array
    {
        return array_keys(config('worldgame.locales'));
    }

    public static function default(): string
    {
        return self::locales()[0];
    }

    public static function segment(string $key, string $locale): string
    {
        return self::SEGMENTS[$locale][$key] ?? self::SEGMENTS[self::default()][$key];
    }

    public static function routeName(string $name, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === self::default() ? $name : "{$locale}.{$name}";
    }

    /** Tên route gốc (bỏ tiền tố ngôn ngữ) */
    public static function baseName(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }
        foreach (self::locales() as $locale) {
            if (str_starts_with($name, "{$locale}.")) {
                return substr($name, strlen($locale) + 1);
            }
        }

        return $name;
    }

    public static function route(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return route(self::routeName($name, $locale), $parameters, $absolute);
    }

    /**
     * URL của trang hiện tại ở ngôn ngữ khác (bộ chuyển ngôn ngữ, hreflang).
     * Trang không đa ngôn ngữ => về trang chủ ngôn ngữ đó.
     */
    public static function currentUrlFor(string $locale): string
    {
        $route = request()->route();
        $base = self::baseName($route?->getName());
        $target = $base ? self::routeName($base, $locale) : null;

        if (! $target || ! Route::has($target)) {
            return self::route('home', [], $locale);
        }

        $url = route($target, $route->parameters());
        $query = request()->getQueryString();

        return $query ? "{$url}?{$query}" : $url;
    }

    /** Trang hiện tại có phiên bản theo từng ngôn ngữ không (để in hreflang) */
    public static function isLocalizedRoute(): bool
    {
        $base = self::baseName(request()->route()?->getName());

        return $base !== null && Route::has(self::routeName($base, self::locales()[1] ?? self::default()))
            && Route::has(self::routeName($base, self::default()));
    }

    /** Trang có URL khác nhau theo ngôn ngữ (vd bài blog có slug dịch) tự khai báo; ngôn ngữ thiếu => trang chủ ngôn ngữ đó */
    public static function setAlternates(array $urls): void
    {
        foreach (self::locales() as $locale) {
            $urls[$locale] ??= self::route('home', [], $locale);
        }
        request()->attributes->set('wg.alternates', $urls);
    }

    /** @return array<string,string> locale => URL */
    public static function alternates(): array
    {
        if ($override = request()->attributes->get('wg.alternates')) {
            return $override;
        }
        $urls = [];
        foreach (self::locales() as $locale) {
            $urls[$locale] = self::currentUrlFor($locale);
        }

        return $urls;
    }
}
