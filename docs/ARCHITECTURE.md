# Thế giới game – Kiến trúc hệ thống

> Tài liệu Giai đoạn 1. Cập nhật dần qua các giai đoạn sau.

## 1. Tổng quan

```
                    ┌───────────────────────────── Trình duyệt ─────────────────────────────┐
                    │  worldgame.com (trang chính)                                           │
                    │  ┌───────────────────────────┐   postMessage   ┌────────────────────┐ │
                    │  │ Host bridge (Alpine/JS)   │◄───────────────►│ <iframe sandbox>   │ │
                    │  │ - quảng cáo, fullscreen   │                 │ games.worldgame... │ │
                    │  │ - gọi API bằng cookie     │                 │ game + WG SDK      │ │
                    │  └─────────────┬─────────────┘                 └─────────┬──────────┘ │
                    └────────────────┼─────────────────────────────────────────┼────────────┘
                                     │ HTTPS (session cookie, CSRF)            │ GET file tĩnh
                     ┌───────────────▼──────────────┐              ┌───────────▼───────────┐
                     │ Laravel 12 (Nginx + PHP-FPM) │              │ Nginx / CDN (S3)      │
                     │ Web, API SDK, Admin          │              │ chỉ phục vụ file tĩnh │
                     └──┬────────────┬──────────┬───┘              └───────────────────────┘
                        │            │          │
                  ┌─────▼───┐  ┌─────▼────┐ ┌───▼─────────────┐
                  │ MySQL 8 │  │ Redis    │ │ Queue worker     │
                  │ dữ liệu │  │ cache,   │ │ giải nén ZIP,    │
                  │ gốc     │  │ session, │ │ thống kê, XP,    │
                  └─────────┘  │ BXH, rate│ │ huy hiệu         │
                               └──────────┘ └──────────────────┘
```

### Nguyên tắc chính

| # | Quyết định | Lý do |
|---|-----------|-------|
| 1 | **Game KHÔNG gọi API trực tiếp.** SDK trong iframe chỉ `postMessage` lên trang cha; trang cha (cùng origin với API) gọi API bằng cookie phiên. | Game nằm trên origin khác nên không cần CORS hay cookie bên thứ ba. Game không bao giờ chạm vào cookie hoặc token đăng nhập. |
| 2 | File game phục vụ từ **origin riêng** (`GAMES_URL`). Ở production nên dùng tên miền tách hẳn (vd. `worldgame-cdn.com`) thay vì subdomain. | Script của game không đọc được cookie/localStorage của site chính. Dùng tên miền khác hẳn thì cookie đặt cho `.worldgame.com` cũng không bị gửi kèm. |
| 3 | Mỗi phiên bản nằm trong **thư mục bất biến** `{game_id}/{hash}/`. Rollback = đổi `games.current_version_id`. | Rollback tức thì, không phải copy file; CDN cache vĩnh viễn (`immutable`). |
| 4 | **MySQL là nguồn sự thật**, Redis chỉ chứa dữ liệu dựng lại được (BXH, cache, rate limit). | Mất Redis không mất dữ liệu; có lệnh `leaderboard:rebuild`. |
| 5 | Nội dung dịch lưu bằng **cột JSON** `{"vi":..,"en":..}` (spatie/laravel-translatable); slug dùng chung cho hai ngôn ngữ. | Ít bảng và ít JOIN. Thêm ngôn ngữ mới không cần migrate. |
| 6 | URL: tiếng Việt mặc định không có tiền tố (`/game/ran-san-moi`), tiếng Anh có `/en/...`, kèm `hreflang`. | Ưu tiên SEO thị trường Việt Nam. |
| 7 | Thống kê đọc từ bảng tổng hợp `game_daily_stats` (job chạy hằng đêm), không truy vấn trực tiếp `game_sessions`. | Trang admin vẫn nhanh khi `game_sessions` có hàng triệu dòng. |

### Vì sao giữ Laravel + Blade, chưa dùng SPA/Next.js
- Trang danh mục và trang game cần SSR để SEO; Blade đáp ứng tốt và nhanh.
- Phần tương tác (yêu thích, đánh giá, bình luận, BXH) đủ nhẹ để làm bằng Alpine.js.
- Một codebase, một lần triển khai, hợp với VPS đơn. Khi cần mở rộng: tách file game ra CDN, thêm read-replica MySQL, chạy Redis riêng.

## 2. Mô hình bảo mật iframe

```html
<iframe src="https://games.worldgame.com/12/01JD.../index.html"
        sandbox="allow-scripts allow-same-origin allow-pointer-lock allow-popups allow-orientation-lock"
        allow="autoplay; fullscreen; gamepad">
```

- `allow-same-origin` ở đây **an toàn** vì origin của iframe là `games.*`, khác site chính. Game cần thuộc tính này để dùng localStorage/IndexedDB và tải asset bằng XHR/fetch (Phaser, Three.js).
- **Không** cấp `allow-top-navigation` (game không chuyển hướng được trang chính) và `allow-forms`.
- Origin game trả header `Content-Security-Policy: frame-ancestors https://worldgame.com`, nên chỉ trang chính mới nhúng được game.
- Trang cha kiểm tra `event.origin === GAMES_URL` và `event.source === iframe.contentWindow` cho mọi message nhận được.
- ZIP chỉ được chứa file tĩnh theo danh sách cho phép (`config/worldgame.php`). Hệ thống chặn path traversal (`../`), symlink và zip bomb (giới hạn dung lượng sau giải nén và số file).

## 3. Các luồng chính

### 3.1 Tải lên game (Giai đoạn 2)
```
Admin upload ZIP ─► kiểm tra (đuôi, kích thước) ─► lưu tạm ─► Job ProcessGameUpload (queue)
   ─► kiểm tra cấu trúc (có index.html, whitelist đuôi, chống traversal/zip-bomb)
   ─► giải nén vào disk `games` tại {game_id}/{ulid}/ ─► chèn SDK loader nếu thiếu
   ─► game_versions.status = ready ─► admin bấm "Kích hoạt" ─► games.current_version_id
```

### 3.2 Phiên chơi và chống gian lận (Giai đoạn 4)
```
Trang game tải ─► POST /api/play/sessions  ─► tạo game_sessions (ULID)
                ◄── token = base64(session_id|game_id|user_id|exp) + "." + HMAC_SHA256(secret)
SDK gameplayStart()/heartbeat 15s/gameplayStop() ─► cộng active_seconds (server tự tính theo đồng hồ server)
SDK submitScore(n) ─► host ─► POST /api/play/scores {token, score}
   Server kiểm tra:  chữ ký + hạn token, phiên thuộc đúng user/game
                     active_seconds >= score_min_seconds
                     score <= score_max
                     score <= score_max_per_second × active_seconds (+ dung sai)
                     rate limit (10 lần/phút/user, theo game)
   Hợp lệ ─► scores(valid) + ZADD Redis   |   Nghi vấn ─► scores(flagged), không lên BXH, admin duyệt
```
Đây là hạn chế gian lận, không phải chặn tuyệt đối: game chạy trên máy người chơi nên không thể ngăn hoàn toàn. Admin có thêm công cụ xóa điểm và khóa tài khoản.

### 3.3 Bảng xếp hạng (Redis)
| Key | Kiểu | TTL |
|-----|------|-----|
| `lb:{game_id}:all` | ZSET user_id → điểm tốt nhất | không |
| `lb:{game_id}:d:{Ymd}` | ZSET theo ngày | 3 ngày |
| `lb:{game_id}:w:{oYW}` | ZSET theo tuần ISO | 15 ngày |

- `score_sort = desc`: dùng `ZADD GT` (chỉ giữ điểm cao hơn). `asc` (đua thời gian): lưu điểm âm hoặc dùng `ZADD LT`.
- Redis 5 trên Laragon chưa hỗ trợ `GT/LT`, nên dùng Lua script nhỏ (`LeaderboardService::LUA_SET_IF_BETTER`).
- Ranh giới ngày/tuần theo `LEADERBOARD_TIMEZONE` (mặc định `Asia/Ho_Chi_Minh`); app vẫn lưu giờ UTC.

### 3.4 Lưu tiến trình
- Đã đăng nhập: `game_saves` (giới hạn 256 KB/slot), dùng cột `revision` để tránh tab cũ ghi đè tab mới.
- Khách: SDK lưu vào `localStorage` trên origin của game. Khi khách đăng nhập, trang cha đề nghị đồng bộ bản lưu cục bộ lên tài khoản.

## 4. Cấu trúc thư mục

```
app/
  Enums/                    Trạng thái, hướng màn hình, loại điểm... (backed enum)
  Models/                   Eloquent models (21 model)
  Http/Controllers/
    Web/                    Trang người chơi (SSR)
    Api/                    API mà host bridge gọi (session, score, save, achievement)
    Admin/                  Trang quản trị
    Auth/                   Email + Google (Socialite)
    GameHost/               Phục vụ file game khi chạy local (production dùng Nginx/CDN)
  Services/
    Games/                  GameUploader, ZipInspector, GameStorage (đổi local ↔ S3)
    AntiCheat/              SessionToken (HMAC), ScoreValidator
    Leaderboard/            LeaderboardService (Redis + rebuild từ MySQL)
    Progression/            XpService, BadgeAwarder
    Analytics/              DailyStatsAggregator
config/worldgame.php        Toàn bộ cấu hình riêng (tên miền, upload, chống gian lận, XP, quảng cáo)
database/migrations/        users, catalog, gameplay, community
resources/views/
  layouts/ components/ pages/ admin/ game-host/
lang/vi, lang/en            Chuỗi giao diện
sdk/src/                    Mã nguồn WG SDK (build ra public/sdk/wg-sdk.v1.js)
storage/app/games/          File game đã giải nén (disk `games`, KHÔNG public qua APP_URL)
docs/                       Tài liệu kiến trúc, SDK, triển khai
```

## 5. Thiết kế cơ sở dữ liệu

```mermaid
erDiagram
    users ||--o{ game_sessions : plays
    users ||--o{ scores : submits
    users ||--o{ game_saves : saves
    users ||--o{ user_achievements : unlocks
    users ||--o{ user_game_stats : has
    users ||--o{ user_badges : earns
    users ||--o{ favorites : likes
    users ||--o{ ratings : rates
    users ||--o{ comments : writes
    users ||--o{ xp_transactions : gains

    games ||--o{ game_versions : has
    games |o--|| game_versions : "current_version_id"
    games ||--o{ game_screenshots : has
    games }o--o{ categories : category_game
    games }o--o{ tags : game_tag
    games ||--o{ achievements : defines
    games ||--o{ game_sessions : ""
    games ||--o{ scores : ""
    games ||--o{ comments : ""
    games ||--o{ game_reports : ""
    games ||--o{ game_daily_stats : ""

    achievements ||--o{ user_achievements : ""
    badges ||--o{ user_badges : ""
    game_sessions ||--o{ scores : ""
```

### Nhóm bảng

| Nhóm | Bảng | Ghi chú |
|------|------|---------|
| Tài khoản | `users` | `username` cho URL hồ sơ, `google_id`, `role`, `xp`/`level`, `banned_at` |
| Danh mục | `categories`, `tags`, `category_game` (`is_primary`), `game_tag` | Tên dạng JSON đa ngôn ngữ |
| Game | `games` | Thông tin, SEO, hướng màn hình, cấu hình BXH và chống gian lận (`score_sort`, `score_max`, `score_max_per_second`, `score_min_seconds`), bộ đếm phi chuẩn hóa, `search_text` + FULLTEXT |
| | `game_versions` | `version_number` tự tăng, `path` bất biến, `status`, `zip_sha256`, `activated_at` |
| | `game_screenshots` | Ảnh chụp màn hình |
| Chơi game | `game_sessions` | Khóa chính ULID, `active_seconds` do server tính, `guest_id` cho khách |
| | `scores` | Mọi lần nộp điểm; `status` valid/flagged/removed |
| | `game_saves` | Tiến trình theo (user, game, slot) + `revision` |
| | `achievements`, `user_achievements` | `key` là ID mà game gọi trong SDK |
| | `user_game_stats` | Lịch sử chơi, điểm cao nhất, dữ liệu retention |
| | `badges`, `user_badges`, `xp_transactions` | Huy hiệu toàn site và sổ cái XP |
| Cộng đồng | `favorites`, `ratings`, `comments` (kiểm duyệt, trả lời 1 cấp) | |
| Vận hành | `game_reports`, `contact_messages`, `admin_logs`, `game_daily_stats` | |
| Laravel | `sessions`, `cache`, `jobs`, `failed_jobs`, `password_reset_tokens` | Session/cache/queue thực tế chạy trên Redis |

### Cấp độ
`xp cần cho level n = 100 × (n − 1)^1.5` (cấu hình trong `config/worldgame.php`), ví dụ: level 2 = 100 XP, level 5 = 800 XP, level 10 = 2.700 XP.

## 6. Lưu trữ & phục vụ game (Giai đoạn 2)

| Thành phần | Vai trò |
|-----------|---------|
| `Services/Games/ZipInspector` | Kiểm tra ZIP: whitelist đuôi file, chặn `../`, đường dẫn tuyệt đối, symlink, zip bomb, giới hạn số file; tự bỏ thư mục bọc ngoài |
| `Services/Games/GameStorage` | Giải nén theo stream (đếm byte thực tế) qua Flysystem → đổi `GAMES_DISK` là chuyển sang S3 |
| `Services/Games/GameVersionManager` | Tạo phiên bản (khóa dòng để `version_number` không trùng), phát hiện ZIP trùng (SHA-256), kích hoạt, rollback, xóa + ghi `admin_logs` |
| `Jobs/ProcessGameVersion` | Xử lý ZIP ở queue (Redis) |
| `routes/games.php` + `GameHost/GameFileController` | Chỉ đăng ký trên host `GAMES_URL`, không có middleware `web` (không cookie/session). Route bắt-tất-cả trả 404 để origin game không bao giờ lộ website chính |
| `php artisan game:import {slug} {zip|thư mục} --activate --publish` | Nhập phiên bản từ CLI (đồng bộ) |

Bố cục đĩa: `storage/app/games/{game_id}/{ulid}/index.html` → URL `GAMES_URL/{game_id}/{ulid}/index.html`.

Header bắt buộc trên origin game (Nginx production phải đặt giống `GameFileController::headers()`):
`Cache-Control: public, max-age=31536000, immutable`, `X-Content-Type-Options: nosniff`,
`Content-Security-Policy: frame-ancestors <APP_URL>`, MIME đúng cho `.wasm`, `.js`, `.glb`...

## 7. Website công khai (Giai đoạn 3)

| Trang | Tiếng Việt | English |
|-------|-----------|---------|
| Trang chủ | `/` | `/en` |
| Chơi game | `/game/{slug}` | `/en/game/{slug}` |
| Danh mục | `/the-loai/{slug}` | `/en/category/{slug}` |
| Tag | `/tag/{slug}` | `/en/tag/{slug}` |
| Game mới / chơi nhiều | `/game-moi`, `/choi-nhieu` | `/en/new`, `/en/popular` |
| Tìm kiếm (noindex) | `/tim-kiem?q=` | `/en/search?q=` |

- `App\Support\Localization` + helper `lroute()`: route đăng ký 1 lần / ngôn ngữ, tên route `home` / `en.home`; tự sinh canonical + hreflang + bộ chuyển ngôn ngữ giữ nguyên trang đang xem.
- Chuỗi giao diện: key là tiếng Việt, bản dịch ở `lang/en.json`. **`APP_FALLBACK_LOCALE` phải là `vi`.**
- `CatalogCache`: cache trang chủ/menu theo "phiên bản", tự vô hiệu khi Game/Category/Tag lưu.
- `GameSearch`: FULLTEXT boolean (tiền tố) + fallback LIKE; `search_text` chứa cả bản không dấu.
- Khung chơi game: bấm-để-chơi (iframe chỉ tải khi bấm), toàn màn hình + khóa hướng trên mobile, chế độ phủ kín CSS cho iOS, nhắc xoay ngang.

## 8. WG SDK & API chơi game (Giai đoạn 4)

Hướng dẫn dành cho người viết game: [docs/SDK.md](SDK.md).

| Thành phần | Vai trò |
|-----------|---------|
| `sdk/src/wg-sdk.js` → `public/sdk/wg-sdk.v1.js` | SDK (IIFE, `window.WG`), build bằng `npm run build:sdk`; phục vụ trên tên miền game tại `/sdk/` |
| `resources/js/game-host.js` | Host bridge ở trang chơi: kiểm tra `origin` + `source`, gọi API, heartbeat, pause khi ẩn tab, sendBeacon khi đóng trang, bản lưu khách + đồng bộ khi đăng nhập, quảng cáo xen giữa |
| `Api/PlayController` | `POST /api/play/{sessions,heartbeat,scores,achievements,saves,saves/load}` – cookie phiên + CSRF, lỗi dạng `{"error": "<mã>"}` |
| `AntiCheat/SessionToken` | Token HMAC-SHA256 `sid|gid|uid|exp`, TTL 6 giờ |
| `AntiCheat/ScoreValidator` | `too_short` (bỏ qua) / nghi vấn: vượt `score_max`, vượt `score_max_per_second × thời gian`, thời gian khai > thời gian thực |
| `Play/GameplayService` | Phiên, heartbeat (đồng hồ server, trần 40s/lần), điểm, thành tích (idempotent), lưu (khóa lạc quan `revision`) |
| `Progression/XpService` | XP nguyên tử + sổ cái `xp_transactions`; XP chơi 1 lần/phiên ≥ 60s, trần 100/ngày |
| `tests/js/sdk-bridge.test.mjs` | Test giao thức SDK ↔ host (`npm run test:js`) |

## 9. Tài khoản, BXH, cộng đồng (Giai đoạn 5)

| Tính năng | Ghi chú |
|-----------|---------|
| Đăng ký email | Xác minh email bắt buộc để **bình luận** (chơi/ghi điểm không cần). Email gửi qua queue (`QueuedVerifyEmail`, `QueuedResetPassword`) |
| Quên mật khẩu | Thông báo giống nhau dù email có tồn tại hay không (không lộ email đã đăng ký) |
| Google (Socialite) | Ẩn khi chưa cấu hình `GOOGLE_CLIENT_ID/SECRET`. Chỉ liên kết vào tài khoản sẵn có khi Google xác nhận email |
| Hồ sơ `/u/{username}` | Cấp độ + thanh XP, huy hiệu, thống kê, lịch sử chơi, game yêu thích |
| Tài khoản `/tai-khoan` | Sửa hồ sơ, avatar (GD: cắt vuông 256px WebP, xóa metadata), đổi/đặt mật khẩu, xóa tài khoản |
| XP đăng nhập mỗi ngày | Middleware `AwardDailyLogin`, cập nhật có điều kiện để không cộng trùng |
| Huy hiệu | `BadgeService` (games_played, level, achievements) + lệnh `leaderboard:award-weekly` (weekly_top, lịch thứ Hai 00:05) |
| BXH | `LeaderboardService`, trang `/bang-xep-hang` (XP + top tuần từng game), `/bang-xep-hang/{game}?period=day|week|all`, JSON cho khung trên trang chơi; `php artisan leaderboard:rebuild` |
| Bình luận | Trả lời 1 cấp, 3 bình luận/phút; tự duyệt trừ khi có link hoặc tài khoản < 24 giờ (=> chờ duyệt, Giai đoạn 6) |
| Ngôn ngữ | `lang/vi/*.php` (validation, auth, passwords), `vi.json` cho email; trang không có tiền tố dùng ngôn ngữ xem gần nhất (`UseSessionLocale`) |

Test cần Redis đang chạy (dùng DB 15, tự xóa trước mỗi test).

## 10. Quản trị, thống kê, SEO, quảng cáo (Giai đoạn 6)

**Trang quản trị** `/admin`: tổng quan (KPI hôm nay, việc cần xử lý, biểu đồ 30 ngày), thống kê theo game, CRUD game (song ngữ, danh mục chính, tag, thumbnail 640×480 & ảnh chụp WebP, cấu hình chống gian lận), phiên bản, thành tích, danh mục & tag, điểm số (duyệt/gỡ điểm nghi vấn → dựng lại BXH), người dùng (khóa/mở khóa → gỡ khỏi BXH), duyệt bình luận, báo lỗi game, tin nhắn liên hệ. Mọi thao tác ghi `admin_logs`.

**Thống kê** – `StatsAggregator` + lệnh `stats:aggregate` (lịch 00:20 giờ VN): lượt chơi, người chơi duy nhất (tài khoản + khách), người mới/quay lại, thời gian chơi TB, retention D1/D7 của nhóm người mới. Chạy bù: `php artisan stats:aggregate --days=30`.

**SEO** – Open Graph/Twitter Card (ảnh mặc định `public/images/og-default.png`), JSON-LD `VideoGame` + `BreadcrumbList` (trang game), `WebSite` + `SearchAction` (trang chủ), `/sitemap.xml` có hreflang (cache 1 giờ), `/robots.txt` động (chặn toàn bộ ngoài production).

**Quảng cáo** – `App\Support\Ads`:
| Biến .env | |
|-----------|-|
| `ADSENSE_CLIENT` | `ca-pub-…`; trống = không tải AdSense (dev: khung giả lập) |
| `ADSENSE_SLOT_HOME_TOP`, `_LIST_TOP`, `_GAME_SIDEBAR`, `_GAME_BELOW` | ID đơn vị quảng cáo hiển thị |
| `ADSENSE_H5_GAMES=true` | Quảng cáo xen giữa qua AdSense for Games (`adBreak`) – cần Google duyệt |
| `ADSENSE_TEST_MODE=true` | `data-adbreak-test="on"` khi thử nghiệm |

AdSense chỉ nạp sau khi người dùng chọn trên thông báo cookie; "Chỉ cần thiết" ⇒ quảng cáo không cá nhân hóa. `/ads.txt` tự sinh từ `ADSENSE_CLIENT`. Người dùng EU/UK cần CMP được Google chứng nhận.

**Pháp lý** – `/chinh-sach-bao-mat`, `/dieu-khoan-su-dung`, `/lien-he` (+ bản EN). Nội dung là **bản mẫu**: điền `LEGAL_OWNER`, `LEGAL_EMAIL`, `LEGAL_ADDRESS` và nhờ luật sư rà soát.

## 11. Lộ trình
1. ✅ Kiến trúc, cấu trúc thư mục, database
2. ✅ Upload ZIP, lưu theo phiên bản, phục vụ game qua tên miền phụ + sandbox
3. ✅ Trang chủ, danh mục, tag, tìm kiếm, trang chơi game (song ngữ)
4. ✅ WG SDK + API phiên chơi, điểm, thành tích, lưu tiến trình + tài liệu tích hợp Phaser/Three.js
5. ✅ Đăng ký/đăng nhập (email, Google), hồ sơ, BXH ngày/tuần/mọi thời đại, bình luận
6. ✅ Admin, thống kê, SEO (sitemap, Schema.org), quảng cáo, trang pháp lý, cookie
7. ✅ Kiểm thử, triển khai VPS (Nginx, SSL, tên miền game, Supervisor queue, cron) – xem [DEPLOY.md](DEPLOY.md)
