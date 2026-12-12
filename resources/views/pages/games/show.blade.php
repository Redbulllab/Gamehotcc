@extends('layouts.app')

@section('title', $game->meta_title ?: __(':name – Chơi miễn phí', ['name' => $game->name]))
@section('description', $game->meta_description ?: $game->description)
{{-- Trang chơi game rộng hơn các trang khác để khung game to --}}
@section('main_width', 'max-w-[1600px]')
@if ($game->thumbnailUrl()) @section('og_image', $game->thumbnailUrl()) @endif

@push('jsonld')
    @include('pages.games.partials.jsonld')
@endpush

@php
    $actions = [
        'authed' => auth()->check(),
        'favoriteUrl' => route('games.favorite', $game->id),
        'rateUrl' => route('games.rate', $game->id),
        'favorite' => $isFavorite,
        'favoriteCount' => $game->favorites_count,
        'myRating' => $myRating,
        'average' => $game->averageRating(),
        'ratingCount' => $game->rating_count,
    ];
@endphp

@section('content')
    {{-- Breadcrumb --}}
    <nav class="mb-3 text-sm text-slate-400" aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><a href="{{ lroute('home') }}" class="hover:text-white">{{ __('Trang chủ') }}</a></li>
            @if ($primaryCategory)
                <li aria-hidden="true">/</li>
                <li><a href="{{ lroute('categories.show', $primaryCategory) }}" class="hover:text-white">{{ $primaryCategory->name }}</a></li>
            @endif
            <li aria-hidden="true">/</li>
            <li class="text-slate-200" aria-current="page">{{ $game->name }}</li>
        </ol>
    </nav>

    @unless ($game->isPlayable())
        <div class="mb-3 rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-2 text-sm text-amber-300">
            {{ __('Bản xem trước dành cho quản trị – game chưa được xuất bản.') }}
        </div>
    @endunless

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        {{-- Cột chính --}}
        <div class="min-w-0">
            @if ($game->embed_url)
                @php
                    $isGameHotLibrary = str_starts_with($game->embed_url, 'https://games.gamehot.cc/play/');
                    $frameUrl = $game->embed_url;
                    if ($isGameHotLibrary && app()->getLocale() === 'vi') {
                        $frameUrl = url()->query($frameUrl, ['lang' => 'vi']);
                    }
                @endphp
                <iframe src="{{ $frameUrl }}" title="{{ $game->name }}"
                        x-data x-on:wg:fullscreen.window="document.fullscreenElement ? document.exitFullscreen() : $el.requestFullscreen?.()"
                        class="wg-play-surface block border-0"
                        style="--game-ratio: {{ (int) $game->aspect_width }} / {{ (int) $game->aspect_height }}"
                        sandbox="allow-scripts allow-pointer-lock allow-presentation{{ $isGameHotLibrary ? ' allow-same-origin allow-forms' : '' }}"
                        allow="fullscreen; autoplay; gamepad" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            @else
                <x-game-frame :version="$game->currentVersion" :game="$game" autoplay />
            @endif

            <div x-data="gameActions(@js($actions))">
                {{-- Thanh công cụ dưới khung game: tên game + yêu thích, báo lỗi, toàn màn hình --}}
                <div class="mt-2 flex items-center gap-3 rounded-xl bg-ink-800 px-3 py-2 ring-1 ring-white/5">
                    <x-game-thumb :game="$game" square class="hidden w-10 shrink-0 rounded-lg sm:block" />
                    <h1 class="min-w-0 flex-1 truncate text-lg font-extrabold sm:text-xl">{{ $game->name }}</h1>
                    <div class="flex items-center gap-2">
                        <button type="button" x-on:click="toggleFavorite()" :disabled="busy" :aria-pressed="favorite"
                                class="wg-chip px-4" :class="favorite && 'bg-rose-500/20! text-rose-300!'"
                                aria-label="{{ __('Yêu thích') }}" title="{{ __('Yêu thích') }}">
                            <svg class="size-5" :fill="favorite ? 'currentColor' : 'none'" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-9.3-9.2C1.5 8 3.6 4.5 7.2 4.5c2 0 3.6 1.1 4.8 2.8 1.2-1.7 2.8-2.8 4.8-2.8 3.6 0 5.7 3.5 4.5 6.8-1.8 4.6-9.3 9.2-9.3 9.2z"/></svg>
                            <span x-text="favoriteCount">{{ $game->favorites_count }}</span>
                        </button>
                        @include('pages.games.partials.report-button')
                        <button type="button" x-on:click="$dispatch('wg:fullscreen')" class="wg-chip" aria-label="{{ __('Toàn màn hình') }}" title="{{ __('Toàn màn hình') }}">
                            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Lượt chơi, điểm trung bình, đánh giá sao --}}
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-400">
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($game->plays_count > 0)
                            <span>{{ trans_choice(':count lượt chơi|:count lượt chơi', $game->plays_count, ['count' => number_format($game->plays_count, 0, ',', '.')]) }}</span>
                        @endif
                        <span x-show="ratingCount > 0">★ <span x-text="average.toFixed(1)"></span> (<span x-text="ratingCount"></span>)</span>
                    </div>
                    <div class="flex items-center rounded-full bg-white/10 px-3 py-1" x-on:mouseleave="hover = 0" role="radiogroup" aria-label="{{ __('Đánh giá') }}">
                        <template x-for="n in 5" :key="n">
                            <button type="button" x-on:click="rate(n)" x-on:mouseenter="hover = n"
                                    class="px-0.5 text-xl leading-none transition"
                                    :class="(hover || myRating) >= n ? 'text-amber-400' : 'text-slate-600'"
                                    :aria-label="n + ' {{ __('sao') }}'" role="radio" :aria-checked="myRating === n">★</button>
                        </template>
                    </div>
                </div>
            </div>

            <x-ad-slot name="game_below" class="mt-5" :min-height="90" />

            {{-- Mô tả & hướng dẫn --}}
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                @if ($game->description)
                    <section class="rounded-xl bg-ink-800 p-4">
                        <h2 class="font-bold">{{ __('Giới thiệu') }}</h2>
                        <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-slate-300">{{ $game->description }}</p>
                    </section>
                @endif
                @if ($game->instructions)
                    <section class="rounded-xl bg-ink-800 p-4">
                        <h2 class="font-bold">{{ __('Cách chơi') }}</h2>
                        <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-slate-300">{{ $game->instructions }}</p>
                    </section>
                @endif
            </div>

            @if ($game->screenshots->isNotEmpty())
                <section class="mt-5">
                    <h2 class="mb-2 font-bold">{{ __('Ảnh chụp màn hình') }}</h2>
                    <div class="flex snap-x gap-3 overflow-x-auto pb-2">
                        @foreach ($game->screenshots as $shot)
                            <img src="{{ $shot->url() }}" alt="{{ $game->name }} – {{ $loop->iteration }}" loading="lazy" decoding="async"
                                 width="480" height="270" class="h-40 w-auto snap-start rounded-lg object-cover sm:h-52">
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($game->video_url)
                <section class="mt-5">
                    <h2 class="mb-2 font-bold">{{ __('Video giới thiệu') }}</h2>
                    <video src="{{ $game->video_url }}" controls preload="none" class="w-full rounded-xl bg-black"></video>
                </section>
            @endif

            {{-- Danh mục & tag --}}
            <div class="mt-5 flex flex-wrap gap-2 text-sm">
                @foreach ($game->categories as $category)
                    <a href="{{ lroute('categories.show', $category) }}" class="rounded-full bg-brand-500/15 px-3 py-1 text-brand-100 hover:bg-brand-500/30"><x-category-icon :category="$category" /> {{ $category->name }}</a>
                @endforeach
                @foreach ($game->tags as $tag)
                    <a href="{{ lroute('tags.show', $tag) }}" class="rounded-full bg-ink-800 px-3 py-1 text-slate-300 hover:bg-ink-700">#{{ $tag->name }}</a>
                @endforeach
            </div>

            @include('pages.games.partials.comments')
        </div>

        {{-- Cột phụ --}}
        <aside class="space-y-5">
            <x-ad-slot name="game_sidebar" :min-height="250" />
            @if ($game->leaderboard_enabled)
                @include('pages.games.partials.leaderboard')
            @endif

            @if ($related->isNotEmpty())
                <section class="rounded-xl bg-ink-800 p-4">
                    <h2 class="font-bold">🎮 {{ __('Game liên quan') }}</h2>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ($related as $item)
                            <x-game-card :game="$item" />
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="rounded-xl bg-ink-800 p-4 text-sm text-slate-300">
                <h2 class="mb-2 font-bold text-slate-100">{{ __('Thông tin') }}</h2>
                <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                    <dt class="text-slate-400">{{ __('Thiết bị') }}</dt>
                    <dd>{{ $game->is_mobile_friendly ? __('Máy tính & điện thoại') : __('Máy tính') }}</dd>
                    <dt class="text-slate-400">{{ __('Màn hình') }}</dt>
                    <dd>{{ ['landscape' => __('Ngang'), 'portrait' => __('Dọc'), 'any' => __('Ngang hoặc dọc')][$game->orientation->value] }}</dd>
                    @if ($game->published_at)
                        <dt class="text-slate-400">{{ __('Ra mắt') }}</dt>
                        <dd>{{ $game->published_at->translatedFormat('d/m/Y') }}</dd>
                    @endif
                    @if ($game->currentVersion?->label && ! $game->embed_url)
                        <dt class="text-slate-400">{{ __('Phiên bản') }}</dt>
                        <dd>{{ $game->currentVersion->label }}</dd>
                    @endif
                </dl>
            </section>
        </aside>
    </div>

    @if ($posts)
        <section class="mt-10">
            <h2 class="mb-3 text-lg font-bold sm:text-xl">📚 {{ __('Hướng dẫn & bài viết') }}</h2>
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    <li><a href="{{ $post->url() }}" class="block h-full rounded-2xl bg-ink-800 p-4 ring-1 ring-white/5 transition hover:ring-brand-500/60">
                        <span class="line-clamp-2 font-bold">{{ $post->title() }}</span>
                        <span class="mt-1 line-clamp-2 block text-sm text-slate-400">{{ $post->get('description') }}</span>
                    </a></li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
