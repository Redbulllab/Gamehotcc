# Triển khai lên VPS – gameworldhot.com

VPS: Ubuntu 24.04 · 4 vCPU · 4 GB RAM · 35 GB NVMe. Thời gian lần đầu: khoảng 30–45 phút.

```
                     Internet (HTTPS)
                            │
                 ┌──────────▼──────────┐
                 │ Nginx               │
                 │  gameworldhot.com ──┼──► PHP 8.3-FPM (pool "gameworldhot", user deploy) ──► Laravel
                 │  games.gameworld... ┼──► file tĩnh: shared/storage/app/games (KHÔNG PHP)
                 └─────────────────────┘
   MySQL 8 (localhost) · Redis (localhost, có mật khẩu) · Supervisor: 2 queue worker · cron: scheduler + backup

/var/www/gameworldhot/
├── current -> releases/20261115083000-a1b2c3d     (symlink, đổi nguyên tử khi deploy)
├── releases/                                      (5 bản gần nhất để quay lại)
└── shared/
    ├── .env
    └── storage/  (app/games = file game, app/public = ảnh, logs)
```

GitHub Actions chạy test → build sẵn (composer --no-dev, Vite, WG SDK) → gửi file `.tar.gz` lên VPS → `deploy/activate.sh` giải nén, migrate, chuyển symlink, kiểm tra sức khỏe, **tự quay lại bản cũ nếu lỗi**. VPS không cần Node.js hay quyền truy cập GitHub.

---

## Bước 1 – Trỏ tên miền

Tại nơi quản lý DNS của `gameworldhot.com`, tạo 3 bản ghi **A** trỏ về IP VPS:

| Tên | Loại | Giá trị |
|-----|------|---------|
| `@` | A | IP VPS |
| `www` | A | IP VPS |
| `games` | A | IP VPS |

Kiểm tra (có thể mất vài phút đến vài giờ): `nslookup games.gameworldhot.com` phải ra IP VPS.

> Nếu dùng **Cloudflare**: để chế độ **DNS only (mây xám)** cho tới khi xong Bước 3. Muốn bật proxy (mây cam) sau đó: đặt SSL/TLS = *Full (strict)* và `TRUSTED_PROXIES=*` trong `.env`.

## Bước 2 – Cài đặt server (1 lần)

Trên máy bạn (thư mục dự án):

```bash
scp -r deploy root@IP_VPS:/root/
ssh root@IP_VPS "bash /root/deploy/provision.sh"
```

Script tự cài Nginx, PHP 8.3, MySQL, Redis, Supervisor, Certbot, tường lửa, Fail2ban, swap 2 GB; tạo user `deploy`, CSDL, file `.env` với khóa/mật khẩu ngẫu nhiên. Mật khẩu CSDL/Redis lưu ở `/root/gameworldhot-credentials.txt`.

Chạy lại script nhiều lần không sao (không ghi đè `.env` đã có).

## Bước 3 – Chứng chỉ SSL (HTTPS)

Khi DNS đã trỏ đúng (Bước 1):

```bash
ssh root@IP_VPS
certbot --nginx -d gameworldhot.com -d www.gameworldhot.com -d games.gameworldhot.com \
        --redirect --agree-tos -m email@cua-ban.com
```

Certbot tự gia hạn (kiểm tra: `systemctl list-timers | grep certbot`).

## Bước 4 – Điền cấu hình

```bash
sudo -u deploy nano /var/www/gameworldhot/shared/.env
```

Bắt buộc:
- `MAIL_*` – SMTP để gửi email xác minh & quên mật khẩu (Brevo, Mailgun, Amazon SES, Zoho Mail…). Nhiều nhà cung cấp yêu cầu thêm bản ghi DNS SPF/DKIM cho `gameworldhot.com`.
- `LEGAL_OWNER`, `LEGAL_EMAIL`, `LEGAL_ADDRESS` – hiển thị trên trang Chính sách bảo mật / Điều khoản.

Khi có:
- `GOOGLE_CLIENT_ID/SECRET` – Google Cloud Console → OAuth client (Web), *Authorized redirect URI*: `https://gameworldhot.com/auth/google/callback`.
- `ADSENSE_*` – sau khi AdSense duyệt (xem Bước 8).

Sau khi sửa `.env` lúc website **đã chạy** (chạy bằng root):

```bash
cd /var/www/gameworldhot/current
sudo -u deploy php artisan optimize        # tạo lại cache cấu hình
systemctl reload php8.3-fpm                # BẮT BUỘC: OPcache không tự đọc lại file (validate_timestamps=0)
sudo -u deploy php artisan queue:restart   # worker đọc cấu hình mới
```

Thiếu bước reload php-fpm thì website vẫn dùng cấu hình CŨ (ví dụ: đã điền GOOGLE_* nhưng nút Google không hiện).

## Bước 5 – Kết nối GitHub Actions

**5.1** Tạo cặp khóa riêng cho việc deploy (trên máy bạn, không đặt passphrase):

```bash
ssh-keygen -t ed25519 -f gwh_deploy -C "github-actions-deploy" -N ""
```

**5.2** Đưa public key lên VPS:

```bash
cat gwh_deploy.pub | ssh root@IP_VPS "cat >> /home/deploy/.ssh/authorized_keys"
ssh -i gwh_deploy deploy@IP_VPS "echo OK"      # phải in OK
```

**5.3** Trên GitHub: repo → **Settings → Environments → New environment** tên `production` (có thể bật *Required reviewers* để duyệt trước mỗi lần deploy). Trong environment đó thêm **secrets**:

| Secret | Giá trị |
|--------|---------|
| `SSH_HOST` | IP VPS |
| `SSH_PORT` | `22` |
| `SSH_USER` | `deploy` |
| `SSH_PRIVATE_KEY` | toàn bộ nội dung file `gwh_deploy` (private key) |
| `SSH_KNOWN_HOSTS` | kết quả của `ssh-keyscan -p 22 IP_VPS` |

Xóa file `gwh_deploy` trên máy sau khi đã lưu vào GitHub.

**5.4** Đẩy code lên GitHub (lần đầu):

```bash
git remote add origin git@github.com:<tài-khoản>/gameworldhot.git
git push -u origin main
```

Theo dõi ở tab **Actions**: `Deploy` → job *test* rồi *deploy*. Mỗi lần push lên `main` sau này sẽ tự triển khai. Nhánh khác / Pull Request chỉ chạy test (workflow `CI`).

## Bước 6 – Khởi tạo dữ liệu (sau lần deploy đầu tiên)

```bash
ssh deploy@IP_VPS
cd /var/www/gameworldhot/current
php artisan db:seed --class=ProductionSeeder --force      # danh mục, tag, huy hiệu
php artisan worldgame:create-admin email@cua-ban.com --name="Tên của bạn"   # nhập mật khẩu ≥ 12 ký tự
sudo supervisorctl status                                  # 2 worker phải RUNNING
```

> Production **không** có tài khoản `admin@worldgame.test / password` hay game mẫu.

## Bước 7 – Đưa game lên

Dữ liệu trên máy Laragon **không** tự chuyển lên server. Tải lại từng game:

- Qua web: đăng nhập admin → **Game → + Thêm game** → **Phiên bản** → tải ZIP → **Kích hoạt** → **Đã xuất bản**.
- Hoặc dòng lệnh (ZIP lớn, mạng chậm):
  ```bash
  scp kho-hoang.zip deploy@IP_VPS:/tmp/
  ssh deploy@IP_VPS "cd /var/www/gameworldhot/current && php artisan game:import kho-hoang /tmp/kho-hoang.zip --activate --publish && rm /tmp/kho-hoang.zip"
  ```
  (game `kho-hoang` phải được tạo trong admin trước).

## Bước 8 – Sau khi chạy ổn

1. **Google Search Console**: thêm `gameworldhot.com`, gửi sitemap `https://gameworldhot.com/sitemap.xml`.
2. **AdSense**: đăng ký với `gameworldhot.com`, điền `ADSENSE_CLIENT` → `https://gameworldhot.com/ads.txt` tự có nội dung. Sau khi được duyệt *AdSense for Games*: `ADSENSE_H5_GAMES=true` (thử trước với `ADSENSE_TEST_MODE=true`).
3. **HSTS**: khi HTTPS đã ổn định vài ngày, bỏ dấu `#` dòng `Strict-Transport-Security` trong `/etc/nginx/sites-available/gameworldhot.com.conf` → `nginx -t && systemctl reload nginx`.
4. **Giám sát**: tạo monitor miễn phí (UptimeRobot, Better Stack) gọi `https://gameworldhot.com/up` mỗi 5 phút.
5. **Sao lưu ra ngoài server**: `rclone config` (user deploy) tạo remote (Google Drive/S3/Backblaze), đặt `BACKUP_RCLONE_REMOTE=ten-remote:gameworldhot-backup` trong `.env`.

## Kiểm tra sau triển khai

- [ ] `https://gameworldhot.com` mở được, ổ khóa HTTPS, `http://` và `www.` tự chuyển về `https://gameworldhot.com`
- [ ] `https://games.gameworldhot.com/` → **404** (đúng – không lộ gì)
- [ ] `https://games.gameworldhot.com/sdk/wg-sdk.v1.js` → mã JavaScript
- [ ] Đăng ký tài khoản → nhận email xác minh
- [ ] Admin tải ZIP → phiên bản chuyển "Sẵn sàng" (queue worker chạy) → chơi được, gửi điểm, BXH cập nhật
- [ ] `https://gameworldhot.com/robots.txt` có dòng `Sitemap:` (môi trường production)
- [ ] `php artisan schedule:list` hiện 3 lịch; `ls /var/backups/gameworldhot/db` có file sau 03:30 UTC

## Vận hành hằng ngày

| Việc | Lệnh (user deploy, trong `/var/www/gameworldhot/current`) |
|------|-----------------------------------------------------------|
| Xem log ứng dụng | `tail -f storage/logs/laravel-$(date -u +%F).log` |
| Log queue worker | `tail -f storage/logs/worker.log` |
| Log Nginx | `sudo tail -f /var/log/nginx/gameworldhot.error.log` |
| Trạng thái worker | `sudo supervisorctl status` |
| Quay lại bản trước | `bash deploy/rollback.sh` (không hoàn tác migration) |
| Bảo trì tạm thời | `php artisan down --secret=mo-cua-sau` … `php artisan up` |
| Dựng lại BXH | `php artisan leaderboard:rebuild` |
| Chạy bù thống kê | `php artisan stats:aggregate --days=7` |
| Khôi phục CSDL | `gunzip -c /var/backups/gameworldhot/db/<file>.sql.gz \| mysql gameworldhot` |
| Cập nhật Ubuntu | `sudo apt update && sudo apt upgrade` (root) |

**Dung lượng** (35 GB): file game nằm ở `shared/storage/app/games`, mỗi phiên bản giữ nguyên trên đĩa. Xóa phiên bản cũ không dùng trong admin để giải phóng. Kiểm tra: `df -h /` và `du -sh /var/www/gameworldhot/shared/storage/app/games`.

**RAM** (4 GB): MySQL ~1.3 GB, PHP-FPM tối đa ~1 GB, Redis ≤ 512 MB, worker ~2×150 MB. Theo dõi: `free -h`, `htop`.

## Mở rộng sau này

- **CDN cho file game**: tạo bucket S3/R2, đặt `GAMES_DISK=games_s3`, `AWS_*`, `GAMES_URL=https://cdn.gameworldhot.com`. Code không cần sửa.
- **Cloudflare trước website**: `TRUSTED_PROXIES=*`, SSL *Full (strict)*, chặn truy cập IP trực tiếp bằng tường lửa (chỉ cho dải IP Cloudflare).
- **Tách tên miền game** (an toàn hơn subdomain): mua `gameworldhot-play.com`, đổi `GAMES_URL`, `server_name` trong `games.gameworldhot.com.conf`, chạy lại certbot.

## Xử lý sự cố

| Hiện tượng | Kiểm tra |
|-----------|----------|
| Deploy lỗi ở bước SSH | `SSH_KNOWN_HOSTS` sai (VPS cài lại → chạy lại `ssh-keyscan`), public key chưa nằm trong `/home/deploy/.ssh/authorized_keys` |
| "Kiểm tra sức khỏe thất bại" → tự quay lại | Xem `storage/logs/laravel-*.log` của bản mới; thường do thiếu biến `.env` hoặc migration lỗi |
| 502 Bad Gateway | `sudo systemctl status php8.3-fpm`, log `/var/log/php8.3-fpm-gameworldhot.log` |
| Upload ZIP đứng "Đang xử lý…" | `sudo supervisorctl status` – worker phải RUNNING; xem `storage/logs/worker.log` |
| Không nhận email | `MAIL_*` sai, nhà cung cấp chặn cổng 587/465, thiếu SPF/DKIM → vào thư rác |
| Game trắng màn hình trong iframe | F12 → Console/Network: file 404 do build dùng đường dẫn tuyệt đối (`base: './'`) |
| Lỗi 419 khi đăng nhập | `SESSION_SECURE_COOKIE=true` nhưng đang vào bằng `http://` (chưa cài SSL) – cookie phiên không được lưu |
