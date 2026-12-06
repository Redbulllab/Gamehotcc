# Thế giới game

Cổng game HTML5 (Laravel 12 + MySQL + Redis + Blade/Tailwind/Alpine). Kiến trúc chi tiết: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Chạy local (Laragon)

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# tạo DB `worldgame` (utf8mb4), bật MySQL + Redis trong Laragon
php artisan migrate:fresh --seed
php artisan serve        # hoặc dùng virtual host của Laragon
php artisan queue:work   # BẮT BUỘC: xử lý ZIP game, gửi email
php artisan test         # cần MySQL + Redis đang chạy
npm run test:js
```

Tài khoản mẫu: `admin@worldgame.test` / `password` (quản trị), `player@worldgame.test` / `password`.

Email khi phát triển: Mailpit của Laragon (SMTP `127.0.0.1:1025`, xem thư tại http://localhost:8025).
Tài liệu: [Kiến trúc](docs/ARCHITECTURE.md) · [Tích hợp WG SDK cho game](docs/SDK.md) · [Triển khai lên VPS](docs/DEPLOY.md)

Triển khai: push lên nhánh `main` → GitHub Actions chạy test và tự deploy lên https://gameworldhot.com.
