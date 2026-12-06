<?php

namespace App\Support;

/**
 * Quyết định hiển thị quảng cáo.
 *
 *  - Chỉ tải AdSense khi đã cấu hình ADSENSE_CLIENT VÀ người dùng đã chọn trên thông báo cookie.
 *  - Chọn "Chỉ cần thiết" => vẫn hiện quảng cáo nhưng KHÔNG cá nhân hóa (requestNonPersonalizedAds).
 *  - APP_DEBUG + chưa cấu hình AdSense => khung giả lập để thử bố cục / luồng quảng cáo xen giữa.
 *
 * Lưu ý: phục vụ người dùng EU/UK cần dùng CMP được Google chứng nhận (Privacy & messaging).
 */
class Ads
{
    public const CONSENT_COOKIE = 'wg_consent';

    public static function client(): ?string
    {
        return config('worldgame.ads.adsense_client') ?: null;
    }

    /** 'all' | 'necessary' | null (chưa chọn) */
    public static function consent(): ?string
    {
        $value = request()->cookie(self::CONSENT_COOKIE);

        return in_array($value, ['all', 'necessary'], true) ? $value : null;
    }

    public static function scriptEnabled(): bool
    {
        return self::client() !== null && self::consent() !== null && ! request()->routeIs('admin.*');
    }

    public static function placeholders(): bool
    {
        return self::client() === null && config('app.debug');
    }

    public static function slot(string $name): ?string
    {
        return config("worldgame.ads.slots.{$name}") ?: null;
    }

    /** Chế độ quảng cáo xen giữa cho host bridge */
    public static function interstitialMode(): string
    {
        if (self::scriptEnabled() && config('worldgame.ads.h5_games')) {
            return 'adsense';
        }

        return self::placeholders() ? 'dev' : 'none';
    }
}
