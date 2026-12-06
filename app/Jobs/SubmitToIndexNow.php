<?php

namespace App\Jobs;

use App\Services\Seo\IndexNow;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Gửi URL sang IndexNow ở hàng đợi (không làm chậm trang quản trị).
 * Cùng danh sách URL trong 2 phút chỉ gửi 1 lần (admin bấm Lưu nhiều lần liên tiếp).
 */
class SubmitToIndexNow implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public int $uniqueFor = 120;

    /** @param list<string> $urls */
    public function __construct(public array $urls) {}

    public function uniqueId(): string
    {
        $urls = $this->urls;
        sort($urls);

        return md5(implode('|', $urls));
    }

    public function handle(IndexNow $indexNow): void
    {
        $indexNow->submit($this->urls);
    }
}
