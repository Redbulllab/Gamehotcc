# WG SDK v1 – Hướng dẫn tích hợp game

WG SDK là thư viện JavaScript nhỏ (~2 KB gzip) giúp game HTML5 giao tiếp với website **Thế giới game**: nhận thông tin người chơi, gửi điểm, mở khóa thành tích, lưu tiến trình và hiện quảng cáo xen giữa.

- [1. Cài đặt](#1-cài-đặt)
- [2. Vòng đời bắt buộc](#2-vòng-đời-bắt-buộc)
- [3. Tham chiếu API](#3-tham-chiếu-api)
- [4. Tích hợp Phaser 3](#4-tích-hợp-phaser-3)
- [5. Tích hợp Three.js](#5-tích-hợp-threejs)
- [6. Phát triển & thử nghiệm](#6-phát-triển--thử-nghiệm)
- [7. Đóng gói & tải lên](#7-đóng-gói--tải-lên)
- [8. Chống gian lận – cấu hình cho từng game](#8-chống-gian-lận--cấu-hình-cho-từng-game)
- [9. Xử lý sự cố](#9-xử-lý-sự-cố)

---

## 1. Cài đặt

Thêm vào `<head>` của `index.html`, **trước** script của game:

```html
<script src="/sdk/wg-sdk.v1.js"></script>
```

Đường dẫn bắt đầu bằng `/` nên trỏ tới SDK trên chính tên miền game (`games.<tên miền>/sdk/...`) → cùng một file ZIP chạy được ở mọi môi trường, không cần sửa URL.

SDK tạo biến toàn cục `window.WG`. Dùng TypeScript: copy [`sdk/wg-sdk.d.ts`](../sdk/wg-sdk.d.ts) vào dự án game để có gợi ý kiểu.

### Cách hoạt động

```
 iframe game (games.*)                     trang chơi game (website)               máy chủ
 ┌───────────────────┐   postMessage   ┌──────────────────────────────┐  fetch   ┌────────────┐
 │ game + WG SDK     │ ──────────────► │ host bridge                  │ ───────► │ Laravel API│
 │ WG.submitScore(…) │ ◄────────────── │ (cookie đăng nhập, token     │ ◄─────── │ chống gian │
 └───────────────────┘   kết quả       │  phiên, quảng cáo, toast)    │          │ lận, XP…   │
                                       └──────────────────────────────┘          └────────────┘
```

Game **không** gọi API trực tiếp và không bao giờ thấy cookie/token đăng nhập. Mọi hàm của SDK trả về `Promise`.

## 2. Vòng đời bắt buộc

| Thời điểm | Gọi | Vì sao |
|-----------|-----|--------|
| Game vừa tải xong (màn hình loading/menu) | `await WG.init()` | Lấy thông tin người chơi, ngôn ngữ, thành tích đã có |
| Người chơi **bắt đầu điều khiển** (vào màn, hết pause) | `WG.gameplayStart()` | Máy chủ bắt đầu đếm thời gian chơi thực |
| Gameplay **dừng** (thua, qua màn, mở menu, pause) | `WG.gameplayStop()` | Dừng đếm; website chỉ chiếu quảng cáo khi gameplay dừng |
| Kết thúc ván | `WG.submitScore(điểm)` | Ghi điểm lên bảng xếp hạng |
| Giữa các màn / trước ván mới | `await WG.requestAd()` | Website tự quyết định có chiếu quảng cáo không |

> ⚠️ **Không gọi `gameplayStart()` thì thời gian chơi = 0 và mọi điểm bị từ chối** (xem mục 8).

Quy tắc:
- Gọi `gameplayStart/Stop` theo cặp. Gọi trùng không sao (SDK tự bỏ qua).
- Lắng nghe `pause`/`resume` để dừng vòng lặp game khi người chơi chuyển tab hoặc đang chiếu quảng cáo; `mute`/`unmute` để tắt tiếng.
- Không chặn gameplay chờ kết quả `submitScore`/`saveProgress` – chạy song song.

## 3. Tham chiếu API

### `WG.init(options?) → Promise<{ user, locale, mode }>`

| Tùy chọn | Mặc định | |
|----------|----------|-|
| `debug` | `false` | In log mọi lệnh ra console |
| `timeout` | `3000` | ms chờ website phản hồi trước khi chuyển sang local mode |

- `user`: `{ id, name, username, avatar, level, xp }` hoặc `null` nếu là khách.
- `locale`: `'vi'` hoặc `'en'` – ngôn ngữ trang người chơi đang xem. Dùng để chọn ngôn ngữ trong game.
- `mode`: `'host'` (chạy trong website) hoặc `'local'` (chạy độc lập, xem mục 6).

Các hàm khác tự gọi `init()` nếu bạn chưa gọi, nhưng nên gọi sớm để có `user`/`locale`.

Thuộc tính: `WG.user`, `WG.locale`, `WG.mode`, `WG.isLoggedIn`, `WG.version`.

### `WG.gameplayStart()` / `WG.gameplayStop()`

Xem mục 2.

### `WG.submitScore(score, meta?) → Promise<ScoreResult>`

- `score`: số nguyên ≥ 0. Game đua thời gian (cấu hình `score_format = time_ms`): gửi **mili giây**.
- `meta` (tùy chọn): object nhỏ (≤ 2 KB) lưu kèm để tra cứu khi nghi gian lận, ví dụ `{ level: 3, kills: 12 }`.

```js
const r = await WG.submitScore(1200);
// r = { accepted: true, best: 1500, is_best: false }
```

| Trường | Ý nghĩa |
|--------|---------|
| `accepted` | `false` nếu không ghi nhận |
| `reason` | `'login_required'` (khách – website tự hiện nhắc đăng nhập), `'too_short'` (ván ngắn hơn thời gian tối thiểu) |
| `best` | Điểm tốt nhất của người chơi |
| `is_best` | `true` nếu là kỷ lục cá nhân mới (website tự hiện thông báo 🎉) |

Điểm nghi gian lận vẫn trả `accepted: true` (không tiết lộ cho người gian lận) nhưng không lên bảng xếp hạng.

Giới hạn: 10 lần/phút/người chơi/game.

### `WG.unlockAchievement(key) → Promise<AchievementResult>`

`key` khai báo trong trang quản trị cho từng game (ví dụ `first_win`). Gọi lại nhiều lần không sao – chỉ lần đầu được cộng XP. Website tự hiện thông báo 🏅 và cập nhật danh sách thành tích trên trang.

```js
await WG.unlockAchievement('first_win');
// { unlocked: true, already: false, achievement: { key, name, description, xp } }
WG.hasAchievement('first_win'); // true – đồng bộ sẵn từ init()
```

Khách: `{ unlocked: false, reason: 'login_required' }`. Key không tồn tại: Promise bị reject với `code = 'unknown_achievement'`.

### `WG.saveProgress(data, { slot }?)` / `WG.loadProgress({ slot }?)`

```js
await WG.saveProgress({ level: 4, coins: 120, unlocked: ['sword'] });
const save = await WG.loadProgress(); // object đã lưu, hoặc null
```

- `data`: mọi giá trị JSON được, tối đa **256 KB**.
- `slot`: tên slot (chữ, số, `_`, `-`), mặc định `'default'`, tối đa 5 slot/game.
- **Đã đăng nhập:** lưu theo tài khoản trên máy chủ – chơi tiếp được trên thiết bị khác.
- **Khách:** lưu trên trình duyệt. Khi khách đăng nhập, bản lưu được **tự động chuyển lên tài khoản** (nếu tài khoản chưa có bản lưu cho game đó).
- Nên lưu ở các mốc (qua màn, mua đồ), không lưu mỗi khung hình.

### `WG.requestAd() → Promise<{ shown, reason? }>`

Xin chiếu quảng cáo xen giữa. **Luôn resolve** – chỉ cần `await` rồi chơi tiếp:

```js
await WG.requestAd();
startNextLevel();
```

- SDK tự gọi `gameplayStop()` trước.
- Website quyết định có chiếu không: không chiếu trong 60 giây đầu, cách nhau tối thiểu 3 phút, không chiếu khi gameplay đang chạy. `shown: false` kèm `reason` (`cooldown`, `grace_period`, `disabled`…) là bình thường.
- Trong lúc chiếu, game nhận sự kiện `pause` + `mute`, xong nhận `unmute` + `resume`.

### `WG.requestRewardedAd({ label }?) → Promise<{ rewarded, reason? }>`

Quảng cáo **có thưởng**: người chơi *chủ động* bấm nút trong game (ví dụ “📺 Hồi sinh”, “+500 xu”) để xem quảng cáo đổi phần thưởng.

```js
reviveButton.onclick = async () => {
    const { rewarded } = await WG.requestRewardedAd({ label: 'Hồi sinh và giữ điểm' });
    if (rewarded) revive();          // CHỈ trao thưởng khi rewarded === true
};
```

- Website chỉ hiện hộp hỏi “Xem quảng cáo để nhận thưởng?” khi **thực sự có quảng cáo sẵn sàng**, rồi mới chiếu.
- `rewarded: true` chỉ khi người chơi **xem hết**. Các trường hợp khác (`reason`): `declined` (bấm “Không, cảm ơn”), `dismissed` (đóng giữa chừng), `unavailable` (không có quảng cáo lúc này – nên ẩn nút hoặc báo “thử lại sau”), `disabled` (website chưa bật quảng cáo).
- SDK tự gọi `gameplayStop()` trước; game nhận `pause`/`mute` trong lúc quảng cáo, `unmute`/`resume` khi xong.
- Không bị giới hạn tần suất như quảng cáo xen giữa (người chơi tự chọn). Sau khi xem, quảng cáo xen giữa kế tiếp bị hoãn.
- **Local mode** (chạy game độc lập): luôn trả `rewarded: true` để bạn thử nhánh nhận thưởng.
- Môi trường dev của website: hộp hỏi + khung giả lập 5 giây có nút “Bỏ qua” để thử cả nhánh không nhận thưởng.

**Quy tắc của Google (bắt buộc):**
- Phần thưởng phải nói rõ trước khi xem và **phải được trao** khi xem hết.
- Chỉ đặt ở chỗ người chơi chủ động chọn – không tự bật quảng cáo có thưởng, không bắt buộc xem để tiếp tục chơi bình thường.
- Phần thưởng chỉ trong game (hồi sinh, xu, vật phẩm) – không đổi ra tiền thật.

> Phần thưởng được trao **phía game** (trên máy người chơi). Đừng để phần thưởng làm điểm tăng vọt bất thường – điểm vẫn bị kiểm tra chống gian lận như bình thường.

### `WG.on(event, callback) → hàm hủy`

| Sự kiện | Khi nào | Game nên |
|---------|---------|----------|
| `pause` | Người chơi chuyển tab, bắt đầu quảng cáo | Dừng vòng lặp/vật lý |
| `resume` | Quay lại tab, hết quảng cáo | Chạy tiếp |
| `mute` / `unmute` | Bắt đầu / hết quảng cáo | Tắt / bật âm thanh |

### Lỗi

Promise bị reject với `WGError { code, message, data }`:

| `code` | |
|--------|-|
| `timeout` | Website không phản hồi |
| `invalid_score`, `invalid_key`, `invalid_data`, `too_large` | Tham số sai (kiểm tra phía SDK) |
| `unknown_achievement` | Key thành tích chưa khai báo |
| `rate_limited` | Gọi quá nhiều |
| `storage_full` | Khách: trình duyệt hết dung lượng |

## 4. Tích hợp Phaser 3

`index.html`:

```html
<script src="/sdk/wg-sdk.v1.js"></script>
<script type="module" src="./src/main.js"></script>
```

`src/main.js`:

```js
import Phaser from 'phaser';
import { BootScene } from './scenes/BootScene.js';
import { PlayScene } from './scenes/PlayScene.js';

const game = new Phaser.Game({
    type: Phaser.AUTO,
    parent: 'game',
    scale: { mode: Phaser.Scale.FIT, autoCenter: Phaser.Scale.CENTER_BOTH, width: 960, height: 540 },
    scene: [BootScene, PlayScene],
});

// Website yêu cầu tạm dừng (chuyển tab / quảng cáo) => dừng mọi scene đang chạy
WG.on('pause', () => game.loop.sleep());
WG.on('resume', () => game.loop.wake());
WG.on('mute', () => (game.sound.mute = true));
WG.on('unmute', () => (game.sound.mute = false));
```

`scenes/BootScene.js` – khởi tạo SDK và tải tiến trình trong lúc load asset:

```js
export class BootScene extends Phaser.Scene {
    constructor() { super('boot'); }

    preload() {
        this.load.image('player', 'assets/player.png');
        // ...
    }

    async create() {
        const { user, locale } = await WG.init();
        const save = (await WG.loadProgress()) ?? { level: 1, best: 0 };

        this.registry.set('user', user);
        this.registry.set('locale', locale); // chọn bộ chữ vi/en
        this.registry.set('save', save);
        this.scene.start('play', { level: save.level });
    }
}
```

`scenes/PlayScene.js`:

```js
export class PlayScene extends Phaser.Scene {
    constructor() { super('play'); }

    create({ level }) {
        this.score = 0;
        this.level = level;
        // ... tạo màn chơi
        WG.gameplayStart();                       // người chơi bắt đầu điều khiển

        // Menu pause trong game
        this.input.keyboard.on('keydown-ESC', () => {
            if (this.scene.isPaused()) { this.scene.resume(); WG.gameplayStart(); }
            else { this.scene.pause(); WG.gameplayStop(); }
        });
    }

    async levelComplete() {
        WG.gameplayStop();
        WG.unlockAchievement('first_win');        // không cần await
        if (this.score >= 10000) WG.unlockAchievement('high_scorer');

        const save = this.registry.get('save');
        save.level = this.level + 1;
        save.best = Math.max(save.best, this.score);
        WG.saveProgress(save);

        await WG.requestAd();                     // quảng cáo giữa màn (nếu website cho phép)
        this.scene.restart({ level: this.level + 1 });
    }

    async gameOver() {
        WG.gameplayStop();
        const result = await WG.submitScore(this.score, { level: this.level });
        if (result.is_best) this.showText('Kỷ lục mới!');
        // ... màn hình Game Over, nút Chơi lại => this.scene.restart(...)
    }
}
```

Lưu ý Phaser:
- `game.loop.sleep()` dừng cả vòng lặp render + vật lý – đơn giản và an toàn nhất cho `pause`.
- Không gọi `gameplayStart()` trong `preload` hoặc màn hình menu.
- Phaser dùng WebAudio: trình duyệt chỉ cho phát âm thanh sau khi người chơi chạm/bấm – website đã yêu cầu người chơi bấm "Chơi ngay" trước khi tải game nên thường không gặp vấn đề.

## 5. Tích hợp Three.js

```js
import * as THREE from 'three';

const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.setPixelRatio(Math.min(devicePixelRatio, 2)); // giới hạn để mượt trên điện thoại
renderer.setSize(innerWidth, innerHeight);
document.body.appendChild(renderer.domElement);

const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(70, innerWidth / innerHeight, 0.1, 1000);
const clock = new THREE.Clock();
const listener = new THREE.AudioListener();
camera.add(listener);

let paused = false;
let racing = false;
let raceStart = 0;

// ---- SDK
const { locale } = await WG.init();
const save = (await WG.loadProgress()) ?? { track: 1, bestMs: null };

WG.on('pause', () => { paused = true; clock.stop(); });
WG.on('resume', () => { paused = false; clock.start(); });
WG.on('mute', () => listener.setMasterVolume(0));
WG.on('unmute', () => listener.setMasterVolume(1));

function startRace() {
    racing = true;
    raceStart = performance.now();
    WG.gameplayStart();
}

async function finishRace() {
    racing = false;
    WG.gameplayStop();
    const timeMs = Math.round(performance.now() - raceStart);
    // Game đua thời gian: cấu hình score_sort = asc, score_format = time_ms trong trang quản trị
    await WG.submitScore(timeMs, { track: save.track });
    if (timeMs < 60000) WG.unlockAchievement('under_a_minute');

    save.bestMs = save.bestMs ? Math.min(save.bestMs, timeMs) : timeMs;
    WG.saveProgress(save);
    await WG.requestAd();
    // ... hiện bảng kết quả / chơi lại
}

renderer.setAnimationLoop(() => {
    if (paused) return;                     // không cập nhật & không render khi bị tạm dừng
    const dt = Math.min(clock.getDelta(), 0.1);
    // updatePhysics(dt); ...
    renderer.render(scene, camera);
});

addEventListener('resize', () => {
    camera.aspect = innerWidth / innerHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(innerWidth, innerHeight);
});
```

Lưu ý Three.js:
- Tải model `.glb`, texture `.ktx2`, file `.wasm` (Draco/Basis decoder) **bằng đường dẫn tương đối** (`./models/car.glb`) – game nằm trong thư mục phiên bản `/{id}/{phiên-bản}/`.
- Đặt decoder Draco/KTX2 trong ZIP của game (ví dụ `./draco/`), không tải từ CDN ngoài.
- Bấm "Toàn màn hình" trên website sẽ đổi kích thước iframe → luôn xử lý sự kiện `resize`.

## 6. Phát triển & thử nghiệm

**Chạy game độc lập** (Vite dev server, mở file trực tiếp…): SDK không thấy website nên tự chuyển sang **local mode** sau tối đa 3 giây:
- `user = null`, điểm/thành tích/tiến trình lưu trong `localStorage`, in log `[WG local]` ra console.
- Để `<script src="/sdk/wg-sdk.v1.js">` hoạt động khi dev, tải SDK về thư mục `public/sdk/` của dự án game:
  ```bash
  mkdir -p public/sdk && curl -o public/sdk/wg-sdk.v1.js http://worldgame.test/sdk/wg-sdk.v1.js
  ```

**Thử trong website:** tải ZIP lên trang quản trị → **Chơi thử** (phiên bản chưa kích hoạt vẫn chơi thử được). Bật `WG.init({ debug: true })` để xem log mọi lệnh. Ở môi trường dev (`APP_DEBUG=true`):
- Quảng cáo xen giữa là khung giả lập 5 giây, được phép sau 10 giây, cách nhau 30 giây.
- Kết quả `submitScore` có thêm `debug_flag` cho biết lý do điểm bị nghi gian lận.

Game mẫu tích hợp đầy đủ: [`sample-games/ran-san-moi`](../sample-games/ran-san-moi).

## 7. Đóng gói & tải lên

1. Build game với **đường dẫn tương đối**. Vite: `base: './'` trong `vite.config.js`. Webpack: `output.publicPath = ''`.
2. Nén **nội dung** thư mục build (hoặc cả thư mục – hệ thống tự bỏ thư mục bọc ngoài). `index.html` phải ở gốc.
3. Chỉ chứa file tĩnh: html, js, css, json, ảnh, âm thanh, font, wasm, glb/gltf/bin, ktx2... (danh sách đầy đủ: `config/worldgame.php`). File `.php`, `.htaccess`, symlink bị từ chối.
4. Tối đa 200 MB file ZIP, 500 MB sau giải nén, 5.000 file.
5. Không cần đưa `wg-sdk.v1.js` vào ZIP (website đã phục vụ sẵn).

Tải lên: **Quản trị → Game → Quản lý phiên bản**, hoặc dòng lệnh:

```bash
php artisan game:import <slug> <file.zip | thư-mục-build> --label=1.2.0 --activate
```

## 8. Chống gian lận – cấu hình cho từng game

Máy chủ tự tính **thời gian chơi thực** theo đồng hồ máy chủ (từ `gameplayStart` tới `gameplayStop`, qua heartbeat 15 giây; mất kết nối thì không được cộng bù). Mỗi điểm gửi lên được đối chiếu với cấu hình của game:

| Cấu hình (bảng `games`) | Ý nghĩa | Ví dụ |
|-------------------------|---------|-------|
| `score_sort` | `desc`: điểm cao tốt hơn · `asc`: thấp tốt hơn (đua thời gian) | `asc` cho game đua xe |
| `score_format` | `number` hoặc `time_ms` (hiển thị dạng 1:23.456) | |
| `score_min_seconds` | Ván ngắn hơn → không ghi nhận (`too_short`). Game `asc`: thời gian hoàn thành không được nhanh hơn mức này | `5` |
| `score_max` | Điểm tối đa tuyệt đối | `100000` |
| `score_max_per_second` | Tốc độ ghi điểm tối đa (cho phép vượt 20%) | Rắn săn mồi: `50` |

Điểm vượt giới hạn → lưu với trạng thái **nghi vấn**, không lên bảng xếp hạng, phiên chơi bị đánh dấu (mọi điểm sau đó trong phiên cũng không được tính). Quản trị viên xem và xử lý ở Giai đoạn 6.

Thêm: token phiên ký HMAC (không dùng lại cho game/người khác được), giới hạn 10 lần gửi điểm/phút, tài khoản bị khóa không gửi được.

> Đây là **hạn chế** gian lận, không phải chặn tuyệt đối – mã game chạy trên máy người chơi. Hãy đặt `score_max_per_second` sát với thực tế của từng game để hiệu quả nhất.

## 9. Xử lý sự cố

| Hiện tượng | Nguyên nhân thường gặp |
|-----------|------------------------|
| Console: `chuyển sang local mode` khi chơi trên website | Script SDK lỗi tải (kiểm tra `/sdk/wg-sdk.v1.js` trả 200) hoặc game gọi `init()` trước khi SDK nạp xong (đặt thẻ script SDK trước script game) |
| Điểm luôn `too_short` | Chưa gọi `WG.gameplayStart()`, hoặc `score_min_seconds` quá cao |
| Điểm không lên bảng xếp hạng dù `accepted: true` | Bị đánh dấu nghi vấn – xem `debug_flag` (môi trường dev) |
| Asset 404 sau khi tải lên | Build dùng đường dẫn tuyệt đối `/assets/...` – đổi sang tương đối (`base: './'`) |
| File `.wasm` lỗi MIME | Không xảy ra với máy chủ của website (đã đặt `application/wasm`); nếu tự host CDN, cấu hình MIME tương tự |
| `requestAd()` luôn `shown: false` | Bình thường trong 60 giây đầu / chưa đủ 3 phút từ lần trước / quảng cáo chưa bật |
