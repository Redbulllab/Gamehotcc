<?php

namespace Tests\Feature;

use App\Enums\VersionStatus;
use App\Models\Game;
use App\Models\GameVersion;
use App\Models\User;
use App\Services\Games\InvalidGamePackageException;
use App\Services\Games\ZipInspector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

class GameUploadTest extends TestCase
{
    use RefreshDatabase;

    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('games');
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    /** @param array<string,string> $files */
    private function makeZip(array $files, ?callable $tweak = null): string
    {
        $path = tempnam(sys_get_temp_dir(), 'wgt').'.zip';
        $this->tempFiles[] = $path;
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $tweak && $tweak($zip);
        $zip->close();

        return $path;
    }

    private function inspector(): ZipInspector
    {
        return app(ZipInspector::class);
    }

    private function gamesHost(): string
    {
        return rtrim(config('worldgame.games.url'), '/');
    }

    // ---------------- ZipInspector ----------------

    public function test_accepts_zip_with_index_at_root(): void
    {
        $result = $this->inspector()->inspect($this->makeZip(['index.html' => '<h1>x</h1>', 'js/a.js' => '1;']));

        $this->assertSame(2, $result->fileCount());
        $this->assertSame('', $result->stripPrefix);
    }

    public function test_strips_single_wrapping_folder_and_ignores_os_junk(): void
    {
        $result = $this->inspector()->inspect($this->makeZip([
            'my-game/index.html' => 'x', 'my-game/img/a.png' => 'x', '__MACOSX/my-game/._index.html' => 'x', 'my-game/.DS_Store' => 'x',
        ]));

        $this->assertSame('my-game/', $result->stripPrefix);
        $this->assertEqualsCanonicalizing(['index.html', 'img/a.png'], array_values($result->files));
    }

    /** @return array<string, array{0: array<string,string>, 1: string}> */
    public static function badPackages(): array
    {
        return [
            'thiếu index.html' => [['game.html' => 'x'], 'index.html'],
            'path traversal' => [['index.html' => 'x', '../evil.js' => 'x'], 'không hợp lệ'],
            'đường dẫn tuyệt đối' => [['index.html' => 'x', '/etc/passwd.txt' => 'x'], 'không hợp lệ'],
            'file php' => [['index.html' => 'x', 'shell.php' => '<?php'], 'Loại file không được phép'],
            'file .htaccess' => [['index.html' => 'x', '.htaccess' => 'x'], 'Loại file không được phép'],
            'index lồng 2 cấp' => [['a/b/index.html' => 'x'], 'index.html'],
        ];
    }

    #[DataProvider('badPackages')]
    public function test_rejects_bad_packages(array $files, string $expected): void
    {
        $this->expectException(InvalidGamePackageException::class);
        $this->expectExceptionMessage($expected);

        $this->inspector()->inspect($this->makeZip($files));
    }

    public function test_rejects_symlink_entries(): void
    {
        $zip = $this->makeZip(['index.html' => 'x', 'link.js' => '/etc/passwd'], function (ZipArchive $z) {
            $z->setExternalAttributesName('link.js', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        });

        $this->expectExceptionMessage('symlink');
        $this->inspector()->inspect($zip);
    }

    public function test_rejects_zip_bomb_by_uncompressed_size(): void
    {
        config(['worldgame.games.upload.max_uncompressed_mb' => 1]);
        $zip = $this->makeZip(['index.html' => 'x', 'big.bin' => str_repeat("\0", 2 * 1024 * 1024)]);
        $this->assertLessThan(100 * 1024, filesize($zip)); // nén rất nhỏ

        $this->expectExceptionMessage('vượt giới hạn');
        $this->inspector()->inspect($zip);
    }

    public function test_rejects_too_many_files(): void
    {
        config(['worldgame.games.upload.max_files' => 2]);

        $this->expectExceptionMessage('vượt giới hạn');
        $this->inspector()->inspect($this->makeZip(['index.html' => 'x', 'a.js' => 'x', 'b.js' => 'x']));
    }

    // ---------------- Upload qua trang admin ----------------

    private function uploadAs(User $user, Game $game, string $zipPath)
    {
        return $this->actingAs($user)->post(route('admin.games.versions.store', $game->id), [
            'package' => new UploadedFile($zipPath, 'game.zip', 'application/zip', null, true),
            'label' => '1.0.0',
        ], ['Accept' => 'application/json']);
    }

    public function test_admin_upload_extracts_version_and_serves_it_from_games_domain(): void
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->create();

        $this->uploadAs($admin, $game, $this->makeZip([
            'build/index.html' => '<h1>v1</h1>', 'build/js/game.js' => 'console.log(1)', 'build/a.wasm' => "\0asm",
        ]))->assertOk();

        $version = $game->versions()->first();
        $this->assertSame(VersionStatus::Ready, $version->status);
        $this->assertSame(3, $version->file_count);
        Storage::disk('games')->assertExists($version->path.'/index.html');
        Storage::disk('games')->assertExists($version->path.'/js/game.js');
        Storage::disk('local')->assertDirectoryEmpty('game-uploads');

        // Phục vụ file trên tên miền game, kèm header bảo mật
        $res = $this->get($this->gamesHost().'/'.$version->path.'/index.html');
        $res->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('frame-ancestors', $res->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('immutable', $res->headers->get('Cache-Control'));
        $this->assertEmpty($res->headers->getCookies(), 'Tên miền game không được đặt cookie');

        $this->get($this->gamesHost().'/'.$version->path.'/a.wasm')->assertHeader('Content-Type', 'application/wasm');
        $this->get($this->gamesHost().'/'.$version->path.'/')->assertOk(); // thư mục => index.html
    }

    public function test_games_domain_never_exposes_main_site(): void
    {
        $this->get($this->gamesHost().'/')->assertNotFound();
        $this->get($this->gamesHost().'/login')->assertNotFound();
        $this->get($this->gamesHost().'/admin/games')->assertNotFound();
        $this->get($this->gamesHost().'/1/'.str_repeat('a', 26).'/..%2F..%2F.env')->assertNotFound();
    }

    public function test_invalid_zip_marks_version_failed(): void
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->create();

        $this->uploadAs($admin, $game, $this->makeZip(['index.html' => 'x', 'hack.php' => '<?php']))->assertOk();

        $version = $game->versions()->first();
        $this->assertSame(VersionStatus::Failed, $version->status);
        $this->assertStringContainsString('hack.php', $version->error_message);
        Storage::disk('games')->assertMissing($version->path.'/index.html');
    }

    public function test_duplicate_zip_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->create();
        $zip = $this->makeZip(['index.html' => 'same']);

        $this->uploadAs($admin, $game, $zip)->assertOk();
        $this->uploadAs($admin, $game, $zip)->assertStatus(422)->assertJsonPath('errors.package.0', fn ($m) => str_contains($m, 'giống hệt'));
    }

    public function test_non_admin_cannot_upload(): void
    {
        $user = User::factory()->create();
        $game = Game::factory()->create();

        $this->uploadAs($user, $game, $this->makeZip(['index.html' => 'x']))->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('admin.games.index'))->assertRedirect(route('login'));
    }

    // ---------------- Kích hoạt / rollback / xóa ----------------

    public function test_activate_rollback_and_delete_rules(): void
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->create();

        $this->uploadAs($admin, $game, $this->makeZip(['index.html' => 'v1']));
        $this->uploadAs($admin, $game, $this->makeZip(['index.html' => 'v2']));
        [$v2, $v1] = $game->versions()->get()->all(); // sắp xếp giảm dần

        $this->actingAs($admin)->post(route('admin.versions.activate', $v1))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.versions.activate', $v2))->assertRedirect();
        $this->assertSame($v2->id, $game->fresh()->current_version_id);

        // Không xóa được bản đang chạy
        $this->actingAs($admin)->delete(route('admin.versions.destroy', $v2))->assertSessionHas('error');
        $this->assertNotNull(GameVersion::find($v2->id));

        // Rollback về v1
        $this->actingAs($admin)->post(route('admin.games.rollback', $game->id))->assertSessionHas('success');
        $this->assertSame($v1->id, $game->fresh()->current_version_id);

        // Xóa v2 (giờ không còn chạy) => xóa luôn file
        $this->actingAs($admin)->delete(route('admin.versions.destroy', $v2))->assertSessionHas('success');
        Storage::disk('games')->assertMissing($v2->path.'/index.html');

        $this->assertDatabaseHas('admin_logs', ['action' => 'game.version.activate', 'admin_id' => $admin->id]);
    }

    public function test_cannot_publish_without_active_version(): void
    {
        $admin = User::factory()->admin()->create();
        $game = Game::factory()->create();

        $this->actingAs($admin)->patch(route('admin.games.status', $game->id), ['status' => 'published'])
            ->assertSessionHas('error');
        $this->assertSame('draft', $game->fresh()->status->value);
    }

    public function test_cli_import_from_directory(): void
    {
        $game = Game::factory()->create(['slug' => 'ran-san-moi']);

        $this->artisan('game:import', [
            'slug' => 'ran-san-moi', 'source' => base_path('sample-games/ran-san-moi'), '--activate' => true, '--publish' => true,
        ])->assertSuccessful();

        $game->refresh();
        $this->assertNotNull($game->current_version_id);
        $this->assertTrue($game->isPlayable());
        Storage::disk('games')->assertExists($game->currentVersion->path.'/assets/game.js');
    }
}
