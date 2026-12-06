@extends('layouts.app')

@section('title', __('Liên hệ'))
@section('description', __('Liên hệ :site: góp ý, báo lỗi, hợp tác.', ['site' => config('app.name')]))

@section('content')
    <x-auth-card :title="__('Liên hệ')" :subtitle="__('Góp ý, báo lỗi hay hợp tác – chúng tôi luôn sẵn lòng lắng nghe.')">
        <form method="POST" action="{{ route('contact.send') }}" class="space-y-4">
            @csrf
            {{-- Bẫy bot: người dùng thật không thấy trường này --}}
            <div class="hidden" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
            <x-field name="name" :label="__('Tên của bạn')" :value="auth()->user()?->name" required maxlength="100" />
            <x-field name="email" type="email" :label="__('Email')" :value="auth()->user()?->email" required />
            <x-field name="subject" :label="__('Tiêu đề')" required maxlength="200" />
            <x-field name="message" type="textarea" :label="__('Nội dung')" required minlength="10" maxlength="5000" rows="6" />
            <button class="w-full rounded-lg bg-brand-500 py-2.5 font-semibold hover:bg-brand-600">{{ __('Gửi') }}</button>
        </form>
        <x-slot:footer>{{ __('Hoặc email:') }} <a href="mailto:{{ config('worldgame.legal.email') }}" class="text-brand-400">{{ config('worldgame.legal.email') }}</a></x-slot:footer>
    </x-auth-card>
@endsection
