<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Enums\VersionStatus;
use App\Models\Category;
use App\Models\Game;
use App\Models\Tag;
use App\Models\User;
use App\Services\Games\GameManifestReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** "Thêm game từ ZIP": wg-game.json tự điền form, tạo game + thành tích + tag + ảnh + phiên bản */
class GameImportTest extends TestCase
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
        Category::create(['slug' => 'arcade', 'name' => ['vi' => 'Arcade', 'en' => 'Arcade'], 'sort_order' => 2]);
        Tag::create(['slug' => 'touch', 'name' => ['vi' => 'Cảm ứng', 'en' => 'Touch']]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function manifest(array $override = []): array
    {
        return array_replace_recursive([
            'slug' => 'dem-zombie',
            'version' => '0.1.0',
            'name' => ['vi' => 'Đêm Zombie', 'en' => 'Zombie Night'],
            'description' => ['vi' => 'Bắn zombie', 'en' => 'Shoot zombies'],
            'short_description' => ['vi' => 'Mô tả SEO'],
            'instructions' => ['vi' => ['WASD: di chuyển', 'Chuột: bắn']],
            'categories' => ['action', 'arcade', 'khong-ton-tai'],
            'primary_category' => 'action',
            'tags' => ['touch', 'zombie', ['slug' => 'top-down', 'name' => ['vi' => 'Góc nhìn trên', 'en' => 'Top-down']]],
            'aspect' => '16:9',
            'leaderboard' => ['sort' => 'desc', 'max_per_second' => 150, 'min_seconds' => 20],
            'achievements' => [
                ['key' => 'first_blood', 'name' => ['vi' => 'Giọt máu đầu tiên', 'en' => 'First Blood'], 'xp' => 10],
                ['key' => 'boss_kill', 'name' => ['vi' => 'Diệt trùm'], 'description' => ['vi' => 'Hạ boss'], 'xp' => 50],
                ['key' => 'Bad Key!', 'name' => 'x'],
            ],
            'thumbnail' => 'cover.png',
            'screenshots' => ['shot-1.png'],
        ], $override);
    }

    private function png(): string
    {
        $img = imagecreatetruecolor(64, 48);
        imagefill($img, 0, 0, imagecolorallocate($img, 40, 160, 60));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    private function zip(?array $manifest, array $extra = []): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'wgi').'.zip';
        $this->tempFiles[] = $path;
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('index.html', '<h1>game</h1>');
        $zip->addFromString('assets/app.js', 'console.log(1)');
        if ($manifest !== null) {
            $zip->addFromString(GameManifestReader::FILE, json_encode($manifest, JSON_UNESCAPED_UNICODE));
            $zip->addFromString('cover.png', $this->png());
            $zip->addFromString('shot-1.png', $this->png());
        }
        foreach ($extra as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return new UploadedFile($path, 'dem-zombie-v0.1.0.zip', 'application/zip', null, true);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_reader_normalizes_manifest(): void
    {
        $warnings = [];
        $m = app(GameManifestReader::class)->normalize($this->manifest(), $warnings);

        $this->assertSame('dem-zombie', $m['slug']);
        $this->assertSame("WASD: di chuyển\nChuột: bắn", $m['instructions']['vi']);
        $this->assertSame('Mô tả SEO', $m['meta_description']['vi']);
        $this->assertSame([16, 9], [$m['aspect_width'], $m['aspect_height']]);
        $this->assertSame('landscape', $m['orientation']);
        $this->assertSame(150, $m['leaderboard']['max_per_second']);
        $this->assertSame(['first_blood', 'boss_kill'], array_column($m['achievements'], 'key'));
        $this->assertSame('Góc nhìn trên', $m['tags'][2]['vi']);
        // Key sai bị bỏ qua + có cảnh báo
        $this->assertCount(1, array_filter($warnings, fn ($w) => str_contains($w, 'thành tích #3')));
    }

    public function test_upload_prefills_form_then_store_creates_everything(): void
    {
        $admin = $this->admin();

        $res = $this->actingAs($admin)->post(route('admin.games.import.store'), ['package' => $this->zip($this->manifest())]);
        $res->assertRedirect();
        $createUrl = $res->headers->get('Location');
        $this->assertStringContainsString('import=', $createUrl);
        $token = explode('import=', $createUrl)[1];

        // Form đã điền sẵn + cảnh báo danh mục lạ + tag mới + thành tích
        $this->get($createUrl)->assertOk()
            ->assertSee('value="Đêm Zombie"', false)
            ->assertSee('value="dem-zombie"', false)
            ->assertSee('value="150"', false)
            ->assertSee('khong-ton-tai')
            ->assertSee('first_blood')
            ->assertSee('Góc nhìn trên')
            ->assertSee('Tạo game + phiên bản đầu tiên');

        $action = Category::where('slug', 'action')->value('id');
        $arcade = Category::where('slug', 'arcade')->value('id');
        $touch = Tag::where('slug', 'touch')->value('id');

        $this->post(route('admin.games.store'), [
            'import_token' => $token,
            'name_vi' => 'Đêm Zombie', 'name_en' => 'Zombie Night', 'slug' => 'dem-zombie',
            'description_vi' => 'Bắn zombie',
            'categories' => [$action, $arcade], 'primary_category' => $action, 'tags' => [$touch],
            'status' => 'draft', 'orientation' => 'landscape', 'aspect_width' => 16, 'aspect_height' => 9,
            'is_mobile_friendly' => 1, 'leaderboard_enabled' => 1, 'score_sort' => 'desc', 'score_format' => 'number',
            'score_min_seconds' => 20, 'score_max_per_second' => 150,
            'import_achievements' => 1, 'import_new_tags' => ['zombie', 'top-down'],
            'import_thumbnail' => 1, 'import_screenshots' => 1, 'publish_when_ready' => 1,
        ])->assertRedirect();

        $game = Game::where('slug', 'dem-zombie')->firstOrFail();
        // Queue sync trong test => đã xử lý + kích hoạt + xuất bản
        $this->assertSame(GameStatus::Published, $game->status);
        $this->assertNotNull($game->current_version_id);
        $this->assertSame(VersionStatus::Ready, $game->currentVersion->status);
        $this->assertSame('0.1.0', $game->currentVersion->label);
        Storage::disk('games')->assertExists($game->currentVersion->path.'/index.html');
        $this->assertEqualsCanonicalizing(['first_blood', 'boss_kill'], $game->achievements()->pluck('key')->all());
        $this->assertSame(50, $game->achievements()->where('key', 'boss_kill')->value('xp_reward'));
        $this->assertEqualsCanonicalizing(['touch', 'zombie', 'top-down'], $game->tags()->pluck('slug')->all());
        $this->assertNotNull($game->thumbnail_path);
        Storage::disk('public')->assertExists($game->thumbnail_path);
        $this->assertSame(1, $game->screenshots()->count());
        // Dọn file tạm + session
        $this->assertSame([], Storage::disk('local')->allFiles('game-imports'));
        $this->assertNull(session("game_import.{$token}"));
    }

    public function test_unchecked_options_are_respected(): void
    {
        $admin = $this->admin();
        $res = $this->actingAs($admin)->post(route('admin.games.import.store'), ['package' => $this->zip($this->manifest())]);
        $token = explode('import=', $res->headers->get('Location'))[1];
        $action = Category::where('slug', 'action')->value('id');

        $this->post(route('admin.games.store'), [
            'import_token' => $token, 'name_vi' => 'Đêm Zombie', 'slug' => 'dem-zombie',
            'categories' => [$action], 'primary_category' => $action, 'status' => 'draft', 'orientation' => 'landscape',
            'aspect_width' => 16, 'aspect_height' => 9, 'score_sort' => 'desc', 'score_format' => 'number', 'score_min_seconds' => 20,
            'import_thumbnail' => 0, 'import_screenshots' => 0, // không tick, không xuất bản, không tạo thành tích
        ])->assertRedirect();

        $game = Game::where('slug', 'dem-zombie')->firstOrFail();
        $this->assertSame(GameStatus::Draft, $game->status);
        $this->assertNotNull($game->current_version_id); // vẫn tự kích hoạt
        $this->assertSame(0, $game->achievements()->count());
        $this->assertNull($game->thumbnail_path);
        $this->assertSame(0, $game->screenshots()->count());
        $this->assertSame(0, Tag::where('slug', 'zombie')->count());
    }

    public function test_zip_without_manifest_or_with_bad_json_is_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->from(route('admin.games.import'))
            ->post(route('admin.games.import.store'), ['package' => $this->zip(null)])
            ->assertRedirect(route('admin.games.import'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'wg-game.json'));

        $this->from(route('admin.games.import'))
            ->post(route('admin.games.import.store'), ['package' => $this->zip(null, [GameManifestReader::FILE => '{ hỏng'])])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'không phải JSON hợp lệ'));

        $this->assertSame([], Storage::disk('local')->allFiles('game-imports'));
    }

    public function test_new_version_upload_adds_only_new_achievements(): void
    {
        $admin = $this->admin();
        $game = Game::factory()->create();
        $game->achievements()->create(['key' => 'first_blood', 'name' => ['vi' => 'Tên cũ'], 'xp_reward' => 5]);

        $this->actingAs($admin)
            ->post(route('admin.games.versions.store', $game->id), ['package' => $this->zip($this->manifest())])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'boss_kill') && ! str_contains($m, 'first_blood'));

        $this->assertSame('Tên cũ', $game->achievements()->where('key', 'first_blood')->first()->getTranslation('name', 'vi'));
        $this->assertSame(2, $game->achievements()->count());
    }

    public function test_new_version_upload_without_sync_keeps_game_info(): void
    {
        $game = Game::factory()->create(['name' => ['vi' => 'Tên cũ'], 'aspect_width' => 4, 'aspect_height' => 3]);

        $this->actingAs($this->admin())
            ->post(route('admin.games.versions.store', $game->id), ['package' => $this->zip($this->manifest())]);

        $game->refresh();
        $this->assertSame('Tên cũ', $game->getTranslation('name', 'vi'));
        $this->assertSame([4, 3], [$game->aspect_width, $game->aspect_height]);
        $this->assertNull($game->thumbnail_path);
        // Bỏ trống nhãn => lấy "version" trong wg-game.json
        $this->assertSame('0.1.0', $game->versions()->first()->label);
    }

    public function test_new_version_upload_with_sync_updates_game_info(): void
    {
        $game = Game::factory()->create([
            'slug' => 'giu-slug', 'name' => ['vi' => 'Tên cũ', 'en' => 'Old name'],
            'aspect_width' => 4, 'aspect_height' => 3, 'is_mobile_friendly' => false, 'score_sort' => 'asc',
        ]);
        $game->achievements()->create(['key' => 'first_blood', 'name' => ['vi' => 'Tên cũ'], 'xp_reward' => 5, 'is_secret' => true]);
        $game->tags()->attach(Tag::create(['slug' => 'cu', 'name' => ['vi' => 'Cũ']]));
        $manifest = $this->manifest(['name' => ['en' => null]]); // chỉ có tiếng Việt => giữ tên tiếng Anh cũ

        $this->actingAs($this->admin())
            ->post(route('admin.games.versions.store', $game->id), ['package' => $this->zip($manifest), 'sync_info' => '1'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Đã cập nhật thông tin game') && str_contains($m, 'ảnh bìa'));

        $game->refresh();
        $this->assertSame('giu-slug', $game->slug);
        $this->assertSame('Đêm Zombie', $game->getTranslation('name', 'vi'));
        $this->assertSame('Old name', $game->getTranslation('name', 'en'));
        $this->assertSame('Bắn zombie', $game->getTranslation('description', 'vi'));
        $this->assertSame([16, 9], [$game->aspect_width, $game->aspect_height]);
        $this->assertFalse($game->is_mobile_friendly, 'File không khai báo "mobile" => giữ nguyên');
        $this->assertSame('desc', $game->score_sort->value);
        $this->assertSame(150, $game->score_max_per_second);
        $this->assertEqualsCanonicalizing(['action', 'arcade'], $game->categories()->pluck('slug')->all());
        $this->assertSame('action', $game->primaryCategory()->slug);
        $this->assertEqualsCanonicalizing(['touch', 'zombie', 'top-down'], $game->tags()->pluck('slug')->all());
        $this->assertNotNull($game->thumbnail_path);
        Storage::disk('public')->assertExists($game->thumbnail_path);
        $this->assertSame(1, $game->screenshots()->count());

        $first = $game->achievements()->where('key', 'first_blood')->first();
        $this->assertSame('Giọt máu đầu tiên', $first->getTranslation('name', 'vi'));
        $this->assertSame(10, $first->xp_reward);
        $this->assertTrue($first->is_secret, 'File không khai báo "secret" => giữ nguyên');
        $this->assertSame(2, $game->achievements()->count());
    }

    public function test_duplicate_zip_with_sync_changes_nothing(): void
    {
        $game = Game::factory()->create(['name' => ['vi' => 'Tên cũ']]);
        $admin = $this->admin();
        $zip = $this->zip($this->manifest());
        $this->actingAs($admin)->post(route('admin.games.versions.store', $game->id), ['package' => $zip]);

        $this->actingAs($admin)
            ->post(route('admin.games.versions.store', $game->id), ['package' => $zip, 'sync_info' => '1'])
            ->assertSessionHas('error');
        $this->assertSame('Tên cũ', $game->refresh()->getTranslation('name', 'vi'));
    }

    public function test_import_pages_require_admin(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.games.import'))->assertForbidden();
    }
}
