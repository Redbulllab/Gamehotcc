@extends('layouts.app')

@section('title', __('Blog game: hướng dẫn, mẹo chơi & top game hay'))
@section('description', __('Hướng dẫn luật chơi, mẹo qua màn khó và danh sách game hay chơi ngay trên trình duyệt – cập nhật thường xuyên từ đội ngũ :site.', ['site' => config('app.name')]))

@push('jsonld')
    {!! jsonld([
        '@type' => 'Blog',
        'name' => config('app.name').' Blog',
        'url' => lroute('blog.index'),
        'inLanguage' => app()->getLocale(),
        'blogPost' => array_map(fn ($p) => ['@type' => 'BlogPosting', 'headline' => $p->title(), 'url' => $p->url(), 'datePublished' => $p->date()?->toDateString()], $posts),
    ]) !!}
@endpush

@section('content')
    <nav class="text-sm text-slate-500" aria-label="{{ __('Đường dẫn') }}">
        <a href="{{ lroute('home') }}" class="hover:text-brand-400">{{ __('Trang chủ') }}</a> › <span>Blog</span>
    </nav>
    <h1 class="mt-2 text-3xl font-extrabold">📰 {{ __('Blog game') }}</h1>
    <p class="mt-2 max-w-3xl text-slate-400">{{ __('Luật chơi, mẹo hay và những danh sách game đáng thử – viết bởi chính đội ngũ làm game của :site.', ['site' => config('app.name')]) }}</p>

    @if (empty($posts))
        <div class="mt-8 rounded-xl border border-dashed border-white/10 p-10 text-center text-slate-400">{{ __('Chưa có bài viết nào.') }}</div>
    @else
        @php $first = $posts[0]; $firstCover = $covers[$first->key] ?? null; @endphp
        <a href="{{ $first->url() }}" @class(['group mt-6 grid overflow-hidden rounded-3xl bg-ink-800 shadow-sm ring-1 ring-white/5 transition hover:ring-brand-500/60', 'md:grid-cols-2' => $firstCover])>
            @if ($firstCover)
                <div class="aspect-video overflow-hidden bg-ink-700 md:aspect-auto">
                    <img src="{{ $firstCover }}" alt="" class="size-full object-cover transition duration-500 group-hover:scale-105">
                </div>
            @endif
            <div class="flex flex-col justify-center p-6 sm:p-8">
                <span class="text-xs font-bold tracking-wide text-brand-400 uppercase">{{ __('Bài mới nhất') }}</span>
                <h2 class="mt-2 text-2xl leading-tight font-extrabold group-hover:text-brand-400">{{ $first->title() }}</h2>
                <p class="mt-3 text-slate-400">{{ $first->get('description') }}</p>
                <span class="mt-4 text-sm font-semibold text-brand-400">{{ __('Đọc bài') }} →</span>
            </div>
        </a>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (array_slice($posts, 1) as $post)
                <x-post-card :post="$post" :cover="$covers[$post->key] ?? null" />
            @endforeach
        </div>
    @endif
@endsection
