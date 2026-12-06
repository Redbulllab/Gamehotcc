@extends('layouts.app')

@section('title', $post->title())
@section('description', $post->get('description'))
@section('og_type', 'article')
@if ($cover) @section('og_image', $cover) @endif

@push('head')
    @if ($post->date())<meta property="article:published_time" content="{{ $post->date()->toAtomString() }}">@endif
    @if ($post->updated())<meta property="article:modified_time" content="{{ $post->updated()->toAtomString() }}">@endif
@endpush

@push('jsonld')
    {!! jsonld([
        '@graph' => [
            array_filter([
                '@type' => 'BlogPosting',
                'headline' => $post->title(),
                'description' => $post->get('description'),
                'image' => $cover,
                'datePublished' => $post->date()?->toAtomString(),
                'dateModified' => $post->updated()?->toAtomString(),
                'inLanguage' => $post->locale,
                'wordCount' => $post->words,
                'mainEntityOfPage' => $post->url(),
                'author' => ['@type' => 'Organization', 'name' => config('app.name'), 'url' => lroute('about')],
                'publisher' => ['@type' => 'Organization', 'name' => config('app.name'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('icons/icon-512.png')]],
            ]),
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => __('Trang chủ'), 'item' => lroute('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => lroute('blog.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title(), 'item' => $post->url()],
                ],
            ],
        ],
    ]) !!}
@endpush

@section('content')
    <article class="mx-auto max-w-3xl">
        <nav class="text-sm text-slate-500" aria-label="{{ __('Đường dẫn') }}">
            <a href="{{ lroute('home') }}" class="hover:text-brand-400">{{ __('Trang chủ') }}</a> ›
            <a href="{{ lroute('blog.index') }}" class="hover:text-brand-400">Blog</a>
        </nav>
        <h1 class="mt-3 text-3xl leading-tight font-black tracking-tight sm:text-4xl">{{ $post->title() }}</h1>
        <div class="mt-3 flex flex-wrap items-center gap-x-2 text-sm text-slate-500">
            <span>{{ __('Đội ngũ :site', ['site' => config('app.name')]) }}</span>
            @if ($post->date())· <time datetime="{{ $post->date()->toDateString() }}">{{ $post->date()->translatedFormat(app()->getLocale() === 'vi' ? 'd/m/Y' : 'F j, Y') }}</time>@endif
            · <span>{{ __(':n phút đọc', ['n' => $post->readingMinutes()]) }}</span>
        </div>

        @if ($cover)
            <img src="{{ $cover }}" alt="{{ $post->title() }}" class="mt-6 aspect-video w-full rounded-2xl object-cover shadow-lg ring-1 ring-white/5">
        @endif

        @if (count($post->toc) >= 3)
            <details class="mt-6 rounded-2xl bg-ink-800 p-4 ring-1 ring-white/5" open>
                <summary class="cursor-pointer font-bold">📑 {{ __('Nội dung bài viết') }}</summary>
                <ol class="mt-3 list-decimal space-y-1 pl-6 text-sm">
                    @foreach ($post->toc as $item)
                        <li><a href="#{{ $item['id'] }}" class="text-slate-300 hover:text-brand-400">{{ $item['text'] }}</a></li>
                    @endforeach
                </ol>
            </details>
        @endif

        <div class="wg-prose mt-6">{!! $body !!}</div>

        <x-ad-slot name="game_below" class="mt-8" :min-height="90" />
    </article>

    @if ($games->isNotEmpty())
        <x-game-grid :games="$games" :title="'🎮 '.__('Game trong bài viết')" class="mx-auto mt-12! max-w-5xl [&_.grid]:lg:grid-cols-4" />
    @endif

    @if ($related)
        <section class="mx-auto mt-12 max-w-5xl">
            <h2 class="mb-3 text-lg font-bold sm:text-xl">📚 {{ __('Bài viết liên quan') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)
                    <x-post-card :post="$item" :cover="$relatedCovers[$item->key] ?? null" />
                @endforeach
            </div>
        </section>
    @endif
@endsection
