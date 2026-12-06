<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\Games\GameManifestReader;
use App\Services\Games\GameManifestSync;
use App\Services\Games\GameVersionManager;
use App\Services\Games\InvalidGamePackageException;
use App\Services\Media\PreviewVideoStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class GameVersionController extends Controller
{
    public function __construct(
        private readonly GameVersionManager $manager,
        private readonly GameManifestReader $manifests,
        private readonly PreviewVideoStore $previews,
        private readonly GameManifestSync $sync,
    ) {}

    public function index(Game $game): View
    {
        $game->load(['versions.uploader', 'currentVersion']);

        return view('admin.games.versions', compact('game'));
    }

    public function store(Request $request, Game $game): JsonResponse|RedirectResponse
    {
        $maxKb = config('worldgame.games.upload.max_mb') * 1024;

        $data = $request->validate([
            'package' => ['required', 'file', 'mimes:zip', "max:{$maxKb}"],
            'label' => ['nullable', 'string', 'max:50'],
            'changelog' => ['nullable', 'string', 'max:2000'],
            'sync_info' => ['nullable', 'boolean'],
        ], [
            'package.mimes' => 'File phải là ZIP.',
            'package.max' => 'File vượt quá '.config('worldgame.games.upload.max_mb').' MB.',
        ]);

        // Đọc wg-game.json trước (chưa đổi gì), áp dụng sau khi tạo phiên bản thành công (ZIP trùng => không đổi gì)
        $tmp = storage_path('app/private/version-manifest-'.uniqid());
        try {
            try {
                $result = $this->manifests->read($data['package']->getRealPath(), $tmp);
            } catch (InvalidGamePackageException) {
                $result = null; // job xử lý sẽ báo lỗi ZIP cụ thể
            }
            $manifest = $result['manifest'] ?? null;

            try {
                $version = $this->manager->createFromZip(
                    $game, $data['package'], $request->user(),
                    // Bỏ trống trên form => lấy "version"/"changelog" trong wg-game.json
                    ($data['label'] ?? null) ?: ($manifest['version'] ?? null),
                    ($data['changelog'] ?? null) ?: ($manifest['changelog'] ?? null),
                );
            } catch (InvalidGamePackageException $e) {
                return $request->expectsJson()
                    ? response()->json(['message' => $e->getMessage(), 'errors' => ['package' => [$e->getMessage()]]], 422)
                    : back()->with('error', $e->getMessage());
            }

            $message = "Đã tải lên phiên bản #{$version->version_number}, đang xử lý...";

            // Có video xem trước (preview_video) => cập nhật nếu khác video đang dùng.
            if ($result['preview_video'] ?? null) {
                $before = $game->preview_video_path;
                $this->previews->store($game, $result['preview_video']);
                if ($game->preview_video_path !== $before) {
                    $message .= ' Đã cập nhật video xem trước từ wg-game.json.';
                }
            }

            // Admin tick "Cập nhật thông tin game": tên, mô tả, SEO, ảnh, danh mục, tag, khung chơi, bảng xếp hạng...
            if ($request->boolean('sync_info')) {
                if ($manifest) {
                    $changed = $this->sync->apply($game, $result);
                    $message .= $changed
                        ? ' Đã cập nhật thông tin game từ wg-game.json: '.implode(', ', $changed).'.'
                        : ' Thông tin game đã khớp với wg-game.json, không có gì thay đổi.';
                } else {
                    $message .= ' ZIP không có wg-game.json nên không cập nhật thông tin game.';
                }
            }
        } finally {
            File::deleteDirectory($tmp);
        }

        // wg-game.json có thành tích mới (key chưa có) => tự thêm (thành tích cũ chỉ sửa khi tick cập nhật thông tin).
        if ($manifest) {
            $existing = $game->achievements()->pluck('key')->all();
            $order = (int) $game->achievements()->max('sort_order');
            $added = [];
            foreach ($manifest['achievements'] as $a) {
                if (in_array($a['key'], $existing, true)) {
                    continue;
                }
                $game->achievements()->create([
                    'key' => $a['key'],
                    'name' => array_filter($a['name']),
                    'description' => array_filter($a['description']) ?: null,
                    'xp_reward' => $a['xp'],
                    'is_secret' => $a['secret'],
                    'sort_order' => ++$order,
                ]);
                $added[] = $a['key'];
            }
            if ($added) {
                $message .= ' Đã thêm '.count($added).' thành tích mới từ wg-game.json: '.implode(', ', $added).'.';
            }
        }

        if ($request->expectsJson()) {
            // Trang tải lại sau khi upload bằng axios => giữ thông báo để hiện sau khi tải lại
            $request->session()->flash('success', $message);

            return response()->json(['message' => $message, 'version_id' => $version->id]);
        }

        return back()->with('success', $message);
    }

    /** Admin poll trạng thái xử lý */
    public function status(GameVersion $version): JsonResponse
    {
        return response()->json([
            'status' => $version->status->value,
            'error' => $version->error_message,
        ]);
    }

    public function activate(Request $request, GameVersion $version): RedirectResponse
    {
        try {
            $this->manager->activate($version, $request->user());
        } catch (InvalidGamePackageException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Phiên bản #{$version->version_number} đang chạy.");
    }

    public function rollback(Request $request, Game $game): RedirectResponse
    {
        $previous = $this->manager->rollback($game, $request->user());

        return $previous
            ? back()->with('success', "Đã quay lại phiên bản #{$previous->version_number}.")
            : back()->with('error', 'Không có phiên bản cũ hợp lệ để quay lại.');
    }

    public function destroy(Request $request, GameVersion $version): RedirectResponse
    {
        try {
            $this->manager->delete($version, $request->user());
        } catch (InvalidGamePackageException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Đã xóa phiên bản #{$version->version_number}.");
    }

    /** Chơi thử một phiên bản bất kỳ (kể cả chưa kích hoạt) trong iframe sandbox */
    public function preview(GameVersion $version): View
    {
        abort_unless($version->isReady(), 404);

        return view('admin.games.preview', ['version' => $version->load('game')]);
    }
}
