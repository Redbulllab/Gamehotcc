<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\QueuedResetPassword as ResetPassword;
use App\Notifications\QueuedVerifyEmail as VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_sends_verification_email_and_logs_in(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'Nguyễn An',
            'username' => 'Nguyen_An',
            'email' => 'an@example.com',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'an@example.com')->firstOrFail();
        $this->assertSame('nguyen_an', $user->username); // chuẩn hóa chữ thường
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_register_validation_messages_are_vietnamese(): void
    {
        User::factory()->create(['username' => 'taken', 'email' => 'taken@example.com']);
        $this->get('/vi'); // người dùng đang xem bản tiếng Việt (mặc định website là tiếng Anh)

        $this->from(route('register'))->post(route('register'), [
            'name' => 'A', 'username' => 'taken', 'email' => 'taken@example.com', 'password' => 'short', 'password_confirmation' => 'x',
        ])->assertSessionHasErrors(['name', 'username', 'email', 'password']);

        $errors = session('errors');
        $this->assertSame('Tên người dùng đã được sử dụng.', $errors->first('username'));
        $this->assertSame('Email đã được sử dụng.', $errors->first('email'));

        $this->post(route('register'), ['name' => 'Ok Name', 'username' => 'Có Dấu!', 'email' => 'a@b.co', 'password' => 'abc12345', 'password_confirmation' => 'abc12345'])
            ->assertSessionHasErrors('username');
        $this->post(route('register'), ['name' => 'Ok Name', 'username' => 'admin', 'email' => 'c@b.co', 'password' => 'abc12345', 'password_confirmation' => 'abc12345'])
            ->assertSessionHasErrors('username');
    }

    public function test_email_verification_link(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url)->assertRedirect(route('home'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Link bị sửa chữ ký => từ chối
        $other = User::factory()->unverified()->create();
        $this->actingAs($other)->get(route('verification.verify', ['id' => $other->id, 'hash' => sha1($other->email)]))->assertForbidden();
    }

    public function test_password_reset_flow_does_not_leak_registered_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $known = $this->post(route('password.email'), ['email' => 'reset@example.com']);
        $unknown = $this->post(route('password.email'), ['email' => 'nobody@example.com']);
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'reset@example.com', 'password' => 'moimoi123', 'password_confirmation' => 'moimoi123',
        ])->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => 'reset@example.com', 'password' => 'moimoi123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_redirect_param_only_allows_same_host(): void
    {
        $user = User::factory()->create(['password' => 'matkhau123']);

        $this->get(route('login', ['redirect' => 'https://evil.example/phish']));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'matkhau123'])->assertRedirect('/');

        $this->post(route('logout'));
        $this->get(route('login', ['redirect' => url('/game/ran-san-moi')]));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'matkhau123'])->assertRedirect(url('/game/ran-san-moi'));
    }

    public function test_banned_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['password' => 'matkhau123']);
        $user->forceFill(['banned_at' => now()])->save();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'matkhau123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function fakeGoogle(string $id, string $email, bool $verified = true, string $name = 'Trần Bình'): void
    {
        config(['services.google.client_id' => 'x', 'services.google.client_secret' => 'y']);

        $google = (new SocialiteUser)->setRaw(['email_verified' => $verified])->map([
            'id' => $id, 'name' => $name, 'email' => $email, 'avatar' => 'https://lh3.googleusercontent.com/a/x',
        ]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($google);
        // once(): gọi fakeGoogle lần 2 trong cùng test sẽ dùng kỳ vọng mới
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    public function test_google_login_creates_verified_account(): void
    {
        $this->fakeGoogle('g-1', 'binh@gmail.com');

        $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

        $user = User::where('google_id', 'g-1')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame('tran_binh', $user->username);
        $this->assertNull($user->password);
    }

    public function test_google_links_existing_account_only_when_email_verified(): void
    {
        $existing = User::factory()->create(['email' => 'link@gmail.com']);

        $this->fakeGoogle('g-2', 'link@gmail.com', verified: false);
        $this->get(route('auth.google.callback'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull($existing->fresh()->google_id);

        $this->fakeGoogle('g-2', 'link@gmail.com', verified: true);
        $this->get(route('auth.google.callback'));
        $this->assertAuthenticatedAs($existing);
        $this->assertSame('g-2', $existing->fresh()->google_id);
    }

    public function test_google_routes_hidden_when_not_configured(): void
    {
        config(['services.google.client_id' => null]);
        $this->get(route('auth.google'))->assertNotFound();
        $this->get(route('login'))->assertDontSee('Google');
    }

    public function test_auth_pages_follow_last_visited_language(): void
    {
        // Chưa xem trang nào => ngôn ngữ mặc định của website (tiếng Anh)
        $this->get(route('login'))->assertSee('Log in')->assertSee('<html lang="en">', false);

        $this->get('/vi')->assertOk();
        $this->get(route('login'))->assertSee('Đăng nhập')->assertSee('<html lang="vi">', false);

        $this->get('/')->assertOk();
        $this->get(route('login'))->assertSee('Log in');
    }
}
