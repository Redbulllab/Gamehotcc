# Chế độ online 1v1 và 3–4 người (lockstep)

Game tự mô phỏng trên máy người chơi; server chỉ ghép trận và **chuyển tiếp lệnh** theo từng lượt (100 ms).
Mọi máy nhận cùng một chuỗi lượt nên ra cùng một kết quả, miễn là phần luật chơi **tất định**:
không `Math.random`, `Date.now`, `Math.sin/cos/atan2/hypot/pow` trong phần mô phỏng.

```
Game (iframe games.*) ──postMessage──► Host bridge (trang cha) ──POST /api/play/mp/ticket──► Laravel
      │                                                                                        │ ký vé HMAC
      └──────────── wss://gameworldhot.com/mp/ ──► nginx ──► realtime/src/server.mjs (Node) ◄──┘ cùng bí mật
                                                          └── POST /api/mp/results (ký HMAC) ──► bảng mp_matches
```

- **Vé**: `WG.getMultiplayerTicket()` → `{ticket, url}`. Chỉ người đã đăng nhập; vé sống 2 phút.
  Bí mật chung = `MP_SECRET`, hoặc tự suy ra từ `GAME_SESSION_SECRET` (mặc định, không cần cấu hình).
- **Server realtime**: `realtime/` (Node ≥ 18, thư viện `ws`). Không biết luật chơi của game nào.
- **Kết quả**: chỉ ghi người thắng khi mọi máy còn trong trận báo giống nhau. Đầu hàng/bỏ trận quá 60 giây => bị loại;
  còn 1 người thì người đó thắng, còn ≥ 2 người thì trận chạy tiếp (server chèn lệnh `[slot, '#out']` vào lượt kế để
  mọi máy loại phe đó cùng lúc – game phải xử lý lệnh này). Bảng `mp_matches`: `player_count`, `players` (id theo slot).
- **Số người**: `size` 2–4 trong `queue`/`create` (không gửi = 2, game 1v1 cũ không phải sửa gì).

## Giao thức (JSON qua WebSocket)

| Chiều | Tin | Ý nghĩa |
|---|---|---|
| → | `hello {ticket}` | đăng nhập; trả `welcome {you, active}` (`active` = id trận đang dở) |
| → | `queue {opts, size}` / `cancel` | tìm trận nhanh (cùng game + cùng số người) / huỷ; chờ: `queued {size, have}` |
| → | `create {opts, size}` → `room {code, size, players, host}` · `join {code}` | phòng riêng, mã 5 ký tự; mỗi lần có người vào/ra cả phòng nhận lại `room`; đủ `size` người thì tự vào trận |
| → | `begin` | chủ phòng bắt đầu sớm khi có ≥ 2 người (lỗi `not_host` / `not_enough`) |
| ← | `cancelled {reason:'room_closed'}` | chủ phòng đã rời => phòng chờ đóng |
| ← | `start {room, seed, slot, size, players, out, opts, mode, turnMs}` | vào trận; game dựng thế giới rồi gửi `ready` |
| ← | `go {n}` rồi `tk {n, c?}` mỗi `turnMs` | lượt n, `c = [[slot, lệnh], …]` – thực hiện lệnh rồi mô phỏng lượt |
| → | `cmd {c}` | lệnh của mình (≤ 24 lệnh/lượt, ≤ 1,5 KB) – sẽ nằm trong lượt kế tiếp |
| → | `h {n, h}` | mã băm trạng thái sau lượt n – lệch ⇒ `over {reason:'desync'}` |
| → | `end {w}` / `gg` | báo người thắng (slot, -1 = hoà) / đầu hàng (= tự loại mình) |
| ← | `out {slot, reason}` | (≥ 3 người) một người bị loại, trận tiếp tục; chính người đó nhận `over {reason:'out'}` và rảnh để vào trận khác |
| ← | `wait {slot, ms, back?}` | đối thủ mất kết nối (đồng hồ dừng) / đã quay lại |
| → | `rejoin {room, from}` | vào lại trận: nhận `start {rejoin, turn, log}` để tua lại rồi gửi `ready` |
| ← | `over {winner, reason}` | `win · out · surrender · left · draw · desync · unconfirmed · abandoned · not_ready · timeout · replaced · expired` |
| ↔ | `ping {ts}` / `pong {ts}` | đo độ trễ |

## Chạy ở máy (dev)

```bash
cd realtime && npm install && npm run dev     # ws://localhost:8787/mp/, nhận vé "dev:<game>:<tên>"
npm test                                       # test relay + server thật
```

Game chạy độc lập (`npm run dev` của game) tự dùng vé dev; mở 2 tab để tự đấu.
Chạy trong website ở máy: thêm `MP_URL=ws://localhost:8787/mp/` vào `.env` rồi chạy `node realtime/src/server.mjs`
(đọc `.env` của Laravel để lấy bí mật).

## Cài lên VPS (1 lần – VPS dùng chung, KHÔNG đổi cấu hình chung)

1. Node ≥ 18 riêng cho server realtime tại `/opt/gameworldhot/node/bin/node` (VPS hiện tại: chép từ nvm của root –
   `install -D -m 755 /root/.nvm/versions/node/<bản>/bin/node /opt/gameworldhot/node/bin/node`). Cổng 8787 phải trống: `ss -ltnp | grep 8787`
   (cổng khác: thêm `MP_PORT=...` vào `shared/.env` và sửa `proxy_pass` ở bước 3).
2. Supervisor:
   ```bash
   cp /var/www/gameworldhot/current/deploy/supervisor/gameworldhot-realtime.conf /etc/supervisor/conf.d/
   supervisorctl reread && supervisorctl update && supervisorctl status gameworldhot-realtime
   ```
3. Nginx: chép khối `location /mp/ { … }` trong `deploy/nginx/gameworldhot.com.conf` vào **khối server 443**
   của `/etc/nginx/sites-available/gameworldhot.com.conf` (certbot đã sửa file này) → `nginx -t && systemctl reload nginx`.
4. Quyền cho deploy tự restart khi mã realtime đổi: thêm `, /usr/bin/supervisorctl restart gameworldhot-realtime`
   vào dòng `deploy ALL=(root) NOPASSWD: …` trong `/etc/sudoers.d/` (dùng `visudo -f`).
5. Kiểm tra: `curl -s https://gameworldhot.com/mp/health` → `{"ok":true,"rooms":0,…}`.

Log: `shared/storage/logs/realtime.log`. Tắt chế độ online tạm thời: `MP_ENABLED=false` trong `.env`
(xem docs/DEPLOY.md cách áp dụng .env) – game sẽ báo "chế độ online đang tạm tắt".

Deploy (`activate.sh`) chỉ khởi động lại server realtime khi mã trong `realtime/` thay đổi, vì khởi động lại
sẽ cắt các trận đang chơi (người chơi thấy "mất kết nối", vào lại không được ⇒ trận bị huỷ, không tính thắng thua).
