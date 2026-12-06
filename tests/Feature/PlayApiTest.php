<?php

namespace Tests\Feature;

use App\Enums\ScoreStatus;
use App\Models\Achievement;
use App\Models\Game;
use App\Models\GameSession;
use App\Models\GameVersion;
use App\Models\Score;
use App\Models\User;
use App\Services\AntiCheat\InvalidSessionTokenException;
use App\Services\AntiCheat\SessionToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayApiTest extends TestCase
{
    use RefreshDatabase;

    private function game(array $attrs = []): Game
    {
        $game = Game::factory()->published()->create($attrs + ['score_min_seconds' => 5, 'score_max_per_second' => 10]);
        $version = GameVersion::create([
            'game_id' => $game->id, 'version_number' => 1, 'disk' => 'games',
            'path' => $game->id.'/'.str_repeat('a', 26), 'status' => 'ready',
        ]);
        $game->forceFill(['current_version_id' => $version->id])->save();

        return $game->fresh();
    }

    /** Bắt đầu phiên và trả về token */
    private function start(Game $game, ?User $user = null): string
    {
        if ($user) {
            $this->actingAs($user);
        }

        return $this->postJson(route('play.start'), ['game_id' => $game->id])->assertOk()->json('token');
    }

    /** Chơi thật $seconds giây (theo đồng hồ server) */
    private function playFor(string $token, int $seconds): void
    {
        $this->postJson(route('play.heartbeat'), ['token' => $token, 'state' => 'start'])->assertOk();
        for ($left = $seconds; $left > 0; $left -= 15) {
            $this->travel(min(15, $left))->seconds();
            $this->postJson(route('play.heartbeat'), ['token' => $token, 'state' => 'tick'])->assertOk();
        }
        $this->postJson(route('play.heartbeat'), ['token' => $token, 'state' => 'stop'])->assertOk();
    }

    // ---------------------------------------------------------------- Token

    public function test_session_token_rejects_tampering_and_expiry(): void
    {
        $tokens = app(SessionToken::class);
        $session = GameSession::create(['game_id' => $this->game()->id, 'started_at' => now()]);
        $token = $tokens->issue($session);

        $this->assertSame($session->id, $tokens->decode($token)['session_id']);

        [$payload, $sig] = explode('.', $token);
        $forged = rtrim(strtr(base64_encode(str_replace('|0|', '|99|', base64_decode(strtr($payload, '-_', '+/')))), '+/', '-_'), '=');
        try {
            $tokens->decode($forged.'.'.$sig);
            $this->fail('Token sửa đổi phải bị từ chối');
        } catch (InvalidSessionTokenException $e) {
            $this->assertSame('bad_signature', $e->getMessage());
        }

        $this->travel(7)->hours();
        $this->expectExceptionMessage('expired');
        $tokens->decode($token);
    }

    // ---------------------------------------------------------------- Phiên

    public function test_guest_session_sets_guest_cookie_and_counts_play(): void
    {
        $game = $this->game();

        $res = $this->postJson(route('play.start'), ['game_id' => $game->id])->assertOk()
            ->assertJsonPath('user', null)
            ->assertJsonPath('game.slug', $game->slug);

        $res->assertCookie('wg_gid');
        $this->assertSame(1, $game->fresh()->plays_count);
        $this->assertNotNull(GameSession::first()->guest_id);

        // Ngôn ngữ của trang đang chơi được truyền vào SDK
        $this->postJson(route('play.start'), ['game_id' => $game->id, 'locale' => 'en'])->assertOk()
            ->assertJsonPath('locale', 'en')
            ->assertJsonPath('game.name', $game->getTranslation('name', 'en'));
        $this->postJson(route('play.start'), ['game_id' => $game->id, 'locale' => 'xx'])->assertUnprocessable();
    }

    public function test_logged_in_session_returns_user_and_unlocked_achievements(): void
    {
        $game = $this->game();
        $user = User::factory()->create();
        $a = Achievement::create(['game_id' => $game->id, 'key' => 'first_win', 'name' => ['vi' => 'A', 'en' => 'A']]);
        $user->achievements()->attach($a->id, ['unlocked_at' => now()]);

        $this->actingAs($user)->postJson(route('play.start'), ['game_id' => $game->id])->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('achievements', ['first_win']);

        $this->assertDatabaseHas('user_game_stats', ['user_id' => $user->id, 'game_id' => $game->id, 'plays_count' => 1]);
    }

    public function test_cannot_start_session_for_unpublished_game(): void
    {
        $game = Game::factory()->create();
        $this->postJson(route('play.start'), ['game_id' => $game->id])->assertNotFound();
    }

    // ---------------------------------------------------------------- Heartbeat

    public function test_active_time_uses_server_clock_and_caps_gaps(): void
    {
        $token = $this->start($this->game(), User::factory()->create());

        $this->postJson(route('play.heartbeat'), ['token' => $token, 'state' => 'start']);
        $this->travel(10)->seconds();
        $this->postJson(route('play.heartbeat'), ['token' => $token, 'state' => 'tick'])->assertJsonPath('active_seconds', 10);

        // Mất heartbeat 5 phút: chỉ được cộng tối đa heartbeat_cap_seconds (40)
        $this->travel(300)->seconds();
        $this->postJson(route('play.heartbeat'), ['token' => $token, 'state' => 'stop'])->assertJsonPath('active_seconds', 50);

        // Đang dừng: thời gian trôi không được tính
        $this->travel(120)->seconds();
        $this->postJson(route('play.heartbeat'), ['token' => $token, 'state' => 'start'])->assertJsonPath('active_seconds', 50);
    }

    /** Người dùng đã nhận XP đăng nhập hôm nay => chỉ đo XP của chơi game / thành tích */
    private function userClaimedToday(): User
    {
        return User::factory()->create(['last_daily_xp_on' => now(config('worldgame.leaderboard.timezone'))->toDateString()]);
    }

    public function test_play_xp_awarded_once_after_60_seconds(): void
    {
        $user = $this->userClaimedToday();
        $token = $this->start($this->game(), $user);

        $this->playFor($token, 75);
        $this->playFor($token, 75);

        $this->assertSame(config('worldgame.xp.per_play'), $user->fresh()->xp);
        $this->assertDatabaseCount('xp_transactions', 1);
    }

    // ---------------------------------------------------------------- Điểm

    public function test_guest_cannot_submit_score(): void
    {
        $token = $this->start($this->game());

        $this->postJson(route('play.score'), ['token' => $token, 'score' => 10])
            ->assertUnauthorized()->assertJsonPath('error', 'login_required');
    }

    public function test_valid_score_is_recorded_and_tracks_personal_best(): void
    {
        $user = User::factory()->create();
        $game = $this->game();
        $token = $this->start($game, $user);
        $this->playFor($token, 30); // 30s * 10 điểm/s = tối đa 300 (+20%)

        $this->postJson(route('play.score'), ['token' => $token, 'score' => 200])->assertOk()
            ->assertJson(['accepted' => true, 'best' => 200, 'is_best' => true]);
        $this->postJson(route('play.score'), ['token' => $token, 'score' => 150])->assertOk()
            ->assertJson(['accepted' => true, 'best' => 200, 'is_best' => false]);

        $this->assertSame(2, Score::where('status', ScoreStatus::Valid)->count());
        $this->assertDatabaseHas('user_game_stats', ['user_id' => $user->id, 'best_score' => 200]);
    }

    public function test_too_short_round_is_ignored_without_flagging(): void
    {
        $token = $this->start($this->game(), User::factory()->create());
        $this->playFor($token, 2);

        $this->postJson(route('play.score'), ['token' => $token, 'score' => 0])->assertOk()
            ->assertJson(['accepted' => false, 'reason' => 'too_short']);

        $this->assertDatabaseCount('scores', 0);
        $this->assertFalse(GameSession::first()->is_flagged);
    }

    public function test_impossible_score_is_flagged_silently(): void
    {
        $token = $this->start($this->game(), User::factory()->create());
        $this->playFor($token, 10); // tối đa ~120 điểm

        $res = $this->postJson(route('play.score'), ['token' => $token, 'score' => 999999])->assertOk()
            ->assertJson(['accepted' => true, 'is_best' => false, 'best' => null]);
        $this->assertArrayNotHasKey('flagged', $res->json());

        $this->assertSame(ScoreStatus::Flagged, Score::first()->status);
        $this->assertTrue(GameSession::first()->is_flagged);

        // Phiên đã bị đánh dấu: điểm hợp lệ sau đó cũng không lên BXH
        $this->postJson(route('play.score'), ['token' => $token, 'score' => 50]);
        $this->assertSame(0, Score::where('status', ScoreStatus::Valid)->count());
    }

    public function test_time_trial_game_lower_is_better_and_cannot_beat_real_time(): void
    {
        $user = User::factory()->create();
        $game = $this->game(['score_sort' => 'asc', 'score_format' => 'time_ms', 'score_max_per_second' => null]);
        $token = $this->start($game, $user);
        $this->playFor($token, 40);

        $this->postJson(route('play.score'), ['token' => $token, 'score' => 35000])->assertJson(['is_best' => true, 'best' => 35000]);
        $this->postJson(route('play.score'), ['token' => $token, 'score' => 30000])->assertJson(['is_best' => true, 'best' => 30000]);
        $this->postJson(route('play.score'), ['token' => $token, 'score' => 32000])->assertJson(['is_best' => false, 'best' => 30000]);
        // Khai hoàn thành trong 2 phút nhưng mới chơi 40s => nghi vấn
        $this->postJson(route('play.score'), ['token' => $token, 'score' => 120000]);
        $this->assertSame(ScoreStatus::Flagged, Score::latest('id')->first()->status);
    }

    public function test_score_rate_limit(): void
    {
        $token = $this->start($this->game(), User::factory()->create());
        $this->playFor($token, 30);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson(route('play.score'), ['token' => $token, 'score' => 10])->assertOk();
        }
        $this->postJson(route('play.score'), ['token' => $token, 'score' => 10])->assertStatus(429);
    }

    public function test_token_cannot_be_reused_by_another_user(): void
    {
        $game = $this->game();
        $token = $this->start($game, User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->postJson(route('play.score'), ['token' => $token, 'score' => 10])
            ->assertStatus(409)->assertJsonPath('error', 'session_user_mismatch');

        $this->postJson(route('play.score'), ['token' => 'abc.def', 'score' => 10])->assertUnauthorized();
    }

    public function test_banned_user_cannot_submit(): void
    {
        $user = User::factory()->create();
        $token = $this->start($this->game(), $user);
        $user->forceFill(['banned_at' => now()])->save();

        $this->postJson(route('play.score'), ['token' => $token, 'score' => 10])->assertForbidden();
    }

    // ---------------------------------------------------------------- Thành tích

    public function test_achievement_unlock_is_idempotent_and_awards_xp(): void
    {
        $user = $this->userClaimedToday();
        $game = $this->game();
        Achievement::create(['game_id' => $game->id, 'key' => 'pro', 'name' => ['vi' => 'Cao thủ', 'en' => 'Pro'], 'xp_reward' => 150]);
        $token = $this->start($game, $user);

        $this->postJson(route('play.achievement'), ['token' => $token, 'key' => 'pro'])->assertOk()
            ->assertJson(['unlocked' => true, 'already' => false, 'achievement' => ['key' => 'pro', 'xp' => 150]])
            ->assertJsonPath('xp.level_up', true);
        $this->postJson(route('play.achievement'), ['token' => $token, 'key' => 'pro'])->assertOk()
            ->assertJson(['unlocked' => false, 'already' => true]);
        $this->postJson(route('play.achievement'), ['token' => $token, 'key' => 'khong-co'])->assertNotFound();

        $user->refresh();
        $this->assertSame(150, $user->xp);
        $this->assertSame(2, $user->level);
        $this->assertSame(1, Achievement::first()->unlocked_count);
    }

    // ---------------------------------------------------------------- Lưu tiến trình

    public function test_save_and_load_progress_with_conflict_detection(): void
    {
        $token = $this->start($this->game(), User::factory()->create());

        $this->postJson(route('play.saves.load'), ['token' => $token])->assertOk()->assertJson(['data' => null]);

        $this->postJson(route('play.saves.store'), ['token' => $token, 'data' => '{"level":3}'])->assertOk()->assertJson(['revision' => 1]);
        $this->postJson(route('play.saves.store'), ['token' => $token, 'data' => '{"level":4}', 'revision' => 1])->assertOk()->assertJson(['revision' => 2]);
        $this->postJson(route('play.saves.load'), ['token' => $token])->assertJson(['data' => '{"level":4}', 'revision' => 2]);

        // Tab cũ dựa trên revision 1 => xung đột, trả về bản hiện tại
        $this->postJson(route('play.saves.store'), ['token' => $token, 'data' => '{"level":1}', 'revision' => 1])
            ->assertStatus(409)->assertJsonPath('current.data', '{"level":4}');

        $this->postJson(route('play.saves.store'), ['token' => $token, 'data' => 'not json'])->assertUnprocessable();
        $this->postJson(route('play.saves.store'), ['token' => $token, 'data' => '"'.str_repeat('x', 300 * 1024).'"'])->assertUnprocessable();
        $this->postJson(route('play.saves.store'), ['token' => $token, 'slot' => '../x', 'data' => '{}'])->assertUnprocessable();
    }

    public function test_save_slot_limit(): void
    {
        config(['worldgame.saves.max_slots' => 2]);
        $token = $this->start($this->game(), User::factory()->create());

        $this->postJson(route('play.saves.store'), ['token' => $token, 'slot' => 'a', 'data' => '{}'])->assertOk();
        $this->postJson(route('play.saves.store'), ['token' => $token, 'slot' => 'b', 'data' => '{}'])->assertOk();
        $this->postJson(route('play.saves.store'), ['token' => $token, 'slot' => 'c', 'data' => '{}'])->assertUnprocessable();
    }
}
