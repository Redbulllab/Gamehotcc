# wg-game.json – thông tin game để tự điền form

Đặt file `wg-game.json` ở **gốc bản build** (cạnh `index.html`). Với Vite: để trong thư mục `public/`
(cùng ảnh bìa/ảnh chụp) => tự nằm trong `dist/` và file zip.

## Dùng ở đâu

| Chỗ | Tác dụng |
|---|---|
| Admin → Game → **📦 Thêm game từ ZIP** | Đọc file, mở form "Thêm game" đã điền sẵn. Xem lại → **Tạo game + phiên bản đầu tiên**: tạo game, tag mới, thành tích, ảnh bìa, ảnh chụp, dùng ZIP làm phiên bản #1, tự kích hoạt (và xuất bản nếu tick) khi xử lý xong |
| Admin → Game → Phiên bản → **Tải lên** | Thành tích có `key` **mới** trong file được tự thêm. Thành tích đã có KHÔNG bị sửa. Có `preview_video` khác video đang dùng => tự cập nhật Bỏ trống Nhãn/Ghi chú => lấy `version`/`changelog`. Tick **Cập nhật thông tin game từ wg-game.json** => ghi đè thêm tên, mô tả, hướng dẫn, SEO, ảnh bìa, ảnh chụp, danh mục, tag, `aspect`/`orientation`, `mobile`, `video_url`, `leaderboard`, và sửa thành tích đã có theo `key`. Mục nào file không khai báo thì giữ nguyên; không đổi slug, trạng thái |

## Định dạng

Chuỗi đa ngôn ngữ viết `"text"` (chỉ tiếng Việt) hoặc `{ "vi": "...", "en": "..." }`.
`description` / `instructions` có thể là mảng dòng: `["Dòng 1", "Dòng 2"]`.

| Khoá | Kiểu | Ghi chú |
|---|---|---|
| `slug` | chuỗi | URL `/game/<slug>`; trống => tạo từ tên |
| `version` | chuỗi | Nhãn phiên bản (≤ 50 ký tự), ví dụ `"0.1.0"` |
| `changelog` | chuỗi | Ghi chú phiên bản |
| `name` | đa ngôn ngữ | **Bắt buộc** (≤ 120 ký tự) |
| `description` | đa ngôn ngữ | Mô tả dài (≤ 5000) |
| `short_description` | đa ngôn ngữ | Mô tả SEO (≤ 170) – hiện trên Google, Facebook |
| `meta_title` | đa ngôn ngữ | Tiêu đề SEO (≤ 70); trống => "Tên – Chơi miễn phí" |
| `instructions` | đa ngôn ngữ | Hướng dẫn chơi / điều khiển |
| `categories` | mảng slug | `action, arcade, puzzle, racing, sports, adventure, casual, 3d` (xem Admin → Danh mục) |
| `primary_category` | slug | Danh mục chính (breadcrumb, SEO); mặc định = phần tử đầu |
| `tags` | mảng | `"slug"` hoặc `{ "slug": "top-down", "name": { "vi": "...", "en": "..." } }`. Tag chưa có => form đề nghị tạo |
| `orientation` | `landscape` \| `portrait` \| `any` | Mặc định theo `aspect` |
| `aspect` | `"16:9"` \| `[16, 9]` | Tỉ lệ khung chơi (1–32) |
| `mobile` | bool | Chơi được trên điện thoại (mặc định `true`) |
| `video_url` | URL | Video giới thiệu MP4/WebM |
| `leaderboard.enabled` | bool | Mặc định `true` |
| `leaderboard.sort` | `desc` \| `asc` | `desc` = điểm cao tốt; `asc` = thời gian thấp tốt |
| `leaderboard.format` | `number` \| `time_ms` | `time_ms`: game gửi mili giây |
| `leaderboard.max` | số | Điểm tối đa tuyệt đối (chống gian lận) |
| `leaderboard.max_per_second` | số | Tốc độ ghi điểm tối đa (chống gian lận) |
| `leaderboard.min_seconds` | số | Thời gian tối thiểu một ván (mặc định 5) |
| `achievements[]` | mảng | `{ "key", "name", "description", "xp", "secret" }` – `key`: chữ thường/số/gạch dưới, PHẢI trùng `portal.unlock('key')` trong code |
| `thumbnail` | đường dẫn | Ảnh bìa trong ZIP (png/jpg/webp ≤ 4 MB) – tự cắt 4:3, 640×480 |
| `screenshots` | mảng đường dẫn | Tối đa 10 ảnh chụp |
| `preview_video` | đường dẫn | Video xem trước 3–5 giây trong ZIP (`.mp4`/`.webm` ≤ 3 MB, không tiếng). Phát lặp khi rê chuột vào thẻ game ở trang chủ/danh mục (máy tính). game-template: quay bằng phím **F8** khi `npm run dev` |

Giá trị sai/thiếu được bỏ qua và hiện **cảnh báo màu vàng** trên form – không chặn việc tạo game.

## Ví dụ

```json
{
  "slug": "dem-zombie",
  "version": "0.1.0",
  "name": { "vi": "Đêm Zombie", "en": "Zombie Night" },
  "description": { "vi": "Mô tả dài…", "en": "Long description…" },
  "short_description": { "vi": "Mô tả SEO ngắn", "en": "Short SEO text" },
  "instructions": { "vi": ["WASD: di chuyển", "Chuột: ngắm, bắn"], "en": ["WASD: move", "Mouse: aim, shoot"] },
  "categories": ["action", "arcade"],
  "primary_category": "action",
  "tags": ["touch", { "slug": "zombie", "name": { "vi": "Zombie", "en": "Zombie" } }],
  "orientation": "landscape",
  "aspect": "16:9",
  "mobile": true,
  "leaderboard": { "enabled": true, "sort": "desc", "format": "number", "max_per_second": 150, "min_seconds": 20 },
  "achievements": [
    { "key": "first_blood", "name": { "vi": "Giọt máu đầu tiên", "en": "First Blood" },
      "description": { "vi": "Hạ zombie đầu tiên", "en": "Kill your first zombie" }, "xp": 10 }
  ],
  "thumbnail": "cover.jpg",
  "screenshots": ["screenshot-1.jpg", "screenshot-2.jpg"],
  "preview_video": "preview.mp4"
}
```

Lưu ý: `wg-game.json` và ảnh nằm công khai trên games.gameworldhot.com như mọi file game – đừng ghi thông tin bí mật.
