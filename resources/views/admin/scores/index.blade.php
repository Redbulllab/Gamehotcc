@extends('layouts.admin')

@section('title', 'Điểm số')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold">Điểm số</h1>
        <form class="flex flex-wrap gap-2 text-sm">
            <select name="status" class="rounded-md border border-white/10 bg-ink-800 px-2 py-1.5" onchange="this.form.submit()">
                @foreach (['flagged' => "Nghi vấn ({$flaggedCount})", 'valid' => 'Hợp lệ', 'removed' => 'Đã gỡ', 'all' => 'Tất cả'] as $k => $v)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
            </select>
            <select name="game" class="rounded-md border border-white/10 bg-ink-800 px-2 py-1.5" onchange="this.form.submit()">
                <option value="">Mọi game</option>
                @foreach ($games as $g)
                    <option value="{{ $g->id }}" @selected((int) request('game') === $g->id)>{{ $g->getTranslation('name', 'vi') }}</option>
                @endforeach
            </select>
            <input name="user" value="{{ request('user') }}" placeholder="username" class="w-32 rounded-md border border-white/10 bg-ink-800 px-2 py-1.5">
        </form>
    </div>

    <div class="mt-4 overflow-x-auto rounded-xl border border-white/10">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="bg-ink-800 text-slate-400">
                <tr>
                    <th class="px-3 py-2">Thời gian</th>
                    <th class="px-3 py-2">Người chơi</th>
                    <th class="px-3 py-2">Game</th>
                    <th class="px-3 py-2 text-right">Điểm</th>
                    <th class="px-3 py-2 text-right">TG chơi</th>
                    <th class="px-3 py-2">Lý do / meta</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse ($scores as $score)
                    <tr class="{{ $score->status->value === 'flagged' ? 'bg-amber-500/5' : '' }}">
                        <td class="px-3 py-2 text-xs text-slate-400">{{ $score->created_at->format('d/m H:i:s') }}</td>
                        <td class="px-3 py-2">
                            <a href="{{ route('admin.users.index', ['q' => $score->user->username]) }}" class="hover:text-brand-400">{{ $score->user->username }}</a>
                            @if ($score->user->banned_at)<span class="ml-1 rounded bg-rose-500/20 px-1 text-xs text-rose-300">đã khóa</span>@endif
                        </td>
                        <td class="px-3 py-2">{{ $score->game?->getTranslation('name', 'vi') }}</td>
                        <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ $score->game?->formatScore($score->score) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $score->session_seconds !== null ? $score->session_seconds.'s' : '—' }}</td>
                        <td class="max-w-72 px-3 py-2 text-xs">
                            @if ($score->flag_reason)<div class="text-amber-300">{{ $score->flag_reason }}</div>@endif
                            @if ($score->meta)<code class="text-slate-500">{{ Str::limit(json_encode($score->meta, JSON_UNESCAPED_UNICODE), 80) }}</code>@endif
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-1 text-xs">
                                @if ($score->status->value !== 'valid')
                                    <form method="POST" action="{{ route('admin.scores.update', $score) }}">@csrf @method('PATCH')
                                        <input type="hidden" name="status" value="valid"><button class="rounded bg-emerald-600 px-2 py-1 hover:bg-emerald-500">Hợp lệ</button></form>
                                @endif
                                @if ($score->status->value !== 'removed')
                                    <form method="POST" action="{{ route('admin.scores.update', $score) }}">@csrf @method('PATCH')
                                        <input type="hidden" name="status" value="removed"><button class="rounded bg-rose-600 px-2 py-1 hover:bg-rose-500">Gỡ</button></form>
                                @endif
                                <form method="POST" action="{{ route('admin.scores.purge', $score) }}" onsubmit="return confirm('Gỡ MỌI điểm của {{ $score->user->username }} trong game này?')">@csrf
                                    <button class="rounded bg-ink-700 px-2 py-1 hover:bg-rose-700" title="Gỡ mọi điểm của người này trong game">Gỡ hết</button></form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-8 text-center text-slate-400">Không có điểm nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $scores->links() }}</div>
    <p class="mt-2 text-xs text-slate-500">Mỗi thao tác dựng lại bảng xếp hạng của game từ CSDL. Muốn khóa tài khoản: bấm tên người chơi.</p>
@endsection
