@extends('layouts.app')

@section('title', __('Đăng ký'))
@section('noindex', '1')

@section('content')
    <x-auth-card :title="__('Tạo tài khoản')" :subtitle="__('Miễn phí. Lưu điểm lên bảng xếp hạng, nhận huy hiệu và lên cấp.')">
        @if (\App\Http\Controllers\Auth\GoogleController::enabled())
            @include('auth.partials.google-button')
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-4"
              x-data="{ name: @js(old('name', '')), username: @js(old('username', '')), touched: {{ old('username') ? 'true' : 'false' }} }">
            @csrf
            <x-field name="name" :label="__('Tên hiển thị')" required maxlength="50" autocomplete="nickname"
                     x-model="name" x-on:input="if (!touched) username = name.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/gi, 'd').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 20)" />
            <x-field name="username" :label="__('Tên người dùng')" required maxlength="30" autocomplete="username"
                     x-model="username" x-on:input="touched = true" pattern="[a-z0-9_]{3,30}"
                     :hint="__('Dùng cho đường dẫn hồ sơ: :url', ['url' => url('/u').'/…'])" />
            <x-field name="email" type="email" :label="__('Email')" required autocomplete="email" />
            <x-field name="password" type="password" :label="__('Mật khẩu')" required autocomplete="new-password"
                     :hint="__('Ít nhất 8 ký tự, gồm chữ và số.')" />
            <x-field name="password_confirmation" type="password" :label="__('Nhập lại mật khẩu')" required autocomplete="new-password" />
            <p class="text-xs text-slate-400">
                {!! __('Bằng việc đăng ký, bạn đồng ý với :terms và :privacy.', [
                    'terms' => '<a href="'.e(lroute('terms')).'" class="text-brand-400 underline" target="_blank">'.e(__('Điều khoản sử dụng')).'</a>',
                    'privacy' => '<a href="'.e(lroute('privacy')).'" class="text-brand-400 underline" target="_blank">'.e(__('Chính sách bảo mật')).'</a>',
                ]) !!}
            </p>
            <button class="w-full rounded-lg bg-brand-500 py-2.5 font-semibold hover:bg-brand-600">{{ __('Đăng ký') }}</button>
        </form>

        <x-slot:footer>
            {{ __('Đã có tài khoản?') }}
            <a href="{{ route('login') }}" class="font-semibold text-brand-400 hover:underline">{{ __('Đăng nhập') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
