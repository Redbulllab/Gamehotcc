@extends('layouts.admin')

@section('title', 'Game')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold">Game ({{ $games->total() }})</h1>
        <div class="flex flex-wrap gap-2">
            <form class="flex gap-2 text-sm">
                <input name="q" value="{{ request('q') }}" placeholder="Tìm tên/slug…" class="rounded-md border border-white/10 bg-ink-800 px-3 py-1.5">
                <select name="status" class="rounded-md border border-white/10 bg-ink-800 px-2 py-1.5" onchange="this.form.submit()">
                    <option value="">Mọi trạng thái</option>
                    @foreach (['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'] as $k => $v)
                        <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.games.import') }}" class="rounded-md bg-emerald-600 px-3 py-1.5 text-sm font-semibold hover:bg-emerald-500">📦 Thêm game từ ZIP</a>
            <a href="{{ route('admin.games.create') }}" class="rounded-md bg-brand-500 px-3 py-1.5 text-sm font-semibold hover:bg-brand-600">+ Thêm game</a>
        </div>
    </div>

    <div class="mt-4 overflow-x-auto rounded-xl border border-white/10">
        <table class="w-full min-w-[820px] text-left text-sm">
            <thead class="bg-ink-800 text-slate-400">
                <tr>
                    <th class="px-4 py-2">Game</th>
                    <th class="px-4 py-2">Phiên bản chạy</th>
                    <th class="px-4 py-2 text-right">Lượt chơi</th>
                    <th class="px-4 py-2">Trạng thái</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @foreach ($games as $game)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <x-game-thumb :game="$game" class="w-14 shrink-0 rounded-md" />
                                <div>
                                    <div class="font-medium">{{ $game->getTranslation('name', 'vi') }} @if ($game->is_featured)<span title="Nổi bật">⭐</span>@endif</div>
                                    <div class="text-xs text-slate-500">/{{ $game->slug }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            @if ($game->embed_url)
                                Iframe ngoài
                            @elseif ($game->currentVersion)
                                #{{ $game->currentVersion->version_number }} <span class="text-slate-400">{{ $game->currentVersion->label }}</span>
                            @else
                                <span class="text-slate-500">— chưa có</span>
                            @endif
                            <div class="text-xs text-slate-500">{{ $game->versions_count }} phiên bản</div>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($game->plays_count, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.games.status', $game->id) }}">
                                @csrf @method('PATCH')
                                <select name="status" onchange="this.form.submit()" class="rounded-md border border-white/10 bg-ink-900 px-2 py-1 text-xs" aria-label="Trạng thái">
                                    @foreach (\App\Enums\GameStatus::cases() as $s)
                                        <option value="{{ $s->value }}" @selected($game->status === $s)>{{ ['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'][$s->value] }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1.5 text-xs">
                                <a href="{{ route('admin.games.edit', $game->id) }}" class="rounded-md bg-ink-700 px-2.5 py-1.5 hover:bg-ink-800">Sửa</a>
                                <a href="{{ route('admin.games.versions.index', $game->id) }}" class="rounded-md bg-brand-500 px-2.5 py-1.5 font-semibold hover:bg-brand-600">Phiên bản</a>
                                <a href="{{ route('admin.games.achievements.index', $game->id) }}" class="rounded-md bg-ink-700 px-2.5 py-1.5 hover:bg-ink-800">Thành tích</a>
                                @if ($game->isPlayable())
                                    <a href="{{ $game->url('vi') }}" target="_blank" class="rounded-md px-2 py-1.5 text-slate-400 hover:text-white" title="Xem trên website">↗</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $games->links() }}</div>
@endsection
