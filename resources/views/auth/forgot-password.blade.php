@extends('layouts.app')

@section('title', __('Quên mật khẩu'))
@section('noindex', '1')

@section('content')
    <x-auth-card :title="__('Quên mật khẩu')" :subtitle="__('Nhập email, chúng tôi sẽ gửi liên kết đặt lại mật khẩu.')">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-field name="email" type="email" :label="__('Email')" required autofocus autocomplete="email" />
            <button class="w-full rounded-lg bg-brand-500 py-2.5 font-semibold hover:bg-brand-600">{{ __('Gửi liên kết') }}</button>
        </form>
        <x-slot:footer>
            <a href="{{ route('login') }}" class="text-brand-400 hover:underline">← {{ __('Quay lại đăng nhập') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
