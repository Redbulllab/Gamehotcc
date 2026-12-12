<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Models\Category;
use App\Models\Game;
use App\Models\GameVersion;
use App\Models\Score;
use App\Models\Tag;
use App\Models\User;
use App\Services\Leaderboard\LeaderboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::create(['slug' => 'puzzle', 'name' => ['vi' => 'Giải đố', 'en' => 'Puzzle']]);
    }

    private function playableGame(array $attrs = []): Game
    {
        $game = Game::factory()->published()->create($attrs);
        $version = GameVersion::create([
            'game_id' => $game->id, 'version_number' => 1, 'disk' => 'games',
            'path' => $game->id.'/'.str_repeat('a', 26), 'status' => 'ready',
        ]);
        $game->forceFill(['current_version_id' => $version->id])->save();
        $game->categories()->attach($this->category->id, ['is_primary' => true]);

        return $game->fresh();
    }

    public function test_home_lists_only_published_games(): void
    {
        $this->playableGame(['name' => ['vi' => 'Rắn săn mồi', 'en' => 'Snake Hunt'], 'slug' => 'ran-san-moi']);
        Game::factory()->create(['name' => ['vi' => 'Game Nháp', 'en' => 'Draft Game']]);

        // Mặc định tiếng Anh ở gốc, tiếng Việt ở /vi
        $this->get('/')->assertOk()->assertSee('Snake Hunt')->assertDontSee('Draft Game')
            ->assertSee('<html lang="en">', false)->assertSee('hreflang="vi"', false);

        $this->get('/vi')->assertOk()->assertSee('Rắn săn mồi')->assertDontSee('Game Nháp')->assertSee('<html lang="vi">', false);
    }

    public function test_menu_hides_categories_without_published_games(): void
    {
        Category::create(['slug' => 'shooting', 'name' => ['vi' => 'Bắn súng', 'en' => 'Shooting'], 'icon' => '🔫']);
        $this->playableGame(); // gắn vào danh mục "puzzle"

        $this->get('/')->assertOk()
            ->assertSee(url('/category/puzzle'), false)
            ->assertDontSee(url('/category/shooting'), false);
    }

    public function test_game_page_in_both_languages_with_localized_urls(): void
    {
        $game = $this->playableGame(['name' => ['vi' => 'Rắn săn mồi', 'en' => 'Snake Hunt'], 'slug' => 'ran-san-moi']);

        $this->assertSame(url('/game/ran-san-moi'), $game->url('en'));
        $this->assertSame(url('/vi/game/ran-san-moi'), $game->url('vi'));

        $this->get('/vi/game/ran-san-moi')->assertOk()
            ->assertSee('Rắn săn mồi')
            ->assertSee('sandbox="allow-scripts', false)
            ->assertSee(url('/game/ran-san-moi'), false); // hreflang + bộ chuyển ngôn ngữ

        $this->get('/game/ran-san-moi')->assertOk()->assertSee('Snake Hunt')->assertSee('How to play');
    }

    public function test_draft_game_is_404_for_public_but_visible_to_admin(): void
    {
        $game = $this->playableGame(['slug' => 'nhap']);
        $game->forceFill(['status' => GameStatus::Draft])->save();

        $this->get('/vi/game/nhap')->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get('/vi/game/nhap')->assertOk()->assertSee('Bản xem trước');
    }

    public function test_category_and_tag_pages(): void
    {
        $game = $this->playableGame(['name' => ['vi' => 'Xếp gạch', 'en' => 'Block Stack']]);
        $tag = Tag::create(['slug' => 'endless', 'name' => ['vi' => 'Vô tận', 'en' => 'Endless']]);
        $game->tags()->attach($tag);

        $this->get('/vi/the-loai/puzzle')->assertOk()->assertSee('Giải đố')->assertSee('Xếp gạch');
        $this->get('/category/puzzle')->assertOk()->assertSee('Puzzle')->assertSee('Block Stack');
        $this->get('/vi/tag/endless')->assertOk()->assertSee('Xếp gạch');
        $this->get('/vi/the-loai/puzzle?sort=rating')->assertOk();
        $this->get('/vi/the-loai/khong-ton-tai')->assertNotFound();
        $this->get('/vi/game-moi')->assertOk()->assertSee('Xếp gạch');
        $this->get('/popular')->assertOk()->assertSee('Block Stack');
    }

    public function test_search_with_and_without_diacritics(): void
    {
        $this->playableGame(['name' => ['vi' => 'Rắn săn mồi', 'en' => 'Snake Hunt'], 'slug' => 'ran-san-moi']);
        $this->playableGame(['name' => ['vi' => 'Xếp gạch', 'en' => 'Block Stack'], 'slug' => 'xep-gach']);

        $this->get('/vi/tim-kiem?q=rắn')->assertOk()->assertSee('Rắn săn mồi')->assertDontSee('Xếp gạch');
        $this->get('/vi/tim-kiem?q=ran san')->assertOk()->assertSee('Rắn săn mồi');
        $this->get('/search?q=snake')->assertOk()->assertSee('Snake Hunt')->assertSee('noindex', false);
        $this->get('/vi/tim-kiem?q=khongcogi')->assertOk()->assertSee('Không tìm thấy');
        $this->get('/vi/tim-kiem?q='.urlencode('+(") * @'))->assertOk(); // ký tự toán tử không gây lỗi

        $this->getJson('/search/suggest?q=snake&locale=en')->assertOk()
            ->assertJsonPath('0.name', 'Snake Hunt')
            ->assertJsonPath('0.url', url('/game/ran-san-moi'));
        $this->getJson('/search/suggest?q=ran&locale=vi')->assertOk()->assertJsonPath('0.url', url('/vi/game/ran-san-moi'));
    }

    /** Link cũ (tiếng Việt ở gốc, tiếng Anh ở /en) chuyển hướng 301, giữ query */
    public function test_legacy_urls_redirect_permanently(): void
    {
        $this->get('/en')->assertRedirect('/')->assertStatus(301);
        $this->get('/en/game/ran-san-moi')->assertStatus(301)->assertRedirect('/game/ran-san-moi');
        $this->get('/en/search?q=snake')->assertStatus(301)->assertRedirect('/search?q=snake');
        $this->get('/the-loai/puzzle')->assertStatus(301)->assertRedirect('/vi/the-loai/puzzle');
        $this->get('/tim-kiem?q=r%E1%BA%AFn')->assertStatus(301)->assertRedirect('/vi/tim-kiem?q=r%E1%BA%AFn');
        $this->get('/game-moi')->assertStatus(301)->assertRedirect('/vi/game-moi');
        $this->get('/dieu-khoan-su-dung')->assertStatus(301)->assertRedirect('/vi/dieu-khoan-su-dung');
        $this->get('/bang-xep-hang/ran-san-moi')->assertStatus(301)->assertRedirect('/vi/bang-xep-hang/ran-san-moi');
    }

    public function test_favorite_toggle_requires_login_and_updates_counter(): void
    {
        $game = $this->playableGame();

        $this->postJson(route('games.favorite', $game->id))->assertUnauthorized();

        $user = User::factory()->create();
        $this->actingAs($user)->postJson(route('games.favorite', $game->id))->assertOk()->assertJson(['favorite' => true, 'count' => 1]);
        $this->actingAs($user)->postJson(route('games.favorite', $game->id))->assertOk()->assertJson(['favorite' => false, 'count' => 0]);
    }

    public function test_favorites_page_and_game_toolbar(): void
    {
        $game = $this->playableGame();
        $this->get(route('account.favorites'))->assertRedirect(route('login'));
        // Khách: nút ♥ trên header mở popup đăng nhập; trang game có thanh công cụ
        $this->get($game->url('en'))->assertOk()->assertSee(route('login', ['redirect' => route('account.favorites')]), false)
            ->assertSee("\$dispatch('wg:fullscreen')", false)->assertSee('toggleFavorite()', false);

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('account.favorites'))->assertOk()->assertSee('No favorite games yet.');
        $this->actingAs($user)->postJson(route('games.favorite', $game->id));
        $this->actingAs($user)->get(route('account.favorites'))->assertOk()->assertSee($game->name)->assertSee('noindex', false);
        $this->get('/')->assertSee('href="'.route('account.favorites').'"', false);
    }

    public function test_rating_updates_average_without_double_counting(): void
    {
        $game = $this->playableGame();
        [$a, $b] = User::factory(2)->create();

        $this->actingAs($a)->postJson(route('games.rate', $game->id), ['stars' => 5])->assertOk();
        $this->actingAs($b)->postJson(route('games.rate', $game->id), ['stars' => 3])->assertOk()->assertJson(['average' => 4, 'count' => 2]);
        // Đổi đánh giá: không tăng số lượt
        $this->actingAs($a)->postJson(route('games.rate', $game->id), ['stars' => 1])->assertOk()->assertJson(['average' => 2, 'count' => 2]);
        $this->actingAs($a)->postJson(route('games.rate', $game->id), ['stars' => 9])->assertUnprocessable();
    }

    public function test_game_page_shows_leaderboard_and_time_format(): void
    {
        $game = $this->playableGame(['score_sort' => 'asc', 'score_format' => 'time_ms']);
        $user = User::factory()->create(['name' => 'Tay Đua']);
        Score::create(['game_id' => $game->id, 'user_id' => $user->id, 'score' => 83456]);
        Score::create(['game_id' => $game->id, 'user_id' => $user->id, 'score' => 90000]);
        app(LeaderboardService::class)->rebuild($game); // BXH đọc từ Redis

        $this->get($game->url())->assertOk()->assertSee('Tay Đua')->assertSee('1:23.456')->assertDontSee('1:30.000');
    }

    public function test_renamed_game_slug_redirects_permanently(): void
    {
        $game = $this->playableGame(['slug' => 'og-snake-hunt']);
        $game->update(['slug' => 'snake-hunt']);

        $this->get('/game/og-snake-hunt?ref=x')->assertStatus(301)->assertRedirect(url('/game/snake-hunt?ref=x'));
        $this->get('/vi/game/og-snake-hunt')->assertStatus(301)->assertRedirect(url('/vi/game/snake-hunt'));
        $this->get('/game/snake-hunt')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/game/no-such-game')->assertNotFound();

        // Slug cũ được game khác dùng lại => không chuyển hướng nữa
        $other = $this->playableGame(['slug' => 'other']);
        $other->update(['slug' => 'og-snake-hunt']);
        $this->get('/game/og-snake-hunt')->assertOk();
    }

    public function test_legacy_game_category_urls_redirect_to_category(): void
    {
        Category::create(['slug' => 'racing', 'name' => ['vi' => 'Đua xe', 'en' => 'Racing']]);

        $this->get('/game-category/dua-xe')->assertStatus(301)->assertRedirect(url('/vi/the-loai/racing'));
        $this->get('/game-category/puzzle')->assertStatus(301)->assertRedirect(url('/vi/the-loai/puzzle'));
        $this->get('/game-category/khong-co')->assertNotFound();
    }
}
