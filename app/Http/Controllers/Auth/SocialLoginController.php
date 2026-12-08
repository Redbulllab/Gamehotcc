<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Contracts\User as SocialUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Đăng nhập Google / Facebook (OAuth qua Laravel Socialite).
 * Cần {GOOGLE|FACEBOOK}_CLIENT_ID và _CLIENT_SECRET; redirect URI: {APP_URL}/auth/{google|facebook}/callback
 */
class SocialLoginController extends Controller
{
    public const PROVIDERS = ['google' => 'Google', 'facebook' => 'Facebook'];

    /** Các nhà cung cấp đã cấu hình khóa, theo thứ tự hiển thị */
    public static function enabled(): array
    {
        return array_keys(array_filter(self::PROVIDERS, fn ($label, $provider) => filled(config("services.$provider.client_id"))
            && filled(config("services.$provider.client_secret")), ARRAY_FILTER_USE_BOTH));
    }

    public function redirect(Request $request, string $provider): SymfonyRedirect
    {
        abort_unless(in_array($provider, self::enabled(), true), 404);
        $this->rememberRedirect($request);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, self::enabled(), true), 404);

        try {
            $social = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            report($e);

            return $this->fail(__('Đăng nhập :provider thất bại, vui lòng thử lại.', ['provider' => self::PROVIDERS[$provider]]));
        }

        // Facebook đăng ký bằng số điện thoại không trả email; tài khoản trên website cần email
        if (blank($social->getEmail())) {
            return $this->fail(__('Tài khoản :provider chưa có email. Hãy đăng ký bằng email.', ['provider' => self::PROVIDERS[$provider]]));
        }

        $column = $provider.'_id';
        $emailVerified = $this->emailVerified($provider, $social);
        $user = User::where($column, $social->getId())->first();

        if (! $user) {
            $existing = User::where('email', $social->getEmail())->first();
            if ($existing) {
                // Chỉ liên kết vào tài khoản sẵn có khi nhà cung cấp xác nhận email => tránh chiếm tài khoản
                if (! $emailVerified) {
                    return $this->fail(__('Email này đã có tài khoản. Hãy đăng nhập bằng mật khẩu.'));
                }
                $existing->forceFill([$column => $social->getId()]);
                $existing->email_verified_at ??= now();
                $existing->avatar_path ??= $social->getAvatar();
                $existing->save();
                $user = $existing;
            }
        }

        if (! $user) {
            $user = User::create([
                'name' => $social->getName() ?: 'Player',
                'username' => User::generateUsername($social->getName() ?: (string) strstr((string) $social->getEmail(), '@', true)),
                'email' => $social->getEmail(),
                $column => $social->getId(),
                'avatar_path' => $social->getAvatar(),
                'locale' => app()->getLocale(),
            ]);
            if ($emailVerified) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        if ($user->isBanned()) {
            return $this->fail(__('Tài khoản đã bị khóa.'));
        }

        Auth::login($user, true);
        session()->regenerate();

        return redirect()->intended(route('home'));
    }

    /** Google báo rõ email_verified; Facebook chỉ trả email đã được xác nhận */
    private function emailVerified(string $provider, SocialUser $social): bool
    {
        return $provider === 'facebook' || (bool) ($social->user['email_verified'] ?? $social->user['verified_email'] ?? false);
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
