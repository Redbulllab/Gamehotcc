@extends('layouts.app')

@section('title', __('Đăng nhập'))
@section('noindex', '1')

@section('content')
    <x-auth-card :title="__('Đăng nhập')" :subtitle="__('Lưu điểm, mở khóa thành tích và chơi tiếp trên mọi thiết bị.')">
        @if ($googleEnabled)
            @include('auth.partials.google-button')
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-field name="email" type="email" :label="__('Email')" required autofocus autocomplete="username" />
            <div>
                <x-field name="password" type="password" :label="__('Mật khẩu')" required autocomplete="current-password" />
                <div class="mt-1 text-right">
                    <a href="{{ route('password.request') }}" class="text-xs text-brand-400 hover:underline">{{ __('Quên mật khẩu?') }}</a>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input type="checkbox" name="remember" class="rounded" checked> {{ __('Ghi nhớ đăng nhập') }}
            </label>
            <button class="w-full rounded-lg bg-brand-500 py-2.5 font-semibold hover:bg-brand-600">{{ __('Đăng nhập') }}</button>
        </form>

        <x-slot:footer>
            {{ __('Chưa có tài khoản?') }}
            <a href="{{ route('register') }}" class="font-semibold text-brand-400 hover:underline">{{ __('Đăng ký miễn phí') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
