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
        'loginUrl' => route('login', ['redirect' => url()->current()]),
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
                <iframe src="{{ $game->embed_url }}" title="{{ $game->name }}"
                        class="block w-full rounded-xl border-0 bg-black"
                        style="aspect-ratio: {{ (int) $game->aspect_width }} / {{ (int) $game->aspect_height }}"
                        sandbox="allow-scripts allow-pointer-lock allow-presentation"
                        allow="fullscreen; autoplay; gamepad" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                @include('pages.games.partials.report-button')
            @else
            <x-game-frame :version="$game->currentVersion" :game="$game" autoplay>
                @include('pages.games.partials.report-button')
            </x-game-frame>
            @endif

            <div x-data="gameActions(@js($actions))" class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold">{{ $game->name }}</h1>
                    <div class="mt-1 flex flex-wrap items-center gap-3 text-sm text-slate-400">
                        <span>{{ trans_choice(':count lượt chơi|:count lượt chơi', $game->plays_count, ['count' => number_format($game->plays_count, 0, ',', '.')]) }}</span>
                        <span x-show="ratingCount > 0">★ <span x-text="average.toFixed(1)"></span> (<span x-text="ratingCount"></span>)</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Đánh giá sao --}}
                    <div class="flex items-center rounded-lg bg-ink-800 px-2 py-1" x-on:mouseleave="hover = 0" role="radiogroup" aria-label="{{ __('Đánh giá') }}">
                        <template x-for="n in 5" :key="n">
                            <button type="button" x-on:click="rate(n)" x-on:mouseenter="hover = n"
                                    class="px-0.5 text-xl leading-none transition"
                                    :class="(hover || myRating) >= n ? 'text-amber-400' : 'text-slate-600'"
                                    :aria-label="n + ' {{ __('sao') }}'" role="radio" :aria-checked="myRating === n">★</button>
                        </template>
                    </div>
                    {{-- Yêu thích --}}
                    <button type="button" x-on:click="toggleFavorite()" :disabled="busy"
                            class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-semibold transition"
                            :class="favorite ? 'bg-rose-500/20 text-rose-300' : 'bg-ink-800 hover:bg-ink-700'"
                            :aria-pressed="favorite">
                        <span x-text="favorite ? '♥' : '♡'"></span>
                        <span x-text="favoriteCount"></span>
                    </button>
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
                    <a href="{{ lroute('categories.show', $category) }}" class="rounded-full bg-brand-500/15 px-3 py-1 text-brand-100 hover:bg-brand-500/30">{{ $category->icon }} {{ $category->name }}</a>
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

            @if ($game->achievements->isNotEmpty())
                {{-- Cập nhật trực tiếp khi game mở khóa (sự kiện wg:achievement từ host bridge) --}}
                <section class="rounded-xl bg-ink-800 p-4"
                         x-data="{ unlocked: @js($unlockedKeys), revealed: {} }"
                         x-on:wg:achievement.document="if (!unlocked.includes($event.detail.key)) unlocked.push($event.detail.key); revealed[$event.detail.key] = $event.detail">
                    <h2 class="font-bold">🎖️ {{ __('Thành tích') }}
                        <span class="text-sm font-normal text-slate-400">(<span x-text="unlocked.length">{{ count($unlockedKeys) }}</span>/{{ $game->achievements->count() }})</span>
                    </h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($game->achievements as $achievement)
                            @php
                                $unlocked = in_array($achievement->key, $unlockedKeys, true);
                                $hidden = $achievement->is_secret && ! $unlocked; // không lộ tên/mô tả bí mật trong HTML
                            @endphp
                            <li class="flex items-start gap-3" x-data="{ key: @js($achievement->key) }" :class="unlocked.includes(key) ? '' : 'opacity-60'">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg"
                                      :class="unlocked.includes(key) ? 'bg-amber-500/20' : 'bg-ink-700 grayscale'"
                                      x-text="unlocked.includes(key) ? '🏅' : '🔒'">{{ $unlocked ? '🏅' : '🔒' }}</span>
                                <div class="min-w-0 text-sm">
                                    <div class="font-semibold" @if ($hidden) x-text="revealed[key]?.name ?? @js(__('Thành tích bí mật'))" @endif>
                                        {{ $hidden ? __('Thành tích bí mật') : $achievement->name }}
                                    </div>
                                    <div class="text-xs text-slate-400">
                                        <span @if ($hidden) x-text="revealed[key]?.description ?? @js(__('Chơi để khám phá…'))" @endif>{{ $hidden ? __('Chơi để khám phá…') : $achievement->description }}</span>
                                        · +{{ $achievement->xp_reward }} XP
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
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

    <x-game-grid :games="$related" :title="__('Game liên quan')" class="mt-10!" />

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
