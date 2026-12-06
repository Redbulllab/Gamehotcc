@extends('layouts.app')

@section('title', __('Cài đặt tài khoản'))
@section('noindex', '1')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-extrabold">{{ __('Cài đặt tài khoản') }}</h1>
            <a href="{{ $user->profileUrl() }}" class="text-sm text-brand-400 hover:underline">{{ __('Xem hồ sơ') }} →</a>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
        @endif

        @unless ($user->hasVerifiedEmail())
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                <span>{{ __('Email chưa được xác minh. Cần xác minh để bình luận.') }}</span>
                <form method="POST" action="{{ route('verification.send') }}">@csrf
                    <button class="font-semibold underline">{{ __('Gửi lại email xác minh') }}</button>
                </form>
            </div>
        @endunless

        {{-- Ảnh đại diện --}}
        <section class="rounded-2xl bg-ink-800 p-5">
            <h2 class="font-bold">{{ __('Ảnh đại diện') }}</h2>
            <div class="mt-4 flex flex-wrap items-center gap-5">
                <img src="{{ $user->avatarUrl() }}" alt="" class="size-20 rounded-2xl bg-ink-700 object-cover" width="80" height="80">
                <form method="POST" action="{{ route('account.avatar') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required
                           class="text-sm file:mr-3 file:rounded-md file:border-0 file:bg-ink-700 file:px-3 file:py-1.5 file:text-slate-100">
                    <button class="rounded-lg bg-brand-500 px-4 py-1.5 text-sm font-semibold hover:bg-brand-600">{{ __('Tải lên') }}</button>
                </form>
                @if ($user->avatar_path)
                    <form method="POST" action="{{ route('account.avatar.destroy') }}">@csrf @method('DELETE')
                        <button class="text-sm text-rose-300 hover:underline">{{ __('Xóa ảnh') }}</button>
                    </form>
                @endif
            </div>
            <p class="mt-2 text-xs text-slate-500">{{ __('JPG, PNG, WebP hoặc GIF, tối đa 2 MB. Ảnh được cắt vuông tự động.') }}</p>
            @error('avatar') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </section>

        {{-- Hồ sơ --}}
        <section class="rounded-2xl bg-ink-800 p-5">
            <h2 class="font-bold">{{ __('Hồ sơ') }}</h2>
            <form method="POST" action="{{ route('account.profile') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <x-field name="name" :label="__('Tên hiển thị')" :value="$user->name" required maxlength="50" />
                <x-field name="username" :label="__('Tên người dùng')" :value="$user->username" required maxlength="30" pattern="[a-z0-9_]{3,30}"
                         :hint="__('Đổi tên người dùng sẽ đổi đường dẫn hồ sơ của bạn.')" />
                <x-field name="bio" type="textarea" :label="__('Giới thiệu')" :value="$user->bio" maxlength="300" />
                <div>
                    <label for="f-locale" class="text-sm font-medium text-slate-300">{{ __('Ngôn ngữ') }}</label>
                    <select id="f-locale" name="locale" class="mt-1 w-full rounded-lg border border-white/10 bg-ink-900 px-3 py-2">
                        @foreach (config('worldgame.locales') as $code => $info)
                            <option value="{{ $code }}" @selected(old('locale', $user->locale) === $code)>{{ $info['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="text-sm text-slate-400">{{ __('Email') }}: <span class="text-slate-200">{{ $user->email }}</span></div>
                <button class="rounded-lg bg-brand-500 px-5 py-2 font-semibold hover:bg-brand-600">{{ __('Lưu') }}</button>
            </form>
        </section>

        {{-- Mật khẩu --}}
        <section class="rounded-2xl bg-ink-800 p-5">
            <h2 class="font-bold">{{ $user->password ? __('Đổi mật khẩu') : __('Đặt mật khẩu') }}</h2>
            @unless ($user->password)
                <p class="mt-1 text-sm text-slate-400">{{ __('Bạn đang đăng nhập bằng Google. Đặt mật khẩu để có thể đăng nhập bằng email.') }}</p>
            @endunless
            <form method="POST" action="{{ route('account.password') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                @if ($user->password)
                    <x-field name="current_password" type="password" :label="__('Mật khẩu hiện tại')" required autocomplete="current-password" />
                @endif
                <x-field name="password" type="password" :label="__('Mật khẩu mới')" required autocomplete="new-password" :hint="__('Ít nhất 8 ký tự, gồm chữ và số.')" />
                <x-field name="password_confirmation" type="password" :label="__('Nhập lại mật khẩu')" required autocomplete="new-password" />
                <button class="rounded-lg bg-brand-500 px-5 py-2 font-semibold hover:bg-brand-600">{{ __('Lưu mật khẩu') }}</button>
            </form>
        </section>

        {{-- Xóa tài khoản --}}
        <section class="rounded-2xl border border-rose-500/30 bg-rose-950/20 p-5" x-data="{ open: {{ $errors->hasAny(['confirm_username', 'delete_password']) ? 'true' : 'false' }} }">
            <h2 class="font-bold text-rose-300">{{ __('Xóa tài khoản') }}</h2>
            <p class="mt-1 text-sm text-slate-400">{{ __('Xóa vĩnh viễn tài khoản cùng điểm số, thành tích, tiến trình và bình luận. Không thể hoàn tác.') }}</p>
            <button type="button" x-show="!open" x-on:click="open = true" class="mt-3 rounded-lg border border-rose-500/50 px-4 py-2 text-sm text-rose-300 hover:bg-rose-500/10">{{ __('Tôi muốn xóa tài khoản') }}</button>
            <form x-show="open" x-cloak method="POST" action="{{ route('account.destroy') }}" class="mt-4 space-y-4">
                @csrf @method('DELETE')
                <x-field name="confirm_username" :label="__('Nhập :username để xác nhận', ['username' => $user->username])" required autocomplete="off" />
                @if ($user->password)
                    <x-field name="delete_password" type="password" :label="__('Mật khẩu')" required autocomplete="current-password" />
                @endif
                <button class="rounded-lg bg-rose-600 px-5 py-2 font-semibold hover:bg-rose-500">{{ __('Xóa vĩnh viễn') }}</button>
            </form>
        </section>
    </div>
@endsection
