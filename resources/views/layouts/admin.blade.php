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
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Quản trị') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ink-900 font-sans text-slate-100 antialiased" x-data="{ menu: false }">
    <header class="sticky top-0 z-30 border-b border-white/10 bg-ink-800">
        <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3">
            <button type="button" class="lg:hidden" x-on:click="menu = !menu" aria-label="Menu">☰</button>
            <a href="{{ route('admin.dashboard') }}" class="font-bold">🛠️ Quản trị</a>
            <div class="ml-auto flex items-center gap-4 text-sm">
                <a href="{{ route('home') }}" class="text-slate-400 hover:text-white">← Về website</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-slate-400 hover:text-white">Đăng xuất</button></form>
            </div>
        </div>
    </header>

    <div class="mx-auto flex max-w-7xl gap-6 px-4 py-6">
        <nav class="fixed inset-y-0 left-0 z-40 w-60 shrink-0 overflow-y-auto bg-ink-800 p-4 pt-16 lg:static lg:block lg:bg-transparent lg:p-0"
             :class="menu ? 'block' : 'hidden'" x-on:click.outside="menu = false">
            <ul class="space-y-1 text-sm">
                @foreach ($nav as [$route, $label, $badge, $pattern])
                    @php $active = request()->routeIs(...explode('|', $pattern)); @endphp
                    <li>
                        <a href="{{ route($route) }}" class="flex items-center justify-between rounded-lg px-3 py-2 {{ $active ? 'bg-brand-500 font-semibold' : 'text-slate-300 hover:bg-white/5' }}">
                            {{ $label }}
                            @if ($badge)
                                <span class="rounded-full bg-amber-500 px-2 text-xs font-bold text-ink-900">{{ $badge }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <main class="min-w-0 flex-1">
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
