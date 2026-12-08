@extends('layouts.app')

@section('title', __('Sơ đồ trang web'))
@section('description', __('Danh sách đầy đủ mọi game, danh mục và tag trên :app – tìm nhanh game bạn muốn chơi.', ['app' => config('app.name')]))

@section('content')
    <h1 class="text-2xl font-extrabold">🗺️ {{ __('Sơ đồ trang web') }}</h1>
    <p class="mt-1 text-sm text-slate-500">
        {{ __(':count game miễn phí trên :app. Công cụ tìm kiếm dùng bản XML:', ['count' => $games->count(), 'app' => config('app.name')]) }}
        <a href="{{ route('sitemap') }}" class="text-brand-400 hover:underline">sitemap.xml</a>
    </p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl bg-ink-800 p-5 shadow-sm ring-1 ring-white/5">
            <h2 class="font-extrabold">{{ __('Trang chính') }}</h2>
            <ul class="mt-3 space-y-1.5 text-sm">
                <li><a href="{{ lroute('home') }}" class="hover:text-brand-400">🏠 {{ __('Trang chủ') }}</a></li>
                <li><a href="{{ lroute('games.new') }}" class="hover:text-brand-400">✨ {{ __('Game mới') }}</a></li>
                <li><a href="{{ lroute('games.popular') }}" class="hover:text-brand-400">🔥 {{ __('Chơi nhiều') }}</a></li>
                <li><a href="{{ lroute('leaderboards.index') }}" class="hover:text-brand-400">🏆 {{ __('Bảng xếp hạng') }}</a></li>
                <li><a href="{{ lroute('about') }}" class="hover:text-brand-400">ℹ️ {{ __('Giới thiệu') }}</a></li>
                <li><a href="{{ lroute('blog.index') }}" class="hover:text-brand-400">📰 Blog</a></li>
                @foreach (app(\App\Services\Content\ContentRepository::class)->posts() as $post)
                    <li class="pl-5"><a href="{{ $post->url() }}" class="text-slate-400 hover:text-brand-400">{{ $post->title() }}</a></li>
                @endforeach
                <li><a href="{{ lroute('contact') }}" class="hover:text-brand-400">✉️ {{ __('Liên hệ') }}</a></li>
                <li><a href="{{ lroute('privacy') }}" class="hover:text-brand-400">🔒 {{ __('Chính sách bảo mật') }}</a></li>
                <li><a href="{{ lroute('terms') }}" class="hover:text-brand-400">📄 {{ __('Điều khoản sử dụng') }}</a></li>
            </ul>
        </section>

        <section class="rounded-2xl bg-ink-800 p-5 shadow-sm ring-1 ring-white/5 lg:col-span-2">
            <h2 class="font-extrabold">{{ __('Danh mục') }}</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                @foreach ($categories as $category)
                    <div>
                        <a href="{{ lroute('categories.show', $category) }}" class="font-semibold hover:text-brand-400"><x-category-icon :category="$category" /> {{ $category->name }}</a>
                        <span class="text-xs text-slate-500">({{ $category->games->count() }})</span>
                        <ul class="mt-1 space-y-0.5 border-l border-white/10 pl-3 text-sm">
                            @foreach ($category->games as $game)
                                <li><a href="{{ $game->url() }}" class="text-slate-400 hover:text-brand-400">{{ $game->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="mt-6 rounded-2xl bg-ink-800 p-5 shadow-sm ring-1 ring-white/5">
        <h2 class="font-extrabold">{{ __('Tất cả game') }} ({{ $games->count() }})</h2>
        <ul class="mt-3 grid gap-x-6 gap-y-1.5 text-sm sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($games as $game)
                <li><a href="{{ $game->url() }}" class="hover:text-brand-400">🎮 {{ $game->name }}</a></li>
                @if ($game->leaderboard_enabled)
                    <li><a href="{{ lroute('leaderboards.show', $game) }}" class="text-slate-500 hover:text-brand-400">🏆 {{ __('Bảng xếp hạng :game', ['game' => $game->name]) }}</a></li>
                @endif
            @endforeach
        </ul>
    </section>

    @if ($tags->isNotEmpty())
        <section class="mt-6 rounded-2xl bg-ink-800 p-5 shadow-sm ring-1 ring-white/5">
            <h2 class="font-extrabold">{{ __('Tag') }}</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($tags as $tag)
                    <a href="{{ lroute('tags.show', $tag) }}" class="rounded-full bg-ink-700 px-3 py-1 text-sm hover:bg-brand-500 hover:text-white">#{{ $tag->name }}</a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
