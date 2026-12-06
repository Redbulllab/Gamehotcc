/*!
 * WG SDK v1 – Thế giới game
 * Thư viện cho game HTML5 giao tiếp với website qua postMessage.
 *
 *   <script src="/sdk/wg-sdk.v1.js"></script>
 *   await WG.init();
 *   WG.gameplayStart(); ... WG.gameplayStop();
 *   await WG.submitScore(1200);
 *
 * Khi game chạy độc lập (không nằm trong iframe của website, ví dụ lúc dev),
 * SDK tự chuyển sang "local mode": lưu localStorage, in log ra console.
 */

const VERSION = '1.0.0';
const PROTOCOL = 1;
const LOCAL_PREFIX = 'wg-local:';

function log(...args) {
    if (sdk.debug) console.log('%c[WG]', 'color:#6b8cff;font-weight:bold', ...args);
}

class WGError extends Error {
    constructor(code, message, data) {
        super(message || code);
        this.name = 'WGError';
        this.code = code;
        this.data = data;
    }
}

class WGSDK {
    constructor() {
        this.version = VERSION;
        this.debug = false;
        /** 'host' khi chạy trong website, 'local' khi chạy độc lập */
        this.mode = null;
        this.user = null;
        this.locale = (navigator.language || 'vi').slice(0, 2);
        this.game = null;
        this.unlocked = new Set();

        this._seq = 0;
        this._pending = new Map();
        this._listeners = {};
        this._gameplay = false;
        this._initPromise = null;

        window.addEventListener('message', (e) => this._onMessage(e));
    }

    // ---------------------------------------------------------------- Khởi tạo

    /**
     * Khởi tạo SDK. Gọi 1 lần khi game load (trước khi người chơi bắt đầu).
     * @param {{debug?: boolean, timeout?: number}} [options]
     * @returns {Promise<{user: object|null, locale: string, mode: string}>}
     */
    init(options = {}) {
        if (this._initPromise) return this._initPromise;
        this.debug = !!options.debug;
        const timeout = options.timeout ?? 3000;

        this._initPromise = (async () => {
            const embedded = window.parent && window.parent !== window;
            if (embedded) {
                try {
                    const data = await this._send('init', { sdk: VERSION }, timeout);
                    this.mode = 'host';
                    this.user = data.user || null;
                    this.locale = data.locale || this.locale;
                    this.game = data.game || null;
                    (data.achievements || []).forEach((k) => this.unlocked.add(k));
                } catch (err) {
                    console.warn('[WG] Không kết nối được website, chuyển sang local mode:', err.message);
                    this.mode = 'local';
                }
            } else {
                this.mode = 'local';
            }
            log('init', { mode: this.mode, user: this.user, locale: this.locale });
            return { user: this.user, locale: this.locale, mode: this.mode };
        })();

        return this._initPromise;
    }

    /** Người chơi đã đăng nhập chưa (khách: điểm/thành tích không được ghi nhận) */
    get isLoggedIn() {
        return !!this.user;
    }

    // ---------------------------------------------------------------- Trạng thái chơi

    /** Gọi khi người chơi BẮT ĐẦU điều khiển (vào màn chơi, hết pause). Bắt buộc để tính thời gian chơi. */
    gameplayStart() {
        if (this._gameplay) return Promise.resolve();
        this._gameplay = true;
        return this._call('gameplayStart');
    }

    /** Gọi khi gameplay DỪNG (thua, qua màn, mở menu, pause). Website chỉ hiện quảng cáo khi gameplay dừng. */
    gameplayStop() {
        if (!this._gameplay) return Promise.resolve();
        this._gameplay = false;
        return this._call('gameplayStop');
    }

    // ---------------------------------------------------------------- Điểm & thành tích

    /**
     * Gửi điểm lên bảng xếp hạng. Số nguyên >= 0 (game tính thời gian: mili giây).
     * @returns {Promise<{accepted: boolean, best: number|null, is_best: boolean, reason?: string}>}
     *   reason = 'login_required' nếu người chơi là khách.
     */
    submitScore(score, meta) {
        if (!Number.isFinite(score) || score < 0) {
            return Promise.reject(new WGError('invalid_score', 'Điểm phải là số >= 0'));
        }
        return this._call('submitScore', { score: Math.floor(score), meta: meta || null });
    }

    /**
     * Mở khóa thành tích theo key đã khai báo trong trang quản trị (ví dụ 'first_win').
     * Gọi lại nhiều lần không sao – chỉ ghi nhận lần đầu.
     * @returns {Promise<{unlocked: boolean, already: boolean, achievement?: object, reason?: string}>}
     */
    async unlockAchievement(key) {
        if (typeof key !== 'string' || !key) throw new WGError('invalid_key', 'key phải là chuỗi');
        if (this.unlocked.has(key)) return { unlocked: false, already: true };
        const res = await this._call('unlockAchievement', { key });
        if (res.unlocked || res.already) this.unlocked.add(key);
        return res;
    }

    /** Thành tích đã mở khóa (đồng bộ từ website khi init) */
    hasAchievement(key) {
        return this.unlocked.has(key);
    }

    // ---------------------------------------------------------------- Lưu tiến trình

    /**
     * Lưu tiến trình (mọi giá trị JSON được). Đăng nhập: lưu theo tài khoản; khách: lưu trên trình duyệt.
     * @param {*} data
     * @param {{slot?: string}} [options]
     */
    saveProgress(data, options = {}) {
        let json;
        try {
            json = JSON.stringify(data);
        } catch (e) {
            return Promise.reject(new WGError('invalid_data', 'Dữ liệu không chuyển được sang JSON'));
        }
        if (json === undefined) return Promise.reject(new WGError('invalid_data', 'Dữ liệu rỗng'));
        if (json.length > 256 * 1024) return Promise.reject(new WGError('too_large', 'Dữ liệu lưu tối đa 256KB'));
        return this._call('saveProgress', { slot: options.slot || 'default', data: json });
    }

    /**
     * Tải tiến trình đã lưu. Trả về null nếu chưa có.
     * @param {{slot?: string}} [options]
     */
    async loadProgress(options = {}) {
        const res = await this._call('loadProgress', { slot: options.slot || 'default' });
        if (res == null || res.data == null) return null;
        try {
            return JSON.parse(res.data);
        } catch (e) {
            return null;
        }
    }

    // ---------------------------------------------------------------- Quảng cáo

    /**
     * Xin hiện quảng cáo xen giữa (giữa các màn). Website quyết định có hiện hay không
     * (giới hạn tần suất). Trong lúc quảng cáo, SDK phát sự kiện 'pause'/'mute'.
     * Luôn resolve – game chỉ cần await rồi chơi tiếp.
     * @returns {Promise<{shown: boolean, reason?: string}>}
     */
    async requestAd(type = 'interstitial') {
        if (this._gameplay) await this.gameplayStop();
        try {
            return await this._call('requestAd', { type }, 120000);
        } catch (e) {
            return { shown: false, reason: e.code || 'error' };
        }
    }

    /**
     * Quảng cáo có thưởng – người chơi CHỦ ĐỘNG chọn xem để nhận thưởng (hồi sinh, thêm xu...).
     * Website hỏi xác nhận (chỉ khi có quảng cáo sẵn sàng) rồi mới chiếu.
     * CHỈ trao thưởng khi kết quả rewarded === true.
     *
     *   const { rewarded } = await WG.requestRewardedAd({ label: 'Hồi sinh' });
     *   if (rewarded) revive();
     *
     * @param {{label?: string}} [options] mô tả phần thưởng hiển thị cho người chơi
     * @returns {Promise<{rewarded: boolean, reason?: string}>}
     *   reason: 'declined' | 'dismissed' | 'unavailable' | 'disabled' | ...
     */
    async requestRewardedAd(options = {}) {
        if (this._gameplay) await this.gameplayStop();
        try {
            return await this._call('requestRewardedAd', { label: String(options.label || '').slice(0, 80) }, 180000);
        } catch (e) {
            return { rewarded: false, reason: e.code || 'error' };
        }
    }

    // ---------------------------------------------------------------- Chơi online

    /**
     * Xin vé vào server realtime của website (chế độ online 1v1, giao thức: realtime/src/relay.mjs).
     * Chỉ người đã đăng nhập mới có vé – khách: website tự nhắc đăng nhập, trả về reason 'login_required'.
     * Vé sống ~2 phút: xin ngay trước khi kết nối, kết nối lại thì xin vé mới.
     *
     *   const { ticket, url } = await WG.getMultiplayerTicket();
     *   const ws = new WebSocket(url); ws.onopen = () => ws.send(JSON.stringify({ t: 'hello', ticket }));
     *
     * @returns {Promise<{ticket: string|null, url: string|null, reason?: string}>}
     */
    async getMultiplayerTicket() {
        try {
            return await this._call('multiplayerTicket');
        } catch (e) {
            return { ticket: null, url: null, reason: e.code || 'error' };
        }
    }

    // ---------------------------------------------------------------- Sự kiện

    /**
     * Lắng nghe sự kiện từ website: 'pause' | 'resume' | 'mute' | 'unmute'
     * @returns {() => void} hàm hủy đăng ký
     */
    on(event, callback) {
        (this._listeners[event] ||= new Set()).add(callback);
        return () => this._listeners[event].delete(callback);
    }

    _emit(event, data) {
        log('event', event, data);
        (this._listeners[event] || []).forEach((cb) => {
            try {
                cb(data);
            } catch (e) {
                console.error('[WG] listener lỗi', e);
            }
        });
    }

    // ---------------------------------------------------------------- Giao tiếp

    async _call(type, payload = {}, timeout = 15000) {
        await this.init();
        log('→', type, payload);
        const res = this.mode === 'host' ? await this._send(type, payload, timeout) : await this._local(type, payload);
        log('←', type, res);
        return res;
    }

    _send(type, payload, timeout) {
        const id = ++this._seq;
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => {
                this._pending.delete(id);
                reject(new WGError('timeout', `Website không phản hồi lệnh ${type}`));
            }, timeout);
            this._pending.set(id, { resolve, reject, timer });
            // Không gửi bí mật nào – chỉ website cha (đã được frame-ancestors bảo vệ) nhúng được game
            window.parent.postMessage({ __wg: PROTOCOL, id, type, payload }, '*');
        });
    }

    _onMessage(event) {
        if (event.source !== window.parent || window.parent === window) return;
        const msg = event.data;
        if (!msg || msg.__wg !== PROTOCOL || msg.from !== 'host') return;

        if (msg.event) {
            this._emit(msg.event, msg.data);
            return;
        }

        const pending = this._pending.get(msg.id);
        if (!pending) return;
        clearTimeout(pending.timer);
        this._pending.delete(msg.id);
        if (msg.ok) pending.resolve(msg.data);
        else pending.reject(new WGError(msg.error?.code || 'error', msg.error?.message, msg.error?.data));
    }

    // ---------------------------------------------------------------- Local mode (dev)

    _localKey(name) {
        return LOCAL_PREFIX + location.pathname + ':' + name;
    }

    _localGet(name) {
        try {
            return JSON.parse(localStorage.getItem(this._localKey(name)));
        } catch (e) {
            return null;
        }
    }

    _localSet(name, value) {
        try {
            localStorage.setItem(this._localKey(name), JSON.stringify(value));
        } catch (e) { /* hết quota / chế độ riêng tư */ }
    }

    async _local(type, payload) {
        switch (type) {
            case 'gameplayStart':
            case 'gameplayStop':
                return {};
            case 'submitScore': {
                const best = this._localGet('best');
                const isBest = best == null || payload.score > best;
                if (isBest) this._localSet('best', payload.score);
                console.info('[WG local] submitScore', payload.score, isBest ? '(kỷ lục mới)' : '');
                return { accepted: true, best: isBest ? payload.score : best, is_best: isBest, local: true };
            }
            case 'unlockAchievement': {
                const list = this._localGet('achievements') || [];
                const already = list.includes(payload.key);
                if (!already) this._localSet('achievements', [...list, payload.key]);
                console.info('[WG local] unlockAchievement', payload.key, already ? '(đã có)' : '');
                return { unlocked: !already, already, local: true };
            }
            case 'saveProgress':
                this._localSet('save:' + payload.slot, payload.data);
                return { revision: null, local: true };
            case 'loadProgress':
                return { data: this._localGet('save:' + payload.slot) };
            case 'requestAd':
                console.info('[WG local] requestAd – bỏ qua ở local mode');
                return { shown: false, reason: 'local' };
            case 'multiplayerTicket': {
                // Local mode: vé "dev:" cho server realtime chạy `npm run dev` (realtime/) ở máy
                let name = this._localGet('mp-name');
                if (!name) this._localSet('mp-name', (name = 'Dev' + Math.floor(Math.random() * 9000 + 1000)));
                return { ticket: `dev:local:${name}`, url: 'ws://localhost:8787/mp/', local: true };
            }
            case 'requestRewardedAd':
                // Local mode: luôn trao thưởng để dev thử được nhánh nhận thưởng
                console.info('[WG local] requestRewardedAd – giả lập đã xem hết:', payload.label);
                return { rewarded: true, local: true };
            default:
                throw new WGError('unknown_command', type);
        }
    }
}

const sdk = new WGSDK();
export default sdk;
export { WGError };
