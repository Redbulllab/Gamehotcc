<?php

namespace App\Services\Games;

use ZipArchive;

/**
 * Kiểm tra cấu trúc & độ an toàn của file ZIP game TRƯỚC khi giải nén.
 *
 * Chặn: path traversal (../), đường dẫn tuyệt đối, symlink, đuôi file ngoài
 * danh sách cho phép, zip bomb (quá nhiều file / dung lượng giải nén quá lớn),
 * thiếu index.html.
 *
 * Hỗ trợ ZIP "bọc thư mục": my-game/index.html => tự bỏ tiền tố my-game/.
 */
class ZipInspector
{
    /** File rác do hệ điều hành sinh ra – bỏ qua, không báo lỗi */
    private const IGNORED_PATTERNS = ['#(^|/)__MACOSX/#', '#(^|/)\.DS_Store$#', '#(^|/)Thumbs\.db$#i', '#(^|/)desktop\.ini$#i'];

    public function __construct(
        private readonly array $allowedExtensions,
        private readonly int $maxFiles,
        private readonly int $maxUncompressedBytes,
        private readonly string $entryFile = 'index.html',
    ) {}

    public static function fromConfig(): self
    {
        $cfg = config('worldgame.games.upload');

        return new self(
            array_map('strtolower', $cfg['allowed_extensions']),
            (int) $cfg['max_files'],
            (int) $cfg['max_uncompressed_mb'] * 1024 * 1024,
            $cfg['entry_file'],
        );
    }

    /**
     * @throws InvalidGamePackageException
     */
    public function inspect(string $zipPath): ZipInspection
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new InvalidGamePackageException('Không mở được file ZIP (file hỏng hoặc không phải ZIP).');
        }

        try {
            if ($zip->numFiles === 0) {
                throw new InvalidGamePackageException('File ZIP rỗng.');
            }
            if ($zip->numFiles > $this->maxFiles) {
                throw new InvalidGamePackageException("ZIP có {$zip->numFiles} mục, vượt giới hạn {$this->maxFiles}.");
            }

            $files = [];      // [index => normalized path]
            $totalBytes = 0;
            $errors = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $raw = $stat['name'];

                if ($this->isIgnored($raw)) {
                    continue;
                }
                if (str_ends_with($raw, '/')) {
                    continue; // thư mục
                }

                if ($this->isSymlink($zip, $i)) {
                    $errors[] = "Không cho phép symlink: {$raw}";

                    continue;
                }

                $path = $this->normalize($raw);
                if ($path === null) {
                    $errors[] = "Đường dẫn không hợp lệ: {$raw}";

                    continue;
                }

                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (! in_array($ext, $this->allowedExtensions, true)) {
                    $errors[] = "Loại file không được phép: {$path}";

                    continue;
                }

                $totalBytes += (int) $stat['size'];
                $files[$i] = $path;
            }

            if ($errors) {
                throw new InvalidGamePackageException(
                    'ZIP chứa file không hợp lệ:'.PHP_EOL.'- '.implode(PHP_EOL.'- ', array_slice($errors, 0, 20))
                    .(count($errors) > 20 ? PHP_EOL.'... và '.(count($errors) - 20).' lỗi khác' : '')
                );
            }

            if ($totalBytes > $this->maxUncompressedBytes) {
                throw new InvalidGamePackageException(sprintf(
                    'Dung lượng sau giải nén %.1f MB vượt giới hạn %d MB.',
                    $totalBytes / 1048576, $this->maxUncompressedBytes / 1048576
                ));
            }

            $prefix = $this->detectRootPrefix($files);
            if ($prefix === null) {
                throw new InvalidGamePackageException(
                    "Không tìm thấy {$this->entryFile} ở thư mục gốc của ZIP (hoặc trong một thư mục bọc duy nhất)."
                );
            }

            $mapped = [];
            foreach ($files as $index => $path) {
                $mapped[$index] = substr($path, strlen($prefix));
            }

            return new ZipInspection($mapped, $totalBytes, $prefix, $this->entryFile);
        } finally {
            $zip->close();
        }
    }

    private function isIgnored(string $name): bool
    {
        foreach (self::IGNORED_PATTERNS as $pattern) {
            if (preg_match($pattern, $name)) {
                return true;
            }
        }

        return false;
    }

    private function isSymlink(ZipArchive $zip, int $index): bool
    {
        $opsys = $attr = 0;
        if (! $zip->getExternalAttributesIndex($index, $opsys, $attr)) {
            return false;
        }

        // Quyền Unix nằm ở 16 bit cao; 0120000 = S_IFLNK
        return $opsys === ZipArchive::OPSYS_UNIX && ((($attr >> 16) & 0170000) === 0120000);
    }

    /**
     * Chuẩn hóa đường dẫn; trả null nếu nguy hiểm.
     */
    private function normalize(string $name): ?string
    {
        if ($name === '' || str_contains($name, "\0") || strlen($name) > 400) {
            return null;
        }

        $name = str_replace('\\', '/', $name);

        // Đường dẫn tuyệt đối hoặc có ổ đĩa Windows (C:)
        if (str_starts_with($name, '/') || preg_match('#^[a-zA-Z]:#', $name)) {
            return null;
        }

        $parts = [];
        foreach (explode('/', $name) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                return null;
            }
            // Ký tự điều khiển hoặc ký tự gây rắc rối trên URL/hệ thống file
            if (preg_match('#[\x00-\x1F\x7F<>:"|?*]#', $segment)) {
                return null;
            }
            $parts[] = $segment;
        }

        return $parts ? implode('/', $parts) : null;
    }

    /**
     * '' nếu index.html ở gốc; 'folder/' nếu mọi file nằm trong 1 thư mục bọc có index.html.
     *
     * @param  array<int,string>  $files
     */
    private function detectRootPrefix(array $files): ?string
    {
        if (in_array($this->entryFile, $files, true)) {
            return '';
        }

        $tops = array_unique(array_map(fn ($p) => explode('/', $p, 2)[0], $files));
        if (count($tops) === 1) {
            $prefix = reset($tops).'/';
            if (in_array($prefix.$this->entryFile, $files, true)) {
                return $prefix;
            }
        }

        return null;
    }
}
