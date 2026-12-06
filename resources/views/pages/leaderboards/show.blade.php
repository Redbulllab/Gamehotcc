@extends('layouts.app')

@php
    $labels = ['day' => __('Hôm nay'), 'week' => __('Tuần này'), 'all' => __('Mọi thời đại')];
@endphp

@section('title', __('Bảng xếp hạng :game', ['game' => $game->name]).' – '.$labels[$period])
@section('description', __('Top người chơi :game – :period.', ['game' => $game->name, 'period' => mb_strtolower($labels[$period])]))

@section('content')
    <a href="{{ lroute('leaderboards.index') }}" class="text-sm text-slate-400 hover:text-white">← {{ __('Bảng xếp hạng') }}</a>

    <div class="mt-3 flex flex-wrap items-center gap-4">
        <x-game-thumb :game="$game" class="w-24 shrink-0 rounded-xl" />
        <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-extrabold">🏆 {{ $game->name }}</h1>
            <p class="text-sm text-slate-400">{{ trans_choice(':count người chơi|:count người chơi', $total) }}</p>
        </div>
        <a href="{{ $game->url() }}" class="rounded-full bg-brand-500 px-5 py-2 font-semibold hover:bg-brand-600">▶ {{ __('Chơi ngay') }}</a>
    </div>

    <nav class="mt-6 flex gap-1 rounded-full bg-ink-800 p-1 text-sm sm:inline-flex" aria-label="{{ __('Khoảng thời gian') }}">
        @foreach ($labels as $key => $label)
            <a href="{{ lroute('leaderboards.show', $game) }}?period={{ $key }}"
               class="flex-1 rounded-full px-4 py-1.5 text-center {{ $period === $key ? 'bg-brand-500 font-semibold' : 'text-slate-300 hover:text-white' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if ($me)
        <div class="mt-4 rounded-xl border border-brand-500/40 bg-brand-500/10 px-4 py-3 text-sm">
            {{ __('Hạng của bạn') }}: <strong>#{{ $me['rank'] }}</strong> · {{ $game->formatScore($me['score']) }}
        </div>
    @endif

    <div class="mt-4 overflow-hidden rounded-xl ring-1 ring-white/5">
        @if ($rows->isEmpty())
            <p class="p-8 text-center text-slate-400">{{ __('Chưa có ai ghi điểm. Hãy là người đầu tiên!') }}</p>
        @else
            <ol class="divide-y divide-white/5">
                @foreach ($rows as $row)
                    <li class="flex items-center gap-3 px-4 py-2.5 {{ $row['user']->id === auth()->id() ? 'bg-brand-500/10' : 'bg-ink-800' }}">
                        <span class="w-8 text-center font-bold {{ $row['rank'] <= 3 ? 'text-lg' : 'text-slate-500' }}">{{ ['🥇', '🥈', '🥉'][$row['rank'] - 1] ?? $row['rank'] }}</span>
                        <img src="{{ $row['user']->avatarUrl() }}" alt="" class="size-8 rounded-full bg-ink-700" loading="lazy" width="32" height="32">
                        <a href="{{ $row['user']->profileUrl() }}" class="min-w-0 flex-1 truncate font-medium hover:text-brand-400">{{ $row['user']->name }}</a>
                        <span class="text-xs text-slate-500">Lv {{ $row['user']->level }}</span>
                        <span class="w-28 text-right font-semibold tabular-nums">{{ $game->formatScore($row['score']) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
@endsection
