<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\Game;
use App\Models\GameVersion;
use App\Models\User;
use App\Models\UserGameStat;
use App\Models\XpTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_profile_shows_level_badges_and_history(): void
    {
        $user = User::factory()->create(['name' => 'Cao Thủ', 'username' => 'caothu', 'xp' => 900, 'level' => 5, 'bio' => 'Thích game giải đố']);
        $badge = Badge::create(['key' => 'level_5', 'name' => ['vi' => 'Cấp 5', 'en' => 'Level 5']]);
        $user->badges()->attach($badge->id, ['awarded_at' => now()]);

        $game = Game::factory()->published()->create(['name' => ['vi' => 'Xếp gạch', 'en' => 'Block']]);
        $game->forceFill(['current_version_id' => GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready'])->id])->save();
        UserGameStat::create(['user_id' => $user->id, 'game_id' => $game->id, 'plays_count' => 7, 'total_seconds' => 3900, 'best_score' => 1234, 'first_played_at' => now(), 'last_played_at' => now()]);
        $user->favoriteGames()->attach($game->id);

        $this->get('/vi'); // xem bản tiếng Việt => tên huy hiệu + định dạng số kiểu Việt
        $this->get('/u/caothu')->assertOk()
            ->assertSee('Cao Thủ')->assertSee('Cấp 5')->assertSee('Thích game giải đố')
            ->assertSee('Xếp gạch')->assertSee('1.234')->assertSee('1h 5m')
            ->assertSee('<link rel="canonical" href="'.url('/u/caothu').'">', false)
            ->assertDontSee('Chỉnh sửa hồ sơ');
        // Chủ hồ sơ thấy nút chỉnh sửa và đổi ảnh đại diện
        $this->actingAs($user)->get('/u/caothu')->assertSee('Chỉnh sửa hồ sơ')->assertSee(route('account.edit'), false);
        auth()->logout();

        $user->forceFill(['banned_at' => now()])->save();
        $this->get('/u/caothu')->assertNotFound();
    }

    public function test_update_profile_and_username_uniqueness(): void
    {
        User::factory()->create(['username' => 'taken']);
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.profile'), ['name' => 'Tên Mới', 'username' => 'taken', 'locale' => 'vi'])
            ->assertSessionHasErrors('username');
        $this->actingAs($user)->put(route('account.profile'), ['name' => 'Tên Mới', 'username' => 'TenMoi', 'bio' => 'Xin chào', 'locale' => 'en'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame(['Tên Mới', 'tenmoi', 'Xin chào', 'en'], [$user->name, $user->username, $user->bio, $user->locale]);
    }

    public function test_avatar_is_cropped_to_square_webp(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg', 800, 500)])
            ->assertSessionHasNoErrors();

        $path = $user->fresh()->avatar_path;
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([256, 256], [$w, $h]);

        // Đổi ảnh => xóa ảnh cũ
        $this->actingAs($user)->post(route('account.avatar'), ['avatar' => UploadedFile::fake()->image('b.png', 300, 300)]);
        Storage::disk('public')->assertMissing($path);

        $this->actingAs($user)->post(route('account.avatar'), ['avatar' => UploadedFile::fake()->create('x.php', 10, 'text/plain')])
            ->assertSessionHasErrors('avatar');
    }

    public function test_change_password_requires_current_unless_google_only(): void
    {
        $user = User::factory()->create(['password' => 'cu123456']);

        $this->actingAs($user)->put(route('account.password'), ['current_password' => 'sai', 'password' => 'moi12345', 'password_confirmation' => 'moi12345'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put(route('account.password'), ['current_password' => 'cu123456', 'password' => 'moi12345', 'password_confirmation' => 'moi12345'])
            ->assertSessionHasNoErrors();

        $google = User::factory()->create(['password' => null, 'google_id' => 'g']);
        $this->actingAs($google)->put(route('account.password'), ['password' => 'dat12345', 'password_confirmation' => 'dat12345'])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($google->fresh()->password);
    }

    public function test_delete_account(): void
    {
        $user = User::factory()->create(['username' => 'bye', 'password' => 'matkhau123']);

        $this->actingAs($user)->delete(route('account.destroy'), ['confirm_username' => 'sai', 'delete_password' => 'matkhau123'])
            ->assertSessionHasErrors('confirm_username');
        $this->actingAs($user)->delete(route('account.destroy'), ['confirm_username' => 'bye', 'delete_password' => 'matkhau123'])
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_daily_login_xp_is_awarded_once_per_day(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/');
        $this->actingAs($user)->get('/');
        $this->assertSame(config('worldgame.xp.daily_login'), $user->fresh()->xp);

        $this->travel(1)->days();
        $this->actingAs($user)->get('/');
        $this->assertSame(2, XpTransaction::where('user_id', $user->id)->where('reason', 'daily_login')->count());
    }
}
