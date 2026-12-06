<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Models\Achievement;
use App\Models\Badge;
use App\Models\Comment;
use App\Models\Game;
use App\Models\GameVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentAndBadgeTest extends TestCase
{
    use RefreshDatabase;

    private function game(): Game
    {
        $game = Game::factory()->published()->create();
        $v = GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready']);
        $game->forceFill(['current_version_id' => $v->id])->save();

        return $game->fresh();
    }

    private function veteran(): User
    {
        return User::factory()->create(['created_at' => now()->subDays(10)]);
    }

    public function test_guest_and_unverified_users_cannot_comment(): void
    {
        $game = $this->game();

        $this->post(route('comments.store', $game->id), ['body' => 'Hay quá'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('comments.store', $game->id), ['body' => 'Hay quá'])->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_is_published_and_counted(): void
    {
        $game = $this->game();
        $user = $this->veteran();
        $this->get('/vi'); // xem bản tiếng Việt

        $this->actingAs($user)->from($game->url())->post(route('comments.store', $game->id), ['body' => "  Game hay quá!\r\n\r\n\r\n\r\nChơi mãi  "])
            ->assertRedirect($game->url().'#comments');

        $comment = Comment::first();
        $this->assertSame(CommentStatus::Approved, $comment->status);
        $this->assertSame("Game hay quá!\n\nChơi mãi", $comment->body);
        $this->assertSame(1, $game->fresh()->comments_count);
        $this->get($game->url())->assertSee('Game hay quá!');
    }

    public function test_links_and_new_accounts_go_to_moderation_and_are_only_visible_to_author(): void
    {
        $game = $this->game();
        $spammer = $this->veteran();
        $newbie = User::factory()->create(); // vừa tạo
        $this->get('/vi'); // xem bản tiếng Việt

        $this->actingAs($spammer)->post(route('comments.store', $game->id), ['body' => 'Mua acc giá rẻ tại shop.xyz']);
        $this->actingAs($newbie)->post(route('comments.store', $game->id), ['body' => 'Mình mới tham gia']);

        $this->assertSame(2, Comment::where('status', CommentStatus::Pending)->count());
        $this->assertSame(0, $game->fresh()->comments_count);

        $this->actingAs($newbie)->get($game->url())->assertSee('Mình mới tham gia')->assertSee('Đang chờ duyệt')->assertDontSee('shop.xyz');
        $this->post(route('logout'));
        $this->get($game->url())->assertDontSee('Mình mới tham gia');
    }

    public function test_replies_are_flattened_to_one_level(): void
    {
        $game = $this->game();
        [$a, $b] = [$this->veteran(), $this->veteran()];

        $this->actingAs($a)->post(route('comments.store', $game->id), ['body' => 'Gốc']);
        $root = Comment::first();
        $this->actingAs($b)->post(route('comments.store', $game->id), ['body' => 'Trả lời 1', 'parent_id' => $root->id]);
        $reply = Comment::latest('id')->first();
        $this->actingAs($a)->post(route('comments.store', $game->id), ['body' => 'Trả lời 2', 'parent_id' => $reply->id]);

        $this->assertSame([$root->id, $root->id], Comment::whereNotNull('parent_id')->pluck('parent_id')->all());
    }

    public function test_delete_own_comment_only_and_rate_limit(): void
    {
        $game = $this->game();
        [$a, $b] = [$this->veteran(), $this->veteran()];

        $this->actingAs($a)->post(route('comments.store', $game->id), ['body' => 'Của A']);
        $comment = Comment::first();

        $this->actingAs($b)->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->actingAs($a)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertSoftDeleted($comment);
        $this->assertSame(0, $game->fresh()->comments_count);

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($b)->post(route('comments.store', $game->id), ['body' => "Lần {$i}"]);
        }
        $this->actingAs($b)->post(route('comments.store', $game->id), ['body' => 'Lần 4'])->assertSessionHasErrors('body');
    }

    public function test_badges_awarded_for_games_played_and_level(): void
    {
        $explorer = Badge::create(['key' => 'newbie', 'name' => ['vi' => 'Tân binh', 'en' => 'Rookie'], 'criteria' => ['type' => 'games_played', 'value' => 1]]);
        $level2 = Badge::create(['key' => 'lv2', 'name' => ['vi' => 'Cấp 2', 'en' => 'Lv2'], 'criteria' => ['type' => 'level', 'value' => 2]]);
        $game = $this->game();
        Achievement::create(['game_id' => $game->id, 'key' => 'big', 'name' => ['vi' => 'Lớn', 'en' => 'Big'], 'xp_reward' => 200]);
        $user = User::factory()->create();
        $this->get('/vi'); // xem bản tiếng Việt => tên huy hiệu tiếng Việt

        $token = $this->actingAs($user)->postJson(route('play.start'), ['game_id' => $game->id])->json('token');
        $this->assertTrue($user->badges()->whereKey($explorer->id)->exists());

        $this->postJson(route('play.achievement'), ['token' => $token, 'key' => 'big'])
            ->assertJsonPath('xp.level_up', true)
            ->assertJsonPath('xp.badges', ['Cấp 2']);
        $this->assertTrue($user->badges()->whereKey($level2->id)->exists());
    }
}
