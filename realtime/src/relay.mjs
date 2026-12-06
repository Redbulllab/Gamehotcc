// =====================================================================
// RELAY LOCKSTEP 2–4 NGƯỜI – không biết gì về luật chơi của game.
//
// - Ghép trận: hàng chờ nhanh theo game + số người (size 2..4), hoặc phòng riêng có mã mời 5 ký tự
//   (đủ người thì tự vào trận; chủ phòng có thể bấm bắt đầu sớm khi đã có ≥ 2 người).
// - Khi trận chạy, server là "đồng hồ": cứ turnMs lại phát 1 lượt {t:'tk', n, c}
//   chứa mọi lệnh người chơi gửi trong lượt đó. Mỗi máy tự mô phỏng => giống hệt nhau.
// - Phát hiện lệch (desync) bằng mã băm trạng thái do client gửi định kỳ.
// - Mất kết nối: dừng đồng hồ, chờ người đó quay lại (gửi lại các lượt bị lỡ), quá hạn => bị loại.
// - Bị loại (đầu hàng / rời trận quá lâu): còn 1 người => người đó thắng; còn ≥ 2 người => trận tiếp tục,
//   server chèn lệnh [slot, '#out'] vào lượt kế để mọi máy loại phe đó cùng lúc.
// - Kết quả: mọi client còn trong trận báo người thắng; trùng nhau mới ghi nhận (onResult).
//
// Giao thức (JSON):
//   client → server: hello{ticket} · queue{opts,size} · create{opts,size} · join{code} · begin · cancel · ready
//                    cmd{c} · h{n,h} · end{w} · gg · rejoin{room,from} · ping{ts}
//   server → client: welcome{you,active} · queued{size,have} · room{code,size,players,host} · start{...} · go · tk{n,c}
//                    wait{slot,ms} · out{slot,reason} · over{winner,reason} · cancelled{reason?} · pong{ts} · err{code}
// Không gửi size => 2 (tương thích game 1v1 cũ).
// =====================================================================
import { randomInt, randomUUID } from 'node:crypto';
import { verifyTicket } from './ticket.mjs';

export const DEFAULTS = {
  turnMs: 100,
  readyTimeoutMs: 30000,
  reconnectGraceMs: 60000,
  endWaitMs: 8000,
  maxCmdsPerTurn: 24,
  maxCmdBytes: 1500,
  maxOptsBytes: 300,
  maxMatchMs: 2 * 3600 * 1000,
  privateRoomTtlMs: 30 * 60 * 1000,
  maxRooms: 1000,
};

export const MIN_PLAYERS = 2;
export const MAX_PLAYERS = 4;
/** Lệnh server chèn vào lượt khi một phe bị loại (đầu hàng / rời trận) – game xử lý như phe đó bị tiêu diệt */
export const OUT_CMD = '#out';

const CODE_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
let nextClientId = 1;

/** Hẹn giờ không giữ tiến trình sống (server HTTP đã giữ) – test thoát gọn */
const later = (fn, ms) => {
  const t = setTimeout(fn, ms);
  t.unref?.();
  return t;
};

export class Relay {
  /**
   * @param {object} o
   * @param {string} o.secret          bí mật kiểm tra vé
   * @param {boolean} [o.dev]          chấp nhận vé "dev:" (chạy game độc lập)
   * @param {(r: object) => void} [o.onResult]
   * @param {(...a: any[]) => void} [o.log]
   * @param {Partial<typeof DEFAULTS>} [o.opts]
   */
  constructor({ secret = '', dev = false, onResult = () => {}, log = () => {}, opts = {} } = {}) {
    this.secret = secret;
    this.dev = dev;
    this.onResult = onResult;
    this.log = log;
    this.o = { ...DEFAULTS, ...opts };
    this.rooms = new Map(); // id -> room
    this.codes = new Map(); // mã phòng riêng -> room
    this.queues = new Map(); // "gid|size" -> [client]
  }

  stats() {
    let playing = 0;
    for (const r of this.rooms.values()) if (r.status === 'playing') playing++;
    let queued = 0;
    for (const q of this.queues.values()) queued += q.length;
    return { rooms: this.rooms.size, playing, queued };
  }

  // ------------------------------------------------------------------ kết nối

  /** @param {{send:(o:object)=>void, close:(code?:number, reason?:string)=>void}} transport */
  connect(transport) {
    return { id: nextClientId++, send: transport.send, close: transport.close, user: null, gid: null, room: null, queued: false, queueKey: null, cmdTurn: -1, cmdCount: 0 };
  }

  disconnect(c) {
    this._unqueue(c);
    const room = c.room;
    c.room = null;
    if (!room) return;
    if (room.status === 'waiting') return this._leaveWaiting(room, c);
    if (room.status !== 'playing') return;
    const p = room.players.find((x) => x.client === c);
    if (!p) return;
    p.client = null;
    p.ready = false;
    if (p.out) return; // đã bị loại: không ảnh hưởng những người còn lại
    this._pause(room);
    if (room.players.every((x) => x.out || !x.client)) return this._finish(room, null, 'abandoned');
    this._broadcast(room, { t: 'wait', slot: p.slot, ms: this.o.reconnectGraceMs });
    clearTimeout(p.graceTimer);
    p.graceTimer = later(() => {
      if (room.status === 'playing' && !p.client) this._out(room, p, 'left');
    }, this.o.reconnectGraceMs);
  }

  message(c, msg) {
    if (!msg || typeof msg.t !== 'string') return;
    if (!c.user) {
      if (msg.t === 'hello') return this._hello(c, msg);
      if (msg.t === 'ping') return c.send({ t: 'pong', ts: msg.ts });
      return this._err(c, 'not_authenticated');
    }
    switch (msg.t) {
      case 'queue':
        return this._queue(c, msg);
      case 'create':
        return this._create(c, msg);
      case 'join':
        return this._join(c, msg);
      case 'begin':
        return this._begin(c);
      case 'cancel':
        return this._cancel(c);
      case 'ready':
        return this._ready(c);
      case 'cmd':
        return this._cmd(c, msg);
      case 'h':
        return this._hash(c, msg);
      case 'end':
        return this._end(c, msg);
      case 'gg':
        return this._surrender(c);
      case 'rejoin':
        return this._rejoin(c, msg);
      case 'ping':
        return c.send({ t: 'pong', ts: msg.ts });
      default:
        return this._err(c, 'unknown_type');
    }
  }

  // ------------------------------------------------------------------ vào phòng

  _hello(c, msg) {
    const user = verifyTicket(msg.ticket, this.secret, { dev: this.dev });
    if (!user) {
      this._err(c, 'bad_ticket');
      return c.close(4001, 'bad_ticket');
    }
    c.user = user;
    c.gid = user.gid;
    const active = this._activeRoomOf(user.uid, user.gid);
    c.send({ t: 'welcome', you: { uid: user.uid, name: user.name }, active: active ? active.id : null });
  }

  /** Trận đang chơi mà người này còn trong cuộc (chưa bị loại) */
  _activeRoomOf(uid, gid) {
    for (const r of this.rooms.values()) {
      if (r.gid === gid && r.status === 'playing' && r.players.some((p) => p.user.uid === uid && !p.out)) return r;
    }
    return null;
  }

  _busy(c) {
    if (c.room || c.queued) return this._err(c, 'busy'), true;
    if (this._activeRoomOf(c.user.uid, c.gid)) return this._err(c, 'in_match'), true;
    if (this.rooms.size >= this.o.maxRooms) return this._err(c, 'server_full'), true;
    return false;
  }

  _opts(c, msg) {
    const opts = msg.opts && typeof msg.opts === 'object' ? msg.opts : {};
    if (JSON.stringify(opts).length > this.o.maxOptsBytes) return null;
    return opts;
  }

  /** Số người của trận (2..4, mặc định 2) */
  _size(msg) {
    const n = msg.size;
    return Number.isInteger(n) && n >= MIN_PLAYERS && n <= MAX_PLAYERS ? n : MIN_PLAYERS;
  }

  _queue(c, msg) {
    if (this._busy(c)) return;
    const opts = this._opts(c, msg);
    if (!opts) return this._err(c, 'opts_too_large');
    const size = this._size(msg);
    const key = `${c.gid}|${size}`;
    const q = this.queues.get(key) || [];
    this.queues.set(key, q);
    // 2 tab cùng tài khoản không tự đấu với nhau
    if (q.some((o) => o.user.uid === c.user.uid)) {
      if (!q.length) this.queues.delete(key);
      return this._err(c, 'busy');
    }
    // Những người chờ lâu nhất, khác tài khoản nhau
    const picked = [];
    const uids = new Set([c.user.uid]);
    for (const o of q) {
      if (uids.has(o.user.uid)) continue;
      picked.push(o);
      uids.add(o.user.uid);
      if (picked.length === size - 1) break;
    }
    if (picked.length < size - 1) {
      c.queued = true;
      c.queueKey = key;
      c.queueOpts = opts;
      q.push(c);
      return this._queueUpdate(q, size);
    }
    for (const o of picked) {
      q.splice(q.indexOf(o), 1);
      o.queued = false;
      o.queueKey = null;
    }
    if (!q.length) this.queues.delete(key);
    else this._queueUpdate(q, size);
    const room = this._newRoom(c.gid, 'quick', picked[0].queueOpts || {}, size);
    for (const o of picked) this._seat(room, o);
    this._seat(room, c);
    this._start(room);
  }

  /** Báo số người đang chờ trong hàng (để game hiện "2/4") */
  _queueUpdate(q, size) {
    for (const o of q) o.send({ t: 'queued', size, have: q.length });
  }

  _create(c, msg) {
    if (this._busy(c)) return;
    const opts = this._opts(c, msg);
    if (!opts) return this._err(c, 'opts_too_large');
    const room = this._newRoom(c.gid, 'private', opts, this._size(msg));
    let code;
    do {
      code = Array.from({ length: 5 }, () => CODE_CHARS[randomInt(CODE_CHARS.length)]).join('');
    } while (this.codes.has(code));
    room.code = code;
    this.codes.set(code, room);
    this._seat(room, c);
    room.expireTimer = later(() => room.status === 'waiting' && this._closeRoom(room, 'expired'), this.o.privateRoomTtlMs);
    this._roomUpdate(room);
  }

  _join(c, msg) {
    if (this._busy(c)) return;
    const room = this.codes.get(String(msg.code || '').toUpperCase().trim());
    if (!room || room.status !== 'waiting' || room.gid !== c.gid) return this._err(c, 'room_not_found');
    if (room.players.some((p) => p.user.uid === c.user.uid)) return this._err(c, 'own_room');
    if (room.players.length >= room.size) return this._err(c, 'room_not_found');
    this._seat(room, c);
    if (room.players.length >= room.size) return this._start(room);
    this._roomUpdate(room);
  }

  /** Chủ phòng bắt đầu sớm (phòng chưa đủ người nhưng đã có ≥ 2) */
  _begin(c) {
    const room = c.room;
    if (!room || room.status !== 'waiting' || room.players[0]?.client !== c) return this._err(c, 'not_host');
    if (room.players.length < MIN_PLAYERS) return this._err(c, 'not_enough');
    this._start(room);
  }

  /** Danh sách người trong phòng chờ => mọi người trong phòng */
  _roomUpdate(room) {
    const players = this._publicPlayers(room);
    for (const p of room.players) p.client?.send({ t: 'room', code: room.code, size: room.size, players, host: p.slot === 0 });
  }

  _cancel(c) {
    this._unqueue(c);
    if (c.room && c.room.status === 'waiting') this._leaveWaiting(c.room, c);
    c.send({ t: 'cancelled' });
  }

  /** Rời phòng chờ: chủ phòng rời => đóng phòng; khách rời => phòng còn lại chờ tiếp */
  _leaveWaiting(room, c) {
    const i = room.players.findIndex((p) => p.client === c);
    c.room = null;
    if (i <= 0) return this._closeRoom(room, 'cancelled', c);
    room.players.splice(i, 1);
    room.players.forEach((p, k) => (p.slot = k));
    this._roomUpdate(room);
  }

  _unqueue(c) {
    if (!c.queued) return;
    c.queued = false;
    const key = c.queueKey;
    c.queueKey = null;
    const q = this.queues.get(key);
    if (!q) return;
    const i = q.indexOf(c);
    if (i >= 0) q.splice(i, 1);
    if (!q.length) this.queues.delete(key);
    else this._queueUpdate(q, Number(key.split('|').pop()));
  }

  _newRoom(gid, mode, opts, size = MIN_PLAYERS) {
    const room = {
      id: randomUUID(),
      gid,
      mode,
      opts,
      size,
      code: null,
      status: 'waiting',
      players: [],
      seed: randomInt(1, 2 ** 31 - 1),
      turn: 0,
      pending: [],
      log: [], // [[n, cmds]] – chỉ lượt có lệnh (gửi lại cho người vào lại)
      hashes: new Map(),
      votes: [], // votes[slot] = slot người thắng (-1 = hoà)
      ticking: false,
      tickTimer: null,
      startedAt: 0,
    };
    this.rooms.set(room.id, room);
    return room;
  }

  _seat(room, c) {
    room.players.push({ slot: room.players.length, user: c.user, client: c, ready: false, out: false, graceTimer: null });
    c.room = room;
  }

  _publicPlayers(room) {
    return room.players.map((p) => ({ slot: p.slot, name: p.user.name, avatar: p.user.avatar }));
  }

  _startMsg(room, p, extra = {}) {
    return {
      t: 'start',
      room: room.id,
      seed: room.seed,
      slot: p.slot,
      size: room.players.length,
      players: this._publicPlayers(room),
      out: room.players.filter((x) => x.out).map((x) => x.slot),
      opts: room.opts,
      mode: room.mode,
      turnMs: this.o.turnMs,
      ...extra,
    };
  }

  _start(room) {
    if (room.code) this.codes.delete(room.code);
    clearTimeout(room.expireTimer);
    room.status = 'playing';
    room.startedAt = Date.now();
    for (const p of room.players) p.client.send(this._startMsg(room, p));
    room.readyTimer = later(() => {
      if (room.status === 'playing' && room.turn === 0 && !room.ticking) this._finish(room, null, 'not_ready');
    }, this.o.readyTimeoutMs);
    this.log('start', room.id, room.mode, room.players.map((p) => p.user.uid).join(' vs '));
  }

  _ready(c) {
    const room = c.room;
    if (!room || room.status !== 'playing') return;
    const p = room.players.find((x) => x.client === c);
    if (!p) return;
    p.ready = true;
    this._maybeResume(room);
  }

  _rejoin(c, msg) {
    if (c.room || c.queued) return this._err(c, 'busy');
    const room = this.rooms.get(String(msg.room || ''));
    if (!room || room.status !== 'playing' || room.gid !== c.gid) return this._err(c, 'room_not_found');
    const p = room.players.find((x) => x.user.uid === c.user.uid && !x.out);
    if (!p) return this._err(c, 'room_not_found');
    if (p.client && p.client !== c) {
      // Tab cũ còn mở: nhường cho kết nối mới
      const old = p.client;
      old.room = null;
      old.send({ t: 'over', winner: null, reason: 'replaced' });
    }
    clearTimeout(p.graceTimer);
    p.client = c;
    p.ready = false;
    c.room = room;
    this._pause(room);
    const from = Number.isInteger(msg.from) ? msg.from : 0;
    c.send(this._startMsg(room, p, { rejoin: true, turn: room.turn, log: room.log.filter(([n]) => n > from) }));
    // Những người khác biết mình đã quay lại (vẫn chờ "ready" sau khi tua xong)
    this._broadcast(room, { t: 'wait', slot: p.slot, ms: 0, back: true }, p);
  }

  // ------------------------------------------------------------------ đồng hồ lượt

  /** Chạy tiếp khi mọi người còn trong trận đều kết nối + sẵn sàng (và chưa ai báo kết quả) */
  _maybeResume(room) {
    if (room.status !== 'playing' || room.ticking) return;
    if (room.votes.some((v) => v !== undefined)) return;
    const active = room.players.filter((x) => !x.out);
    if (active.length && active.every((x) => x.client && x.ready)) this._resume(room);
  }

  _resume(room) {
    if (room.ticking || room.status !== 'playing') return;
    clearTimeout(room.readyTimer);
    room.ticking = true;
    this._broadcast(room, { t: 'go', n: room.turn });
    const turnMs = this.o.turnMs;
    let next = Date.now() + turnMs;
    // setTimeout tự bù trễ (setInterval trôi dần) – giữ nhịp lượt ổn định
    const loop = () => {
      if (!room.ticking) return;
      this._tick(room);
      next += turnMs;
      const now = Date.now();
      if (next < now - turnMs * 10) next = now; // máy chủ bị treo lâu: không dồn lượt
      room.tickTimer = later(loop, Math.max(0, next - now));
    };
    room.tickTimer = later(loop, turnMs);
  }

  _pause(room) {
    room.ticking = false;
    clearTimeout(room.tickTimer);
  }

  _tick(room) {
    room.turn++;
    const n = room.turn;
    const cmds = room.pending;
    room.pending = [];
    const msg = { t: 'tk', n };
    if (cmds.length) {
      msg.c = cmds;
      room.log.push([n, cmds]);
    }
    this._broadcast(room, msg);
    if (Date.now() - room.startedAt > this.o.maxMatchMs) this._finish(room, null, 'timeout');
  }

  _cmd(c, msg) {
    const room = c.room;
    if (!room || room.status !== 'playing' || !room.ticking) return;
    const p = room.players.find((x) => x.client === c);
    if (!p || p.out || room.votes[p.slot] !== undefined) return;
    if (c.cmdTurn !== room.turn) {
      c.cmdTurn = room.turn;
      c.cmdCount = 0;
    }
    if (++c.cmdCount > this.o.maxCmdsPerTurn) return;
    if (msg.c === undefined || JSON.stringify(msg.c).length > this.o.maxCmdBytes) return this._err(c, 'cmd_too_large');
    room.pending.push([p.slot, msg.c]);
  }

  // ------------------------------------------------------------------ kiểm tra & kết thúc

  _hash(c, msg) {
    const room = c.room;
    if (!room || room.status !== 'playing') return;
    const p = room.players.find((x) => x.client === c);
    if (!p || p.out || !Number.isInteger(msg.n) || msg.n > room.turn) return;
    const h = String(msg.h).slice(0, 64);
    const entry = room.hashes.get(msg.n) || {};
    entry[p.slot] = h;
    room.hashes.set(msg.n, entry);
    if (Object.values(entry).some((v) => v !== h)) {
      this.log('desync', room.id, 'turn', msg.n);
      return this._finish(room, null, 'desync');
    }
    if (room.players.every((x) => x.out || entry[x.slot] !== undefined)) room.hashes.delete(msg.n);
    // Không để Map phình ra nếu một bên ngừng gửi
    if (room.hashes.size > 20) room.hashes.delete(room.hashes.keys().next().value);
  }

  _end(c, msg) {
    const room = c.room;
    if (!room || room.status !== 'playing') return;
    const p = room.players.find((x) => x.client === c);
    if (!p || p.out || room.votes[p.slot] !== undefined) return;
    const w = Number.isInteger(msg.w) && msg.w >= 0 && msg.w < room.players.length ? msg.w : -1; // -1 = hoà
    room.votes[p.slot] = w;
    // Trận đã ngã ngũ ở máy này: ngừng phát lượt mới (máy khác đã có đủ lượt để tới cùng kết quả)
    this._pause(room);
    if (this._checkVotes(room)) return;
    clearTimeout(room.endTimer);
    room.endTimer = later(() => this._checkVotes(room, true), this.o.endWaitMs);
  }

  /**
   * Xét các phiếu báo kết quả của những người còn trong trận. Trả true nếu trận đã kết thúc.
   * Hết giờ chờ: ai chưa báo mà đã mất kết nối thì bỏ qua; còn kết nối mà không báo => không ghi nhận.
   */
  _checkVotes(room, timeout = false) {
    if (room.status !== 'playing') return true;
    const active = room.players.filter((x) => !x.out);
    const voted = active.filter((x) => room.votes[x.slot] !== undefined);
    if (!voted.length) return false;
    const w = room.votes[voted[0].slot];
    if (voted.some((x) => room.votes[x.slot] !== w)) {
      this._finish(room, null, 'desync');
      return true;
    }
    const missing = active.filter((x) => room.votes[x.slot] === undefined);
    if (!missing.length || (timeout && missing.every((x) => !x.client))) {
      this._finish(room, w < 0 ? null : w, w < 0 ? 'draw' : 'win');
      return true;
    }
    if (timeout) {
      this._finish(room, null, 'unconfirmed');
      return true;
    }
    return false;
  }

  _surrender(c) {
    const room = c.room;
    if (!room || room.status !== 'playing') return;
    const p = room.players.find((x) => x.client === c);
    if (p) this._out(room, p, 'surrender');
  }

  /** Loại một người (đầu hàng / rời trận quá lâu). Còn 1 người => người đó thắng; còn nhiều => chơi tiếp */
  _out(room, p, reason) {
    if (p.out || room.status !== 'playing') return;
    p.out = true;
    clearTimeout(p.graceTimer);
    const alive = room.players.filter((x) => !x.out);
    if (alive.length <= 1) return this._finish(room, alive.length ? alive[0].slot : null, reason);
    this.log('out', room.id, p.slot, reason);
    // mọi máy loại phe này ở cùng một lượt
    room.pending.push([p.slot, OUT_CMD]);
    if (p.client) {
      p.client.send({ t: 'over', winner: null, reason: 'out' });
      p.client.room = null;
      p.client = null;
    }
    this._broadcast(room, { t: 'out', slot: p.slot, reason });
    if (this._checkVotes(room)) return;
    this._maybeResume(room);
  }

  _finish(room, winnerSlot, reason) {
    if (room.status === 'over') return;
    room.status = 'over';
    this._pause(room);
    for (const t of [room.readyTimer, room.endTimer, room.expireTimer]) clearTimeout(t);
    for (const p of room.players) clearTimeout(p.graceTimer);
    this._broadcast(room, { t: 'over', winner: winnerSlot, reason });
    for (const p of room.players) if (p.client) p.client.room = null;
    this.rooms.delete(room.id);
    this.log('over', room.id, reason, winnerSlot);
    if (room.players.length >= MIN_PLAYERS) {
      try {
        this.onResult({
          room: room.id,
          gid: room.gid,
          mode: room.mode,
          players: room.players.map((p) => p.user.uid),
          winner: winnerSlot === null ? null : room.players[winnerSlot].user.uid,
          reason,
          turns: room.turn,
          started_at: Math.floor(room.startedAt / 1000),
          ended_at: Math.floor(Date.now() / 1000),
        });
      } catch (e) {
        this.log('onResult lỗi', e);
      }
    }
  }

  /** Đóng phòng chờ. except = người vừa tự rời (không cần báo) */
  _closeRoom(room, reason = 'cancelled', except = null) {
    if (room.code) this.codes.delete(room.code);
    clearTimeout(room.expireTimer);
    room.status = 'over';
    for (const p of room.players) {
      if (!p.client) continue;
      p.client.room = null;
      if (p.client === except) continue;
      if (reason === 'expired') p.client.send({ t: 'over', winner: null, reason });
      else p.client.send({ t: 'cancelled', reason: 'room_closed' });
    }
    this.rooms.delete(room.id);
  }

  _broadcast(room, msg, except = null) {
    for (const p of room.players) if (p.client && p !== except) p.client.send(msg);
  }

  _err(c, code) {
    c.send({ t: 'err', code });
  }
}
