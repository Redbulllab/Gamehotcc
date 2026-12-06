<?php

namespace App\Services\Games;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Lớp trừu tượng lưu file game. Mọi thao tác đi qua Flysystem nên đổi
 * disk `games` (local) sang `games_s3` chỉ cần sửa GAMES_DISK trong .env.
 */
class GameStorage
{
    public function diskName(): string
    {
        return config('worldgame.games.disk');
    }

    public function disk(?string $name = null): FilesystemAdapter
    {
        return Storage::disk($name ?? $this->diskName());
    }

    /**
     * Giải nén các file đã được ZipInspector duyệt vào $directory.
     * Đọc theo stream và tự đếm byte thực tế (không tin kích thước khai báo trong ZIP).
     *
     * @throws InvalidGamePackageException
     */
    public function extract(string $zipPath, ZipInspection $inspection, string $directory, ?string $disk = null): void
    {
        $target = $this->disk($disk);
        $limit = (int) config('worldgame.games.upload.max_uncompressed_mb') * 1024 * 1024;
        $written = 0;

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new InvalidGamePackageException('Không mở được file ZIP.');
        }

        try {
            foreach ($inspection->files as $index => $relativePath) {
                $source = $zip->getStreamIndex($index);
                if ($source === false) {
                    throw new InvalidGamePackageException("Không đọc được {$relativePath} trong ZIP.");
                }

                // Sao chép qua bộ đệm tạm có giới hạn để chống zip bomb khai man kích thước
                $buffer = fopen('php://temp/maxmemory:'.(4 * 1024 * 1024), 'w+b');
                while (! feof($source)) {
                    $chunk = fread($source, 1024 * 1024);
                    if ($chunk === false) {
                        break;
                    }
                    $written += strlen($chunk);
                    if ($written > $limit) {
                        fclose($source);
                        fclose($buffer);
                        throw new InvalidGamePackageException('Dung lượng giải nén thực tế vượt giới hạn (nghi zip bomb).');
                    }
                    fwrite($buffer, $chunk);
                }
                fclose($source);
                rewind($buffer);

                $target->writeStream($directory.'/'.$relativePath, $buffer);
                if (is_resource($buffer)) {
                    fclose($buffer);
                }
            }
        } catch (\Throwable $e) {
            $this->deleteDirectory($directory, $disk);
            throw $e;
        } finally {
            $zip->close();
        }
    }

    public function deleteDirectory(string $directory, ?string $disk = null): void
    {
        $this->disk($disk)->deleteDirectory($directory);
    }

    public function url(string $path, ?string $disk = null): string
    {
        return $this->disk($disk)->url($path);
    }

    public function exists(string $path, ?string $disk = null): bool
    {
        return $this->disk($disk)->exists($path);
    }

    /** Đường dẫn tuyệt đối trên đĩa – chỉ có với disk local (dùng cho route phục vụ file khi dev) */
    public function localPath(string $path, ?string $disk = null): ?string
    {
        $adapter = $this->disk($disk);

        return $adapter->getAdapter() instanceof \League\Flysystem\Local\LocalFilesystemAdapter
            ? $adapter->path($path)
            : null;
    }

    public function filesystem(?string $disk = null): Filesystem
    {
        return $this->disk($disk);
    }
}
