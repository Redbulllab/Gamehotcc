@extends('layouts.admin')

@php
    $name = \App\Models\Page::KEYS[$page->key] ?? $page->key;
    $value = fn (string $field, string $locale) => old("{$field}_{$locale}", $page->getTranslation($field, $locale, false));
@endphp

@section('title', $name)

@section('content')
    <a href="{{ route('admin.pages.index') }}" class="text-sm text-slate-400 hover:text-white">← Trang nội dung</a>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="text-3xl font-bold tracking-tight">{{ $name }}</h1>
        <a href="{{ lroute($page->key) }}" target="_blank" class="text-sm text-brand-400 hover:underline">Xem trên website ↗</a>
    </div>

    <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="mt-6">
        @csrf @method('PUT')
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach (['vi', 'en'] as $locale)
                <x-admin.locale-panel :locale="$locale" class="bg-ink-800! p-5!">
                    <label class="block">
                        <span class="wg-label">Tiêu đề @if ($locale === 'vi')<span class="text-rose-400">*</span>@endif</span>
                        <input name="title_{{ $locale }}" value="{{ $value('title', $locale) }}" maxlength="200" @required($locale === 'vi') class="wg-input">
                    </label>
                    <label class="block">
                        <span class="wg-label">Mô tả SEO <span class="text-slate-500">· tối đa 300 ký tự</span></span>
                        <textarea name="description_{{ $locale }}" rows="2" maxlength="300" class="wg-input resize-y">{{ $value('description', $locale) }}</textarea>
                    </label>
                    <label class="block">
                        <span class="wg-label">Câu dẫn <span class="text-slate-500">· hiện dưới tiêu đề (trang Giới thiệu, Liên hệ)</span></span>
                        <textarea name="lead_{{ $locale }}" rows="2" maxlength="500" class="wg-input resize-y">{{ $value('lead', $locale) }}</textarea>
                    </label>
                    <label class="block">
                        <span class="wg-label">Nội dung <span class="text-slate-500">· Markdown</span></span>
                        <textarea name="body_{{ $locale }}" rows="24" maxlength="100000" class="wg-input resize-y font-mono text-xs leading-relaxed">{{ $value('body', $locale) }}</textarea>
                    </label>
                </x-admin.locale-panel>
            @endforeach
        </div>
        @include('admin.partials.markdown-help')
        <div class="mt-5 flex justify-end">
            <button class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-semibold hover:bg-brand-600">Lưu trang</button>
        </div>
    </form>
@endsection
