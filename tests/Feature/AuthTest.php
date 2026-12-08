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

    private function fakeSocial(string $provider, string $id, ?string $email, bool $verified = true, string $name = 'Trần Bình'): void
    {
        config(["services.$provider.client_id" => 'x', "services.$provider.client_secret" => 'y']);

        $social = (new SocialiteUser)->setRaw(['email_verified' => $verified])->map([
            'id' => $id, 'name' => $name, 'email' => $email, 'avatar' => 'https://example.com/a.png',
        ]);
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($social);
        // once(): gọi fakeSocial lần 2 trong cùng test sẽ dùng kỳ vọng mới
        Socialite::shouldReceive('driver')->with($provider)->once()->andReturn($driver);
    }

    public function test_google_login_creates_verified_account(): void
    {
        $this->fakeSocial('google', 'g-1', 'binh@gmail.com');

        $this->get(route('auth.social.callback', 'google'))->assertRedirect(route('home'));

        $user = User::where('google_id', 'g-1')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame('tran_binh', $user->username);
        $this->assertNull($user->password);
    }

    public function test_google_links_existing_account_only_when_email_verified(): void
    {
        $existing = User::factory()->create(['email' => 'link@gmail.com']);

        $this->fakeSocial('google', 'g-2', 'link@gmail.com', verified: false);
        $this->get(route('auth.social.callback', 'google'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull($existing->fresh()->google_id);

        $this->fakeSocial('google', 'g-2', 'link@gmail.com', verified: true);
        $this->get(route('auth.social.callback', 'google'));
        $this->assertAuthenticatedAs($existing);
        $this->assertSame('g-2', $existing->fresh()->google_id);
    }

    public function test_facebook_login_creates_and_links_accounts(): void
    {
        // Không có email (đăng ký Facebook bằng số điện thoại) => không tạo tài khoản
        $this->fakeSocial('facebook', 'f-0', null);
        $this->get(route('auth.social.callback', 'facebook'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->fakeSocial('facebook', 'f-1', 'an@example.com', name: 'Lê An');
        $this->get(route('auth.social.callback', 'facebook'))->assertRedirect(route('home'));
        $user = User::where('facebook_id', 'f-1')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail());

        // Tài khoản email sẵn có được liên kết (Facebook chỉ trả email đã xác nhận)
        $this->post(route('logout'));
        $existing = User::factory()->create(['email' => 'cu@example.com']);
        $this->fakeSocial('facebook', 'f-2', 'cu@example.com');
        $this->get(route('auth.social.callback', 'facebook'));
        $this->assertAuthenticatedAs($existing);
        $this->assertSame('f-2', $existing->fresh()->facebook_id);
    }

    public function test_social_routes_hidden_when_not_configured(): void
    {
        config(['services.google.client_id' => null, 'services.facebook.client_id' => null]);
        $this->get(route('auth.social', 'google'))->assertNotFound();
        $this->get(route('auth.social', 'facebook'))->assertNotFound();
        $this->get('/auth/twitter')->assertNotFound();
        $this->get(route('login'))->assertDontSee('Google')->assertDontSee('Facebook');

        config(['services.facebook.client_id' => 'x', 'services.facebook.client_secret' => 'y']);
        $this->get(route('login'))->assertSee('Continue with Facebook')->assertDontSee('Google');
    }

    public function test_guest_header_opens_login_popup_that_returns_to_current_page(): void
    {
        $this->get('/')->assertSee('wg:login')->assertSee('login-modal-title', false)
            ->assertSee('name="redirect" value="'.url('/').'"', false);
        $this->get(route('login'))->assertDontSee('login-modal-title', false);

        $user = User::factory()->create(['password' => 'matkhau123']);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'matkhau123', 'redirect' => url('/vi')])
            ->assertRedirect(url('/vi'));
        $this->get('/')->assertDontSee('login-modal-title', false);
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
