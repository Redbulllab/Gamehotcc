@extends('layouts.admin')

@section('title', 'Thống kê')

@php
    $fmtTime = fn ($s) => $s >= 60 ? intdiv((int) $s, 60).'p '.((int) $s % 60).'s' : ((int) $s).'s';
    $pct = fn ($v) => $v === null ? '—' : number_format((float) $v, 1, ',', '.').'%';
@endphp

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold">Thống kê theo game</h1>
            <p class="text-xs text-slate-400">Dữ liệu tổng hợp tới ngày {{ $lastAggregated ? \Carbon\Carbon::parse($lastAggregated)->format('d/m/Y') : '—' }}</p>
        </div>
        <form class="flex flex-wrap gap-2 text-sm">
            <select name="game" class="rounded-md border border-white/10 bg-ink-800 px-2 py-1.5" onchange="this.form.submit()">
                <option value="">Toàn site</option>
                @foreach ($allGames as $g)
                    <option value="{{ $g->id }}" @selected($game?->id === $g->id)>{{ $g->getTranslation('name', 'vi') }}</option>
                @endforeach
            </select>
            <select name="days" class="rounded-md border border-white/10 bg-ink-800 px-2 py-1.5" onchange="this.form.submit()">
                @foreach ([7, 30, 90] as $d)
                    <option value="{{ $d }}" @selected($days === $d)>{{ $d }} ngày</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="mt-4 rounded-xl bg-ink-800 p-4">
        <x-admin.bar-chart :series="$series" :label="'Lượt chơi – '.($game ? $game->getTranslation('name', 'vi') : 'toàn site')" />
    </div>

    <div class="mt-6 overflow-x-auto rounded-xl ring-1 ring-white/10">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-ink-800 text-slate-400">
                <tr>
                    <th class="px-4 py-2">Game</th>
                    <th class="px-4 py-2 text-right">Lượt chơi</th>
                    <th class="px-4 py-2 text-right">Người chơi mới</th>
                    <th class="px-4 py-2 text-right" title="Tổng số người chơi duy nhất mỗi ngày cộng dồn">Người chơi·ngày</th>
                    <th class="px-4 py-2 text-right">TG chơi TB / lượt</th>
                    <th class="px-4 py-2 text-right" title="Trung bình % người chơi mới quay lại sau 1 ngày">Quay lại D1</th>
                    <th class="px-4 py-2 text-right" title="Trung bình % người chơi mới quay lại sau 7 ngày">Quay lại D7</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse ($rows as $r)
                    <tr class="{{ $game?->id === $r['game']->id ? 'bg-brand-500/10' : '' }}">
                        <td class="px-4 py-2"><a href="?game={{ $r['game']->id }}&days={{ $days }}" class="hover:text-brand-400">{{ $r['game']->getTranslation('name', 'vi') }}</a></td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ number_format($r['plays'], 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ number_format($r['new_players'], 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ number_format($r['player_days'], 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $fmtTime($r['plays'] ? $r['seconds'] / $r['plays'] : 0) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $pct($r['d1']) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $pct($r['d7']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Chưa có dữ liệu. Chạy <code>php artisan stats:aggregate --days={{ $days }}</code>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-xs text-slate-500">"Người chơi" gồm cả tài khoản và khách (nhận diện qua cookie). D1/D7: tỉ lệ người chơi MỚI của một ngày quay lại chơi đúng 1 / 7 ngày sau.</p>
@endsection
