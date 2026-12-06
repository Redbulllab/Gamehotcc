<?php

namespace App\Jobs;

use App\Enums\VersionStatus;
use App\Models\GameVersion;
use App\Services\Games\GameVersionManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Kiểm tra & giải nén ZIP game ở nền (ZIP lớn có thể mất vài chục giây) */
class ProcessGameVersion implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    /**
     * @param  bool  $activate  xử lý xong thì kích hoạt luôn (tạo game từ ZIP)
     * @param  bool  $publish  kích hoạt xong thì xuất bản game
     */
    public function __construct(
        public readonly int $versionId,
        public readonly string $storedZip,
        public readonly bool $activate = false,
        public readonly bool $publish = false,
    ) {}

    public function handle(GameVersionManager $manager): void
    {
        $version = GameVersion::find($this->versionId);
        if (! $version || $version->status !== VersionStatus::Processing) {
            return;
        }
        $version = $manager->process($version, $this->storedZip);
        if ($this->activate && $version->isReady()) {
            $manager->activate($version, $version->uploader);
            if ($this->publish) {
                $manager->publish($version->game);
            }
        }
    }

    /** Lỗi không lường trước (hết đĩa, mất kết nối S3...) => đánh dấu Failed để admin thấy */
    public function failed(?Throwable $e): void
    {
        GameVersion::whereKey($this->versionId)->update([
            'status' => VersionStatus::Failed,
            'error_message' => 'Lỗi hệ thống khi xử lý: '.($e?->getMessage() ?? 'không rõ'),
        ]);
    }
}
