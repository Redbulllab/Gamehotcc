// Vé vào phòng online do Laravel ký (App\Services\Multiplayer\MatchTicket):
//   base64url(json) "." base64url(hmac_sha256(json, secret))
// json = {uid, name, username, avatar, gid, exp}
import { createHmac, timingSafeEqual } from 'node:crypto';

const b64url = (buf) => Buffer.from(buf).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const unb64url = (s) => Buffer.from(String(s).replace(/-/g, '+').replace(/_/g, '/'), 'base64');

/** Bí mật dùng chung với Laravel: MP_SECRET, hoặc suy ra từ GAME_SESSION_SECRET (không cần cấu hình thêm) */
export function deriveSecret(env) {
  if (env.MP_SECRET) return env.MP_SECRET;
  if (env.GAME_SESSION_SECRET) return createHmac('sha256', env.GAME_SESSION_SECRET).update('multiplayer').digest('hex');
  return '';
}

export function signTicket(payload, secret) {
  const json = JSON.stringify(payload);
  return b64url(json) + '.' + b64url(createHmac('sha256', secret).update(json).digest());
}

/**
 * @returns {{uid: string, name: string, avatar: string|null, gid: string}|null}
 */
export function verifyTicket(ticket, secret, { now = Date.now(), dev = false } = {}) {
  if (typeof ticket !== 'string' || ticket.length > 2048) return null;

  // Chế độ dev (chạy game độc lập, không có website): "dev:<game>:<tên>"
  if (ticket.startsWith('dev:')) {
    if (!dev) return null;
    const [, gid, name] = ticket.split(':');
    if (!gid || !name) return null;
    const clean = name.slice(0, 24);
    return { uid: 'dev:' + clean, name: clean, avatar: null, gid: 'dev:' + gid.slice(0, 40) };
  }

  if (!secret) return null;
  const parts = ticket.split('.');
  if (parts.length !== 2) return null;
  const json = unb64url(parts[0]).toString('utf8');
  const sig = unb64url(parts[1]);
  const expected = createHmac('sha256', secret).update(json).digest();
  if (sig.length !== expected.length || !timingSafeEqual(sig, expected)) return null;

  let p;
  try {
    p = JSON.parse(json);
  } catch {
    return null;
  }
  if (!p || !p.uid || !p.gid || typeof p.exp !== 'number' || p.exp * 1000 < now) return null;
  return {
    uid: String(p.uid),
    name: String(p.name || 'Player').slice(0, 40),
    avatar: p.avatar ? String(p.avatar).slice(0, 300) : null,
    gid: String(p.gid),
  };
}
