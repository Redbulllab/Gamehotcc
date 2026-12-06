<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Jobs\SubmitToIndexNow;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\Seo\IndexNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** IndexNow: khoá công khai, gửi URL khi game xuất bản/sửa, lệnh gửi toàn bộ sitemap */
class IndexNowTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'abcdef0123456789abcdef0123456789';

    private function playable(array $attrs = []): Game
    {
        $game = Game::factory()->published()->create($attrs);
        $v = GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready']);
        $game->forceFill(['current_version_id' => $v->id])->saveQuietly();

        return $game->fresh();
    }

    public function test_key_file_is_served_only_for_the_configured_key(): void
    {
        $this->get('/'.self::KEY.'.txt')->assertNotFound();

        config(['worldgame.indexnow.key' => self::KEY]);
        $this->get('/'.self::KEY.'.txt')->assertOk()->assertSeeText(self::KEY)->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $this->get('/ffffffffffffffffffffffffffffffff.txt')->assertNotFound();
        $this->get('/robots.txt')->assertOk(); // không đè robots.txt
    }

    public function test_submit_posts_only_own_urls(): void
    {
        config(['worldgame.indexnow.key' => self::KEY, 'app.url' => 'https://gameworldhot.com']);
        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);

        $sent = app(IndexNow::class)->submit([
            'https://gameworldhot.com/game/a', 'https://gameworldhot.com/game/a', 'https://evil.example/x',
        ], force: true);

        $this->assertSame(1, $sent);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.indexnow.org/indexnow'
            && $r['host'] === 'gameworldhot.com'
            && $r['key'] === self::KEY
            && $r['keyLocation'] === url('/'.self::KEY.'.txt')
            && $r['urlList'] === ['https://gameworldhot.com/game/a']);
    }

    public function test_disabled_outside_production_or_without_key(): void
    {
        Queue::fake();
        config(['worldgame.indexnow.key' => self::KEY]);

        $this->playable(); // môi trường testing => không gửi
        Queue::assertNotPushed(SubmitToIndexNow::class);
        $this->assertSame(0, app(IndexNow::class)->submit(['https://x.test/a']));
    }

    public function test_publishing_and_editing_game_queues_submission_but_play_counts_do_not(): void
    {
        Queue::fake();
        config(['worldgame.indexnow.key' => self::KEY]);
        app()->detectEnvironment(fn () => 'production');

        $game = $this->playable(['slug' => 'ran-san-moi']);
        Queue::assertPushed(SubmitToIndexNow::class, fn ($job) => in_array(url('/game/ran-san-moi'), $job->urls, true)
            && in_array(url('/vi/game/ran-san-moi'), $job->urls, true)
            && in_array(url('/'), $job->urls, true));

        Queue::fake();
        $game->forceFill(['plays_count' => 99])->save();
        Queue::assertNotPushed(SubmitToIndexNow::class);

        $game->forceFill(['name' => ['vi' => 'Tên mới', 'en' => 'New name']])->save();
        Queue::assertPushed(SubmitToIndexNow::class);

        Queue::fake();
        $game->forceFill(['status' => GameStatus::Draft])->save(); // gỡ game: vẫn báo để công cụ tìm kiếm cập nhật
        Queue::assertPushed(SubmitToIndexNow::class);

        Queue::fake();
        $game->forceFill(['name' => ['vi' => 'Nháp sửa']])->save(); // game nháp sửa: không báo
        Queue::assertNotPushed(SubmitToIndexNow::class);
    }

    public function test_command_submits_whole_sitemap(): void
    {
        config(['worldgame.indexnow.key' => self::KEY]);
        Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);
        $this->playable(['slug' => 'ran-san-moi']);

        $this->artisan('seo:indexnow --all')->assertSuccessful();

        Http::assertSent(fn (Request $r) => in_array(url('/game/ran-san-moi'), $r['urlList'], true)
            && in_array(url('/vi/game/ran-san-moi'), $r['urlList'], true)
            && in_array(url('/'), $r['urlList'], true));
    }
}
