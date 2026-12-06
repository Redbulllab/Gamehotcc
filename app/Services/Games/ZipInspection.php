<?php

namespace App\Services\Games;

/** Kết quả kiểm tra ZIP hợp lệ */
final class ZipInspection
{
    /**
     * @param  array<int,string>  $files  chỉ số entry trong ZIP => đường dẫn đích (đã bỏ tiền tố thư mục bọc)
     */
    public function __construct(
        public readonly array $files,
        public readonly int $totalBytes,
        public readonly string $stripPrefix,
        public readonly string $entryFile,
    ) {}

    public function fileCount(): int
    {
        return count($this->files);
    }
}
