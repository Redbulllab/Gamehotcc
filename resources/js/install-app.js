/**
 * "Cài ứng dụng" / "Thêm vào Màn hình chính" (PWA).
 * - Đăng ký service worker (/sw.js) để Android/Chrome cho cài đặt.
 * - Android/Chrome máy tính: giữ sự kiện beforeinstallprompt, hiện thẻ "Cài đặt" đúng lúc.
 * - iPhone/iPad (Safari, Chrome iOS): Apple không cho tự hiện nút cài => hiện hướng dẫn "Chia sẻ → Thêm vào MH chính".
 * - Đúng lúc = từ lần xem trang thứ 3, KHÔNG hiện ở trang chơi game (không làm phiền lúc đang chơi), sau khi đã chọn
 *   cookie; bấm "Để sau" => 14 ngày không hiện lại. Liên kết "Cài ứng dụng" ở chân trang mở bất cứ lúc nào.
 * - Đang chạy như ứng dụng (mở từ biểu tượng) => thêm class "is-standalone" vào <html>, không hiện gì.
 */
const KEY_VIEWS = 'wg_pwa_views';
const KEY_DISMISS = 'wg_pwa_dismissed';
const SNOOZE_MS = 14 * 24 * 3600 * 1000;
const MIN_VIEWS = 3;

const ls = {
    get(k) {
        try {
            return localStorage.getItem(k);
        } catch (_) {
            return null;
        }
    },
    set(k, v) {
        try {
            localStorage.setItem(k, v);
        } catch (_) { /* chế độ riêng tư */ }
    },
};

export function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.matchMedia('(display-mode: fullscreen)').matches
        || window.navigator.standalone === true;
}

export function registerServiceWorker() {
    if (!('serviceWorker' in navigator) || !window.isSecureContext) return;
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => { /* không bắt buộc */ });
    });
}

export default (Alpine) => {
    Alpine.data('installApp', ({ autoShow = true } = {}) => ({
        open: false,
        mode: null, // 'prompt' (Android/Chrome) | 'ios' (hướng dẫn tay) | 'other' (trình duyệt không hỗ trợ cài tự động)
        deferred: null,

        init() {
            if (isStandalone()) {
                document.documentElement.classList.add('is-standalone');
                return;
            }
            const ua = navigator.userAgent;
            const ios = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            const inApp = /FBAN|FBAV|Instagram|Zalo|Line\/|MicroMessenger/i.test(ua); // trình duyệt trong app: không cài được

            const views = Number(ls.get(KEY_VIEWS) || 0) + 1;
            ls.set(KEY_VIEWS, String(views));

            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.deferred = e;
                this.mode = 'prompt';
                this.scheduleAuto(views);
            });
            window.addEventListener('appinstalled', () => {
                this.open = false;
                this.deferred = null;
                ls.set(KEY_DISMISS, String(Date.now() + 365 * 24 * 3600 * 1000));
            });
            // Liên kết "Cài ứng dụng" ở chân trang
            window.addEventListener('wg:install', () => {
                if (!this.mode) this.mode = ios ? 'ios' : 'other';
                this.open = true;
            });

            if (ios && !inApp) {
                this.mode = 'ios';
                this.scheduleAuto(views);
            }
        },

        scheduleAuto(views) {
            if (!autoShow || this._scheduled || views < MIN_VIEWS) return;
            if (Number(ls.get(KEY_DISMISS) || 0) > Date.now()) return;
            this._scheduled = true;
            setTimeout(() => {
                // Chờ người dùng chọn cookie xong để 2 thẻ không đè nhau
                if (!document.cookie.includes('wg_consent=')) {
                    this._scheduled = false;
                    return;
                }
                this.open = true;
            }, 6000);
        },

        async install() {
            if (!this.deferred) return;
            this.deferred.prompt();
            const { outcome } = await this.deferred.userChoice.catch(() => ({ outcome: 'dismissed' }));
            this.deferred = null;
            this.open = false;
            if (outcome !== 'accepted') this.later();
        },

        later() {
            this.open = false;
            ls.set(KEY_DISMISS, String(Date.now() + SNOOZE_MS));
        },
    }));
};
