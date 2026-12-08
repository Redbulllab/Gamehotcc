@extends('layouts.app')

@section('title', __('Đăng nhập'))
@section('noindex', '1')

@section('content')
    <x-auth-card :title="__('Đăng nhập')" :subtitle="__('Lưu điểm, lên bảng xếp hạng và chơi tiếp trên mọi thiết bị.')">
        @include('auth.partials.social-buttons')
        @include('auth.partials.login-form')

        <x-slot:footer>
            {{ __('Chưa có tài khoản?') }}
            <a href="{{ route('register') }}" class="font-semibold text-brand-400 hover:underline">{{ __('Đăng ký miễn phí') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
