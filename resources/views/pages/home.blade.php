@extends('layouts.app')
@use(App\Support\SiteSettings)

@push('jsonld')
    {{-- Schema.org WebSite + ô tìm kiếm trên kết quả Google --}}
    {!! jsonld([
        '@type' => 'WebSite',
        'name' => config('app.name'),
        'url' => lroute('home'),
        'inLanguage' => app()->getLocale(),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => ['@type' => 'EntryPoint', 'urlTemplate' => lroute('search').'?q={search_term_string}'],
            'query-input' => 'required name=search_term_string',
        ],
        'publisher' => ['@type' => 'Organization', 'name' => config('app.name'), 'url' => url('/'), 'logo' => asset('icons/icon-512.png')],
    ]) !!}
@endpush

@php
    // "Game Hành động" / "Action games" – tên đã có chữ game (vd "3D Games", "Game 3D") thì giữ nguyên
    $catTitle = fn ($c) => \Illuminate\Support\Str::contains(mb_strtolower($c->name), 'game') ? $c->name : __('Game :category', ['category' => $c->name]);
@endphp

@section('content')
    <h1 class="sr-only">{{ config('app.name') }} – {{ __('Chơi game miễn phí trên trình duyệt') }}</h1>

    {{-- Thẻ thể loại: cuộn ngang --}}
    @if ($categories->isNotEmpty())
        <nav class="wg-cat-strip" aria-label="{{ __('Thể loại') }}"
             x-data="{ more: false, check() { const s = $refs.track; this.more = s.scrollLeft + s.clientWidth < s.scrollWidth - 4 } }"
             x-init="check()" x-on:resize.window.debounce.150ms="check()">
            <div class="wg-cat-track" x-ref="track" x-on:scroll.debounce.50ms="check()">
                @foreach ($categories as $category)
                    <a href="{{ lroute('categories.show', $category) }}" class="wg-cat-card">
                        <span class="wg-cat-icon" aria-hidden="true"><x-category-icon :category="$category" /></span>
                        <span class="wg-cat-name">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
            <button type="button" class="wg-cat-next" x-show="more" x-cloak x-transition.opacity
                    x-on:click="$refs.track.scrollBy({ left: $refs.track.clientWidth * 0.8, behavior: 'smooth' })"
                    aria-label="{{ __('Xem thêm danh mục') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </button>
        </nav>
    @endif

    <x-game-grid :games="$popular" icon="🔥" :title="__('Đang được chơi nhiều')" :more-url="lroute('games.popular')" :eager="5" featured />

    <x-ad-slot name="home_top" class="mt-8" :min-height="90" />

    <x-game-grid :games="$new" icon="✨" :title="__('Game mới ra mắt')" :more-url="lroute('games.new')" class="mt-10" />

    @foreach ($categoryRows as $row)
        <x-game-grid :games="$row['games']" :category="$row['category']" :title="$catTitle($row['category'])"
                     :more-url="lroute('categories.show', $row['category'])" class="mt-10" />
    @endforeach

    @if ($totalGames === 0)
        <p class="mt-10 text-center text-slate-400">{{ __('Chưa có game nào được xuất bản.') }}</p>
    @else
        @php
            $blog = app(\App\Services\Content\ContentRepository::class);
            $latestPosts = array_slice($blog->posts(), 0, 3);
            $postCovers = $blog->covers($latestPosts);
        @endphp
        @if ($latestPosts)
            <section class="mt-12">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold tracking-tight sm:text-xl">📰 {{ __('Mẹo & hướng dẫn chơi game') }}</h2>
                    <a href="{{ lroute('blog.index') }}" class="shrink-0 text-sm font-semibold text-brand-400 hover:underline">{{ __('Xem tất cả') }} →</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($latestPosts as $post)
                        <x-post-card :post="$post" :cover="$postCovers[$post->key] ?? null" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Giới thiệu (SEO): sửa ở Quản trị › Cấu hình website --}}
        <section class="mt-12 rounded-2xl bg-ink-800 p-6 ring-1 ring-white/5 sm:p-8">
            @php $replace = ['app' => config('app.name'), 'count' => $totalGames] @endphp
            <h2 class="text-xl font-extrabold sm:text-2xl">{{ SiteSettings::text('home_heading', $replace) }}</h2>
            <p class="mt-3 max-w-4xl whitespace-pre-line text-slate-400">{{ SiteSettings::text('home_intro', $replace) }}</p>
        </section>
    @endif
@endsection
