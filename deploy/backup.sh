#!/usr/bin/env bash
# Sao lưu (cron 03:30 mỗi ngày, user deploy – xem deploy/cron/gameworldhot):
#   - CSDL: mỗi ngày, giữ 14 bản
#   - File game + ảnh tải lên: Chủ nhật, giữ 4 bản (file game KHÔNG thể tạo lại – ZIP gốc bị xóa sau khi giải nén)
#   - Nếu đặt BACKUP_RCLONE_REMOTE trong .env: đẩy thêm ra ngoài server (Google Drive, S3, Backblaze...)
# Thông tin đăng nhập MySQL lấy từ ~/.my.cnf (provision.sh tạo).
set -euo pipefail

APP_DIR="/var/www/gameworldhot"
DEST="/var/backups/gameworldhot"
STAMP="$(date -u +%Y%m%d-%H%M)"
mkdir -p "$DEST/db" "$DEST/files"

REMOTE="$(grep -E '^BACKUP_RCLONE_REMOTE=' "$APP_DIR/shared/.env" | cut -d= -f2- | tr -d '"' || true)"

echo "[$STAMP] Sao lưu CSDL"
mysqldump --single-transaction --quick --routines --no-tablespaces gameworldhot | gzip -6 > "$DEST/db/gameworldhot-$STAMP.sql.gz"
ls -1t "$DEST"/db/*.sql.gz | tail -n +15 | xargs -r rm -f

if [[ "$(date -u +%u)" == "7" ]]; then
    echo "[$STAMP] Sao lưu file game + ảnh"
    tar -czf "$DEST/files/files-$STAMP.tar.gz" -C "$APP_DIR/shared/storage/app" games public
    ls -1t "$DEST"/files/*.tar.gz | tail -n +5 | xargs -r rm -f
fi

if [[ -n "$REMOTE" ]] && command -v rclone >/dev/null; then
    echo "[$STAMP] Đẩy lên $REMOTE"
    rclone copy "$DEST" "$REMOTE" --max-age 8d
fi

echo "[$STAMP] Xong. Dung lượng: $(du -sh "$DEST" | cut -f1)"
