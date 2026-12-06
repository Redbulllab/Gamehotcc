import test from 'node:test';
import assert from 'node:assert/strict';
import { Relay } from '../src/relay.mjs';
import { signTicket, verifyTicket, deriveSecret } from '../src/ticket.mjs';

const SECRET = 'x'.repeat(40);
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

function makeRelay(opts = {}) {
  const results = [];
  const relay = new Relay({ secret: SECRET, onResult: (r) => results.push(r), opts: { turnMs: 5, endWaitMs: 40, reconnectGraceMs: 60, ...opts } });
  return { relay, results };
}

function client(relay, uid, gid = 7) {
  const inbox = [];
  const c = relay.connect({ send: (m) => inbox.push(m), close: () => inbox.push({ t: 'closed' }) });
  c.inbox = inbox;
  c.last = (t) => [...inbox].reverse().find((m) => m.t === t);
  c.all = (t) => inbox.filter((m) => m.t === t);
  relay.message(c, { t: 'hello', ticket: signTicket({ uid, name: 'U' + uid, gid, exp: Date.now() / 1000 + 60 }, SECRET) });
  return c;
}

async function startedPair(relay) {
  const a = client(relay, 1);
  const b = client(relay, 2);
  relay.message(a, { t: 'queue' });
  relay.message(b, { t: 'queue' });
  relay.message(a, { t: 'ready' });
  relay.message(b, { t: 'ready' });
  await wait(30);
  return [a, b];
}

test('vé: đúng chữ ký thì nhận, sửa/ hết hạn thì từ chối', () => {
  const t = signTicket({ uid: 5, name: 'A', gid: 3, exp: Date.now() / 1000 + 30 }, SECRET);
  assert.equal(verifyTicket(t, SECRET).uid, '5');
  assert.equal(verifyTicket(t, 'y'.repeat(40)), null);
  assert.equal(verifyTicket(t.replace(/^./, 'A'), SECRET), null);
  assert.equal(verifyTicket(signTicket({ uid: 5, gid: 3, exp: 1 }, SECRET), SECRET), null);
  assert.equal(verifyTicket('dev:g:Nam', SECRET), null);
  assert.equal(verifyTicket('dev:g:Nam', SECRET, { dev: true }).name, 'Nam');
});

test('bí mật suy ra từ GAME_SESSION_SECRET khớp với Laravel (hash_hmac sha256 "multiplayer")', () => {
  // php -r 'echo hash_hmac("sha256","multiplayer","abc");'
  assert.equal(deriveSecret({ GAME_SESSION_SECRET: 'abc' }), '04e3ad97eb8ae884064b52fc2803615fe80868bbf5a9ddb6f02ab42842c584e5');
  assert.equal(deriveSecret({ MP_SECRET: 'm', GAME_SESSION_SECRET: 'abc' }), 'm');
});

test('vé sai => bị đóng kết nối', () => {
  const { relay } = makeRelay();
  const inbox = [];
  const c = relay.connect({ send: (m) => inbox.push(m), close: () => inbox.push({ t: 'closed' }) });
  relay.message(c, { t: 'hello', ticket: 'abc.def' });
  assert.deepEqual(inbox.map((m) => m.t), ['err', 'closed']);
});

test('tìm trận nhanh ghép 2 người, cùng seed, khác slot, lượt chạy sau khi cả 2 sẵn sàng', async () => {
  const { relay } = makeRelay();
  const [a, b] = await startedPair(relay);
  const sa = a.last('start');
  const sb = b.last('start');
  assert.equal(sa.seed, sb.seed);
  assert.notEqual(sa.slot, sb.slot);
  assert.ok(a.last('go'));
  assert.ok(a.all('tk').length >= 2);
  assert.deepEqual(a.all('tk').map((m) => m.n).slice(0, 3), [1, 2, 3]);
});

test('không tự ghép với chính mình (2 tab cùng tài khoản)', () => {
  const { relay } = makeRelay();
  const a = client(relay, 1);
  const a2 = client(relay, 1);
  relay.message(a, { t: 'queue' });
  relay.message(a2, { t: 'queue' });
  assert.equal(a2.last('err').code, 'busy');
  assert.equal(a.last('start'), undefined);
});

test('lệnh của 2 bên nằm trong cùng 1 lượt, đúng thứ tự, gắn slot', async () => {
  const { relay } = makeRelay({ turnMs: 20 });
  const [a, b] = await startedPair(relay);
  relay.message(a, { t: 'cmd', c: ['m', 1, 2] });
  relay.message(b, { t: 'cmd', c: ['s', 3] });
  await wait(40);
  const ta = a.all('tk').find((m) => m.c);
  const tb = b.all('tk').find((m) => m.c);
  assert.deepEqual(ta, tb);
  const slotA = a.last('start').slot;
  assert.deepEqual(ta.c, [[slotA, ['m', 1, 2]], [1 - slotA, ['s', 3]]]);
});

test('phòng riêng: tạo mã, người khác vào bằng mã, chủ phòng không tự vào', () => {
  const { relay } = makeRelay();
  const a = client(relay, 1);
  const b = client(relay, 2);
  relay.message(a, { t: 'create', opts: { map: 2 } });
  const code = a.last('room').code;
  assert.match(code, /^[A-Z2-9]{5}$/);
  relay.message(b, { t: 'join', code: code.toLowerCase() });
  assert.deepEqual(b.last('start').opts, { map: 2 });
  assert.equal(a.last('start').mode, 'private');
  const c = client(relay, 3);
  relay.message(c, { t: 'join', code });
  assert.equal(c.last('err').code, 'room_not_found');
});

test('phòng của game khác không vào được', () => {
  const { relay } = makeRelay();
  const a = client(relay, 1, 7);
  const b = client(relay, 2, 8);
  relay.message(a, { t: 'create' });
  relay.message(b, { t: 'join', code: a.last('room').code });
  assert.equal(b.last('err').code, 'room_not_found');
});

test('mã băm lệch => kết thúc desync, không có người thắng', async () => {
  const { relay, results } = makeRelay();
  const [a, b] = await startedPair(relay);
  relay.message(a, { t: 'h', n: 1, h: 'aaa' });
  relay.message(b, { t: 'h', n: 1, h: 'bbb' });
  assert.equal(a.last('over').reason, 'desync');
  assert.equal(results[0].winner, null);
});

test('2 bên cùng báo người thắng => ghi nhận', async () => {
  const { relay, results } = makeRelay();
  const [a, b] = await startedPair(relay);
  relay.message(a, { t: 'end', w: 1 });
  relay.message(b, { t: 'end', w: 1 });
  assert.equal(b.last('over').winner, 1);
  assert.equal(results[0].reason, 'win');
  assert.equal(results[0].winner, relay.rooms.size === 0 ? results[0].players[1] : null);
});

test('báo kết quả khác nhau => không ghi nhận người thắng', async () => {
  const { relay, results } = makeRelay();
  const [a, b] = await startedPair(relay);
  relay.message(a, { t: 'end', w: 0 });
  relay.message(b, { t: 'end', w: 1 });
  assert.equal(results[0].reason, 'desync');
});

test('chỉ 1 bên báo mà bên kia vẫn kết nối => unconfirmed', async () => {
  const { relay, results } = makeRelay();
  const [a] = await startedPair(relay);
  relay.message(a, { t: 'end', w: 0 });
  await wait(60);
  assert.equal(results[0].reason, 'unconfirmed');
});

test('đầu hàng => đối thủ thắng', async () => {
  const { relay, results } = makeRelay();
  const [a, b] = await startedPair(relay);
  relay.message(a, { t: 'gg' });
  assert.equal(b.last('over').winner, 1 - a.last('start').slot);
  assert.equal(results[0].reason, 'surrender');
});

test('rớt mạng: dừng lượt, quay lại kịp thì nhận lại lệnh bị lỡ và chơi tiếp', async () => {
  const { relay } = makeRelay({ reconnectGraceMs: 500 });
  const [a, b] = await startedPair(relay);
  relay.message(a, { t: 'cmd', c: ['x'] });
  await wait(15);
  const roomId = a.last('start').room;
  relay.disconnect(a);
  assert.equal(b.last('wait').slot, a.last('start').slot);
  const turnAtPause = b.last('tk').n;
  await wait(30);
  assert.equal(b.last('tk').n, turnAtPause, 'đồng hồ phải dừng khi 1 bên mất kết nối');

  const a2 = client(relay, 1);
  assert.equal(a2.last('welcome').active, roomId);
  relay.message(a2, { t: 'rejoin', room: roomId, from: 0 });
  const s = a2.last('start');
  assert.equal(s.rejoin, true);
  assert.equal(s.turn, turnAtPause);
  assert.deepEqual(s.log[0][1], [[s.slot, ['x']]]);
  relay.message(a2, { t: 'ready' });
  await wait(30);
  assert.ok(b.last('tk').n > turnAtPause);
});

test('rớt mạng quá hạn => đối thủ thắng (left)', async () => {
  const { relay, results } = makeRelay();
  const [a, b] = await startedPair(relay);
  relay.disconnect(a);
  await wait(100);
  assert.equal(b.last('over').reason, 'left');
  assert.equal(results[0].winner, results[0].players[b.last('start').slot]);
});

test('huỷ tìm trận / đóng phòng chờ', () => {
  const { relay } = makeRelay();
  const a = client(relay, 1);
  relay.message(a, { t: 'queue' });
  relay.message(a, { t: 'cancel' });
  assert.equal(relay.stats().queued, 0);
  relay.message(a, { t: 'create' });
  relay.disconnect(a);
  assert.equal(relay.rooms.size, 0);
});

// ------------------------------------------------------------------ 3–4 người

async function startedGroup(relay, n) {
  const cs = Array.from({ length: n }, (_, i) => client(relay, 10 + i));
  for (const c of cs) relay.message(c, { t: 'queue', size: n });
  for (const c of cs) relay.message(c, { t: 'ready' });
  await wait(30);
  return cs;
}

test('tìm trận nhanh 4 người: chờ đủ 4, báo số người đang chờ, không lẫn hàng 1v1', async () => {
  const { relay } = makeRelay();
  const solo = client(relay, 99);
  relay.message(solo, { t: 'queue' });
  const cs = Array.from({ length: 4 }, (_, i) => client(relay, 10 + i));
  relay.message(cs[0], { t: 'queue', size: 4 });
  relay.message(cs[1], { t: 'queue', size: 4 });
  assert.deepEqual(cs[0].last('queued'), { t: 'queued', size: 4, have: 2 });
  relay.message(cs[2], { t: 'queue', size: 4 });
  assert.equal(cs[0].last('start'), undefined);
  relay.message(cs[3], { t: 'queue', size: 4 });
  const starts = cs.map((c) => c.last('start'));
  assert.deepEqual(starts.map((s) => s.slot).sort(), [0, 1, 2, 3]);
  assert.ok(starts.every((s) => s.size === 4 && s.players.length === 4 && s.seed === starts[0].seed));
  assert.equal(solo.last('start'), undefined, 'người chờ 1v1 không bị kéo vào trận 4 người');
  for (const c of cs) relay.message(c, { t: 'ready' });
  await wait(30);
  assert.ok(cs[3].all('tk').length >= 2);
});

test('phòng riêng 4 chỗ: khách vào thấy danh sách, chủ phòng bắt đầu sớm với 3 người', () => {
  const { relay } = makeRelay();
  const [a, b, c, d] = [1, 2, 3, 4].map((u) => client(relay, u));
  relay.message(a, { t: 'create', size: 4 });
  const code = a.last('room').code;
  relay.message(b, { t: 'join', code });
  relay.message(b, { t: 'begin' });
  assert.equal(b.last('err').code, 'not_host');
  relay.message(c, { t: 'join', code });
  assert.deepEqual(a.last('room').players.map((p) => p.name), ['U1', 'U2', 'U3']);
  assert.equal(a.last('room').host, true);
  assert.equal(c.last('room').host, false);
  // khách rời phòng => số thứ tự dồn lại
  relay.message(b, { t: 'cancel' });
  assert.deepEqual(c.last('room').players.map((p) => [p.slot, p.name]), [[0, 'U1'], [1, 'U3']]);
  relay.message(d, { t: 'join', code });
  relay.message(a, { t: 'begin' });
  assert.equal(d.last('start').size, 3);
  assert.equal(d.last('start').slot, 2);
});

test('phòng riêng: đủ người thì tự vào trận; chủ phòng rời => khách được báo', () => {
  const { relay } = makeRelay();
  const [a, b, c, d] = [1, 2, 3, 4].map((u) => client(relay, u));
  relay.message(a, { t: 'create', size: 3 });
  const code = a.last('room').code;
  relay.message(b, { t: 'join', code });
  relay.message(c, { t: 'join', code });
  assert.equal(c.last('start').size, 3);
  relay.message(d, { t: 'join', code });
  assert.equal(d.last('err').code, 'room_not_found');

  const e = client(relay, 5);
  const f = client(relay, 6);
  relay.message(e, { t: 'create', size: 4 });
  relay.message(f, { t: 'join', code: e.last('room').code });
  relay.disconnect(e);
  assert.deepEqual(f.last('cancelled'), { t: 'cancelled', reason: 'room_closed' });
  assert.equal(f.room, null);
  assert.equal(relay.rooms.size, 1);
});

test('3 người: 1 người đầu hàng => trận tiếp tục, mọi máy nhận lệnh #out cùng lượt; người đó rảnh để chơi trận khác', async () => {
  const { relay, results } = makeRelay({ turnMs: 10 });
  const [a, b, c] = await startedGroup(relay, 3);
  const slotA = a.last('start').slot;
  relay.message(a, { t: 'gg' });
  assert.equal(a.last('over').reason, 'out');
  assert.equal(a.room, null);
  assert.equal(b.last('out').slot, slotA);
  assert.equal(b.last('over'), undefined);
  await wait(30);
  const tb = b.all('tk').find((m) => m.c);
  assert.deepEqual(tb.c, [[slotA, '#out']]);
  assert.deepEqual(c.all('tk').find((m) => m.c), tb);
  // lệnh của người đã bị loại bị bỏ qua; vào lại trận cũ không được
  assert.equal(client(relay, 10).last('welcome').active, null);
  assert.equal(results.length, 0);
  // người thứ 2 đầu hàng => người còn lại thắng
  relay.message(b, { t: 'gg' });
  assert.equal(c.last('over').winner, c.last('start').slot);
  assert.equal(results[0].reason, 'surrender');
  assert.equal(results[0].players.length, 3);
});

test('3 người: kết quả chỉ ghi nhận khi mọi người còn trong trận báo giống nhau', async () => {
  const { relay, results } = makeRelay();
  const [a, b, c] = await startedGroup(relay, 3);
  relay.message(c, { t: 'gg' });
  const w = a.last('start').slot;
  relay.message(a, { t: 'end', w });
  assert.equal(relay.rooms.size, 1, 'còn chờ b xác nhận');
  relay.message(b, { t: 'end', w });
  assert.equal(results[0].reason, 'win');
  assert.equal(results[0].winner, results[0].players[w]);
});

test('3 người: mã băm của 1 máy lệch => desync', async () => {
  const { relay } = makeRelay();
  const [a, b, c] = await startedGroup(relay, 3);
  relay.message(a, { t: 'h', n: 1, h: 'x' });
  relay.message(b, { t: 'h', n: 1, h: 'x' });
  assert.equal(relay.rooms.size, 1);
  relay.message(c, { t: 'h', n: 1, h: 'y' });
  assert.equal(a.last('over').reason, 'desync');
});

test('4 người: 1 người rớt mạng quá hạn => bị loại, trận chạy tiếp với 3 người còn lại', async () => {
  const { relay } = makeRelay({ reconnectGraceMs: 40, turnMs: 5 });
  const [a, b] = await startedGroup(relay, 4);
  relay.disconnect(a);
  const paused = b.last('tk').n;
  assert.equal(b.last('wait').slot, a.last('start').slot);
  await wait(100);
  assert.equal(b.last('out').reason, 'left');
  assert.equal(b.last('over'), undefined);
  assert.ok(b.last('tk').n > paused + 2, 'đồng hồ chạy lại sau khi loại người rớt mạng');
});
