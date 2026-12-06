// =====================================================================
// Server WebSocket cho chế độ online (chạy bằng supervisor trên VPS, sau nginx: wss://<APP>/mp/).
//
//   node realtime/src/server.mjs           đọc cấu hình từ .env của Laravel (thư mục cha)
//   node realtime/src/server.mjs --dev     cho phép vé "dev:" để thử game chạy độc lập (npm run dev)
//
// Biến môi trường (đều tuỳ chọn):
//   MP_PORT=8787  MP_HOST=127.0.0.1
//   MP_SECRET                 mặc định suy ra từ GAME_SESSION_SECRET (Laravel dùng cùng cách)
//   MP_ALLOWED_ORIGINS        mặc định: origin của APP_URL và GAMES_URL
//   MP_RESULT_URL             mặc định: APP_URL + /api/mp/results
//   MP_DEV=1                  như --dev
// =====================================================================
import http from 'node:http';
import { createHmac } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { WebSocketServer } from 'ws';
import { Relay } from './relay.mjs';
import { deriveSecret } from './ticket.mjs';

const here = dirname(fileURLToPath(import.meta.url));

/** Đọc .env kiểu Laravel (KEY=VALUE, bỏ comment, bỏ ngoặc kép) – không ghi đè biến đã có */
function loadEnv(file) {
  let text;
  try {
    text = readFileSync(file, 'utf8');
  } catch {
    return {};
  }
  const out = {};
  for (const line of text.split(/\r?\n/)) {
    const m = line.match(/^\s*([A-Z0-9_]+)\s*=\s*(.*)\s*$/);
    if (!m) continue;
    let v = m[2];
    if ((v.startsWith('"') && v.endsWith('"')) || (v.startsWith("'") && v.endsWith("'"))) v = v.slice(1, -1);
    else v = v.replace(/\s+#.*$/, '');
    out[m[1]] = v;
  }
  return out;
}

const env = { ...loadEnv(process.env.MP_ENV_FILE || resolve(here, '../../.env')), ...process.env };
const dev = process.argv.includes('--dev') || env.MP_DEV === '1';
const port = Number(env.MP_PORT || 8787);
const host = env.MP_HOST || '127.0.0.1';
const secret = deriveSecret(env);
const origin = (url) => {
  try {
    return new URL(url).origin;
  } catch {
    return null;
  }
};
const allowedOrigins = new Set(
  (env.MP_ALLOWED_ORIGINS ? env.MP_ALLOWED_ORIGINS.split(',') : [env.APP_URL, env.GAMES_URL]).map((s) => origin(String(s || '').trim())).filter(Boolean),
);
const resultUrl = env.MP_RESULT_URL || (env.APP_URL ? env.APP_URL.replace(/\/$/, '') + '/api/mp/results' : '');

const log = (...a) => console.log(new Date().toISOString(), ...a);

if (!secret && !dev) {
  console.error('Thiếu MP_SECRET / GAME_SESSION_SECRET – không kiểm tra được vé. Dừng.');
  process.exit(1);
}

/** Gửi kết quả trận về Laravel (ký HMAC), thử lại vài lần */
async function postResult(result, attempt = 1) {
  if (!resultUrl || !secret || String(result.gid).startsWith('dev:')) return;
  const body = JSON.stringify(result);
  const ts = Math.floor(Date.now() / 1000);
  const sig = createHmac('sha256', secret).update(ts + '.' + body).digest('hex');
  try {
    const res = await fetch(resultUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-MP-Timestamp': String(ts), 'X-MP-Signature': sig },
      body,
      signal: AbortSignal.timeout(10000),
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
  } catch (e) {
    log('Gửi kết quả lỗi', result.room, e.message, 'lần', attempt);
    if (attempt < 4) setTimeout(() => postResult(result, attempt + 1), attempt * 5000);
  }
}

const relay = new Relay({ secret, dev, log, onResult: postResult });

const server = http.createServer((req, res) => {
  if (req.url && req.url.replace(/\?.*$/, '').endsWith('/health')) {
    res.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
    return res.end(JSON.stringify({ ok: true, ...relay.stats() }));
  }
  res.writeHead(426, { 'Content-Type': 'text/plain' });
  res.end('WebSocket only');
});

const wss = new WebSocketServer({
  server,
  maxPayload: 8 * 1024,
  perMessageDeflate: false,
  verifyClient: ({ origin: o }) => dev || !allowedOrigins.size || allowedOrigins.has(o),
});

wss.on('connection', (ws) => {
  ws.isAlive = true;
  ws.on('pong', () => (ws.isAlive = true));
  const client = relay.connect({
    send: (o) => ws.readyState === 1 && ws.send(JSON.stringify(o)),
    close: (code, reason) => ws.close(code, reason),
  });
  let count = 0;
  let windowStart = Date.now();
  ws.on('message', (data) => {
    // Chặn spam: tối đa 60 tin / giây / kết nối
    const now = Date.now();
    if (now - windowStart > 1000) {
      windowStart = now;
      count = 0;
    }
    if (++count > 60) return;
    let msg;
    try {
      msg = JSON.parse(data.toString());
    } catch {
      return ws.close(1003, 'bad_json');
    }
    relay.message(client, msg);
  });
  ws.on('close', () => relay.disconnect(client));
  ws.on('error', () => {});
});

// Dọn kết nối chết (mạng rớt không báo đóng)
const alive = setInterval(() => {
  for (const ws of wss.clients) {
    if (!ws.isAlive) {
      ws.terminate();
      continue;
    }
    ws.isAlive = false;
    ws.ping();
  }
}, 20000);

server.listen(port, host, () => log(`Realtime đang chạy ws://${host}:${port}`, dev ? '(dev)' : '', 'origins:', [...allowedOrigins].join(' ') || '*'));

for (const sig of ['SIGTERM', 'SIGINT']) {
  process.on(sig, () => {
    clearInterval(alive);
    for (const ws of wss.clients) ws.close(1012, 'restart');
    server.close(() => process.exit(0));
    setTimeout(() => process.exit(0), 3000).unref();
  });
}
