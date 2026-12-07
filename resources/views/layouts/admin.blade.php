@php
    $todo = [
        'comments' => \App\Models\Comment::where('status', 'pending')->count(),
        'scores' => \App\Models\Score::where('status', 'flagged')->count(),
        'reports' => \App\Models\GameReport::where('status', 'open')->count(),
        'messages' => \App\Models\ContactMessage::whereNull('read_at')->count(),
    ];
    $nav = [
        ['admin.dashboard', 'Tổng quan', null, 'admin.dashboard'],
        ['admin.settings.edit', 'Cấu hình website', null, 'admin.settings.*'],
        ['admin.stats', 'Thống kê', null, 'admin.stats'],
        ['admin.games.index', 'Game', null, 'admin.games.*|admin.versions.*'],
        ['admin.catalog.index', 'Danh mục & tag', null, 'admin.catalog.*'],
        ['admin.scores.index', 'Điểm số', $todo['scores'], 'admin.scores.*'],
        ['admin.users.index', 'Người dùng', null, 'admin.users.*'],
        ['admin.comments.index', 'Bình luận', $todo['comments'], 'admin.comments.*'],
        ['admin.reports.index', 'Báo lỗi', $todo['reports'], 'admin.reports.*'],
        ['admin.messages.index', 'Liên hệ', $todo['messages'], 'admin.messages.*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="vi" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <x-favicon />
    <title>@yield('title', 'Quản trị') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-ink-900 font-sans text-slate-100 antialiased" x-data="{ menu: false }" @keydown.escape.window="menu = false">
    <header class="sticky top-0 z-40 flex h-16 items-center gap-3 border-b border-white/10 bg-ink-800 px-4 lg:px-7">
        <button type="button" class="rounded-lg border border-white/10 px-2 py-1 lg:hidden" @click="menu = !menu" :aria-expanded="menu" aria-controls="admin-nav" aria-label="Mở hoặc đóng menu">☰</button>
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 font-bold">
            <x-brand-image class="h-8 w-auto max-w-28" />
            <span>{{ config('app.name') }}<span class="ml-2 hidden border-l border-white/10 pl-2 text-sm font-medium text-slate-400 sm:inline">Quản trị</span></span>
        </a>
        <div class="ml-auto flex items-center gap-3 text-xs font-medium sm:gap-5 sm:text-sm">
            <a href="{{ route('home') }}" class="text-brand-400 hover:underline">Về website ↗</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-lg border border-white/10 px-3 py-2 hover:bg-ink-900">Đăng xuất</button></form>
        </div>
    </header>
    <div class="mx-auto flex max-w-[100rem]">
        <button x-cloak x-show="menu" @click="menu = false" aria-label="Đóng menu" class="fixed inset-0 top-16 z-20 bg-black/40 lg:hidden"></button>
        <nav id="admin-nav" aria-label="Quản trị" class="fixed bottom-0 left-0 top-16 z-30 w-60 shrink-0 overflow-y-auto border-r border-white/10 bg-ink-800 p-4 lg:sticky lg:block lg:h-[calc(100vh-4rem)]"
             :class="menu ? 'block' : 'hidden'" >
            <ul class="space-y-1 text-sm">
                @foreach ($nav as [$route, $label, $badge, $pattern])
                    @php $active = request()->routeIs(...explode('|', $pattern)); @endphp
                    @if (in_array($route, ['admin.dashboard', 'admin.games.index', 'admin.users.index']))
                        <li class="px-3 pt-4 pb-2 text-xs font-bold tracking-wide text-slate-500">{{ ['admin.dashboard'=>'Điều hành', 'admin.games.index'=>'Nội dung game', 'admin.users.index'=>'Cộng đồng'][$route] }}</li>
                    @endif
                    <li>
                        <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="flex items-center gap-3 rounded-lg px-3 py-2.5 {{ $active ? 'bg-brand-50 font-semibold text-brand-600' : 'text-slate-300 hover:bg-ink-900' }}">
                            <span aria-hidden="true" class="size-1.5 rounded-full {{ $active ? 'bg-brand-500' : 'bg-slate-600' }}"></span>
                            {{ $label }}
                            @if ($badge)<span class="ml-auto rounded-full bg-amber-500/15 px-2 text-xs font-bold text-amber-300">{{ $badge }}</span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <main class="min-w-0 flex-1 px-4 py-6 sm:px-7 lg:p-9">
            @foreach (['success' => 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300', 'error' => 'border-rose-500/40 bg-rose-500/10 text-rose-300'] as $type => $class)
                @if (session($type))
                    <div class="mb-4 rounded-lg border px-4 py-3 text-sm whitespace-pre-line {{ $class }}">{{ session($type) }}</div>
                @endif
            @endforeach
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
