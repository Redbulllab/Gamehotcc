#!/usr/bin/env bash
# Quay lại bản phát hành liền trước (hoặc bản chỉ định). Chạy bằng user "deploy":
#   bash /var/www/gameworldhot/current/deploy/rollback.sh            # bản liền trước
#   bash .../rollback.sh 20261115083000-a1b2c3d                      # bản cụ thể
# Lưu ý: KHÔNG hoàn tác migration CSDL.
set -euo pipefail

APP_DIR="/var/www/gameworldhot"
CURRENT="$(basename "$(readlink -f "$APP_DIR/current")")"

if [[ -n "${1:-}" ]]; then
    TARGET="$1"
else
    TARGET="$(ls -1t "$APP_DIR/releases" | grep -v "^incoming" | grep -vx "$CURRENT" | head -n1)"
fi

[[ -n "$TARGET" && -d "$APP_DIR/releases/$TARGET" ]] || { echo "Không tìm thấy bản phát hành để quay lại"; exit 1; }

echo "Đang chạy: $CURRENT  =>  quay lại: $TARGET"
ln -sfn "$APP_DIR/releases/$TARGET" "$APP_DIR/current.tmp"
mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
sudo /usr/bin/systemctl reload php8.3-fpm
(cd "$APP_DIR/current" && php artisan queue:restart)
echo "✅ Đã quay lại $TARGET"
