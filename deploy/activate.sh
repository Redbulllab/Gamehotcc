#!/usr/bin/env bash
# Kích hoạt một bản phát hành đã build sẵn (do GitHub Actions gửi lên). Chạy bằng user "deploy":
#   bash activate.sh /var/www/gameworldhot/releases/incoming-<sha>.tar.gz <sha>
#
# releases/<thời gian>/   mã nguồn + vendor + public/build (bất biến)
# shared/.env, shared/storage/   dùng chung mọi bản (file game, ảnh, log)
# current -> releases/<bản đang chạy>   chuyển bằng symlink nguyên tử
set -euo pipefail

APP_DIR="/var/www/gameworldhot"
ARCHIVE="${1:?Thiếu đường dẫn file .tar.gz}"
SHA="${2:-unknown}"
KEEP=5
DOMAIN="gameworldhot.com"
# Gọi về CHÍNH máy này (không phụ thuộc DNS), tự theo chuyển hướng http->https; chạy cả trước khi có SSL
check() {
    curl -fsSLk --max-time 15 -o /dev/null \
        --resolve "$DOMAIN:80:127.0.0.1" --resolve "$DOMAIN:443:127.0.0.1" "http://$DOMAIN$1"
}

RELEASE="$APP_DIR/releases/$(date -u +%Y%m%d%H%M%S)-${SHA:0:7}"
PREVIOUS="$(readlink -f "$APP_DIR/current" 2>/dev/null || true)"

log() { echo "[$(date -u +%H:%M:%S)] $*"; }

log "Giải nén vào $RELEASE"
mkdir -p "$RELEASE"
tar -xzf "$ARCHIVE" -C "$RELEASE"
rm -f "$ARCHIVE"

# Liên kết phần dùng chung
rm -rf "$RELEASE/storage"
ln -s "$APP_DIR/shared/storage" "$RELEASE/storage"
ln -s "$APP_DIR/shared/.env" "$RELEASE/.env"
echo "$SHA" > "$RELEASE/REVISION"

cd "$RELEASE"
php artisan storage:link --force --quiet
php artisan migrate --force
php artisan optimize          # cache config, route, view, event

log "Chuyển current -> $RELEASE"
ln -sfn "$RELEASE" "$APP_DIR/current.tmp"
mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"

# OPcache không tự kiểm tra file (validate_timestamps=0) => reload để nạp mã mới
sudo /usr/bin/systemctl reload php8.3-fpm
php artisan queue:restart     # worker thoát êm, supervisor khởi động lại với mã mới
sudo /usr/bin/supervisorctl start "gameworldhot-worker:*" >/dev/null 2>&1 || true

# Server realtime (chế độ online): chỉ khởi động lại khi mã của nó đổi – khởi động lại sẽ cắt các trận đang chơi
realtime_hash() { [[ -d "$1/realtime/src" ]] && cat "$1/realtime/package-lock.json" "$1"/realtime/src/*.mjs 2>/dev/null | sha256sum | cut -d' ' -f1 || echo none; }
if [[ -d "$RELEASE/realtime" && "$(realtime_hash "$RELEASE")" != "$(realtime_hash "${PREVIOUS:-/nonexistent}")" ]]; then
    log "Khởi động lại server realtime"
    sudo /usr/bin/supervisorctl restart gameworldhot-realtime >/dev/null 2>&1 || log "⚠ Chưa cài supervisor gameworldhot-realtime (xem docs/MULTIPLAYER.md)"
fi

# Kiểm tra sức khỏe – lỗi thì quay lại bản trước
sleep 2
if ! check /up || ! check /; then
    log "❌ Kiểm tra sức khỏe thất bại"
    if [[ -n "$PREVIOUS" && -d "$PREVIOUS" ]]; then
        log "↩ Quay lại $PREVIOUS (migration KHÔNG tự hoàn tác – kiểm tra thủ công nếu có)"
        ln -sfn "$PREVIOUS" "$APP_DIR/current.tmp"
        mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
        sudo /usr/bin/systemctl reload php8.3-fpm
        (cd "$PREVIOUS" && php artisan queue:restart)
    fi
    exit 1
fi

# Giữ lại $KEEP bản gần nhất để rollback nhanh
cd "$APP_DIR/releases"
ls -1dt -- */ 2>/dev/null | tail -n +$((KEEP + 1)) | xargs -r rm -rf --

log "✅ Đã triển khai $SHA"
