<?php

namespace App\Services\Games;

use App\Models\Category;
use App\Models\Game;
use App\Models\Tag;
use App\Services\Media\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Cập nhật thông tin game theo wg-game.json khi tải phiên bản mới (admin tick "Cập nhật thông tin game").
 *
 * Chỉ ghi đè những gì file khai báo: chuỗi đa ngôn ngữ chỉ thay ngôn ngữ có nội dung, khóa không có trong file
 * (aspect, mobile, leaderboard.*...) giữ nguyên. Không đổi slug (giữ URL/SEO) và trạng thái xuất bản.
 * Thành tích: sửa thành tích đã có theo key (thành tích mới do controller thêm), không xóa thành tích cũ.
 */
class GameManifestSync
{
    public function __construct(private readonly ImageProcessor $images) {}

    /**
     * @param  array{manifest: array<string,mixed>, thumbnail: ?string, screenshots: list<string>}  $result  kết quả GameManifestReader::read()
     * @return list<string> tên các mục đã cập nhật (để báo admin)
     */
    public function apply(Game $game, array $result): array
    {
        $m = $result['manifest'];
        $has = fn (string $key) => in_array($key, $m['present'] ?? [], true);
        $changed = [];

        DB::transaction(function () use ($game, $m, $has, &$changed) {
            $labels = ['name' => 'tên', 'description' => 'mô tả', 'instructions' => 'hướng dẫn',
                'meta_title' => 'tiêu đề SEO', 'meta_description' => 'mô tả SEO'];
            foreach ($labels as $field => $label) {
                foreach (array_filter($m[$field] ?? [], 'filled') as $locale => $text) {
                    if ($game->getTranslation($field, $locale, false) !== $text) {
                        $game->setTranslation($field, $locale, $text);
                        $changed[$label] = $label;
                    }
                }
            }

            $attrs = [];
            if ($has('aspect')) {
                $attrs += ['aspect_width' => $m['aspect_width'], 'aspect_height' => $m['aspect_height']];
            }
            if ($has('orientation') || $has('aspect')) {
                $attrs['orientation'] = $m['orientation'];
            }
            if ($has('mobile')) {
                $attrs['is_mobile_friendly'] = $m['mobile'];
            }
            if ($has('video_url')) {
                $attrs['video_url'] = $m['video_url'];
            }
            $lb = ['enabled' => 'leaderboard_enabled', 'sort' => 'score_sort', 'format' => 'score_format',
                'max' => 'score_max', 'max_per_second' => 'score_max_per_second', 'min_seconds' => 'score_min_seconds'];
            foreach ($lb as $key => $column) {
                if ($has("leaderboard.{$key}")) {
                    $attrs[$column] = $m['leaderboard'][$key];
                }
            }
            $game->fill($attrs);
            $dirty = array_keys($game->getDirty());
            $groups = ['khung chơi' => ['aspect_width', 'aspect_height', 'orientation'], 'chơi trên điện thoại' => ['is_mobile_friendly'],
                'video YouTube' => ['video_url'], 'bảng xếp hạng' => array_values($lb)];
            foreach ($groups as $label => $columns) {
                if (array_intersect($columns, $dirty)) {
                    $changed[$label] = $label;
                }
            }
            $game->save();

            if ($has('categories') && $this->syncCategories($game, $m)) {
                $changed['danh mục'] = 'danh mục';
            }
            if ($has('tags') && $this->syncTags($game, $m['tags'])) {
                $changed['tag'] = 'tag';
            }
            if ($this->updateAchievements($game, $m['achievements'])) {
                $changed['thành tích'] = 'thành tích';
            }
            $game->touch(); // làm mới search_text & cache danh mục
        });

        // Ảnh xử lý ngoài transaction (ghi file)
        if ($result['thumbnail'] ?? null) {
            $old = $game->thumbnail_path;
            $game->forceFill(['thumbnail_path' => $this->images->cover($this->asUpload($result['thumbnail']), "games/{$game->id}", 640, 480)])->save();
            $this->images->delete($old);
            $changed['ảnh bìa'] = 'ảnh bìa';
        }
        if ($result['screenshots'] ?? []) {
            foreach ($game->screenshots as $shot) {
                $this->images->delete($shot->path);
                $shot->delete();
            }
            foreach ($result['screenshots'] as $i => $file) {
                $game->screenshots()->create([
                    'path' => $this->images->fit($this->asUpload($file), "games/{$game->id}/screens", 1280, 1280),
                    'sort_order' => $i + 1,
                ]);
            }
            $changed['ảnh chụp'] = 'ảnh chụp';
        }

        return array_values($changed);
    }

    /** Thay danh mục nếu file có ít nhất 1 danh mục hợp lệ (không để game mất hết danh mục) */
    private function syncCategories(Game $game, array $m): bool
    {
        $ids = Category::whereIn('slug', $m['categories'])->pluck('id', 'slug');
        if ($ids->isEmpty()) {
            return false;
        }
        $primary = $ids->get((string) $m['primary_category']) ?? $ids->first();
        $before = $game->categories()->get()->mapWithKeys(fn ($c) => [$c->id => (bool) $c->pivot->is_primary])->sortKeys()->all();
        $after = $ids->mapWithKeys(fn ($id) => [$id => $id === $primary])->sortKeys()->all();
        $game->categories()->sync(array_map(fn ($isPrimary) => ['is_primary' => $isPrimary], $after));

        return $before != $after;
    }

    /** Thay tag theo file; tag chưa có trên hệ thống được tạo mới */
    private function syncTags(Game $game, array $tags): bool
    {
        $ids = [];
        foreach ($tags as $t) {
            $ids[] = Tag::firstOrCreate(['slug' => $t['slug']], ['name' => array_filter(['vi' => $t['vi'], 'en' => $t['en']])])->id;
        }
        $result = $game->tags()->sync($ids);

        return (bool) array_filter($result);
    }

    private function updateAchievements(Game $game, array $achievements): bool
    {
        $changed = false;
        $existing = $game->achievements()->get()->keyBy('key');
        foreach ($achievements as $a) {
            if (! $achievement = $existing->get($a['key'])) {
                continue;
            }
            // Chỉ sửa mục được khai báo (normalize điền mặc định: tên = key, xp = 10...)
            $has = fn (string $k) => in_array($k, $a['present'] ?? [], true);
            foreach ($has('name') ? array_filter($a['name'], 'filled') : [] as $locale => $text) {
                $achievement->setTranslation('name', $locale, $text);
            }
            foreach (array_filter($a['description'] ?? [], 'filled') as $locale => $text) {
                $achievement->setTranslation('description', $locale, $text);
            }
            if ($has('xp')) {
                $achievement->xp_reward = $a['xp'];
            }
            if ($has('secret')) {
                $achievement->is_secret = $a['secret'];
            }
            if ($achievement->isDirty()) {
                $achievement->save();
                $changed = true;
            }
        }

        return $changed;
    }

    private function asUpload(string $path): UploadedFile
    {
        return new UploadedFile($path, basename($path), null, null, true);
    }
}
