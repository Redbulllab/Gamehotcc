@extends('layouts.admin')

@section('title', 'Tổng quan')

@section('content')
    <h1 class="text-xl font-bold">Tổng quan</h1>

    <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-5">
        @foreach ([
            ['Lượt chơi hôm nay', $today['plays']],
            ['Người chơi hôm nay', $today['players']],
            ['Đăng ký mới hôm nay', $today['new_users']],
            ['Tổng tài khoản', $totals['users']],
            ['Game đã xuất bản', $totals['games']],
        ] as [$label, $value])
            <div class="rounded-xl bg-ink-800 p-4">
                <div class="text-xs text-slate-400">{{ $label }}</div>
                <div class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($value, 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>

    <h2 class="mt-8 font-semibold">Việc cần xử lý</h2>
    <div class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ([
            ['Bình luận chờ duyệt', $todo['comments'], route('admin.comments.index')],
            ['Điểm nghi gian lận', $todo['scores'], route('admin.scores.index')],
            ['Báo lỗi chưa xử lý', $todo['reports'], route('admin.reports.index')],
            ['Tin nhắn chưa đọc', $todo['messages'], route('admin.messages.index')],
        ] as [$label, $value, $url])
            <a href="{{ $url }}" class="rounded-xl p-4 ring-1 transition hover:bg-white/5 {{ $value ? 'bg-amber-500/10 ring-amber-500/40' : 'bg-ink-800 ring-white/5' }}">
                <div class="text-xs text-slate-400">{{ $label }}</div>
                <div class="mt-1 text-2xl font-bold tabular-nums">{{ $value }}</div>
            </a>
        @endforeach
    </div>

    <div class="mt-8 rounded-xl bg-ink-800 p-4">
        <x-admin.bar-chart :series="$series" label="Lượt chơi (30 ngày qua, toàn site)" />
        <p class="mt-2 text-xs text-slate-500">Số liệu tổng hợp mỗi đêm (lệnh <code>stats:aggregate</code>). Chạy tay: <code>php artisan stats:aggregate --days=30</code></p>
    </div>
@endsection
