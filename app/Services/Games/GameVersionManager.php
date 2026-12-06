<?php

namespace App\Services\Games;

use App\Enums\VersionStatus;
use App\Jobs\ProcessGameVersion;
use App\Models\AdminLog;
use App\Models\Game;
use App\Models\GameVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Vòng đời phiên bản game: tạo từ ZIP -> xử lý (queue) -> kích hoạt / rollback / xóa.
 */
class GameVersionManager
{
    /** Disk nội bộ chứa ZIP chờ xử lý (không public) */
    public const UPLOAD_DISK = 'local';

    public const UPLOAD_DIR = 'game-uploads';

    public function __construct(
        private readonly ZipInspector $inspector,
        private readonly GameStorage $storage,
    ) {}

    /**
     * Nhận ZIP (từ form upload hoặc đường dẫn file khi import CLI), tạo bản ghi
     * phiên bản ở trạng thái processing và đẩy job xử lý vào queue.
     *
     * @throws InvalidGamePackageException khi ZIP trùng với phiên bản đã có
     */
    public function createFromZip(
        Game $game,
        UploadedFile|string $zip,
        ?User $uploader = null,
        ?string $label = null,
        ?string $changelog = null,
        bool $sync = false,
        bool $activateWhenReady = false,
        bool $publishWhenReady = false,
    ): GameVersion {
        $sourcePath = $zip instanceof UploadedFile ? $zip->getRealPath() : $zip;
        $hash = hash_file('sha256', $sourcePath);

        $duplicate = $game->versions()->where('zip_sha256', $hash)->where('status', VersionStatus::Ready)->first();
        if ($duplicate) {
            throw new InvalidGamePackageException("File ZIP này giống hệt phiên bản #{$duplicate->version_number} đã có.");
        }

        $ulid = Str::lower((string) Str::ulid());
        $storedZip = self::UPLOAD_DIR."/{$ulid}.zip";
        Storage::disk(self::UPLOAD_DISK)->putFileAs(self::UPLOAD_DIR, $zip instanceof UploadedFile ? $zip : new \Illuminate\Http\File($sourcePath), "{$ulid}.zip");

        $version = DB::transaction(function () use ($game, $ulid, $hash, $uploader, $label, $changelog) {
            // Khóa dòng game để tính version_number không bị trùng khi upload đồng thời
            Game::whereKey($game->id)->lockForUpdate()->first();
            $next = (int) GameVersion::where('game_id', $game->id)->max('version_number') + 1;

            return GameVersion::create([
                'game_id' => $game->id,
                'version_number' => $next,
                'label' => $label,
                'changelog' => $changelog,
                'status' => VersionStatus::Processing,
                'disk' => $this->storage->diskName(),
                'path' => "{$game->id}/{$ulid}",
                'entry_file' => config('worldgame.games.upload.entry_file'),
                'zip_sha256' => $hash,
                'uploaded_by' => $uploader?->id,
            ]);
        });

        $job = new ProcessGameVersion($version->id, $storedZip, $activateWhenReady, $publishWhenReady);
        if ($sync) {
            dispatch_sync($job);

            return $version->refresh();
        }

        dispatch($job);

        return $version;
    }

    /** Xuất bản game (cần đã có phiên bản đang chạy) */
    public function publish(Game $game): void
    {
        $game->refresh();
        if (! $game->current_version_id) {
            return;
        }
        $game->forceFill([
            'status' => \App\Enums\GameStatus::Published,
            'published_at' => $game->published_at ?? now(),
        ])->save();
    }

    /**
     * Kiểm tra + giải nén. Được gọi từ job (hoặc trực tiếp khi QUEUE_CONNECTION=sync).
     */
    public function process(GameVersion $version, string $storedZip): GameVersion
    {
        $zipPath = Storage::disk(self::UPLOAD_DISK)->path($storedZip);

        try {
            $inspection = $this->inspector->inspect($zipPath);
            $this->storage->extract($zipPath, $inspection, $version->path, $version->disk);

            $version->update([
                'status' => VersionStatus::Ready,
                'entry_file' => $inspection->entryFile,
                'file_count' => $inspection->fileCount(),
                'size_bytes' => $inspection->totalBytes,
                'error_message' => null,
            ]);
        } catch (InvalidGamePackageException $e) {
            $version->update(['status' => VersionStatus::Failed, 'error_message' => $e->getMessage()]);
        } finally {
            Storage::disk(self::UPLOAD_DISK)->delete($storedZip);
        }

        return $version->refresh();
    }

    /** Đặt phiên bản làm bản đang chạy (dùng cho cả kích hoạt bản mới lẫn quay lại bản cũ) */
    public function activate(GameVersion $version, ?User $admin = null): void
    {
        if (! $version->isReady()) {
            throw new InvalidGamePackageException('Chỉ kích hoạt được phiên bản đã xử lý thành công.');
        }

        $game = $version->game;
        $previousId = $game->current_version_id;

        DB::transaction(function () use ($game, $version, $admin, $previousId) {
            $game->forceFill(['current_version_id' => $version->id])->save();
            $version->update(['activated_at' => now()]);

            AdminLog::create([
                'admin_id' => $admin?->id,
                'action' => 'game.version.activate',
                'subject_type' => $version->getMorphClass(),
                'subject_id' => $version->id,
                'meta' => ['game_id' => $game->id, 'from_version_id' => $previousId],
                'ip' => request()?->ip(),
            ]);
        });
    }

    /** Quay lại phiên bản sẵn sàng gần nhất trước bản hiện tại */
    public function rollback(Game $game, ?User $admin = null): ?GameVersion
    {
        $current = $game->currentVersion;
        if (! $current) {
            return null;
        }

        $previous = $game->versions()
            ->where('status', VersionStatus::Ready)
            ->where('version_number', '<', $current->version_number)
            ->first(); // versions() đã sắp xếp giảm dần

        if ($previous) {
            $this->activate($previous, $admin);
        }

        return $previous;
    }

    public function delete(GameVersion $version, ?User $admin = null): void
    {
        if ($version->game->current_version_id === $version->id) {
            throw new InvalidGamePackageException('Không thể xóa phiên bản đang chạy. Hãy kích hoạt phiên bản khác trước.');
        }

        $this->storage->deleteDirectory($version->path, $version->disk);
        $version->delete();

        AdminLog::create([
            'admin_id' => $admin?->id,
            'action' => 'game.version.delete',
            'subject_type' => $version->getMorphClass(),
            'subject_id' => $version->id,
            'meta' => ['game_id' => $version->game_id, 'version_number' => $version->version_number],
            'ip' => request()?->ip(),
        ]);
    }
}
