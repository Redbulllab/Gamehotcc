@extends('layouts.admin')

@section('title', 'Trang nội dung')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Trang nội dung</h1>
    <p class="mt-1 text-sm text-slate-400">Các trang liên kết ở chân trang website. Mỗi trang có bản tiếng Việt và tiếng Anh.</p>

    <ul class="mt-6 divide-y divide-white/5 overflow-hidden rounded-xl border border-white/10 bg-ink-800 shadow-sm">
        @foreach ($pages as $page)
            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <a href="{{ route('admin.pages.edit', $page) }}" class="font-semibold hover:text-brand-400">{{ \App\Models\Page::KEYS[$page->key] ?? $page->key }}</a>
                    <div class="truncate text-xs text-slate-400">
                        {{ $page->getTranslation('title', 'vi', false) }} · {{ $page->getTranslation('title', 'en', false) ?: 'Chưa có bản tiếng Anh' }}
                    </div>
                </div>
                <span class="text-xs text-slate-500">Sửa {{ $page->updated_at->format('d/m/Y') }}</span>
                <a href="{{ lroute($page->key) }}" target="_blank" class="text-sm text-slate-400 hover:text-white">Xem ↗</a>
                <a href="{{ route('admin.pages.edit', $page) }}" class="rounded-lg bg-brand-500 px-3 py-1.5 text-sm font-semibold hover:bg-brand-600">Sửa</a>
            </li>
        @endforeach
    </ul>
@endsection
