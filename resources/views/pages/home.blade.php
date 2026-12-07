@extends('layouts.app')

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
        <nav class="-mx-3 mb-6 flex gap-3 overflow-x-auto px-3 pb-1 [scrollbar-width:none] sm:-mx-4 sm:px-4" aria-label="{{ __('Thể loại') }}">
            @foreach ($categories as $category)
                <a href="{{ lroute('categories.show', $category) }}"
                   class="flex h-20 w-40 shrink-0 flex-col justify-between rounded-xl bg-ink-800 p-3 ring-1 ring-white/10 transition hover:bg-ink-700 hover:ring-brand-400">
                    <span class="text-2xl leading-none" aria-hidden="true">{{ $category->icon }}</span>
                    <span class="truncate text-sm font-semibold">{{ $category->name }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <x-game-grid :games="$popular" icon="🔥" :title="__('Đang được chơi nhiều')" :more-url="lroute('games.popular')" :eager="5" featured />

    <x-ad-slot name="home_top" class="mt-8" :min-height="90" />

    <x-game-grid :games="$new" icon="✨" :title="__('Game mới ra mắt')" :more-url="lroute('games.new')" class="mt-10" />

    @foreach ($categoryRows as $row)
        <x-game-grid :games="$row['games']" :icon="$row['category']->icon" :title="$catTitle($row['category'])"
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

        {{-- Giới thiệu (SEO) --}}
        <section class="mt-12 rounded-2xl bg-ink-800 p-6 ring-1 ring-white/5 sm:p-8">
            <h2 class="text-xl font-extrabold sm:text-2xl">{{ __('Game online miễn phí – chơi ngay trên trình duyệt') }}</h2>
            <p class="mt-3 max-w-4xl text-slate-400">
                {{ __(':app là nơi chơi game HTML5 miễn phí do chính chúng tôi phát triển: :count game hành động, đua xe, giải đố, bắn súng và nhiều thể loại khác. Mọi game chạy ngay trên trình duyệt máy tính và điện thoại – không cần tải về, không cần cài đặt. Đăng nhập để lưu điểm lên bảng xếp hạng, mở khoá thành tích và lên cấp.', ['app' => config('app.name'), 'count' => $totalGames]) }}
            </p>
        </section>
    @endif
@endsection
