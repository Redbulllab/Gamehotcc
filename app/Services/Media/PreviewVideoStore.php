<?php

namespace App\Services\Media;

use App\Models\Game;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Video xem trước 3–5 giây của game (phát khi rê chuột vào thẻ game ở trang chủ/danh mục).
 * Lưu trên disk "public": games/{id}/preview-xxxx.mp4|webm. Không chuyển mã – game tự xuất file nhỏ (≤ 3 MB).
 */
class PreviewVideoStore
{
    public const MAX_BYTES = 3 * 1024 * 1024;

    /** Kiểm tra chữ ký file thật (không tin đuôi file): MP4 có "ftyp" ở byte 4, WebM bắt đầu bằng EBML 1A 45 DF A3 */
    public function detectExtension(string $path): ?string
    {
        $head = @file_get_contents($path, false, null, 0, 12);
        if ($head === false || strlen($head) < 12) {
            return null;
        }
        if (substr($head, 4, 4) === 'ftyp') {
            return 'mp4';
        }
        if (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") {
            return 'webm';
        }

        return null;
    }

    /**
     * Lưu video cho game, xoá video cũ. Trả về false nếu file không phải MP4/WebM hoặc quá lớn.
     * Cùng nội dung với video hiện tại => không làm gì (trả về true).
     */
    public function store(Game $game, string $sourcePath): bool
    {
        $ext = $this->detectExtension($sourcePath);
        if (! $ext || filesize($sourcePath) > self::MAX_BYTES) {
            return false;
        }

        $disk = Storage::disk('public');
        $old = $game->preview_video_path;
        if ($old && $disk->exists($old) && md5_file($disk->path($old)) === md5_file($sourcePath)) {
            return true;
        }

        $path = "games/{$game->id}/preview-".Str::lower(Str::random(8)).".{$ext}";
        $stream = fopen($sourcePath, 'rb');
        $disk->put($path, $stream, ['visibility' => 'public']);
        if (is_resource($stream)) {
            fclose($stream);
        }

        $game->forceFill(['preview_video_path' => $path])->save();
        if ($old && $old !== $path) {
            $disk->delete($old);
        }

        return true;
    }

    public function remove(Game $game): void
    {
        if ($game->preview_video_path) {
            Storage::disk('public')->delete($game->preview_video_path);
            $game->forceFill(['preview_video_path' => null])->save();
        }
    }
}
