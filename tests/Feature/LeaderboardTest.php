<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\Game;
use App\Models\GameVersion;
use App\Models\Score;
use App\Models\User;
use App\Services\Leaderboard\LeaderboardService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private LeaderboardService $boards;

    protected function setUp(): void
    {
        parent::setUp();
        $this->boards = app(LeaderboardService::class);
    }

    private function game(array $attrs = []): Game
    {
        // published_at cố định trong quá khứ: các test travelTo() về ngày cố định, nếu để now() thì game thành "chưa xuất bản"
        $game = Game::factory()->published()->create($attrs + ['published_at' => '2026-01-01 00:00:00']);
        $v = GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready']);
        $game->forceFill(['current_version_id' => $v->id])->save();

        return $game->fresh();
    }

    public function test_keeps_only_best_score_per_player(): void
    {
        $game = $this->game();
        [$a, $b] = User::factory(2)->create();

        $this->boards->record($game, $a->id, 100);
        $this->boards->record($game, $a->id, 50);  // kém hơn: không ghi đè
        $this->boards->record($game, $b->id, 300);
        $this->boards->record($game, $a->id, 400);

        $top = $this->boards->top($game, 'all');
        $this->assertSame([[$a->id, 400, 1], [$b->id, 300, 2]], $top->map(fn ($r) => [$r['user']->id, $r['score'], $r['rank']])->all());
        $this->assertSame(['rank' => 2, 'score' => 300], $this->boards->position($game, $b->id));
    }

    public function test_time_trial_lower_is_better(): void
    {
        $game = $this->game(['score_sort' => 'asc', 'score_format' => 'time_ms']);
        [$a, $b] = User::factory(2)->create();

        $this->boards->record($game, $a->id, 65000);
        $this->boards->record($game, $a->id, 70000); // chậm hơn: bỏ qua
        $this->boards->record($game, $b->id, 61000);

        $this->assertSame([61000, 65000], $this->boards->top($game, 'all')->pluck('score')->all());
    }

    public function test_daily_and_weekly_boards_reset_by_vietnam_time(): void
    {
        $game = $this->game();
        $user = User::factory()->create();

        // 23:30 giờ Việt Nam thứ Hai = 16:30 UTC
        $this->travelTo(CarbonImmutable::parse('2026-11-16 16:30', 'UTC'));
        $this->boards->record($game, $user->id, 100);

        // 00:30 thứ Ba giờ Việt Nam: sang ngày mới, cùng tuần
        $this->travelTo(CarbonImmutable::parse('2026-11-16 17:30', 'UTC'));
        $this->assertTrue($this->boards->top($game, 'day')->isEmpty());
        $this->assertSame(100, $this->boards->top($game, 'week')->first()['score']);
        $this->assertSame(100, $this->boards->top($game, 'all')->first()['score']);

        // Tuần sau
        $this->travelTo(CarbonImmutable::parse('2026-11-23 17:30', 'UTC'));
        $this->assertTrue($this->boards->top($game, 'week')->isEmpty());
        $this->assertSame(100, $this->boards->top($game, 'all')->first()['score']);
    }

    public function test_banned_players_are_hidden_and_rebuild_matches_mysql(): void
    {
        $game = $this->game();
        [$a, $b, $c] = User::factory(3)->create();
        foreach ([[$a, 500], [$b, 900], [$c, 700]] as [$u, $s]) {
            Score::create(['game_id' => $game->id, 'user_id' => $u->id, 'score' => $s]);
        }
        Score::create(['game_id' => $game->id, 'user_id' => $a->id, 'score' => 99999, 'status' => 'flagged']);

        $this->boards->rebuild($game);
        $this->assertSame([900, 700, 500], $this->boards->top($game, 'all')->pluck('score')->all());

        $b->forceFill(['banned_at' => now()])->save();
        $this->assertSame([$c->id, $a->id], $this->boards->top($game, 'all')->pluck('user.id')->all());
        $this->assertSame(1, $this->boards->top($game, 'all')->first()['rank']);

        $this->boards->rebuild($game);
        $this->assertSame(2, $this->boards->count($game, 'all'));
    }

    public function test_score_api_updates_leaderboard_and_json_endpoint(): void
    {
        $game = $this->game(['score_min_seconds' => 0, 'score_max_per_second' => null]);
        $user = User::factory()->create(['name' => 'Vô Địch']);

        $token = $this->actingAs($user)->postJson(route('play.start'), ['game_id' => $game->id])->json('token');
        $this->postJson(route('play.score'), ['token' => $token, 'score' => 777])->assertJson(['rank' => 1]);

        $this->getJson(route('games.leaderboard', [$game->id, 'period' => 'day']))->assertOk()
            ->assertJsonPath('rows.0.name', 'Vô Địch')
            ->assertJsonPath('rows.0.score', '777')
            ->assertJsonPath('rows.0.me', true)
            ->assertJsonPath('me.rank', 1);

        $this->get($game->url())->assertSee('Vô Địch');
        $this->get(route('leaderboards.show', [$game, 'period' => 'all']))->assertOk()->assertSee('Vô Địch')->assertSee('#1');
        $this->get(route('leaderboards.index'))->assertOk()->assertSee('Vô Địch');
        $this->get(route('vi.leaderboards.index'))->assertOk()->assertSee('Bảng xếp hạng')->assertSee('Vô Địch');
    }

    public function test_weekly_champion_badge(): void
    {
        $badge = Badge::create(['key' => 'champion', 'name' => ['vi' => 'Nhà vô địch', 'en' => 'Champion'], 'criteria' => ['type' => 'weekly_top', 'value' => 1]]);
        $game = $this->game();
        [$a, $b] = User::factory(2)->create();

        $this->travelTo(CarbonImmutable::parse('2026-11-18 05:00', 'UTC'));
        $this->boards->record($game, $a->id, 10);
        $this->boards->record($game, $b->id, 20);

        $this->travelTo(CarbonImmutable::parse('2026-11-23 17:10', 'UTC')); // 00:10 thứ Hai giờ VN
        $this->artisan('leaderboard:award-weekly')->assertSuccessful();

        $this->assertTrue($b->badges()->whereKey($badge->id)->exists());
        $this->assertFalse($a->badges()->whereKey($badge->id)->exists());
    }
}
