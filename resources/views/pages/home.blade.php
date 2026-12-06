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
    // Màu cho ô danh mục (class viết đầy đủ để Tailwind tạo CSS; dùng sắc độ 500/600 vì chế độ sáng không đổi các màu này)
    $tileColors = [
        'from-rose-500 to-orange-500', 'from-violet-600 to-fuchsia-500', 'from-sky-500 to-cyan-500',
        'from-emerald-500 to-teal-500', 'from-amber-500 to-orange-500', 'from-indigo-600 to-blue-500',
        'from-pink-500 to-rose-500', 'from-lime-500 to-green-600', 'from-cyan-600 to-sky-500', 'from-purple-600 to-indigo-500',
    ];
    $heroBg = fn ($g) => $g->screenshots->first()?->url() ?? $g->thumbnailUrl();
    // "Game Hành động" / "Action games" – tên đã có chữ game (vd "3D Games", "Game 3D") thì giữ nguyên
    $catTitle = fn ($c) => \Illuminate\Support\Str::contains(mb_strtolower($c->name), 'game') ? $c->name : __('Game :category', ['category' => $c->name]);
    $heroText = fn ($g) => $g->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $g->description), 150);
@endphp

@section('content')
    <h1 class="sr-only">{{ config('app.name') }} – {{ __('Chơi game miễn phí trên trình duyệt') }}</h1>

    {{-- ================= HERO: game nổi bật ================= --}}
    @if ($hero->isNotEmpty())
        @php $main = $hero->first(); $side = $hero->slice(1); @endphp
        <section class="grid gap-4 lg:grid-cols-3" aria-label="{{ __('Game nổi bật') }}">
            <a href="{{ $main->url() }}" class="group relative isolate flex min-h-[280px] overflow-hidden rounded-3xl bg-[#0f1222] shadow-xl ring-1 ring-black/5 sm:min-h-[380px] {{ $side->isEmpty() ? 'lg:col-span-3' : 'lg:col-span-2' }}">
                @if ($bg = $heroBg($main))
                    <img src="{{ $bg }}" alt="" fetchpriority="high" class="absolute inset-0 -z-10 size-full object-cover transition duration-700 group-hover:scale-105">
                @endif
                @if ($preview = $main->previewVideoUrl())
                    {{-- Video xem trước: chỉ tải & phát khi rê chuột (resources/js/preview-video.js); nằm dưới lớp phủ tối để chữ vẫn rõ --}}
                    <video data-preview-src="{{ $preview }}" muted loop playsinline preload="none" disablepictureinpicture aria-hidden="true"
                           class="pointer-events-none absolute inset-0 -z-10 size-full object-cover opacity-0 transition-opacity duration-300"></video>
                @endif
                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-black/90 via-black/40 to-black/5"></div>
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-black/60 to-transparent"></div>
                <div class="mt-auto max-w-2xl p-5 text-[#fff] sm:p-8">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                        <span class="rounded-full bg-amber-500 px-2.5 py-1 text-[#1f1300]">⭐ {{ __('Nổi bật') }}</span>
                        @if ($c = $main->primaryCategory())
                            <span class="rounded-full bg-[#fff]/15 px-2.5 py-1 backdrop-blur">{{ $c->icon }} {{ $c->name }}</span>
                        @endif
                        @if ($main->is_mobile_friendly)
                            <span class="rounded-full bg-[#fff]/15 px-2.5 py-1 backdrop-blur">📱 {{ __('Chơi được trên điện thoại') }}</span>
                        @endif
                    </div>
                    <h2 class="mt-3 text-3xl leading-tight font-black tracking-tight drop-shadow sm:text-5xl">{{ $main->name }}</h2>
                    @if ($text = $heroText($main))
                        <p class="mt-2 line-clamp-2 text-sm text-[#fff]/85 sm:text-base">{{ $text }}</p>
                    @endif
                    <span class="mt-5 inline-flex items-center gap-2 rounded-full bg-brand-500 px-6 py-3 text-base font-bold text-[#fff] shadow-lg shadow-brand-500/40 transition group-hover:scale-105 group-hover:bg-brand-600">
                        ▶ {{ __('Chơi ngay') }}
                    </span>
                </div>
            </a>

            @if ($side->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-1">
                    @foreach ($side as $g)
                        <a href="{{ $g->url() }}" class="group relative isolate flex min-h-[130px] overflow-hidden rounded-2xl bg-[#0f1222] shadow-lg ring-1 ring-black/5 sm:min-h-[170px] sm:rounded-3xl">
                            @if ($bg = $heroBg($g))
                                <img src="{{ $bg }}" alt="" loading="lazy" class="absolute inset-0 -z-10 size-full object-cover transition duration-700 group-hover:scale-105">
                            @endif
                            @if ($preview = $g->previewVideoUrl())
                                <video data-preview-src="{{ $preview }}" muted loop playsinline preload="none" disablepictureinpicture aria-hidden="true"
                                       class="pointer-events-none absolute inset-0 -z-10 size-full object-cover opacity-0 transition-opacity duration-300"></video>
                            @endif
                            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>
                            <div class="mt-auto flex w-full items-end justify-between gap-2 p-3 text-[#fff] sm:p-4">
                                <div class="min-w-0">
                                    @if ($c = $g->primaryCategory())
                                        <div class="text-xs font-semibold text-[#fff]/80">{{ $c->icon }} {{ $c->name }}</div>
                                    @endif
                                    <h3 class="line-clamp-2 text-base leading-tight font-extrabold drop-shadow sm:text-xl">{{ $g->name }}</h3>
                                </div>
                                <span class="hidden size-11 shrink-0 place-items-center rounded-full bg-brand-500 text-lg shadow-lg transition group-hover:scale-110 sm:grid" aria-hidden="true">▶</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- ================= Ô DANH MỤC ================= --}}
    @if ($categories->isNotEmpty())
        <section class="mt-8" aria-label="{{ __('Danh mục') }}">
            <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:grid sm:grid-cols-[repeat(auto-fit,minmax(140px,1fr))] sm:overflow-visible [&::-webkit-scrollbar]:hidden">
                @foreach ($categories as $i => $category)
                    <a href="{{ lroute('categories.show', $category) }}"
                       class="group relative isolate flex h-24 w-36 shrink-0 snap-start flex-col justify-end overflow-hidden rounded-2xl bg-gradient-to-br p-3 text-[#fff] shadow-md transition hover:-translate-y-1 hover:shadow-xl sm:w-auto {{ $tileColors[$i % count($tileColors)] }}">
                        <span class="absolute -top-2 -right-2 -z-10 text-6xl opacity-90 drop-shadow transition duration-300 group-hover:scale-110 group-hover:-rotate-12" aria-hidden="true">{{ $category->icon }}</span>
                        <span class="font-extrabold leading-tight drop-shadow-sm">{{ $category->name }}</span>
                        <span class="text-xs font-semibold text-[#fff]/85">{{ trans_choice(':count game|:count game', $category->games_count) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <x-ad-slot name="home_top" class="mt-8" :min-height="90" />

    {{-- ================= CÁC HÀNG GAME ================= --}}
    <x-game-row :games="$popular" icon="🔥" :title="__('Đang được chơi nhiều')" :more-url="lroute('games.popular')" :eager="$hero->isEmpty() ? 6 : 0" />
    <x-game-row :games="$new" icon="✨" :title="__('Game mới ra mắt')" :more-url="lroute('games.new')" />

    @foreach ($categoryRows as $row)
        <x-game-row :games="$row['games']" :icon="$row['category']->icon"
                    :title="$catTitle($row['category'])"
                    :count="trans_choice(':count game|:count game', $row['category']->games_count)"
                    :more-url="lroute('categories.show', $row['category'])" />
    @endforeach

    @if ($totalGames === 0)
        <p class="mt-10 text-center text-slate-400">{{ __('Chưa có game nào được xuất bản.') }}</p>
    @else
        {{-- ================= VÌ SAO CHƠI Ở ĐÂY ================= --}}
        @php
            $blog = app(\App\Services\Content\ContentRepository::class);
            $latestPosts = array_slice($blog->posts(), 0, 3);
            $postCovers = $blog->covers($latestPosts);
        @endphp
        @if ($latestPosts)
            <section class="mt-12">
                <div class="mb-3 flex items-end justify-between">
                    <h2 class="text-lg font-bold sm:text-xl">📰 {{ __('Mẹo & hướng dẫn chơi game') }}</h2>
                    <a href="{{ lroute('blog.index') }}" class="text-sm text-brand-400 hover:underline">{{ __('Xem tất cả') }} →</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($latestPosts as $post)
                        <x-post-card :post="$post" :cover="$postCovers[$post->key] ?? null" />
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-12 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="{{ __('Vì sao chọn :app', ['app' => config('app.name')]) }}">
            @foreach ([
                ['🆓', __('100% miễn phí'), __('Không trả phí, không cần tài khoản để chơi.')],
                ['⚡', __('Chơi ngay lập tức'), __('Không tải, không cài đặt – mở là chơi.')],
                ['📱', __('Mọi thiết bị'), __('Máy tính, điện thoại, máy tính bảng.')],
                ['🏆', __('Đua top & thành tích'), __('Bảng xếp hạng, huy hiệu, lên cấp mỗi ngày.')],
            ] as [$icon, $title, $text])
                <div class="rounded-2xl bg-ink-800 p-4 shadow-sm ring-1 ring-white/5">
                    <div class="text-3xl" aria-hidden="true">{{ $icon }}</div>
                    <div class="mt-2 font-extrabold">{{ $title }}</div>
                    <p class="mt-1 text-sm text-slate-500">{{ $text }}</p>
                </div>
            @endforeach
        </section>

        {{-- ================= GIỚI THIỆU (SEO) ================= --}}
        <section class="mt-10 rounded-3xl bg-ink-800 p-6 shadow-sm ring-1 ring-white/5 sm:p-8">
            <h2 class="text-xl font-extrabold sm:text-2xl">{{ __('Game online miễn phí – chơi ngay trên trình duyệt') }}</h2>
            <p class="mt-3 max-w-4xl text-slate-500">
                {{ __(':app là nơi chơi game HTML5 miễn phí do chính chúng tôi phát triển: :count game hành động, đua xe, giải đố, bắn súng và nhiều thể loại khác. Mọi game chạy ngay trên trình duyệt máy tính và điện thoại – không cần tải về, không cần cài đặt. Đăng nhập để lưu điểm lên bảng xếp hạng, mở khoá thành tích và lên cấp.', ['app' => config('app.name'), 'count' => $totalGames]) }}
            </p>
            @if ($categories->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($categories as $category)
                        <a href="{{ lroute('categories.show', $category) }}" class="rounded-full bg-ink-700 px-3 py-1 text-sm font-semibold transition hover:bg-brand-500 hover:text-[#fff]">{{ $category->icon }} {{ $catTitle($category) }}</a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
@endsection
