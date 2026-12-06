<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Đăng nhập bằng email + mật khẩu (Giai đoạn 5 bổ sung đăng ký, Google, quên mật khẩu) */
class LoginController extends Controller
{
    public function show(Request $request): View
    {
        // ?redirect=<url cùng website> => quay lại đúng trang (ví dụ game đang chơi) sau khi đăng nhập
        $redirect = (string) $request->query('redirect', '');
        if ($redirect !== '' && parse_url($redirect, PHP_URL_HOST) === parse_url(config('app.url'), PHP_URL_HOST)) {
            $request->session()->put('url.intended', $redirect);
        }

        return view('auth.login', ['googleEnabled' => GoogleController::enabled()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);

        if ($request->user()->isBanned()) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => __('Tài khoản đã bị khóa.')]);
        }

        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
