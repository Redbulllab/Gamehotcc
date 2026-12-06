// Test giao thức WG SDK (iframe game) <-> GameHost (trang cha) trong Node, API được mock.
// Chạy: npm run test:js
import { build } from 'esbuild';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';
import assert from 'node:assert/strict';

const root = fileURLToPath(new URL('../..', import.meta.url));
const bundle = async (entry, name) =>
    (await build({ entryPoints: [entry], bundle: true, format: 'iife', globalName: name, write: false })).outputFiles[0].text;

const GAMES_ORIGIN = 'http://games.worldgame.test';

function makeWindow() {
    const target = new EventTarget();
    const store = new Map();
    return {
        addEventListener: target.addEventListener.bind(target),
        removeEventListener: target.removeEventListener.bind(target),
        dispatchEvent: target.dispatchEvent.bind(target),
        localStorage: {
            get length() { return store.size; },
            key: (i) => [...store.keys()][i],
            getItem: (k) => (store.has(k) ? store.get(k) : null),
            setItem: (k, v) => store.set(k, String(v)),
            removeItem: (k) => store.delete(k),
        },
        _store: store,
    };
}

const hostWin = makeWindow();
const gameWin = makeWindow();
const msg = (data, origin, source) => Object.assign(new Event('message'), { data, origin, source });

// game -> host
gameWin.parent = { postMessage: (data) => setTimeout(() => hostWin.dispatchEvent(msg(data, GAMES_ORIGIN, iframe.contentWindow)), 0) };
// host -> game
const iframe = { contentWindow: { postMessage: (data, origin) => { assert.equal(origin, GAMES_ORIGIN); setTimeout(() => gameWin.dispatchEvent(msg(data, 'http://worldgame.test', gameWin.parent)), 0); } }, focus() {} };
gameWin.window = gameWin;

// ---- Mock API
let loggedIn = false;
const calls = [];
const serverSaves = {};
let fail419 = 0; // số lần kế tiếp API trả 419 (mã CSRF cũ)
async function fetchMock(url, opts) {
    if (url === '/csrf-token') return { ok: true, status: 200, json: async () => ({ token: 'NEW' }) };
    const body = JSON.parse(opts.body);
    if (fail419 > 0) {
        fail419--;
        calls.push([url + ':419', body]);
        return { ok: false, status: 419, json: async () => ({ message: 'CSRF token mismatch.' }) };
    }
    calls.push([url, body]);
    const ok = (data) => ({ ok: true, status: 200, json: async () => data });
    switch (url) {
        case '/start':
            return ok({ token: 'T', session_id: 'S', locale: 'vi', heartbeat_seconds: 15, achievements: ['first_play'],
                user: loggedIn ? { id: 1, name: 'An', level: 2 } : null, game: { id: 7, slug: 'snake' } });
        case '/hb': return ok({ active_seconds: 1 });
        case '/score': return ok({ accepted: true, best: body.score, is_best: true });
        case '/ach': return ok({ unlocked: true, already: false, achievement: { key: body.key, name: 'Pro', xp: 50 }, xp: { level_up: true, level: 3 } });
        case '/load': return ok({ data: serverSaves[body.slot] ?? null, revision: 1 });
        case '/save': serverSaves[body.slot] = body.data; return ok({ revision: 2 });
        case '/mp': return ok({ ticket: 'TICKET-' + body.token, url: 'wss://x/mp/' });
        default: throw new Error('unknown ' + url);
    }
}

// ---- Nạp GameHost vào "trang cha"
const hostCode = await bundle(`${root}/resources/js/game-host.js`, 'HostLib');
const toasts = [];
const rewardedResults = []; // kết quả lần lượt mà UI quảng cáo có thưởng trả về
const hostCtx = vm.createContext({
    window: hostWin, localStorage: hostWin.localStorage, fetch: fetchMock, console, setTimeout, clearTimeout, setInterval, clearInterval,
    Event, EventTarget, CustomEvent: class extends Event { constructor(t, o) { super(t); this.detail = o?.detail; } }, FormData: class { append() {} },
    navigator: { sendBeacon: () => true },
    document: { hidden: false, addEventListener() {}, removeEventListener() {}, dispatchEvent() {}, querySelector: () => ({ content: 'csrf' }) },
    Date, JSON, Object, Promise,
});
vm.runInContext(hostCode, hostCtx);
const makeHost = () => {
    const host = new hostCtx.HostLib.GameHost({
        iframe, gamesOrigin: GAMES_ORIGIN, gameId: 7,
        endpoints: { start: '/start', heartbeat: '/hb', score: '/score', achievement: '/ach', saveLoad: '/load', saveStore: '/save', mpTicket: '/mp' },
        ads: { mode: 'dev', minInterval: 0, grace: 0 },
        ui: { toast: (t, type) => toasts.push([type, t]), showAd: async () => true, showRewarded: async () => rewardedResults.shift() },
        i18n: { loginToSave: 'LOGIN', loginToPlayOnline: 'LOGIN_MP', newBest: 'BEST', levelUp: 'LV :level' },
    });
    host.attach();
    return host;
};

// ---- Nạp SDK vào "iframe game"
const sdkCode = await bundle(`${root}/sdk/src/index.js`, 'WGLib');
const gameCtx = vm.createContext({ window: gameWin, localStorage: gameWin.localStorage, location: { pathname: '/7/x/index.html' },
    navigator: { language: 'vi-VN' }, console, setTimeout, clearTimeout, Error, JSON, Promise, Set, Map, Number, Math });
vm.runInContext(sdkCode, gameCtx);
const WG = gameWin.WG;

// ======================= Kịch bản 1: khách
let host = makeHost();
const init = await WG.init();
assert.equal(init.mode, 'host');
assert.equal(init.user, null);
assert.ok(WG.hasAchievement('first_play'));

const guestTicket = await WG.getMultiplayerTicket();
assert.equal(guestTicket.ticket, null);
assert.equal(guestTicket.reason, 'login_required');
assert.deepEqual(toasts.at(-1), ['login', 'LOGIN_MP']);
assert.equal(calls.filter(([u]) => u === '/mp').length, 0, 'khách không gọi API vé');

const guestScore = await WG.submitScore(120);
assert.equal(guestScore.reason, 'login_required');
assert.deepEqual(toasts.at(-1), ['login', 'LOGIN']);

await WG.saveProgress({ level: 5 });
assert.ok(hostWin._store.has('wg:save:7:default'), 'khách lưu ở localStorage của website');
assert.deepEqual(await WG.loadProgress(), { level: 5 });
assert.equal(calls.filter(([u]) => u === '/save').length, 0, 'khách không gọi API lưu');

await WG.gameplayStart();
await WG.gameplayStart(); // gọi trùng không gửi lại
assert.equal(calls.filter(([u, b]) => u === '/hb' && b.state === 'start').length, 1);
const ad = await WG.requestAd(); // tự gameplayStop trước
assert.deepEqual({ ...ad }, { shown: true });
assert.equal(calls.filter(([u, b]) => u === '/hb' && b.state === 'stop').length, 1);

// Message giả mạo từ origin khác bị bỏ qua
const before = calls.length;
hostWin.dispatchEvent(msg({ __wg: 1, id: 99, type: 'submitScore', payload: { score: 1 } }, 'https://evil.com', iframe.contentWindow));
await new Promise((r) => setTimeout(r, 10));
assert.equal(calls.length, before, 'origin lạ phải bị bỏ qua');
host.detach();

// ======================= Kịch bản 2: đăng nhập => đồng bộ bản lưu khách lên tài khoản
loggedIn = true;
host = makeHost();
// SDK đã init; gửi lệnh => host tự tạo phiên mới
const s = await WG.submitScore(300);
assert.equal(s.is_best, true);
assert.equal(serverSaves.default, JSON.stringify({ level: 5 }), 'bản lưu khách được đẩy lên tài khoản');
assert.ok(!hostWin._store.has('wg:save:7:default'), 'xóa bản lưu cục bộ sau khi đồng bộ');

const mp = await WG.getMultiplayerTicket();
assert.equal(mp.ticket, 'TICKET-T', 'vé gắn với token phiên');
assert.equal(mp.url, 'wss://x/mp/');

fail419 = 1;
const s419 = await WG.submitScore(400);
assert.equal(s419.accepted, true, 'gặp 419 => lấy mã CSRF mới rồi gửi lại');
assert.ok(calls.some(([u]) => u === '/score:419'));

const a = await WG.unlockAchievement('pro');
assert.equal(a.unlocked, true);
assert.ok(toasts.some(([t, m]) => t === 'achievement' && m.includes('Pro')));
assert.ok(toasts.some(([t, m]) => t === 'success' && m === 'LV 3'));
const again = await WG.unlockAchievement('pro'); // SDK nhớ, không gọi lại server
assert.equal(again.already, true);
assert.equal(calls.filter(([u]) => u === '/ach').length, 1);

await assert.rejects(WG.submitScore(-1), (e) => e.code === 'invalid_score');

// ======================= Kịch bản 3: quảng cáo có thưởng
const events = [];
WG.on('pause', () => events.push('pause'));
WG.on('mute', () => events.push('mute'));
WG.on('resume', () => events.push('resume'));
await WG.gameplayStart();
rewardedResults.push('viewed', 'declined', 'dismissed');
const r1 = await WG.requestRewardedAd({ label: 'Hồi sinh' });
assert.deepEqual({ ...r1 }, { rewarded: true });
assert.ok(events.includes('pause') && events.includes('mute') && events.includes('resume'), 'game được tạm dừng & tắt tiếng trong lúc quảng cáo');
assert.ok(calls.some(([u, b]) => u === '/hb' && b.state === 'stop'), 'gameplay tự dừng trước quảng cáo');
assert.equal((await WG.requestRewardedAd()).reason, 'declined');
const r3 = await WG.requestRewardedAd();
assert.equal(r3.rewarded, false);
assert.equal(r3.reason, 'dismissed', 'đóng giữa chừng => không thưởng');
console.log('✔ Tất cả kịch bản SDK <-> host bridge đều qua');
process.exit(0);
