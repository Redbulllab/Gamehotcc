// Host bridge: chạy ở trang cha (website), nhận lệnh từ WG SDK trong iframe game
// và gọi API cùng origin bằng cookie đăng nhập. Game không bao giờ thấy cookie/token.

const PROTOCOL = 1;

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;

class ApiError extends Error {
    constructor(status, code, body) {
        super(code);
        this.status = status;
        this.code = code;
        this.body = body;
    }
}

/** Lấy mã CSRF mới: trang mở từ trước khi đăng nhập/đăng xuất (ở tab khác) mang mã cũ => 419 */
async function refreshCsrf() {
    const res = await fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const { token } = await res.json();
    if (token) document.querySelector('meta[name=csrf-token]')?.setAttribute('content', token);
}

async function api(url, body, retry = true) {
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(body),
    });
    if (res.status === 419 && retry) {
        await refreshCsrf().catch(() => {});
        return api(url, body, false);
    }
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new ApiError(res.status, data.error || data.message || `http_${res.status}`, data);
    return data;
}

/** Bản lưu của khách: localStorage của website (để đồng bộ lên tài khoản khi đăng nhập) */
const guestSaves = {
    key: (gameId, slot) => `wg:save:${gameId}:${slot}`,
    get(gameId, slot) {
        try {
            return JSON.parse(localStorage.getItem(this.key(gameId, slot)));
        } catch (e) {
            return null;
        }
    },
    set(gameId, slot, data) {
        try {
            localStorage.setItem(this.key(gameId, slot), JSON.stringify({ data, saved_at: Date.now() }));
            return true;
        } catch (e) {
            return false;
        }
    },
    remove(gameId, slot) {
        try {
            localStorage.removeItem(this.key(gameId, slot));
        } catch (e) { /* bỏ qua */ }
    },
    slots(gameId) {
        const prefix = `wg:save:${gameId}:`;
        const slots = [];
        try {
            for (let i = 0; i < localStorage.length; i++) {
                const k = localStorage.key(i);
                if (k?.startsWith(prefix)) slots.push(k.slice(prefix.length));
            }
        } catch (e) { /* bỏ qua */ }
        return slots;
    },
};

export class GameHost {
    /**
     * @param {object} cfg
     * @param {HTMLIFrameElement} cfg.iframe
     * @param {string} cfg.gamesOrigin    origin hợp lệ của game (GAMES_URL)
     * @param {number} cfg.gameId
     * @param {object} cfg.endpoints      URL các API play.*
     * @param {object} cfg.ads            {mode, minInterval, grace}
     * @param {object} cfg.ui             callback: toast(text, type), showAd(seconds) => Promise
     * @param {object} cfg.i18n
     */
    constructor(cfg) {
        this.cfg = cfg;
        this.session = null; // {token, user, heartbeat_seconds, ...}
        this.gameplay = false;
        this.heartbeatTimer = null;
        this.startedAt = Date.now();
        this.lastAdAt = 0;
        this.onMessage = this.onMessage.bind(this);
        this.onVisibility = this.onVisibility.bind(this);
        this.onPageHide = this.onPageHide.bind(this);
    }

    attach() {
        window.addEventListener('message', this.onMessage);
        document.addEventListener('visibilitychange', this.onVisibility);
        window.addEventListener('pagehide', this.onPageHide);
    }

    detach() {
        window.removeEventListener('message', this.onMessage);
        document.removeEventListener('visibilitychange', this.onVisibility);
        window.removeEventListener('pagehide', this.onPageHide);
        this.stopHeartbeat();
    }

    // ---------------------------------------------------------------- postMessage

    async onMessage(event) {
        // Chỉ nhận đúng iframe game, đúng origin game
        if (event.origin !== this.cfg.gamesOrigin || event.source !== this.cfg.iframe.contentWindow) return;
        const msg = event.data;
        if (!msg || msg.__wg !== PROTOCOL || !msg.type) return;

        try {
            const data = await this.handle(msg.type, msg.payload || {});
            this.reply(msg.id, true, data);
        } catch (err) {
            this.reply(msg.id, false, null, {
                code: err.code || 'error',
                message: err.body?.message || err.message,
                data: err.body?.current,
            });
        }
    }

    reply(id, ok, data, error) {
        this.cfg.iframe.contentWindow?.postMessage({ __wg: PROTOCOL, from: 'host', id, ok, data, error }, this.cfg.gamesOrigin);
    }

    emit(event, data) {
        this.cfg.iframe.contentWindow?.postMessage({ __wg: PROTOCOL, from: 'host', event, data }, this.cfg.gamesOrigin);
    }

    async handle(type, payload) {
        if (type === 'init') return this.init();
        if (!this.session) await this.init();

        switch (type) {
            case 'gameplayStart':
                return this.setGameplay(true);
            case 'gameplayStop':
                return this.setGameplay(false);
            case 'submitScore':
                return this.submitScore(payload);
            case 'unlockAchievement':
                return this.unlockAchievement(payload);
            case 'saveProgress':
                return this.saveProgress(payload);
            case 'loadProgress':
                return this.loadProgress(payload);
            case 'requestAd':
                return this.requestAd(payload);
            case 'requestRewardedAd':
                return this.requestRewardedAd(payload);
            case 'multiplayerTicket':
                return this.multiplayerTicket();
            default:
                throw Object.assign(new Error(`unknown_command:${type}`), { code: 'unknown_command' });
        }
    }

    /** Gọi API kèm token; tự tạo lại phiên nếu người dùng đăng nhập/xuất giữa chừng */
    async call(url, body = {}, retry = true) {
        try {
            return await api(url, { ...body, token: this.session.token });
        } catch (err) {
            if (retry && (err.code === 'session_user_mismatch' || err.status === 401 && err.code?.startsWith('invalid_token'))) {
                this.session = null;
                await this.init();
                return this.call(url, body, false);
            }
            throw err;
        }
    }

    // ---------------------------------------------------------------- Lệnh

    async init() {
        if (this.session) return this.publicSession();
        if (!this.initPromise) {
            this.initPromise = api(this.cfg.endpoints.start, { game_id: this.cfg.gameId, locale: this.cfg.locale })
                .then(async (s) => {
                    this.session = s;
                    if (s.user) await this.syncGuestSaves();
                    return s;
                })
                .finally(() => (this.initPromise = null));
        }
        await this.initPromise;
        return this.publicSession();
    }

    publicSession() {
        const s = this.session;
        return { user: s.user, locale: s.locale, game: s.game, achievements: s.achievements };
    }

    async setGameplay(active) {
        if (active === this.gameplay) return {};
        this.gameplay = active;
        if (active) {
            await this.beat('start');
            this.startHeartbeat();
        } else {
            this.stopHeartbeat();
            await this.beat('stop');
        }
        return {};
    }

    async submitScore({ score, meta }) {
        if (!this.session.user) {
            this.cfg.ui.toast(this.cfg.i18n.loginToSave, 'login');
            return { accepted: false, best: null, is_best: false, reason: 'login_required' };
        }
        const res = await this.call(this.cfg.endpoints.score, { score, meta });
        if (res.is_best) this.cfg.ui.toast(this.cfg.i18n.newBest, 'success');
        // Khung BXH trên trang tự làm mới
        if (res.accepted) document.dispatchEvent(new CustomEvent('wg:score', { detail: res }));
        return res;
    }

    async unlockAchievement({ key }) {
        if (!this.session.user) {
            return { unlocked: false, already: false, reason: 'login_required' };
        }
        const res = await this.call(this.cfg.endpoints.achievement, { key });
        if (res.unlocked) {
            this.session.achievements.push(key);
            this.cfg.ui.toast(`🏅 ${res.achievement.name} · +${res.achievement.xp} XP`, 'achievement');
            if (res.xp?.level_up) this.cfg.ui.toast(this.cfg.i18n.levelUp.replace(':level', res.xp.level), 'success');
            (res.xp?.badges || []).forEach((name) => this.cfg.ui.toast(this.cfg.i18n.newBadge.replace(':name', name), 'achievement'));
            document.dispatchEvent(new CustomEvent('wg:achievement', { detail: res.achievement }));
        }
        return res;
    }

    async saveProgress({ slot, data }) {
        if (!this.session.user) {
            if (!guestSaves.set(this.cfg.gameId, slot, data)) {
                throw Object.assign(new Error('storage_full'), { code: 'storage_full' });
            }
            return { revision: null, guest: true };
        }
        return this.call(this.cfg.endpoints.saveStore, { slot, data });
    }

    async loadProgress({ slot }) {
        if (!this.session.user) {
            return { data: guestSaves.get(this.cfg.gameId, slot)?.data ?? null, guest: true };
        }
        return this.call(this.cfg.endpoints.saveLoad, { slot });
    }

    /** Khách vừa đăng nhập: đẩy bản lưu cục bộ lên tài khoản nếu tài khoản chưa có bản lưu */
    async syncGuestSaves() {
        for (const slot of guestSaves.slots(this.cfg.gameId)) {
            const local = guestSaves.get(this.cfg.gameId, slot);
            if (!local?.data) continue;
            try {
                const remote = await api(this.cfg.endpoints.saveLoad, { token: this.session.token, slot });
                if (remote.data == null) {
                    await api(this.cfg.endpoints.saveStore, { token: this.session.token, slot, data: local.data });
                }
                guestSaves.remove(this.cfg.gameId, slot);
            } catch (e) {
                console.warn('[WG host] không đồng bộ được bản lưu khách', e);
            }
        }
    }

    /** Chế độ online: vé ngắn hạn để game kết nối server realtime. Khách => nhắc đăng nhập. */
    async multiplayerTicket() {
        if (!this.session.user) {
            this.cfg.ui.toast(this.cfg.i18n.loginToPlayOnline, 'login');
            return { ticket: null, url: null, reason: 'login_required' };
        }
        if (!this.cfg.endpoints.mpTicket) return { ticket: null, url: null, reason: 'unavailable' };
        return this.call(this.cfg.endpoints.mpTicket);
    }

    async requestAd() {
        const { mode, minInterval, grace } = this.cfg.ads;
        const now = Date.now();
        if (mode === 'none') return { shown: false, reason: 'disabled' };
        if (this.gameplay) return { shown: false, reason: 'gameplay_active' };
        if (now - this.startedAt < grace * 1000) return { shown: false, reason: 'grace_period' };
        if (now - this.lastAdAt < minInterval * 1000) return { shown: false, reason: 'cooldown' };

        this.lastAdAt = now;
        this.emit('pause');
        this.emit('mute');
        try {
            const shown = await this.cfg.ui.showAd(mode);
            return { shown };
        } finally {
            this.emit('unmute');
            this.emit('resume');
            this.cfg.iframe.focus();
        }
    }

    /**
     * Quảng cáo có thưởng: người chơi chủ động chọn => không áp giới hạn tần suất như quảng cáo xen giữa.
     * Phần thưởng do game tự trao (phía client) khi nhận rewarded: true.
     */
    async requestRewardedAd({ label }) {
        if (this.cfg.ads.mode === 'none') return { rewarded: false, reason: 'disabled' };
        if (this.gameplay) await this.setGameplay(false);

        this.emit('pause');
        this.emit('mute');
        try {
            const result = await this.cfg.ui.showRewarded(this.cfg.ads.mode, label || '');
            if (result === 'viewed') {
                this.lastAdAt = Date.now(); // vừa xem quảng cáo => hoãn quảng cáo xen giữa kế tiếp
                return { rewarded: true };
            }
            return { rewarded: false, reason: result };
        } finally {
            this.emit('unmute');
            this.emit('resume');
            this.cfg.iframe.focus();
        }
    }

    // ---------------------------------------------------------------- Heartbeat

    async beat(state) {
        if (!this.session) return;
        try {
            await this.call(this.cfg.endpoints.heartbeat, { state });
        } catch (e) {
            console.warn('[WG host] heartbeat lỗi', e.code);
        }
    }

    startHeartbeat() {
        this.stopHeartbeat();
        const every = (this.session?.heartbeat_seconds || 15) * 1000;
        this.heartbeatTimer = setInterval(() => this.beat('tick'), every);
    }

    stopHeartbeat() {
        clearInterval(this.heartbeatTimer);
        this.heartbeatTimer = null;
    }

    onVisibility() {
        if (document.hidden) {
            this.emit('pause');
            if (this.gameplay) {
                this.stopHeartbeat();
                this.beat('stop');
                this.pausedByVisibility = true;
            }
        } else {
            this.emit('resume');
            if (this.pausedByVisibility && this.gameplay) {
                this.beat('start');
                this.startHeartbeat();
            }
            this.pausedByVisibility = false;
        }
    }

    onPageHide() {
        if (!this.session) return;
        // sendBeacon: vẫn gửi được khi trang đang đóng; CSRF qua trường _token
        const form = new FormData();
        form.append('_token', csrf());
        form.append('token', this.session.token);
        form.append('state', 'end');
        navigator.sendBeacon?.(this.cfg.endpoints.heartbeat, form);
        this.stopHeartbeat();
    }
}
