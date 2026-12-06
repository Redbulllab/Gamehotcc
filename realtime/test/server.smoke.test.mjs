// Chạy server thật (--dev) rồi nối 2 client WebSocket: ghép trận, nhận lượt, đầu hàng
import test from 'node:test';
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import WebSocket from 'ws';

const PORT = 18000 + Math.floor(Math.random() * 1000);
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

function open(name) {
  const ws = new WebSocket(`ws://127.0.0.1:${PORT}/mp/`);
  const inbox = [];
  ws.on('message', (d) => inbox.push(JSON.parse(d.toString())));
  const ready = new Promise((r) => ws.on('open', r));
  const send = (o) => ws.send(JSON.stringify(o));
  const until = async (t) => {
    for (let i = 0; i < 100; i++) {
      const m = inbox.find((x) => x.t === t);
      if (m) return m;
      await wait(20);
    }
    throw new Error('không nhận được ' + t);
  };
  return { ws, ready, send, until, name };
}

test('server thật: ghép trận + lượt + đầu hàng + /health', async () => {
  const proc = spawn(process.execPath, [fileURLToPath(new URL('../src/server.mjs', import.meta.url)), '--dev'], {
    env: { ...process.env, MP_PORT: String(PORT), MP_ENV_FILE: 'không-có', GAME_SESSION_SECRET: '' },
    stdio: 'ignore',
  });
  try {
    await wait(500);
    const a = open('A');
    const b = open('B');
    await Promise.all([a.ready, b.ready]);
    a.send({ t: 'hello', ticket: 'dev:g1:A' });
    b.send({ t: 'hello', ticket: 'dev:g1:B' });
    await a.until('welcome');
    await b.until('welcome');
    a.send({ t: 'queue' });
    b.send({ t: 'queue' });
    const sa = await a.until('start');
    const sb = await b.until('start');
    assert.equal(sa.seed, sb.seed);
    a.send({ t: 'ready' });
    b.send({ t: 'ready' });
    await a.until('tk');
    const health = await (await fetch(`http://127.0.0.1:${PORT}/mp/health`)).json();
    assert.equal(health.playing, 1);
    a.send({ t: 'gg' });
    const over = await b.until('over');
    assert.equal(over.reason, 'surrender');
    assert.equal(over.winner, sb.slot);
    a.ws.close();
    b.ws.close();
  } finally {
    proc.kill();
  }
});
