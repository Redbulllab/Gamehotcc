<?php

namespace App\Console\Commands;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Services\Games\GameVersionManager;
use App\Services\Games\InvalidGamePackageException;
use Illuminate\Console\Command;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

/**
 * Nhập một phiên bản game từ file ZIP hoặc thư mục build.
 *
 *   php artisan game:import ran-san-moi sample-games/ran-san-moi --label=1.0.0 --activate --publish
 */
class ImportGame extends Command
{
    protected $signature = 'game:import
        {slug : Slug của game đã tồn tại}
        {source : File .zip hoặc thư mục chứa index.html}
        {--label= : Nhãn phiên bản, ví dụ 1.2.0}
        {--changelog= : Ghi chú thay đổi}
        {--activate : Kích hoạt ngay khi xử lý xong}
        {--publish : Chuyển game sang trạng thái Đã xuất bản}';

    protected $description = 'Nhập phiên bản game từ ZIP hoặc thư mục (xử lý đồng bộ, không cần queue worker)';

    public function handle(GameVersionManager $manager): int
    {
        $game = Game::where('slug', $this->argument('slug'))->first();
        if (! $game) {
            $this->error('Không tìm thấy game: '.$this->argument('slug'));

            return self::FAILURE;
        }

        $source = $this->argument('source');
        $tempZip = null;

        if (is_dir($source)) {
            $tempZip = $this->zipDirectory($source);
            $source = $tempZip;
        } elseif (! is_file($source)) {
            $this->error("Không tìm thấy: {$source}");

            return self::FAILURE;
        }

        try {
            $version = $manager->createFromZip(
                $game, $source, null, $this->option('label'), $this->option('changelog'), sync: true
            );
        } catch (InvalidGamePackageException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            if ($tempZip) {
                @unlink($tempZip);
            }
        }

        if (! $version->isReady()) {
            $this->error("Phiên bản #{$version->version_number} lỗi:".PHP_EOL.$version->error_message);

            return self::FAILURE;
        }

        $this->info("✔ Phiên bản #{$version->version_number}: {$version->file_count} file, ".number_format($version->size_bytes / 1024, 1).' KB');

        if ($this->option('activate')) {
            $manager->activate($version);
            $this->info('✔ Đã kích hoạt');
        }

        if ($this->option('publish') && $game->refresh()->current_version_id) {
            $game->forceFill(['status' => GameStatus::Published, 'published_at' => $game->published_at ?? now()])->save();
            $this->info('✔ Đã xuất bản');
        }

        $this->line('URL: '.$version->entryUrl());

        return self::SUCCESS;
    }

    private function zipDirectory(string $dir): string
    {
        $dir = realpath($dir);
        $zipPath = tempnam(sys_get_temp_dir(), 'wg').'.zip';

        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->isFile()) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
                $zip->addFile($file->getPathname(), $relative);
            }
        }
        $zip->close();

        return $zipPath;
    }
}
