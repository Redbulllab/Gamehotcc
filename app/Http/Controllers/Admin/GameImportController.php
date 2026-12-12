<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\Games\GameManifestReader;
use App\Services\Games\InvalidGamePackageException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * "Thêm game từ ZIP": tải ZIP có wg-game.json -> đọc thông tin -> mở form Thêm game đã điền sẵn.
 * Admin xem lại rồi bấm Tạo game (GameController::store dùng lại ZIP này làm phiên bản đầu tiên).
 *
 * ZIP + ảnh tạm nằm ở storage/app/private/game-imports/{token}/, thông tin trong session.
 */
class GameImportController extends Controller
{
    public const DISK = 'local';

    public const DIR = 'game-imports';

    public function __construct(private readonly GameManifestReader $reader) {}

    public function create(): View
    {
        return view('admin.games.import');
    }

    public function store(Request $request): RedirectResponse
    {
        $maxKb = config('worldgame.games.upload.max_mb') * 1024;
        $request->validate([
            'package' => ['required', 'file', 'mimes:zip', "max:{$maxKb}"],
        ], [
            'package.mimes' => 'File phải là ZIP.',
            'package.max' => 'File vượt quá '.config('worldgame.games.upload.max_mb').' MB.',
        ]);

        $this->purgeOld();
        $token = Str::lower((string) Str::ulid());
        $dir = self::DIR."/{$token}";
        $disk = Storage::disk(self::DISK);
        $disk->putFileAs($dir, $request->file('package'), 'package.zip');

        try {
            $result = $this->reader->read($disk->path("{$dir}/package.zip"), $disk->path("{$dir}/images"));
        } catch (InvalidGamePackageException $e) {
            $disk->deleteDirectory($dir);

            return back()->with('error', $e->getMessage());
        }

        if ($result === null) {
            $disk->deleteDirectory($dir);

            return back()->with('error', 'ZIP chưa có file '.GameManifestReader::FILE.' ở gốc (cạnh index.html). Xem hướng dẫn bên dưới, hoặc dùng "Thêm game" để nhập tay.');
        }

        $manifest = $result['manifest'];
        $warnings = $result['warnings'];
        if ($manifest['slug'] && Game::withTrashed()->where('slug', $manifest['slug'])->exists()) {
            $warnings[] = "Slug \"{$manifest['slug']}\" đã có game khác dùng – hãy đổi slug, hoặc tải ZIP này lên trang Phiên bản của game đó.";
        } elseif ($manifest['slug'] && ($moved = Game::whereKey(DB::table('game_slug_redirects')->where('old_slug', $manifest['slug'])->value('game_id'))->value('slug'))) {
            $warnings[] = "Slug \"{$manifest['slug']}\" là slug cũ của game \"{$moved}\" – nếu đây là bản mới của game đó, hãy tải ZIP lên trang Phiên bản của game \"{$moved}\".";
        }

        $relative = fn (?string $abs) => $abs ? $dir.'/images/'.basename($abs) : null;
        $request->session()->put("game_import.{$token}", [
            'dir' => $dir,
            'zip' => "{$dir}/package.zip",
            'file_name' => $request->file('package')->getClientOriginalName(),
            'manifest' => $manifest,
            'warnings' => $warnings,
            'thumbnail' => $relative($result['thumbnail']),
            'screenshots' => array_map($relative, $result['screenshots']),
            'preview_video' => $relative($result['preview_video']),
        ]);

        return redirect()->route('admin.games.create', ['import' => $token]);
    }

    /** Ảnh tạm trong ZIP để xem trước trên form */
    public function image(Request $request, string $token, string $file)
    {
        $import = $request->session()->get("game_import.{$token}");
        abort_unless($import && preg_match('/^[a-z0-9-]+\.(png|jpe?g|webp|mp4|webm)$/', $file), 404);
        $path = "{$import['dir']}/images/{$file}";
        abort_unless(Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->response($path, null, ['Cache-Control' => 'private, max-age=600']);
    }

    /** Dọn các lần import bỏ dở quá 1 ngày */
    private function purgeOld(): void
    {
        $disk = Storage::disk(self::DISK);
        foreach ($disk->directories(self::DIR) as $dir) {
            $zip = "{$dir}/package.zip";
            if (! $disk->exists($zip) || $disk->lastModified($zip) < now()->subDay()->getTimestamp()) {
                $disk->deleteDirectory($dir);
            }
        }
    }
}
