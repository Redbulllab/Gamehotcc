#!/usr/bin/env bash
# Cài đặt VPS Ubuntu 24.04 cho Thế giới game – CHẠY 1 LẦN bằng root:
#   scp -r deploy root@IP_VPS:/root/
#   ssh root@IP_VPS "bash /root/deploy/provision.sh"
#
# Cài: Nginx, PHP 8.3-FPM, MySQL 8, Redis, Supervisor, Certbot, UFW, Fail2ban, swap 2 GB.
# Tạo: user deploy, CSDL + user, /var/www/gameworldhot/{releases,shared}, .env production.
# Chạy lại được (các bước kiểm tra trước khi làm).
set -euo pipefail

DOMAIN="gameworldhot.com"
GAMES_DOMAIN="games.gameworldhot.com"
APP_DIR="/var/www/gameworldhot"
DEPLOY_USER="deploy"
DB_NAME="gameworldhot"
DB_USER="gameworldhot"
SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CREDS="/root/gameworldhot-credentials.txt"

[[ $EUID -eq 0 ]] || { echo "Hãy chạy bằng root"; exit 1; }
. /etc/os-release
[[ "$ID" == "ubuntu" && "$VERSION_ID" == "24.04" ]] || echo "⚠ Script viết cho Ubuntu 24.04 (máy này: $PRETTY_NAME)"

step() { echo -e "\n\033[1;34m==> $*\033[0m"; }
rand() { openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c "${1:-32}"; }

step "Cập nhật hệ thống & cài gói"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get upgrade -y
apt-get install -y nginx mysql-server redis-server supervisor certbot python3-certbot-nginx \
    ufw fail2ban unzip curl git acl rclone \
    php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip \
    php8.3-gd php8.3-intl php8.3-bcmath php8.3-opcache

step "Swap 2 GB (đệm khi thiếu RAM)"
if ! swapon --show | grep -q /swapfile; then
    fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
    grep -q '/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
    sysctl -w vm.swappiness=10 && echo 'vm.swappiness=10' > /etc/sysctl.d/99-swappiness.conf
fi

step "User $DEPLOY_USER"
if ! id "$DEPLOY_USER" &>/dev/null; then
    adduser --disabled-password --gecos "" "$DEPLOY_USER"
fi
install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh"
touch "/home/$DEPLOY_USER/.ssh/authorized_keys"
# Cho phép đăng nhập deploy bằng chính key đang dùng cho root (thêm key của GitHub Actions sau)
if [[ -f /root/.ssh/authorized_keys ]]; then
    cat /root/.ssh/authorized_keys >> "/home/$DEPLOY_USER/.ssh/authorized_keys"
    sort -u -o "/home/$DEPLOY_USER/.ssh/authorized_keys" "/home/$DEPLOY_USER/.ssh/authorized_keys"
fi
chown "$DEPLOY_USER:$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh/authorized_keys"
chmod 600 "/home/$DEPLOY_USER/.ssh/authorized_keys"
# Chỉ được sudo đúng các lệnh cần cho deploy
cat > /etc/sudoers.d/gameworldhot <<EOF
$DEPLOY_USER ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.3-fpm, /usr/bin/supervisorctl start gameworldhot-worker\:*, /usr/bin/supervisorctl restart gameworldhot-worker\:*, /usr/bin/supervisorctl restart gameworldhot-realtime, /usr/bin/supervisorctl status
EOF
chmod 440 /etc/sudoers.d/gameworldhot
visudo -cf /etc/sudoers.d/gameworldhot

step "Thư mục ứng dụng $APP_DIR"
install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" -m 755 "$APP_DIR" "$APP_DIR/releases" "$APP_DIR/shared"
for d in storage/app/private storage/app/public storage/app/games storage/framework/cache/data \
         storage/framework/sessions storage/framework/views storage/logs; do
    install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" -m 755 "$APP_DIR/shared/$d"
done
install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" -m 750 /var/backups/gameworldhot

step "MySQL"
install -m 644 "$SRC/mysql/99-gameworldhot.cnf" /etc/mysql/mysql.conf.d/99-gameworldhot.cnf
systemctl restart mysql
if [[ ! -f "$CREDS" ]] || ! grep -q '^DB_PASSWORD=' "$CREDS"; then
    DB_PASS="$(rand 32)"
    mysql -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
              CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
              ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
              GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
              GRANT PROCESS ON *.* TO '$DB_USER'@'localhost';
              FLUSH PRIVILEGES;"
    echo "DB_PASSWORD=$DB_PASS" >> "$CREDS"
fi
DB_PASS="$(grep '^DB_PASSWORD=' "$CREDS" | cut -d= -f2-)"
# Cho backup.sh dùng mysqldump không cần gõ mật khẩu
cat > "/home/$DEPLOY_USER/.my.cnf" <<EOF
[client]
user=$DB_USER
password=$DB_PASS
EOF
chown "$DEPLOY_USER:$DEPLOY_USER" "/home/$DEPLOY_USER/.my.cnf" && chmod 600 "/home/$DEPLOY_USER/.my.cnf"

step "Redis (chỉ localhost, có mật khẩu, không tự xóa khóa)"
if ! grep -q '^REDIS_PASSWORD=' "$CREDS" 2>/dev/null; then
    echo "REDIS_PASSWORD=$(rand 32)" >> "$CREDS"
fi
REDIS_PASS="$(grep '^REDIS_PASSWORD=' "$CREDS" | cut -d= -f2-)"
cat > /etc/redis/redis.conf.d-gameworldhot.conf <<EOF
bind 127.0.0.1 -::1
requirepass $REDIS_PASS
maxmemory 512mb
# noeviction: KHÔNG tự xóa session / queue / bảng xếp hạng khi đầy
maxmemory-policy noeviction
appendonly yes
appendfsync everysec
EOF
grep -q 'redis.conf.d-gameworldhot.conf' /etc/redis/redis.conf || echo 'include /etc/redis/redis.conf.d-gameworldhot.conf' >> /etc/redis/redis.conf
chown redis:redis /etc/redis/redis.conf.d-gameworldhot.conf && chmod 640 /etc/redis/redis.conf.d-gameworldhot.conf
systemctl restart redis-server

step "PHP 8.3-FPM"
install -m 644 "$SRC/php/99-gameworldhot.ini" /etc/php/8.3/fpm/conf.d/99-gameworldhot.ini
install -m 644 "$SRC/php/99-gameworldhot.ini" /etc/php/8.3/cli/conf.d/99-gameworldhot.ini
# CLI (queue worker) cần nhiều RAM hơn khi giải nén ZIP lớn
sed -i 's/^memory_limit = .*/memory_limit = 512M/' /etc/php/8.3/cli/conf.d/99-gameworldhot.ini
install -m 644 "$SRC/php/gameworldhot-pool.conf" /etc/php/8.3/fpm/pool.d/gameworldhot.conf
# Tắt pool mặc định "www" để tiết kiệm RAM
# (chỉ khi KHÔNG có website nào khác dùng socket php8.3-fpm.sock / php-fpm.sock)
if [[ -f /etc/php/8.3/fpm/pool.d/www.conf ]] && ! grep -rqsE 'php(8\.3)?-fpm\.sock' /etc/nginx/sites-enabled/ /etc/nginx/conf.d/; then
    mv /etc/php/8.3/fpm/pool.d/www.conf /etc/php/8.3/fpm/pool.d/www.conf.disabled
fi
systemctl restart php8.3-fpm

step "File .env production"
if [[ ! -f "$APP_DIR/shared/.env" ]]; then
    APP_KEY="base64:$(openssl rand -base64 32)"
    GAME_SECRET="$(openssl rand -hex 32)"
    sed -e "s|__APP_KEY__|$APP_KEY|" -e "s|__DB_PASSWORD__|$DB_PASS|" \
        -e "s|__REDIS_PASSWORD__|$REDIS_PASS|" -e "s|__GAME_SESSION_SECRET__|$GAME_SECRET|" \
        "$SRC/env.production.example" > "$APP_DIR/shared/.env"
    chown "$DEPLOY_USER:$DEPLOY_USER" "$APP_DIR/shared/.env"
    chmod 640 "$APP_DIR/shared/.env"
    echo "Đã tạo $APP_DIR/shared/.env – nhớ điền MAIL_*, LEGAL_*, GOOGLE_*, ADSENSE_*"
else
    echo "Giữ nguyên .env đang có"
fi

step "Nginx"
install -m 644 "$SRC/nginx/gameworldhot.com.conf" /etc/nginx/sites-available/gameworldhot.com.conf
install -m 644 "$SRC/nginx/games.gameworldhot.com.conf" /etc/nginx/sites-available/games.gameworldhot.com.conf
ln -sfn /etc/nginx/sites-available/gameworldhot.com.conf /etc/nginx/sites-enabled/gameworldhot.com.conf
ln -sfn /etc/nginx/sites-available/games.gameworldhot.com.conf /etc/nginx/sites-enabled/games.gameworldhot.com.conf
rm -f /etc/nginx/sites-enabled/default
sed -i 's/# server_tokens off;/server_tokens off;/' /etc/nginx/nginx.conf
# Trang tạm cho tới lần deploy đầu tiên (tránh 502)
if [[ ! -e "$APP_DIR/current" ]]; then
    install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$APP_DIR/releases/placeholder/public"
    echo '<?php http_response_code(503); echo "Đang cài đặt – quay lại sau ít phút.";' > "$APP_DIR/releases/placeholder/public/index.php"
    echo 'OK' > "$APP_DIR/releases/placeholder/public/up"
    chown -R "$DEPLOY_USER:$DEPLOY_USER" "$APP_DIR/releases/placeholder"
    ln -sfn "$APP_DIR/releases/placeholder" "$APP_DIR/current"
fi
nginx -t
systemctl reload nginx

step "Supervisor (queue worker) & cron"
install -m 644 "$SRC/supervisor/gameworldhot-worker.conf" /etc/supervisor/conf.d/gameworldhot-worker.conf
install -m 644 "$SRC/supervisor/gameworldhot-realtime.conf" /etc/supervisor/conf.d/gameworldhot-realtime.conf
supervisorctl reread && supervisorctl update || true
install -m 644 -o root -g root "$SRC/cron/gameworldhot" /etc/cron.d/gameworldhot

step "Tường lửa & Fail2ban"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable
systemctl enable --now fail2ban

chmod 600 "$CREDS"
cat <<EOF

✔ Cài đặt xong. Thông tin mật khẩu: $CREDS

Bước tiếp theo (chi tiết: docs/DEPLOY.md):
 1. DNS: A record  $DOMAIN, www.$DOMAIN, $GAMES_DOMAIN  ->  $(curl -fsS -4 ifconfig.me 2>/dev/null || echo 'IP VPS')
 2. SSL: certbot --nginx -d $DOMAIN -d www.$DOMAIN -d $GAMES_DOMAIN --redirect -m EMAIL_CUA_BAN --agree-tos
 3. Điền MAIL_*, LEGAL_* trong $APP_DIR/shared/.env
 4. Thêm public key của GitHub Actions vào /home/$DEPLOY_USER/.ssh/authorized_keys, cấu hình secrets, push lên main
 5. Sau lần deploy đầu (chạy bằng user $DEPLOY_USER trong $APP_DIR/current):
      php artisan db:seed --class=ProductionSeeder --force
      php artisan worldgame:create-admin email@cua-ban.com --name="Tên bạn"
EOF
