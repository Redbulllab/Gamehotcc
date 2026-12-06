<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'username' => ['required', 'regex:/^[a-z0-9_]{3,30}$/', 'unique:users,username', 'not_in:admin,root,support,moderator,worldgame'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::create($data + ['locale' => app()->getLocale()]);

        event(new Registered($user)); // gửi email xác minh
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
