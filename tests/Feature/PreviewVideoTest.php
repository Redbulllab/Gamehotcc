<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\GameVersion;
use App\Models\User;
use App\Services\Games\GameManifestReader;
use App\Services\Media\PreviewVideoStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Video xem trước khi rê chuột: từ wg-game.json (thêm game / phiên bản mới) hoặc tải tay trong quản trị */
class PreviewVideoTest extends TestCase
{
    use RefreshDatabase;

    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('games');
        Storage::fake('local');
        Storage::fake('public');
        Category::create(['slug' => 'action', 'name' => ['vi' => 'Hành động', 'en' => 'Action'], 'sort_order' => 1]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    /** MP4 tối thiểu: chỉ cần chữ ký "ftyp" ở byte 4 (đủ cho kiểm tra định dạng) */
    private function mp4(string $tag = 'a'): string
    {
        return "\x00\x00\x00\x18ftypisom\x00\x00\x02\x00isomiso2".str_repeat($tag, 64);
    }

    private function zip(array $manifest, array $files): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'wgp').'.zip';
        $this->tempFiles[] = $path;
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('index.html', '<h1>game</h1>');
        $zip->addFromString(GameManifestReader::FILE, json_encode($manifest, JSON_UNESCAPED_UNICODE));
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return new UploadedFile($path, 'game.zip', 'application/zip', null, true);
    }

    private function manifest(array $extra = []): array
    {
        return ['slug' => 'xe-tang', 'version' => '0.1.0', 'name' => ['vi' => 'Xe Tăng', 'en' => 'Tank'], 'categories' => ['action']] + $extra;
    }

    public function test_import_from_zip_stores_preview_video(): void
    {
        $admin = User::factory()->admin()->create();
        $res = $this->actingAs($admin)->post(route('admin.games.import.store'), [
            'package' => $this->zip($this->manifest(['preview_video' => 'preview.mp4']), ['preview.mp4' => $this->mp4()]),
        ]);
        $token = explode('import=', $res->headers->get('Location'))[1];

        // Form hiện video để xem trước + ô tick
        $this->get($res->headers->get('Location'))->assertOk()->assertSee('import_preview_video', false);

        $action = Category::where('slug', 'action')->value('id');
        $this->post(route('admin.games.store'), [
            'import_token' => $token, 'name_vi' => 'Xe Tăng', 'slug' => 'xe-tang',
            'categories' => [$action], 'primary_category' => $action, 'status' => 'draft', 'orientation' => 'landscape',
            'aspect_width' => 16, 'aspect_height' => 9, 'score_sort' => 'desc', 'score_format' => 'number', 'score_min_seconds' => 5,
            'import_preview_video' => 1,
        ])->assertRedirect();

        $game = Game::where('slug', 'xe-tang')->firstOrFail();
        $this->assertNotNull($game->preview_video_path);
        $this->assertStringEndsWith('.mp4', $game->preview_video_path);
        Storage::disk('public')->assertExists($game->preview_video_path);
    }

    public function test_fake_video_in_zip_is_rejected_with_warning(): void
    {
        $warnings = [];
        $dir = storage_path('framework/testing/wgp-'.uniqid());
        $zip = $this->zip($this->manifest(['preview_video' => 'preview.webm']), ['preview.webm' => 'not a video']);
        $result = app(GameManifestReader::class)->read($zip->getRealPath(), $dir);
        // Đuôi đúng nên được chép ra, nhưng PreviewVideoStore kiểm tra chữ ký file thật
        $this->assertNotNull($result['preview_video']);
        $game = Game::factory()->create();
        $this->assertFalse(app(PreviewVideoStore::class)->store($game, $result['preview_video']));
        $this->assertNull($game->fresh()->preview_video_path);
        File::deleteDirectory($dir);

        // Đuôi lạ => cảnh báo
        $m = app(GameManifestReader::class)->read($this->zip($this->manifest(['preview_video' => 'clip.gif']), ['clip.gif' => 'GIF89a'])->getRealPath(), $dir);
        $this->assertNull($m['preview_video']);
        $this->assertTrue(collect($m['warnings'])->contains(fn ($w) => str_contains($w, 'clip.gif')));
        File::deleteDirectory($dir);
    }

    public function test_new_version_updates_preview_only_when_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->create();
        $upload = fn (string $tag) => $this->actingAs($admin)->post(route('admin.games.versions.store', $game->id), [
            'package' => $this->zip($this->manifest(['preview_video' => 'preview.mp4']), ['preview.mp4' => $this->mp4($tag)]),
        ]);

        $upload('a')->assertSessionHas('success', fn ($m) => str_contains($m, 'video xem trước'));
        $first = $game->fresh()->preview_video_path;
        Storage::disk('public')->assertExists($first);

        // Cùng video => giữ nguyên, không báo
        $upload('a')->assertSessionHas('success', fn ($m) => ! str_contains($m, 'video xem trước'));
        $this->assertSame($first, $game->fresh()->preview_video_path);

        // Video mới => thay, xoá file cũ
        $upload('b')->assertSessionHas('success', fn ($m) => str_contains($m, 'video xem trước'));
        $second = $game->fresh()->preview_video_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_admin_can_upload_and_remove_preview_and_card_renders_it(): void
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->create();
        $path = tempnam(sys_get_temp_dir(), 'wgv');
        $this->tempFiles[] = $path;
        file_put_contents($path, $this->mp4());

        $base = [
            'name_vi' => $game->getTranslation('name', 'vi'), 'slug' => $game->slug,
            'categories' => [Category::value('id')], 'primary_category' => Category::value('id'),
            'status' => 'draft', 'orientation' => 'landscape', 'aspect_width' => 16, 'aspect_height' => 9,
            'score_sort' => 'desc', 'score_format' => 'number', 'score_min_seconds' => 5,
        ];
        $this->actingAs($admin)->put(route('admin.games.update', $game), $base + [
            'preview_video' => new UploadedFile($path, 'preview.mp4', 'video/mp4', null, true),
        ])->assertSessionHasNoErrors();
        $stored = $game->fresh()->preview_video_path;
        $this->assertNotNull($stored);

        // Thẻ game có video (chỉ tải khi rê chuột: data-preview-src + preload="none")
        $html = view('components.game-card', ['game' => $game->fresh()])->render();
        $this->assertStringContainsString('data-preview-src="'.Storage::disk('public')->url($stored).'"', $html);
        $this->assertStringContainsString('preload="none"', $html);

        $this->put(route('admin.games.update', $game), $base + ['remove_preview_video' => 1])->assertSessionHasNoErrors();
        $this->assertNull($game->fresh()->preview_video_path);
        Storage::disk('public')->assertMissing($stored);
    }

    public function test_popular_grid_games_have_hover_preview(): void
    {
        foreach (['main', 'side'] as $i => $name) {
            $game = Game::factory()->published()->create([
                'is_featured' => true, 'preview_video_path' => "previews/$name.mp4", 'published_at' => now()->subDays(2 - $i),
            ]);
            $v = GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready']);
            $game->forceFill(['current_version_id' => $v->id])->save();
        }

        $html = $this->get('/')->assertOk()->getContent();
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $grid = $xpath->query('//section[.//h2/span[text()="'.__('Đang được chơi nhiều').'"]]')->item(0);
        $this->assertNotNull($grid, 'Không thấy lưới game đang được chơi nhiều');
        foreach (['main', 'side'] as $name) {
            $src = Storage::disk('public')->url("previews/$name.mp4");
            $this->assertSame(1, $xpath->query('.//*[@data-preview-src="'.$src.'"]', $grid)->length);
        }
    }
}
