<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Đăng nhập Google (OAuth qua Laravel Socialite).
 * Cần GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET; redirect URI: {APP_URL}/auth/google/callback
 */
class GoogleController extends Controller
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): SymfonyRedirect
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['email' => __('Đăng nhập Google thất bại, vui lòng thử lại.')]);
        }

        $emailVerified = (bool) ($google->user['email_verified'] ?? $google->user['verified_email'] ?? false);

        $user = User::where('google_id', $google->getId())->first();

        if (! $user && $google->getEmail()) {
            $existing = User::where('email', $google->getEmail())->first();
            if ($existing) {
                // Chỉ liên kết vào tài khoản sẵn có khi Google xác nhận email => tránh chiếm tài khoản
                if (! $emailVerified) {
                    return redirect()->route('login')->withErrors(['email' => __('Email này đã có tài khoản. Hãy đăng nhập bằng mật khẩu.')]);
                }
                $existing->forceFill(['google_id' => $google->getId()]);
                $existing->email_verified_at ??= now();
                $existing->avatar_path ??= $google->getAvatar();
                $existing->save();
                $user = $existing;
            }
        }

        if (! $user) {
            $user = User::create([
                'name' => $google->getName() ?: 'Player',
                'username' => User::generateUsername($google->getName() ?: (string) strstr((string) $google->getEmail(), '@', true)),
                'email' => $google->getEmail(),
                'google_id' => $google->getId(),
                'avatar_path' => $google->getAvatar(),
                'locale' => app()->getLocale(),
            ]);
            if ($emailVerified) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        if ($user->isBanned()) {
            return redirect()->route('login')->withErrors(['email' => __('Tài khoản đã bị khóa.')]);
        }

        Auth::login($user, true);
        session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
