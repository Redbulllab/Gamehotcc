@extends('layouts.app')

@section('title', __('Đặt lại mật khẩu'))
@section('noindex', '1')

@section('content')
    <x-auth-card :title="__('Đặt lại mật khẩu')">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" type="email" :label="__('Email')" :value="$email" required autocomplete="username" />
            <x-field name="password" type="password" :label="__('Mật khẩu mới')" required autofocus autocomplete="new-password"
                     :hint="__('Ít nhất 8 ký tự, gồm chữ và số.')" />
            <x-field name="password_confirmation" type="password" :label="__('Nhập lại mật khẩu')" required autocomplete="new-password" />
            <button class="w-full rounded-lg bg-brand-500 py-2.5 font-semibold hover:bg-brand-600">{{ __('Đặt lại mật khẩu') }}</button>
        </form>
    </x-auth-card>
@endsection
