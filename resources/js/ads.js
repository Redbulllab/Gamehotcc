// Quảng cáo: AdSense hiển thị + AdSense for Games (H5 Ad Placement API: adBreak/adConfig)
// Chỉ nạp sau khi người dùng chọn trên thông báo cookie.

let loaded = false;

/** Cấu hình do server in ra (<meta name="wg-ads">): {client, h5, test, consent} */
export function adsConfig() {
    try {
        return JSON.parse(document.querySelector('meta[name="wg-ads"]')?.content || 'null');
    } catch (_) {
        return null;
    }
}

export function loadAdsense(cfg) {
    if (loaded || !cfg?.client || !cfg.consent) return;
    loaded = true;

    window.adsbygoogle = window.adsbygoogle || [];
    // "Chỉ cần thiết" => quảng cáo không cá nhân hóa (phải đặt TRƯỚC khi script tải)
    if (cfg.consent !== 'all') window.adsbygoogle.requestNonPersonalizedAds = 1;

    if (cfg.h5) {
        window.adBreak = window.adConfig = (o) => window.adsbygoogle.push(o);
        window.adConfig({ preloadAdBreaks: 'on', sound: 'on' });
    }

    const s = document.createElement('script');
    s.async = true;
    s.crossOrigin = 'anonymous';
    s.src = `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${encodeURIComponent(cfg.client)}`;
    s.dataset.adClient = cfg.client;
    if (cfg.h5) s.dataset.adFrequencyHint = '180s';
    if (cfg.test) s.dataset.adbreakTest = 'on';
    document.head.appendChild(s);
}

/**
 * Quảng cáo có thưởng qua adBreak({type: 'reward'}).
 * Google gọi beforeReward CHỈ KHI có quảng cáo sẵn sàng => lúc đó mới hỏi người chơi (onPrompt).
 * Resolve: 'viewed' (xem hết – được thưởng) | 'dismissed' (đóng giữa chừng) | 'declined' (từ chối) | 'unavailable'.
 */
export function showRewarded({ onPrompt }) {
    return new Promise((resolve) => {
        if (typeof window.adBreak !== 'function') {
            resolve('unavailable');
            return;
        }
        let done = false;
        let result = null;
        const finish = (value) => {
            if (done) return;
            done = true;
            clearTimeout(timer);
            resolve(value);
        };
        // Không có quảng cáo sẵn sàng trong 8 giây => báo không khả dụng
        const timer = setTimeout(() => finish('unavailable'), 8000);

        window.adBreak({
            type: 'reward',
            name: 'wg-reward',
            beforeReward: async (showAdFn) => {
                clearTimeout(timer);
                if (await onPrompt()) {
                    showAdFn();
                } else {
                    finish('declined');
                }
            },
            adDismissed: () => { result = 'dismissed'; },
            adViewed: () => { result = 'viewed'; },
            adBreakDone: () => finish(result || 'unavailable'),
        });
    });
}

/**
 * Quảng cáo xen giữa qua adBreak(). Resolve true nếu quảng cáo đã được xem.
 * Google tự quyết định có chiếu hay không (tần suất, có quảng cáo phù hợp...).
 */
export function showInterstitial({ onStart, onEnd } = {}) {
    return new Promise((resolve) => {
        if (typeof window.adBreak !== 'function') {
            resolve(false);
            return;
        }
        let done = false;
        const finish = (shown) => {
            if (done) return;
            done = true;
            clearTimeout(timer);
            onEnd?.();
            resolve(shown);
        };
        // An toàn: không để game kẹt nếu adBreakDone không được gọi
        const timer = setTimeout(() => finish(false), 15000);
        window.adBreak({
            type: 'next',
            name: 'wg-interstitial',
            beforeAd: () => {
                clearTimeout(timer);
                onStart?.();
            },
            afterAd: () => onEnd?.(),
            adBreakDone: (info) => finish(info?.breakStatus === 'viewed'),
        });
    });
}
