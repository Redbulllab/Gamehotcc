@extends('layouts.app')

@section('title', __('Xác minh email'))
@section('noindex', '1')

@section('content')
    <x-auth-card :title="__('Xác minh email')">
        <p class="text-sm leading-relaxed text-slate-300">
            {{ __('Chúng tôi đã gửi liên kết xác minh tới :email. Hãy mở email và bấm vào liên kết để hoàn tất đăng ký.', ['email' => auth()->user()->email]) }}
        </p>
        <p class="mt-3 text-sm text-slate-400">{{ __('Bạn vẫn có thể chơi game ngay. Cần xác minh email để bình luận.') }}</p>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button class="rounded-lg bg-brand-500 px-4 py-2 font-semibold hover:bg-brand-600">{{ __('Gửi lại email') }}</button>
            </form>
            <a href="{{ route('home') }}" class="text-sm text-slate-300 hover:text-white">{{ __('Chơi game ngay') }} →</a>
        </div>
    </x-auth-card>
@endsection
