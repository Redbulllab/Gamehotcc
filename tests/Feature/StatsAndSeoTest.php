<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\GameDailyStat;
use App\Models\GameSession;
use App\Models\GameVersion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StatsAndSeoTest extends TestCase
{
    use RefreshDatabase;

    private function playable(array $attrs = []): Game
    {
        $game = Game::factory()->published()->create($attrs);
        $v = GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready']);
        $game->forceFill(['current_version_id' => $v->id])->save();

        return $game->fresh();
    }

    /** Phiên chơi lúc 10h sáng giờ VN của ngày $date */
    private function playSession(Game $game, string $date, ?int $userId = null, ?string $guest = null, int $seconds = 60): void
    {
        GameSession::create([
            'game_id' => $game->id, 'user_id' => $userId, 'guest_id' => $guest, 'active_seconds' => $seconds,
            'started_at' => CarbonImmutable::parse("{$date} 10:00", 'Asia/Ho_Chi_Minh')->utc(),
        ]);
    }

    public function test_daily_aggregation_and_retention(): void
    {
        $game = $this->playable();
        [$u1, $u2] = User::factory(2)->create();
        $g1 = '11111111-1111-4111-8111-111111111111';

        // Ngày 1: 3 người mới (2 tài khoản + 1 khách), u1 chơi 2 lượt
        $this->playSession($game, '2026-11-01', $u1->id, seconds: 100);
        $this->playSession($game, '2026-11-01', $u1->id, seconds: 50);
        $this->playSession($game, '2026-11-01', $u2->id, seconds: 0);
        $this->playSession($game, '2026-11-01', null, $g1, 30);
        // Ngày 2: u1 và khách quay lại  => D1 = 2/3
        $this->playSession($game, '2026-11-02', $u1->id);
        $this->playSession($game, '2026-11-02', null, $g1);
        // Ngày 8: chỉ u2 quay lại => D7 = 1/3
        $this->playSession($game, '2026-11-08', $u2->id);

        $this->artisan('stats:aggregate', ['--date' => '2026-11-08', '--days' => 8])->assertSuccessful();

        $day1 = GameDailyStat::where('game_id', $game->id)->whereDate('date', '2026-11-01')->firstOrFail();
        $this->assertSame(4, $day1->plays);
        $this->assertSame(3, $day1->unique_players);
        $this->assertSame(3, $day1->new_players);
        $this->assertSame(180, $day1->total_seconds);
        $this->assertSame(60, $day1->avg_seconds); // 180s / 3 lượt có chơi
        $this->assertEquals(66.67, (float) $day1->retention_d1);
        $this->assertEquals(33.33, (float) $day1->retention_d7);

        $day2 = GameDailyStat::where('game_id', $game->id)->whereDate('date', '2026-11-02')->firstOrFail();
        $this->assertSame(0, $day2->new_players);
        $this->assertSame(2, $day2->returning_players);

        $admin = User::factory()->admin()->create();
        $this->travelTo(CarbonImmutable::parse('2026-11-09 12:00', 'Asia/Ho_Chi_Minh'));
        $this->actingAs($admin)->get(route('admin.stats', ['days' => 30]))->assertOk()->assertSee('66,7%')->assertSee('33,3%');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Lượt chơi (30 ngày qua');
    }

    public function test_sitemap_lists_published_pages_with_hreflang(): void
    {
        $game = $this->playable(['slug' => 'ran-san-moi']);
        Game::factory()->create(['slug' => 'game-nhap']);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent();
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc);
        $this->assertStringContainsString(url('/game/ran-san-moi'), $xml);
        $this->assertStringContainsString('hreflang="vi" href="'.url('/vi/game/ran-san-moi').'"', $xml);
        $this->assertStringContainsString('hreflang="x-default" href="'.url('/game/ran-san-moi').'"', $xml);
        $this->assertStringNotContainsString('game-nhap', $xml);
    }

    public function test_sitemap_has_images_lastmod_and_human_page(): void
    {
        $game = $this->playable(['slug' => 'ran-san-moi', 'thumbnail_path' => 'games/1/cover.webp']);
        $game->screenshots()->create(['path' => 'games/1/screens/a.webp', 'sort_order' => 1]);
        Category::create(['slug' => 'puzzle', 'name' => ['vi' => 'Giải đố', 'en' => 'Puzzle']])->games()->attach($game->id);

        $xml = $this->get('/sitemap.xml')->getContent();
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc);
        $this->assertStringNotContainsString('xml-stylesheet', $xml); // XML thuần (trình duyệt đang bỏ XSLT)
        $this->assertStringContainsString('<loc>'.url('/site-map').'</loc>', $xml);
        $this->assertStringContainsString('<image:loc>'.$game->thumbnailUrl().'</image:loc>', $xml);
        $this->assertStringContainsString('<image:loc>'.Storage::disk('public')->url('games/1/screens/a.webp').'</image:loc>', $xml);
        // Mọi trang danh sách/danh mục có ngày cập nhật (theo game mới nhất)
        $this->assertMatchesRegularExpression('#<loc>'.preg_quote(url('/category/puzzle'), '#').'</loc>.*?<lastmod>#s', $xml);

        // Sơ đồ trang web cho người xem: liên kết tới danh mục + game, có link footer
        $this->get('/site-map')->assertOk()->assertSee(url('/category/puzzle'), false)->assertSee($game->url(), false);
        $this->get('/vi/so-do-trang')->assertOk()->assertSee('Sơ đồ trang web')->assertSee(url('/vi/the-loai/puzzle'), false);
        $this->get('/')->assertSee(url('/site-map'), false);
        $this->get('/so-do-trang')->assertStatus(301)->assertRedirect('/vi/so-do-trang');
    }

    public function test_indexable_pages_have_robots_meta_and_category_titles(): void
    {
        $game = $this->playable();
        Category::create(['slug' => 'puzzle', 'name' => ['vi' => 'Giải đố', 'en' => 'Puzzle']])->games()->attach($game->id);

        $this->get('/')->assertSee('<meta name="robots" content="index, follow, max-image-preview:large', false);
        $this->get('/search?q=x')->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee('max-image-preview', false);

        $this->get('/category/puzzle')->assertSee('<title>Free Puzzle Games – Play Online Now', false);
        $this->get('/vi/the-loai/puzzle')->assertSee('<title>Game Giải đố miễn phí – Chơi online ngay', false);
    }

    public function test_search_console_verification_meta_from_env(): void
    {
        $this->get('/')->assertDontSee('google-site-verification', false);

        config(['worldgame.seo.google_verification' => 'abc123', 'worldgame.seo.bing_verification' => 'B1NG']);
        $this->get('/')->assertSee('<meta name="google-site-verification" content="abc123">', false)
            ->assertSee('<meta name="msvalidate.01" content="B1NG">', false);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

        app()->detectEnvironment(fn () => 'production');
        $this->get('/robots.txt')->assertSee('Sitemap: '.route('sitemap'))->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /search
', false)->assertSee('Disallow: /vi/tim-kiem
', false)
            ->assertDontSee('/en/search');
    }

    public function test_game_page_has_open_graph_and_structured_data(): void
    {
        $game = $this->playable(['name' => ['vi' => 'Rắn săn mồi', 'en' => 'Snake']]);

        $html = $this->get($game->url())->assertOk()->getContent();
        $this->assertStringContainsString('<meta property="og:title"', $html);
        $this->assertStringContainsString('"@type":"VideoGame"', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        foreach ($m[1] as $json) {
            $this->assertNotNull(json_decode($json), 'JSON-LD phải hợp lệ');
        }

        $this->get('/')->assertSee('"@type":"SearchAction"', false);
    }

    public function test_legal_pages_and_ads_txt(): void
    {
        $this->get('/vi/chinh-sach-bao-mat')->assertOk()->assertSee('Chính sách bảo mật');
        $this->get('/privacy-policy')->assertOk()->assertSee('Privacy Policy');
        $this->get('/vi/dieu-khoan-su-dung')->assertOk()->assertSee('Chơi công bằng');
        $this->get('/terms-of-service')->assertOk()->assertSee('Fair play');

        $this->get('/ads.txt')->assertNotFound();
        config(['worldgame.ads.adsense_client' => 'ca-pub-1234567890']);
        $this->get('/')->assertSee('<meta name="google-adsense-account" content="ca-pub-1234567890">', false);
        $this->get('/ads.txt')->assertOk()->assertSee('google.com, pub-1234567890, DIRECT, f08c47fec0942fa0');
    }

    public function test_ads_only_load_after_consent(): void
    {
        config(['worldgame.ads.adsense_client' => 'ca-pub-1', 'worldgame.ads.slots.home_top' => '555']);
        $this->playable();

        // Chưa đồng ý: có thông báo cookie, chưa có thẻ quảng cáo
        $this->get('/')->assertSee('wg-ads', false)->assertDontSee('data-ad-slot="555"', false)->assertSee('"consent":null');

        // Đã đồng ý => thẻ quảng cáo hiển thị
        $this->withUnencryptedCookie('wg_consent', 'necessary')->get('/')
            ->assertSee('data-ad-slot="555"', false)->assertSee('"consent":"necessary"');
    }
}
