@extends('layouts.app')

@section('title', __('Bảng xếp hạng'))
@section('description', __('Bảng xếp hạng người chơi và kỷ lục từng game trên :site.', ['site' => config('app.name')]))

@section('content')
    <h1 class="text-2xl font-extrabold">🏆 {{ __('Bảng xếp hạng') }}</h1>

    <div class="mt-6 grid gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">
        {{-- Người chơi theo XP --}}
        <section class="rounded-2xl bg-ink-800 p-4">
            <h2 class="font-bold">⭐ {{ __('Người chơi hàng đầu') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Theo tổng điểm kinh nghiệm (XP)') }}</p>
            @if ($players->isEmpty())
                <p class="mt-3 text-sm text-slate-400">{{ __('Chưa có dữ liệu.') }}</p>
            @else
                <ol class="mt-3 space-y-1">
                    @foreach ($players as $player)
                        <li>
                            <a href="{{ $player->profileUrl() }}" class="flex items-center gap-3 rounded-lg px-2 py-1.5 hover:bg-white/5">
                                <span class="w-6 text-center text-sm font-bold {{ $loop->iteration <= 3 ? 'text-amber-400' : 'text-slate-500' }}">{{ $loop->iteration }}</span>
                                <img src="{{ $player->avatarUrl() }}" alt="" class="size-8 rounded-full bg-ink-700" loading="lazy" width="32" height="32">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold">{{ $player->name }}</span>
                                    <span class="block text-xs text-slate-400">{{ __('Cấp :level', ['level' => $player->level]) }}</span>
                                </span>
                                <span class="text-sm font-semibold tabular-nums">{{ number_format($player->xp, 0, ',', '.') }} XP</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        {{-- Top 3 tuần của từng game --}}
        <section>
            <h2 class="mb-3 font-bold">🎮 {{ __('Kỷ lục tuần này theo game') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($boards as $board)
                    <div class="rounded-2xl bg-ink-800 p-4">
                        <div class="flex items-center gap-3">
                            <x-game-thumb :game="$board['game']" class="w-16 shrink-0 rounded-lg" />
                            <div class="min-w-0 flex-1">
                                <a href="{{ $board['game']->url() }}" class="block truncate font-semibold hover:text-brand-400">{{ $board['game']->name }}</a>
                                <a href="{{ lroute('leaderboards.show', $board['game']) }}" class="text-xs text-brand-400 hover:underline">{{ __('Xem bảng đầy đủ') }} →</a>
                            </div>
                        </div>
                        @if ($board['top']->isEmpty())
                            <p class="mt-3 text-sm text-slate-400">{{ __('Tuần này chưa có ai ghi điểm.') }}</p>
                        @else
                            <ol class="mt-3 space-y-1 text-sm">
                                @foreach ($board['top'] as $row)
                                    <li class="flex items-center gap-2">
                                        <span>{{ ['🥇', '🥈', '🥉'][$row['rank'] - 1] ?? $row['rank'] }}</span>
                                        <a href="{{ $row['user']->profileUrl() }}" class="flex-1 truncate hover:text-brand-400">{{ $row['user']->name }}</a>
                                        <span class="font-semibold tabular-nums">{{ $board['game']->formatScore($row['score']) }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
