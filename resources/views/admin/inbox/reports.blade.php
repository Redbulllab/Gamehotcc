@extends('layouts.admin')

@section('title', 'Báo lỗi game')

@php $types = ['not_loading' => 'Không tải được', 'bug' => 'Lỗi trong game', 'performance' => 'Giật / lag', 'inappropriate' => 'Nội dung không phù hợp', 'other' => 'Khác']; @endphp

@section('content')
    <h1 class="text-xl font-bold">Báo lỗi từ người chơi</h1>

    <nav class="mt-4 flex gap-1 text-sm">
        @foreach (['open' => 'Chưa xử lý', 'resolved' => 'Đã sửa', 'dismissed' => 'Bỏ qua'] as $k => $v)
            <a href="?status={{ $k }}" class="rounded-full px-3 py-1 {{ $status === $k ? 'bg-brand-500 font-semibold' : 'bg-ink-800 text-slate-300' }}">{{ $v }}</a>
        @endforeach
    </nav>

    <div class="mt-4 space-y-2">
        @forelse ($reports as $r)
            <div class="rounded-xl bg-ink-800 p-3 text-sm">
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
                    <span class="rounded bg-amber-500/20 px-1.5 py-0.5 text-amber-300">{{ $types[$r->type->value] ?? $r->type->value }}</span>
                    <a href="{{ route('admin.games.versions.index', $r->game_id) }}" class="font-semibold text-slate-200 hover:text-brand-400">{{ $r->game?->getTranslation('name', 'vi') }}</a>
                    @if ($r->version)<span>phiên bản #{{ $r->version->version_number }}</span>@endif
                    <span>· {{ $r->user?->username ?? 'khách' }} · {{ $r->created_at->format('d/m/Y H:i') }}</span>
                </div>
                @if ($r->message)<p class="mt-2 whitespace-pre-line">{{ $r->message }}</p>@endif
                <details class="mt-1 text-xs text-slate-500">
                    <summary class="cursor-pointer">Thông tin thiết bị</summary>
                    <div class="mt-1 break-all">{{ $r->user_agent }}</div>
                    @if ($r->client_info)<pre class="mt-1 whitespace-pre-wrap">{{ json_encode($r->client_info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>@endif
                </details>
                <div class="mt-2 flex gap-1 text-xs">
                    @foreach (['resolved' => ['Đã sửa', 'bg-emerald-600'], 'dismissed' => ['Bỏ qua', 'bg-ink-700'], 'open' => ['Mở lại', 'bg-ink-700']] as $k => [$label, $cls])
                        @if ($r->status->value !== $k)
                            <form method="POST" action="{{ route('admin.reports.update', $r) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $k }}"><button class="rounded px-2.5 py-1 {{ $cls }}">{{ $label }}</button></form>
                        @endif
                    @endforeach
                </div>
            </div>
        @empty
            <p class="rounded-xl border border-dashed border-white/10 p-8 text-center text-slate-400">Không có báo lỗi nào.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
@endsection
