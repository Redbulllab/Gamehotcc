{{-- Form email + mật khẩu, dùng chung cho trang đăng nhập và popup. $redirect: trang quay lại sau khi đăng nhập --}}
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf
    @isset($redirect)<input type="hidden" name="redirect" value="{{ $redirect }}">@endisset
    <x-field id="login-email" name="email" type="email" :label="__('Email')" required autocomplete="username" placeholder="name@example.com" class="h-12 rounded-full! px-5!" />
    <div>
        <x-field id="login-password" name="password" type="password" :label="__('Mật khẩu')" required autocomplete="current-password" class="h-12 rounded-full! px-5!" />
        <div class="mt-1 text-right">
            <a href="{{ route('password.request') }}" class="text-xs text-brand-400 hover:underline">{{ __('Quên mật khẩu?') }}</a>
        </div>
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-300">
        <input type="checkbox" name="remember" class="rounded" checked> {{ __('Ghi nhớ đăng nhập') }}
    </label>
    <button class="h-12 w-full rounded-full bg-brand-400 font-bold text-ink-900 transition hover:brightness-110">{{ __('Đăng nhập') }}</button>
</form>
