@extends('layouts.app')

@section('title', $user->name.' (@'.$user->username.')')
@section('description', __(':name – cấp :level, :games game đã chơi trên :site.', ['name' => $user->name, 'level' => $user->level, 'games' => $stats['games'], 'site' => config('app.name')]))

@php
    $hours = intdiv($stats['seconds'], 3600);
    $minutes = intdiv($stats['seconds'] % 3600, 60);
    $nextXp = \App\Models\User::xpForLevel($user->level + 1);
@endphp

@section('content')
    {{-- Đầu trang hồ sơ --}}
    <section class="rounded-2xl bg-gradient-to-br from-brand-700/40 to-ink-800 p-5 ring-1 ring-white/10 sm:p-7">
        <div class="flex flex-wrap items-center gap-5">
            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" width="112" height="112"
                 class="size-24 rounded-2xl bg-ink-700 object-cover ring-4 ring-white/10 sm:size-28">
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-2xl font-extrabold sm:text-3xl">{{ $user->name }}</h1>
                <div class="text-sm text-slate-400">{{ '@'.$user->username }} · {{ __('Tham gia :date', ['date' => $user->created_at->translatedFormat('m/Y')]) }}</div>
                @if ($user->bio)
                    <p class="mt-2 max-w-xl text-sm whitespace-pre-line text-slate-300">{{ $user->bio }}</p>
                @endif
            </div>
            @if (auth()->id() === $user->id)
                <a href="{{ route('account.edit') }}" class="rounded-lg bg-ink-700 px-4 py-2 text-sm font-semibold hover:bg-ink-900">✏️ {{ __('Chỉnh sửa hồ sơ') }}</a>
            @endif
        </div>

        {{-- Cấp độ --}}
        <div class="mt-6">
            <div class="flex items-end justify-between text-sm">
                <span class="font-bold text-amber-300">⭐ {{ __('Cấp :level', ['level' => $user->level]) }}</span>
                <span class="text-slate-400 tabular-nums">{{ number_format($user->xp, 0, ',', '.') }} / {{ number_format($nextXp, 0, ',', '.') }} XP</span>
            </div>
            <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-ink-900" role="progressbar" aria-valuenow="{{ $user->levelProgress() }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-amber-300" style="width: {{ $user->levelProgress() }}%"></div>
            </div>
        </div>

        {{-- Thống kê --}}
        <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                __('Game đã chơi') => $stats['games'],
                __('Lượt chơi') => number_format($stats['plays'], 0, ',', '.'),
                __('Thời gian chơi') => $hours ? "{$hours}h {$minutes}m" : "{$minutes}m",
                __('Thành tích') => $stats['achievements'],
            ] as $label => $value)
                <div class="rounded-xl bg-ink-900/60 p-3">
                    <dt class="text-xs text-slate-400">{{ $label }}</dt>
                    <dd class="mt-0.5 text-xl font-bold tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Huy hiệu --}}
    <section class="mt-8">
        <h2 class="mb-3 text-lg font-bold">🏅 {{ __('Huy hiệu') }} <span class="text-slate-500">({{ $badges->count() }})</span></h2>
        @if ($badges->isEmpty())
            <p class="text-sm text-slate-400">{{ __('Chưa có huy hiệu nào.') }}</p>
        @else
            <ul class="flex flex-wrap gap-3">
                @foreach ($badges as $badge)
                    <li class="flex items-center gap-2 rounded-xl bg-ink-800 px-3 py-2 ring-1 ring-amber-500/30" title="{{ $badge->description }}">
                        <span class="text-xl">🏅</span>
                        <span>
                            <span class="block text-sm font-semibold">{{ $badge->name }}</span>
                            <span class="block text-xs text-slate-400">{{ $badge->description }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Lịch sử chơi --}}
    <section class="mt-8">
        <h2 class="mb-3 text-lg font-bold">🕹️ {{ __('Chơi gần đây') }}</h2>
        @if ($recent->isEmpty())
            <p class="text-sm text-slate-400">{{ __('Chưa chơi game nào.') }}</p>
        @else
            <div class="overflow-x-auto rounded-xl ring-1 ring-white/5">
                <table class="w-full min-w-[520px] text-left text-sm">
                    <thead class="bg-ink-800 text-slate-400">
                        <tr>
                            <th class="px-4 py-2">{{ __('Game') }}</th>
                            <th class="px-4 py-2">{{ __('Điểm cao nhất') }}</th>
                            <th class="px-4 py-2">{{ __('Lượt chơi') }}</th>
                            <th class="px-4 py-2">{{ __('Lần cuối') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach ($recent as $stat)
                            <tr>
                                <td class="px-4 py-2">
                                    <a href="{{ $stat->game->url() }}" class="flex items-center gap-3 hover:text-brand-400">
                                        <x-game-thumb :game="$stat->game" class="w-14 shrink-0 rounded-md" />
                                        <span class="font-medium">{{ $stat->game->name }}</span>
                                    </a>
                                </td>
                                <td class="px-4 py-2 tabular-nums">{{ $stat->best_score !== null ? $stat->game->formatScore($stat->best_score) : '—' }}</td>
                                <td class="px-4 py-2 tabular-nums">{{ $stat->plays_count }}</td>
                                <td class="px-4 py-2 text-slate-400">{{ $stat->last_played_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-game-grid :games="$favorites" :title="'♥ '.__('Game yêu thích')" />
@endsection
