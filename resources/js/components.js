// Các component Alpine dùng chung cho website
import { GameHost } from './game-host';
import { adsConfig, loadAdsense, showInterstitial, showRewarded } from './ads';

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;

async function postJson(url, body = {}) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(body),
        credentials: 'same-origin',
    });
    if (res.status === 401 || res.status === 419) {
        const err = new Error('unauthenticated');
        err.status = res.status;
        throw err;
    }
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    return res.json();
}

export default function registerComponents(Alpine) {
    /** Ô tìm kiếm có gợi ý */
    // Nút sáng/tối: <html data-theme> + nhớ lựa chọn (chỉ trên trình duyệt này)
    Alpine.data('themeToggle', () => ({
        light: document.documentElement.dataset.theme === 'light',
        toggle() {
            this.light = !this.light;
            const theme = this.light ? 'light' : 'dark';
            document.documentElement.dataset.theme = theme;
            document.querySelector('meta[name=theme-color]')?.setAttribute('content', this.light ? '#faf6f2' : '#15110f');
            try { localStorage.setItem('wg_theme', theme); } catch (e) { /* chế độ riêng tư: chỉ đổi trong phiên */ }
        },
    }));

    Alpine.data('searchBox', (suggestUrl, locale) => ({
        q: '',
        items: [],
        open: false,
        active: -1,
        controller: null,
        init() {
            this.q = this.$el.querySelector('input[name=q]').value;
        },
        async fetch() {
            const q = this.q.trim();
            if (q.length < 2) {
                this.items = [];
                this.open = false;
                return;
            }
            this.controller?.abort();
            this.controller = new AbortController();
            try {
                const res = await fetch(`${suggestUrl}?locale=${locale}&q=${encodeURIComponent(q)}`, { signal: this.controller.signal });
                this.items = await res.json();
                this.active = -1;
                this.open = this.items.length > 0;
            } catch (_) { /* bị hủy do gõ tiếp */ }
        },
        move(step) {
            if (!this.items.length) return;
            this.open = true;
            this.active = (this.active + step + this.items.length) % this.items.length;
        },
        go(event) {
            if (this.open && this.active >= 0) {
                event.preventDefault();
                window.location.href = this.items[this.active].url;
            }
        },
    }));

    /** Khung chơi game: bấm-để-chơi, toàn màn hình (kể cả iOS), gợi ý xoay ngang, cầu nối SDK */
    Alpine.data('gameFrame', ({ src, orientation = 'any', autoplay = false, host = null }) => ({
        toasts: [],
        // skippable: quảng cáo có thưởng (dev) có nút bỏ qua => không nhận thưởng
        ad: { visible: false, seconds: 0, skippable: false, skip: null },
        reward: { visible: false, label: '', answer: null },
        host: null,
        playing: false,
        fullscreen: false,
        pseudo: false, // iOS Safari không hỗ trợ Fullscreen API cho div => phủ kín bằng CSS
        portrait: false,
        touch: window.matchMedia('(pointer: coarse)').matches,
        init() {
            const mq = window.matchMedia('(orientation: portrait)');
            this.portrait = mq.matches;
            mq.addEventListener('change', (e) => (this.portrait = e.matches));
            document.addEventListener('fullscreenchange', () => {
                this.fullscreen = document.fullscreenElement === this.$refs.wrap;
            });
            // Máy tính: tải game ngay khi vào trang (game tự có menu riêng).
            // Điện thoại: giữ nút "Chơi ngay" vì toàn màn hình chỉ bật được sau một cú chạm.
            if (autoplay && !this.touch) this.play({ userGesture: false });
        },
        get needsRotate() {
            return this.playing && this.touch && orientation === 'landscape' && this.portrait;
        },
        play({ userGesture = true } = {}) {
            if (this.playing) return;
            this.playing = true;
            if (host && !this.host) {
                // Gắn cầu nối TRƯỚC khi game tải để không lỡ lệnh init() của SDK
                this.host = new GameHost({
                    ...host,
                    iframe: this.$refs.frame,
                    ui: {
                        toast: (text, type) => this.toast(text, type),
                        showAd: (mode) => this.showAd(mode),
                        showRewarded: (mode, label) => this.showRewarded(mode, label),
                    },
                });
                this.host.attach();
            }
            this.$refs.frame.src = src;
            // Tự tải: không cuộn trang tới khung game
            this.$nextTick(() => this.$refs.frame.focus({ preventScroll: !userGesture }));
            if (this.touch && userGesture) this.enterFullscreen();
        },
        async enterFullscreen() {
            const el = this.$refs.wrap;
            try {
                if (el.requestFullscreen) {
                    await el.requestFullscreen({ navigationUI: 'hide' });
                } else if (el.webkitRequestFullscreen) {
                    el.webkitRequestFullscreen();
                } else {
                    throw new Error('unsupported');
                }
            } catch (_) {
                this.pseudo = true;
                document.documentElement.style.overflow = 'hidden';
                return;
            }
            // Khóa hướng màn hình: chỉ Android Chrome hỗ trợ, lỗi thì bỏ qua
            if (orientation !== 'any') {
                try {
                    await screen.orientation?.lock?.(orientation);
                } catch (_) { /* không hỗ trợ */ }
            }
        },
        exitFullscreen() {
            if (document.fullscreenElement) document.exitFullscreen();
            this.pseudo = false;
            document.documentElement.style.overflow = '';
        },
        toggleFullscreen() {
            this.fullscreen || this.pseudo ? this.exitFullscreen() : this.enterFullscreen();
        },
        toast(text, type = 'info') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, text, type });
            setTimeout(() => (this.toasts = this.toasts.filter((t) => t.id !== id)), type === 'login' ? 6000 : 4000);
        },
        /** Quảng cáo xen giữa. 'adsense': AdSense for Games (adBreak). 'dev': khung giả lập 5 giây */
        showAd(mode) {
            if (mode === 'adsense') {
                return showInterstitial();
            }
            if (mode !== 'dev') return Promise.resolve(false);
            return this.devAd(false).then((r) => r === 'viewed');
        },
        /** Khung giả lập 5 giây. skippable => có nút "Bỏ qua" (trả 'dismissed') */
        devAd(skippable) {
            return new Promise((resolve) => {
                const end = (result) => {
                    clearInterval(timer);
                    this.ad = { visible: false, seconds: 0, skippable: false, skip: null };
                    resolve(result);
                };
                this.ad = { visible: true, seconds: 5, skippable, skip: () => end('dismissed') };
                const timer = setInterval(() => {
                    this.ad.seconds--;
                    if (this.ad.seconds <= 0) end('viewed');
                }, 1000);
            });
        },
        /** Hỏi người chơi có muốn xem quảng cáo để nhận thưởng không */
        promptReward(label) {
            return new Promise((resolve) => {
                this.reward = {
                    visible: true,
                    label,
                    answer: (ok) => {
                        this.reward = { visible: false, label: '', answer: null };
                        resolve(ok);
                    },
                };
            });
        },
        /** Quảng cáo có thưởng: 'viewed' | 'dismissed' | 'declined' | 'unavailable' | 'disabled' */
        async showRewarded(mode, label) {
            if (mode === 'adsense') {
                return showRewarded({ onPrompt: () => this.promptReward(label) });
            }
            if (mode !== 'dev') return 'disabled';
            if (!(await this.promptReward(label))) return 'declined';
            return this.devAd(true);
        },
        destroy() {
            this.host?.detach();
        },
    }));

    /** Thông báo cookie: lưu lựa chọn 1 năm rồi nạp quảng cáo theo lựa chọn */
    Alpine.data('cookieConsent', ({ chosen }) => ({
        open: !chosen,
        init() {
            // Trang hiện lại từ bộ nhớ trình duyệt (bấm Quay lại) hoặc đã chọn ở tab khác: không hỏi lại
            const sync = () => {
                if (/(?:^|;\s*)wg_consent=(all|necessary)(?:;|$)/.test(document.cookie)) this.open = false;
            };
            sync();
            window.addEventListener('pageshow', sync);
            document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && sync());
        },
        choose(value) {
            const secure = location.protocol === 'https:' ? '; Secure' : '';
            document.cookie = `wg_consent=${value}; Max-Age=${60 * 60 * 24 * 365}; Path=/; SameSite=Lax${secure}`;
            this.open = false;
            const cfg = adsConfig();
            if (cfg) loadAdsense({ ...cfg, consent: value });
        },
    }));

    /** Khung bảng xếp hạng trên trang chơi game: đổi tab ngày/tuần/mọi thời đại */
    Alpine.data('leaderboardBox', ({ url, period, rows, me }) => ({
        period,
        rows,
        me,
        loading: false,
        async load(p) {
            this.period = p;
            await this.refresh();
        },
        async refresh() {
            this.loading = true;
            try {
                const res = await fetch(`${url}?period=${this.period}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const data = await res.json();
                this.rows = data.rows;
                this.me = data.me;
            } catch (_) { /* giữ dữ liệu cũ */ }
            this.loading = false;
        },
    }));

    /** Yêu thích & đánh giá sao */
    Alpine.data('gameActions', (cfg) => ({
        favorite: cfg.favorite,
        favoriteCount: cfg.favoriteCount,
        myRating: cfg.myRating,
        hover: 0,
        average: cfg.average,
        ratingCount: cfg.ratingCount,
        busy: false,
        requireLogin() {
            window.location.href = cfg.loginUrl;
        },
        async toggleFavorite() {
            if (!cfg.authed) return this.requireLogin();
            if (this.busy) return;
            this.busy = true;
            try {
                const data = await postJson(cfg.favoriteUrl);
                this.favorite = data.favorite;
                this.favoriteCount = data.count;
            } catch (e) {
                if (e.status) this.requireLogin();
            } finally {
                this.busy = false;
            }
        },
        async rate(stars) {
            if (!cfg.authed) return this.requireLogin();
            try {
                const data = await postJson(cfg.rateUrl, { stars });
                this.myRating = data.stars;
                this.average = data.average;
                this.ratingCount = data.count;
            } catch (e) {
                if (e.status) this.requireLogin();
            }
        },
    }));
}
