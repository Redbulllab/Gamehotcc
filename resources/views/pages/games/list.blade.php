@extends('layouts.app')

@section('title', $title.($games->currentPage() > 1 ? ' – '.__('Trang :n', ['n' => $games->currentPage()]) : ''))
@if ($description) @section('description', $description) @endif
@if ($noindex) @section('noindex', '1') @endif

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold">@if ($category)<x-category-icon :category="$category" /> @endif{{ $heading }}</h1>
            @if ($description)
                <p class="mt-1 text-sm text-slate-400">{{ $description }}</p>
            @endif
        </div>

        @if ($sortable)
            <nav class="flex gap-1 rounded-full bg-ink-800 p-1 text-sm" aria-label="{{ __('Sắp xếp') }}">
                @foreach (['popular' => __('Phổ biến'), 'new' => __('Mới nhất'), 'rating' => __('Đánh giá cao')] as $key => $label)
                    <a href="{{ lroute($routeName, $routeParams) }}{{ $key !== 'popular' ? '?sort='.$key : '' }}" rel="nofollow"
                       class="rounded-full px-3 py-1 {{ $sort === $key ? 'bg-brand-500 font-semibold' : 'text-slate-300 hover:text-white' }}">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </div>

    @if ($searchTerm !== null)
        <form action="{{ lroute('search') }}" class="mt-4 flex max-w-lg gap-2" role="search">
            <input type="search" name="q" value="{{ $searchTerm }}" placeholder="{{ __('Tìm game…') }}"
                   class="w-full rounded-lg border border-white/10 bg-ink-800 px-3 py-2 focus:border-brand-500 focus:outline-none">
            <button class="rounded-lg bg-brand-500 px-4 font-semibold hover:bg-brand-600">{{ __('Tìm') }}</button>
        </form>
        @if ($searchTerm !== '')
            <p class="mt-3 text-sm text-slate-400">{{ trans_choice('Tìm thấy :count game|Tìm thấy :count game', $games->total()) }}</p>
        @endif
    @endif

    <x-ad-slot name="list_top" class="mt-5" :min-height="90" />

    <div class="mt-5">
        @if ($games->isEmpty())
            <div class="rounded-xl border border-dashed border-white/10 p-10 text-center text-slate-400">
                {{ $searchTerm ? __('Không tìm thấy game phù hợp. Thử từ khóa khác nhé!') : __('Chưa có game nào ở đây.') }}
            </div>
        @else
            <x-game-grid :games="$games" :eager="6" />
            <div class="mt-6">{{ $games->onEachSide(1)->links() }}</div>
        @endif
    </div>

    {{-- Bài giới thiệu thể loại + FAQ (resources/content/categories) – chỉ ở trang 1 --}}
    @if ($article)
        <section class="mt-12 grid gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="rounded-3xl bg-ink-800 p-6 shadow-sm ring-1 ring-white/5 sm:p-8">
                <div class="wg-prose">{!! $articleHtml !!}</div>

                @if ($faq)
                    <h2 class="mt-10 text-xl font-extrabold">❓ {{ __('Câu hỏi thường gặp') }}</h2>
                    <div class="mt-4 divide-y divide-white/10 rounded-2xl ring-1 ring-white/10">
                        @foreach ($faq as $i => $item)
                            <details class="group px-4 py-3" @if ($i === 0) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold">
                                    <h3>{{ $item['q'] }}</h3>
                                    <span class="text-brand-400 transition group-open:rotate-45" aria-hidden="true">＋</span>
                                </summary>
                                <div class="wg-prose mt-2 text-[0.97rem]">{!! $item['a'] !!}</div>
                            </details>
                        @endforeach
                    </div>
                    @push('jsonld')
                        {!! jsonld([
                            '@type' => 'FAQPage',
                            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f['a'], '<a><strong><em><br>')]], $faq),
                        ]) !!}
                    @endpush
                @endif
            </div>

            <aside class="space-y-6">
                @if ($posts)
                    <div class="rounded-3xl bg-ink-800 p-5 shadow-sm ring-1 ring-white/5">
                        <h2 class="font-bold">📚 {{ __('Bài viết hữu ích') }}</h2>
                        <ul class="mt-3 space-y-3 text-sm">
                            @foreach ($posts as $post)
                                <li><a href="{{ $post->url() }}" class="font-semibold hover:text-brand-400">{{ $post->title() }}</a></li>
                            @endforeach
                        </ul>
                        <a href="{{ lroute('blog.index') }}" class="mt-4 inline-block text-sm text-brand-400 hover:underline">{{ __('Xem tất cả bài viết') }} →</a>
                    </div>
                @endif
                @if ($otherCategories->isNotEmpty())
                    <div class="rounded-3xl bg-ink-800 p-5 shadow-sm ring-1 ring-white/5">
                        <h2 class="font-bold">🗂️ {{ __('Thể loại khác') }}</h2>
                        <div class="mt-3 flex flex-wrap gap-2 text-sm">
                            @foreach ($otherCategories as $other)
                                <a href="{{ lroute('categories.show', $other) }}" class="rounded-full bg-ink-700 px-3 py-1 hover:bg-brand-500 hover:text-white"><x-category-icon :category="$other" /> {{ $other->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </section>
    @endif
@endsection
