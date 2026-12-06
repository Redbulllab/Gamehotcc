<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Enums\ScoreStatus;
use App\Models\Achievement;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Game;
use App\Models\GameReport;
use App\Models\GameVersion;
use App\Models\Score;
use App\Models\Tag;
use App\Models\User;
use App\Services\Leaderboard\LeaderboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function playable(): Game
    {
        $game = Game::factory()->published()->create();
        $v = GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready']);
        $game->forceFill(['current_version_id' => $v->id])->save();

        return $game->fresh();
    }

    public function test_every_admin_page_renders_and_is_protected(): void
    {
        $game = $this->playable();
        $pages = ['admin.dashboard', 'admin.stats', 'admin.games.index', 'admin.games.create', 'admin.catalog.index',
            'admin.scores.index', 'admin.users.index', 'admin.comments.index', 'admin.reports.index', 'admin.messages.index'];

        foreach ($pages as $name) {
            $this->actingAs($this->admin)->get(route($name))->assertOk();
        }
        $this->actingAs($this->admin)->get(route('admin.games.edit', $game->id))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.games.achievements.index', $game->id))->assertOk();

        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_create_and_update_game_with_media(): void
    {
        Storage::fake('public');
        $cat1 = Category::create(['slug' => 'action', 'name' => ['vi' => 'Hành động']]);
        $cat2 = Category::create(['slug' => 'puzzle', 'name' => ['vi' => 'Giải đố']]);
        $tag = Tag::create(['slug' => 'webgl', 'name' => ['vi' => 'WebGL']]);

        $payload = [
            'name_vi' => 'Đua Xe Tốc Độ', 'name_en' => 'Speed Race', 'slug' => '',
            'description_vi' => 'Mô tả', 'categories' => [$cat1->id, $cat2->id], 'primary_category' => $cat2->id, 'tags' => [$tag->id],
            'status' => 'draft', 'orientation' => 'landscape', 'aspect_width' => 16, 'aspect_height' => 9,
            'is_mobile_friendly' => '1', 'leaderboard_enabled' => '1', 'score_sort' => 'asc', 'score_format' => 'time_ms', 'score_min_seconds' => 10,
            'thumbnail' => UploadedFile::fake()->image('t.jpg', 1000, 1000),
            'screenshots' => [UploadedFile::fake()->image('s1.png', 1920, 1080), UploadedFile::fake()->image('s2.png', 800, 600)],
        ];

        $this->actingAs($this->admin)->post(route('admin.games.store'), $payload)->assertRedirect();

        $game = Game::where('slug', 'dua-xe-toc-do')->firstOrFail();
        $this->assertSame('Speed Race', $game->getTranslation('name', 'en'));
        $this->assertSame('puzzle', $game->load('categories')->primaryCategory()->slug);
        $this->assertSame([640, 480], array_slice(getimagesizefromstring(Storage::disk('public')->get($game->thumbnail_path)), 0, 2));
        $this->assertSame([1280, 720], array_slice(getimagesizefromstring(Storage::disk('public')->get($game->screenshots()->first()->path)), 0, 2));

        // Không xuất bản được khi chưa có phiên bản
        $this->actingAs($this->admin)->put(route('admin.games.update', $game->id), ['status' => 'published'] + $payload)->assertSessionHas('error');

        $this->actingAs($this->admin)->put(route('admin.games.update', $game->id), ['name_vi' => 'Đua Xe 2', 'slug' => 'dua-xe-2'] + $payload)->assertSessionHas('success');
        $this->assertSame('dua-xe-2', $game->fresh()->slug);

        $this->actingAs($this->admin)->delete(route('admin.games.destroy', $game->id))->assertRedirect();
        $this->assertSoftDeleted($game);
    }

    public function test_catalog_and_achievement_crud(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name_vi' => 'Bắn Súng', 'name_en' => 'Shooter', 'icon' => '🔫'])->assertSessionHas('success');
        $this->assertDatabaseHas('categories', ['slug' => 'ban-sung']);
        $this->actingAs($this->admin)->post(route('admin.tags.store'), ['name_vi' => 'Nhiều người'])->assertSessionHas('success');
        $this->assertDatabaseHas('tags', ['slug' => 'nhieu-nguoi']);

        $game = $this->playable();
        $this->actingAs($this->admin)->post(route('admin.games.achievements.store', $game->id), ['key' => 'boss_kill', 'name_vi' => 'Hạ trùm', 'xp_reward' => 30, 'is_secret' => '1'])
            ->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.games.achievements.store', $game->id), ['key' => 'boss_kill', 'name_vi' => 'Trùng', 'xp_reward' => 1])
            ->assertSessionHasErrors('key');
        $this->actingAs($this->admin)->post(route('admin.games.achievements.store', $game->id), ['key' => 'Có Dấu', 'name_vi' => 'X', 'xp_reward' => 1])
            ->assertSessionHasErrors('key');

        $a = Achievement::where('key', 'boss_kill')->firstOrFail();
        $this->assertTrue($a->is_secret);
        $this->actingAs($this->admin)->delete(route('admin.achievements.destroy', $a))->assertSessionHas('success');
        $this->assertModelMissing($a);
    }

    public function test_score_moderation_updates_leaderboard(): void
    {
        $game = $this->playable();
        [$a, $b] = User::factory(2)->create();
        $boards = app(LeaderboardService::class);

        Score::create(['game_id' => $game->id, 'user_id' => $a->id, 'score' => 100]);
        $cheat = Score::create(['game_id' => $game->id, 'user_id' => $b->id, 'score' => 99999, 'status' => 'flagged', 'flag_reason' => 'quá nhanh']);
        $boards->rebuild($game);
        $this->assertSame([$a->id], $boards->top($game)->pluck('user.id')->all());

        $this->actingAs($this->admin)->get(route('admin.scores.index'))->assertSee('quá nhanh');

        // Admin xác nhận điểm hợp lệ => lên BXH
        $this->actingAs($this->admin)->patch(route('admin.scores.update', $cheat), ['status' => 'valid']);
        $this->assertSame([$b->id, $a->id], $boards->top($game)->pluck('user.id')->all());

        // Gỡ => rời BXH
        $this->actingAs($this->admin)->patch(route('admin.scores.update', $cheat), ['status' => 'removed']);
        $this->assertSame([$a->id], $boards->top($game)->pluck('user.id')->all());
        $this->assertDatabaseHas('admin_logs', ['action' => 'score.removed']);
    }

    public function test_ban_removes_user_from_leaderboards_and_blocks_login(): void
    {
        $game = $this->playable();
        $cheater = User::factory()->create(['password' => 'matkhau123']);
        Score::create(['game_id' => $game->id, 'user_id' => $cheater->id, 'score' => 500]);
        $boards = app(LeaderboardService::class);
        $boards->rebuild($game);

        $this->actingAs($this->admin)->post(route('admin.users.ban', $cheater->id), ['reason' => 'Gian lận điểm'])->assertSessionHas('success');
        $this->assertSame(0, $boards->count($game));
        $this->assertSame('Gian lận điểm', $cheater->fresh()->ban_reason);

        $this->actingAs($this->admin)->post(route('admin.users.ban', $this->admin->id), ['reason' => 'x'])->assertStatus(422);

        $this->actingAs($this->admin)->post(route('admin.users.unban', $cheater->id));
        $this->assertSame(1, $boards->count($game));
    }

    public function test_comment_moderation_keeps_counter_in_sync(): void
    {
        $game = $this->playable();
        $comment = Comment::create(['game_id' => $game->id, 'user_id' => User::factory()->create()->id, 'body' => 'Mua acc tại abc.xyz', 'status' => 'pending']);

        $this->actingAs($this->admin)->patch(route('admin.comments.update', $comment), ['status' => 'approved']);
        $this->assertSame(1, $game->fresh()->comments_count);
        $this->actingAs($this->admin)->patch(route('admin.comments.update', $comment), ['status' => 'spam']);
        $this->assertSame(0, $game->fresh()->comments_count);
        $this->assertSame(CommentStatus::Spam, $comment->fresh()->status);
        $this->assertSame($this->admin->id, $comment->fresh()->moderated_by);
    }

    public function test_reports_and_contact_messages_flow(): void
    {
        $game = $this->playable();

        // Khách báo lỗi
        $this->postJson(route('games.report', $game->id), ['type' => 'not_loading', 'message' => 'Màn hình đen', 'client' => ['viewport' => '390x844', 'webgl' => true]])
            ->assertOk();
        $report = GameReport::firstOrFail();
        $this->assertSame($game->current_version_id, $report->game_version_id);
        $this->actingAs($this->admin)->get(route('admin.reports.index'))->assertSee('Màn hình đen');
        $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), ['status' => 'resolved']);
        $this->assertSame('resolved', $report->fresh()->status->value);

        // Liên hệ (bot điền trường ẩn bị bỏ qua)
        $this->post(route('contact.send'), ['name' => 'Bot', 'email' => 'b@b.co', 'subject' => 'x', 'message' => 'spam spam spam', 'website' => 'http://spam']);
        $this->post(route('contact.send'), ['name' => 'An', 'email' => 'an@b.co', 'subject' => 'Hợp tác', 'message' => 'Mình muốn hợp tác phát hành game.'])
            ->assertSessionHas('status');
        $this->assertDatabaseCount('contact_messages', 1);
        $this->actingAs($this->admin)->get(route('admin.messages.index'))->assertSee('Hợp tác');
    }
}
