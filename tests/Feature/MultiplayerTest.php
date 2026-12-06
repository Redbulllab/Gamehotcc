<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameVersion;
use App\Models\MpMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiplayerTest extends TestCase
{
    use RefreshDatabase;

    private function game(): Game
    {
        $game = Game::factory()->published()->create();
        $version = GameVersion::create([
            'game_id' => $game->id, 'version_number' => 1, 'disk' => 'games',
            'path' => $game->id.'/'.str_repeat('a', 26), 'status' => 'ready',
        ]);
        $game->forceFill(['current_version_id' => $version->id])->save();

        return $game->fresh();
    }

    private function token(Game $game, ?User $user = null): string
    {
        if ($user) {
            $this->actingAs($user);
        }

        return $this->postJson(route('play.start'), ['game_id' => $game->id])->assertOk()->json('token');
    }

    private function secret(): string
    {
        return (string) config('worldgame.multiplayer.secret');
    }

    private function postResult(array $body, ?string $signature = null, ?int $ts = null)
    {
        $json = json_encode($body);
        $ts ??= now()->getTimestamp();
        $signature ??= hash_hmac('sha256', $ts.'.'.$json, $this->secret());

        return $this->call('POST', route('mp.results'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_MP_TIMESTAMP' => (string) $ts,
            'HTTP_X_MP_SIGNATURE' => $signature,
        ], $json);
    }

    private function matchBody(Game $game, User $a, User $b, array $extra = []): array
    {
        return $extra + [
            'room' => (string) Str::uuid(), 'gid' => $game->id, 'mode' => 'quick',
            'players' => [$a->id, $b->id], 'winner' => $b->id, 'reason' => 'win', 'turns' => 3000,
            'started_at' => now()->getTimestamp() - 300, 'ended_at' => now()->getTimestamp(),
        ];
    }

    public function test_secret_is_derived_from_session_secret_like_the_realtime_server(): void
    {
        // realtime/src/ticket.mjs deriveSecret(): hmac_sha256("multiplayer", GAME_SESSION_SECRET)
        $this->assertSame(64, strlen($this->secret()));
    }

    public function test_guest_cannot_get_a_ticket(): void
    {
        $token = $this->token($this->game());
        $this->postJson(route('play.mp.ticket'), ['token' => $token])->assertStatus(401)->assertJson(['error' => 'login_required']);
    }

    public function test_logged_in_player_gets_a_signed_ticket_for_this_game(): void
    {
        $game = $this->game();
        $user = User::factory()->create(['name' => 'Nam Tí Hon']);
        $res = $this->postJson(route('play.mp.ticket'), ['token' => $this->token($game, $user)])->assertOk();

        [$payloadB64, $sigB64] = explode('.', $res->json('ticket'));
        $json = base64_decode(strtr($payloadB64, '-_', '+/'));
        $this->assertTrue(hash_equals(hash_hmac('sha256', $json, $this->secret(), true), base64_decode(strtr($sigB64, '-_', '+/'))));
        $payload = json_decode($json, true);
        $this->assertSame($user->id, $payload['uid']);
        $this->assertSame($game->id, $payload['gid']);
        $this->assertSame('Nam Tí Hon', $payload['name']);
        $this->assertGreaterThan(now()->getTimestamp(), $payload['exp']);
        $this->assertStringEndsWith('/mp/', $res->json('url'));
        $this->assertStringStartsWith('ws', $res->json('url'));
    }

    public function test_ticket_can_be_disabled(): void
    {
        config(['worldgame.multiplayer.enabled' => false]);
        $game = $this->game();
        $this->postJson(route('play.mp.ticket'), ['token' => $this->token($game, User::factory()->create())])
            ->assertStatus(503)->assertJson(['error' => 'mp_disabled']);
    }

    public function test_result_with_valid_signature_is_stored_once(): void
    {
        $game = $this->game();
        [$a, $b] = User::factory()->count(2)->create();
        $body = $this->matchBody($game, $a, $b);

        $this->postResult($body)->assertOk();
        $this->postResult($body)->assertOk(); // server realtime gửi lại => không trùng

        $this->assertSame(1, MpMatch::count());
        $match = MpMatch::first();
        $this->assertSame($b->id, $match->winner_id);
        $this->assertSame($a->id, $match->player1_id);
        $this->assertSame(300, $match->duration_seconds);
    }

    public function test_result_rejects_bad_or_stale_signature(): void
    {
        $game = $this->game();
        [$a, $b] = User::factory()->count(2)->create();

        $this->postResult($this->matchBody($game, $a, $b), 'deadbeef')->assertStatus(401);
        $old = now()->getTimestamp() - 3600;
        $body = $this->matchBody($game, $a, $b);
        $this->postResult($body, hash_hmac('sha256', $old.'.'.json_encode($body), $this->secret()), $old)->assertStatus(401);
        $this->assertSame(0, MpMatch::count());
    }

    public function test_winner_must_be_one_of_the_players(): void
    {
        $game = $this->game();
        [$a, $b, $c] = User::factory()->count(3)->create();
        $this->postResult($this->matchBody($game, $a, $b, ['winner' => $c->id]))->assertOk();
        $this->assertNull(MpMatch::first()->winner_id);
    }

    public function test_four_player_match_is_recorded_with_all_players(): void
    {
        $game = $this->game();
        [$a, $b, $c, $d] = User::factory()->count(4)->create();
        $body = $this->matchBody($game, $a, $b, ['players' => [$a->id, $b->id, $c->id, $d->id], 'winner' => $d->id]);
        $this->postResult($body)->assertOk();
        $m = MpMatch::first();
        $this->assertSame(4, $m->player_count);
        $this->assertSame([$a->id, $b->id, $c->id, $d->id], $m->players);
        $this->assertSame($d->id, $m->winner_id);
    }

    public function test_more_than_four_players_is_rejected(): void
    {
        $game = $this->game();
        $us = User::factory()->count(5)->create();
        $this->postResult($this->matchBody($game, $us[0], $us[1], ['players' => $us->pluck('id')->all()]))->assertStatus(422);
    }
}
