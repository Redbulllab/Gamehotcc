@php
    use App\Support\Localization;
    $locale = app()->getLocale();
    $settings = \App\Support\SiteSettings::current();
    $alternates = Localization::alternates();
    $pageTitle = trim($__env->yieldContent('title'));
    $fullTitle = $pageTitle ? $pageTitle.' · '.config('app.name') : __('website.title', ['name' => config('app.name')]);
    if (request()->routeIs('home', '*.home') && !empty($settings['title_'.$locale])) {
        $pageTitle = $fullTitle = $settings['title_'.$locale];
    }
    $metaDescription = Str::limit(strip_tags(trim($__env->yieldContent('description')) ?: ($settings['description_'.$locale] ?? null) ?: __('website.description')), 160);
    $canonical = Localization::isLocalizedRoute() ? $alternates[$locale] : url()->current();
    $ogImage = trim($__env->yieldContent('og_image')) ?: (!empty($settings['share_image']) ? asset('storage/'.$settings['share_image']) : asset('images/og-default.png'));
    $adsMeta = \App\Support\Ads::client() ? [
        'client' => \App\Support\Ads::client(),
        'consent' => \App\Support\Ads::consent(),
        'h5' => (bool) config('worldgame.ads.h5_games'),
        'test' => (bool) config('worldgame.ads.test_mode'),
    ] : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">

    {{-- Open Graph / Twitter: chia sẻ Facebook, Zalo, Messenger, X --}}
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $pageTitle ?: $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:locale" content="{{ config("worldgame.locales.{$locale}.og") }}">
    @foreach (config('worldgame.locales') as $code => $info)
        @if ($code !== $locale)<meta property="og:locale:alternate" content="{{ $info['og'] }}">@endif
    @endforeach
    <meta name="twitter:card" content="summary_large_image">
    {{-- Xác minh Google Search Console / Bing Webmaster (GOOGLE_SITE_VERIFICATION, BING_SITE_VERIFICATION trong .env) --}}
    @if ($v = config('worldgame.seo.google_verification'))<meta name="google-site-verification" content="{{ $v }}">@endif
    @if ($v = config('worldgame.seo.bing_verification'))<meta name="msvalidate.01" content="{{ $v }}">@endif
    {{-- Xác minh website với AdSense (mã quảng cáo chỉ tải SAU khi người dùng đồng ý cookie nên Google cần thẻ này) --}}
    @if ($v = config('worldgame.ads.adsense_client'))<meta name="google-adsense-account" content="{{ $v }}">@endif
    @if ($adsMeta)<meta name="wg-ads" content="{{ json_encode($adsMeta) }}">@endif
    <x-favicon />
    {{-- Ứng dụng (PWA): "Thêm vào Màn hình chính" – mở không có thanh trình duyệt --}}
    <link rel="manifest" href="{{ route('manifest', ['lang' => $locale]) }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    @hasSection('noindex')
        <meta name="robots" content="noindex, follow">
    @elseif (Localization::isLocalizedRoute())
        {{-- Không có thẻ này Google vẫn hiểu là index, follow; thêm để cho phép ảnh lớn / đoạn trích dài trên kết quả tìm kiếm & Discover --}}
        <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
        <link rel="canonical" href="{{ $alternates[$locale] }}">
        @foreach ($alternates as $code => $url)
            <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ $alternates[Localization::default()] }}">
    @else
        <link rel="canonical" href="{{ url()->current() }}">
    @endif
    <meta name="theme-color" content="#0f1222">
    {{-- Đặt giao diện sáng/tối TRƯỚC khi vẽ trang (tránh nháy). Mặc định: TỐI; người dùng chọn sáng thì nhớ trong localStorage. --}}
    <script>
        (function () {
            var t = 'dark';
            try { t = localStorage.getItem('wg_theme') === 'light' ? 'light' : 'dark'; } catch (e) {}
            document.documentElement.dataset.theme = t;
            if (t === 'light') document.querySelector('meta[name=theme-color]').content = '#f3f5fa';
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
    {!! $settings['header'] ?? '' !!}
</head>
<body x-data="{ nav: false }" x-on:keydown.escape.window="nav = false"
      class="min-h-screen bg-ink-900 font-sans text-slate-100 antialiased lg:pl-56">
    <header class="sticky top-0 z-40 border-b border-white/10 bg-ink-800/95 backdrop-blur lg:-ml-56">
        <div class="flex items-center gap-3 px-3 py-2 sm:px-4">
            <button type="button" x-on:click="nav = !nav" class="grid size-9 shrink-0 place-items-center rounded-lg text-slate-300 hover:bg-white/5 lg:hidden"
                    :aria-expanded="nav" aria-controls="site-nav" aria-label="{{ __('Danh mục') }}">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <a href="{{ lroute('home') }}" class="flex shrink-0 items-center lg:w-48" aria-label="{{ config('app.name') }}">
                <x-brand-image class="h-8 w-auto max-w-[28vw] sm:h-10 sm:max-w-44" />
            </a>

            {{-- Tìm kiếm có gợi ý --}}
            <form x-data="searchBox('{{ route('search.suggest') }}', '{{ $locale }}')" action="{{ lroute('search') }}" method="GET"
                  class="relative mx-auto w-full min-w-0 max-w-md" x-on:click.outside="open = false" role="search">
                <input type="search" name="q" value="{{ request()->routeIs('search', '*.search') ? request('q') : '' }}"
                       x-model="q" x-on:input.debounce.250ms="fetch()" x-on:focus="open = items.length > 0"
                       x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)" x-on:keydown.enter="go($event)"
                       placeholder="{{ __('Tìm game…') }}" autocomplete="off" aria-label="{{ __('Tìm game') }}"
                       class="w-full rounded-full border border-white/10 bg-ink-900 px-4 py-2 pl-10 text-sm placeholder:text-slate-500 focus:border-brand-500 focus:outline-none">
                <svg class="pointer-events-none absolute top-2.5 left-3.5 size-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <ul x-show="open" x-cloak class="absolute inset-x-0 top-full mt-2 overflow-hidden rounded-xl border border-white/10 bg-ink-800 shadow-2xl">
                    <template x-for="(item, i) in items" :key="item.url">
                        <li><a :href="item.url" class="flex items-center gap-3 px-3 py-2 text-sm hover:bg-white/5" :class="i === active && 'bg-white/10'">
                            <span class="size-9 shrink-0 overflow-hidden rounded-md bg-ink-700">
                                <img x-show="item.thumbnail" :src="item.thumbnail" alt="" class="size-full object-cover">
                            </span>
                            <span x-text="item.name"></span>
                        </a></li>
                    </template>
                </ul>
            </form>

            <div class="flex shrink-0 items-center gap-2 text-sm sm:gap-3">
                {{-- Sáng / tối --}}
                <button type="button" x-data="themeToggle" x-on:click="toggle()"
                        class="hidden size-8 place-items-center rounded-md text-slate-300 hover:bg-white/5 sm:grid"
                        :aria-label="light ? @js(__('Chuyển sang giao diện tối')) : @js(__('Chuyển sang giao diện sáng'))"
                        :title="light ? @js(__('Chuyển sang giao diện tối')) : @js(__('Chuyển sang giao diện sáng'))">
                    {{-- Mặt trăng khi đang sáng, mặt trời khi đang tối --}}
                    <svg x-show="!light" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    <svg x-show="light" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                </button>

                {{-- Chuyển ngôn ngữ --}}
                <div x-data="{ open: false }" class="relative hidden sm:block" x-on:click.outside="open = false">
                    <button type="button" x-on:click="open = !open" class="rounded-md px-2 py-1 font-semibold text-slate-300 uppercase hover:bg-white/5" aria-label="{{ __('Ngôn ngữ') }}">{{ $locale }}</button>
                    <div x-show="open" x-cloak class="absolute right-0 mt-2 w-40 overflow-hidden rounded-lg border border-white/10 bg-ink-800 shadow-xl">
                        @foreach (config('worldgame.locales') as $code => $info)
                            <a href="{{ $alternates[$code] }}" hreflang="{{ $code }}" class="block px-3 py-2 hover:bg-white/5 {{ $code === $locale ? 'text-brand-400' : '' }}">{{ $info['name'] }}</a>
                        @endforeach
                    </div>
                </div>

                @auth
                    <div x-data="{ open: false }" class="relative" x-on:click.outside="open = false">
                        <button type="button" x-on:click="open = !open" class="flex items-center gap-2">
                            <img src="{{ auth()->user()->avatarUrl() }}" alt="" class="size-8 rounded-full bg-ink-700" width="32" height="32">
                        </button>
                        <div x-show="open" x-cloak class="absolute right-0 mt-2 w-48 overflow-hidden rounded-lg border border-white/10 bg-ink-800 shadow-xl">
                            <div class="border-b border-white/10 px-3 py-2">
                                <div class="truncate font-semibold">{{ auth()->user()->name }}</div>
                                <div class="text-xs text-slate-400">{{ __('Cấp :level', ['level' => auth()->user()->level]) }}</div>
                            </div>
                            <a href="{{ auth()->user()->profileUrl() }}" class="block px-3 py-2 hover:bg-white/5">👤 {{ __('Hồ sơ của tôi') }}</a>
                            <a href="{{ route('account.edit') }}" class="block px-3 py-2 hover:bg-white/5">⚙️ {{ __('Cài đặt') }}</a>
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 hover:bg-white/5">🛠️ {{ __('Quản trị') }}</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="w-full px-3 py-2 text-left hover:bg-white/5">{{ __('Đăng xuất') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login', ['redirect' => url()->current()]) }}" class="rounded-full bg-brand-500 px-4 py-1.5 font-semibold hover:bg-brand-600">{{ __('Đăng nhập') }}</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Danh mục dọc: cố định bên trái trên máy tính, ngăn kéo trên điện thoại --}}
    <div x-show="nav" x-cloak x-on:click="nav = false" class="fixed inset-0 z-40 bg-black/60 lg:hidden" aria-hidden="true"></div>
    <nav id="site-nav" aria-label="{{ __('Danh mục') }}"
         class="fixed top-0 bottom-0 left-0 z-50 w-56 -translate-x-full overflow-y-auto border-r border-white/10 bg-ink-800 px-2 py-3 text-sm transition-transform [scrollbar-width:thin] lg:top-[57px] lg:z-30 lg:translate-x-0"
         :class="nav && 'translate-x-0!'">
        @php
            $navLink = 'flex items-center gap-3 rounded-lg px-3 py-2 font-semibold text-slate-300 hover:bg-white/5 hover:text-white';
            $navActive = 'bg-brand-500/15 text-white';
        @endphp
        <ul class="space-y-0.5">
            @foreach ([
                ['home', '🏠', __('Trang chủ')],
                ['games.new', '✨', __('Game mới')],
                ['games.popular', '🔥', __('Chơi nhiều')],
                ['leaderboards.index', '🏆', __('Bảng xếp hạng')],
                ['blog.index', '📰', 'Blog'],
            ] as [$route, $icon, $label])
                <li><a href="{{ lroute($route) }}" @class([$navLink, $navActive => request()->routeIs($route, '*.'.$route)])><span class="w-5 text-center" aria-hidden="true">{{ $icon }}</span>{{ $label }}</a></li>
            @endforeach
        </ul>
        @if ($navCategories->isNotEmpty())
            <div class="mt-3 border-t border-white/10 px-3 pt-3 pb-1 text-xs font-bold tracking-wide text-slate-500 uppercase">{{ __('Thể loại') }}</div>
            <ul class="space-y-0.5">
                @foreach ($navCategories as $navCategory)
                    <li><a href="{{ lroute('categories.show', $navCategory) }}" @class([$navLink, $navActive => request()->route('category')?->is($navCategory)])><span class="w-5 text-center" aria-hidden="true">{{ $navCategory->icon }}</span>{{ $navCategory->name }}</a></li>
                @endforeach
            </ul>
        @endif
        {{-- Điện thoại: ngôn ngữ + sáng/tối (header không đủ chỗ) --}}
        <div class="mt-3 flex items-center gap-2 border-t border-white/10 px-3 pt-3 sm:hidden">
            @foreach (config('worldgame.locales') as $code => $info)
                <a href="{{ $alternates[$code] }}" hreflang="{{ $code }}" @class(['rounded-md px-2 py-1 font-semibold uppercase', $code === $locale ? 'bg-brand-500/15 text-white' : 'text-slate-400'])>{{ $code }}</a>
            @endforeach
            <button type="button" x-data="themeToggle" x-on:click="toggle()" class="ml-auto rounded-md px-2 py-1 text-slate-300 hover:bg-white/5"
                    x-text="light ? @js('🌙 '.__('Giao diện tối')) : @js('☀️ '.__('Giao diện sáng'))"></button>
        </div>
    </nav>

    <main class="mx-auto w-full @yield('main_width', 'max-w-7xl') px-3 py-5 sm:px-4">
        @if (session('status') && ! request()->routeIs('login', 'register', 'password.*', 'verification.*', 'account.*'))
            <div class="mb-4 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-lg border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="mt-10 border-t border-white/10 bg-ink-800 text-sm text-slate-400">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 md:flex-row md:items-center md:justify-between">
            <p>© {{ date('Y') }} {{ config('app.name') }} · {{ __('Game HTML5 tự phát triển, chơi miễn phí ngay trên trình duyệt.') }}</p>
            <ul class="flex flex-wrap gap-x-4 gap-y-1">
                <li><a href="{{ lroute('about') }}" class="hover:text-white">{{ __('Giới thiệu') }}</a></li>
                <li><a href="{{ lroute('contact') }}" class="hover:text-white">{{ __('Liên hệ') }}</a></li>
                <li><a href="{{ lroute('privacy') }}" class="hover:text-white">{{ __('Chính sách bảo mật') }}</a></li>
                <li><a href="{{ lroute('terms') }}" class="hover:text-white">{{ __('Điều khoản sử dụng') }}</a></li>
                <li><a href="{{ lroute('sitemap.page') }}" class="hover:text-white">{{ __('Sơ đồ trang web') }}</a></li>
                <li><button type="button" x-data x-on:click="$dispatch('wg:cookie-settings')" class="hover:text-white">{{ __('Cài đặt cookie') }}</button></li>
                {{-- Ẩn khi đang mở như ứng dụng (html.is-standalone) --}}
                <li class="[.is-standalone_&]:hidden"><button type="button" x-data x-on:click="window.dispatchEvent(new Event('wg:install'))" class="font-semibold text-brand-400 hover:text-white">📲 {{ __('Cài ứng dụng') }}</button></li>
            </ul>
        </div>
    </footer>
    <x-cookie-consent />
    {{-- Không tự hiện gợi ý cài đặt ở trang chơi game (không làm phiền lúc đang chơi) --}}
    <x-install-app :auto-show="! request()->routeIs('games.show', '*.games.show')" />
    @stack('jsonld')
    @stack('scripts')
    {!! $settings['footer'] ?? '' !!}
</body>
</html>
