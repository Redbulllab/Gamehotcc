@extends('layouts.admin')

@section('title', 'Tổng quan')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Tổng quan</h1>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        @foreach ([
            ['Lượt chơi hôm nay', $today['plays']],
            ['Người chơi hôm nay', $today['players']],
            ['Đăng ký mới hôm nay', $today['new_users']],
            ['Tổng tài khoản', $totals['users']],
            ['Game đã xuất bản', $totals['games']],
        ] as [$label, $value])
            <div class="rounded-xl border border-white/10 border-t-2 border-t-brand-400 bg-ink-800 p-4 shadow-sm">
                <div class="text-xs text-slate-400">{{ $label }}</div>
                <div class="mt-3 text-3xl font-bold tabular-nums">{{ number_format($value, 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
    <div class="min-w-0 rounded-xl border border-white/10 bg-ink-800 p-5 shadow-sm">
        <x-admin.bar-chart :series="$series" label="Lượt chơi (30 ngày qua, toàn site)" />
        <p class="mt-2 text-xs text-slate-500">Số liệu tổng hợp mỗi đêm (lệnh <code>stats:aggregate</code>). Chạy tay: <code>php artisan stats:aggregate --days=30</code></p>
    </div>
        <section class="rounded-xl border border-white/10 bg-ink-800 p-5 shadow-sm">
            <h2 class="font-semibold">Việc cần xử lý</h2>
            <div class="mt-4 space-y-2">
        @foreach ([
            ['Bình luận chờ duyệt', $todo['comments'], route('admin.comments.index')],
            ['Điểm nghi gian lận', $todo['scores'], route('admin.scores.index')],
            ['Báo lỗi chưa xử lý', $todo['reports'], route('admin.reports.index')],
            ['Tin nhắn chưa đọc', $todo['messages'], route('admin.messages.index')],
        ] as [$label, $value, $url])
            <a href="{{ $url }}" class="flex items-center justify-between gap-3 rounded-lg px-3 py-3 ring-1 transition hover:bg-ink-900 {{ $value ? 'bg-amber-500/10 ring-amber-500/40' : 'bg-ink-800 ring-white/5' }}">
                <div class="text-sm text-slate-300">{{ $label }}</div>
                <div class="text-lg font-bold tabular-nums">{{ $value }}</div>
            </a>
        @endforeach
    </div>

        </section>
    </div>
@endsection
