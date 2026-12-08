@extends('layouts.app')

@section('title', $user->name.' (@'.$user->username.')')
@section('description', __(':name – cấp :level, :games game đã chơi trên :site.', ['name' => $user->name, 'level' => $user->level, 'games' => $stats['games'], 'site' => config('app.name')]))

@php
    $hours = intdiv($stats['seconds'], 3600);
    $minutes = intdiv($stats['seconds'] % 3600, 60);
    $nextXp = \App\Models\User::xpForLevel($user->level + 1);
    $isOwner = auth()->id() === $user->id;
@endphp

@section('content')
    <x-profile-header :user="$user" :avatar-href="$isOwner ? route('account.edit') : null">
        <x-slot:actions>
            @if ($isOwner)
                <a href="{{ route('account.edit') }}" class="wg-chip px-4">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4z"/></svg>
                    {{ __('Chỉnh sửa hồ sơ') }}
                </a>
            @endif
            {{-- Chia sẻ: hộp chia sẻ của máy, không hỗ trợ thì sao chép liên kết --}}
            <button type="button" class="wg-chip px-4" x-data="{ copied: false }"
                    x-on:click="navigator.share ? navigator.share({ title: document.title, url: location.href }).catch(() => {}) : navigator.clipboard.writeText(location.href).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 5l7 7-7 7M21 12H9a6 6 0 0 0-6 6"/></svg>
                <span x-text="copied ? @js(__('Đã sao chép liên kết')) : @js(__('Chia sẻ hồ sơ'))">{{ __('Chia sẻ hồ sơ') }}</span>
            </button>
        </x-slot:actions>
    </x-profile-header>

    <div class="mt-6 grid gap-5 lg:grid-cols-[18rem_minmax(0,1fr)] lg:items-start">
        <aside class="space-y-5">
            {{-- Cấp độ --}}
            <section class="wg-card">
                <div class="flex items-end justify-between text-sm">
                    <h2 class="font-bold text-amber-300">⭐ {{ __('Cấp :level', ['level' => $user->level]) }}</h2>
                    <span class="text-slate-400 tabular-nums">{{ number_format($user->xp, 0, ',', '.') }} / {{ number_format($nextXp, 0, ',', '.') }} XP</span>
                </div>
                <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-ink-900" role="progressbar" aria-valuenow="{{ $user->levelProgress() }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-amber-300" style="width: {{ $user->levelProgress() }}%"></div>
                </div>
                @if ($user->bio)
                    <p class="mt-4 text-sm whitespace-pre-line text-slate-300">{{ $user->bio }}</p>
                @endif
            </section>

            {{-- Thống kê --}}
            <section class="wg-card">
                <h2 class="text-lg font-bold">{{ __('Thống kê') }}</h2>
                <dl class="mt-4 space-y-4">
                    @foreach ([
                        ['📅', __('Thành viên từ'), $user->created_at->translatedFormat('m/Y')],
                        ['🎮', __('Game đã chơi'), $stats['games']],
                        ['▶️', __('Lượt chơi'), number_format($stats['plays'], 0, ',', '.')],
                        ['⏱️', __('Thời gian chơi'), $hours ? "{$hours}h {$minutes}m" : "{$minutes}m"],
                    ] as [$icon, $label, $value])
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ink-900 text-lg" aria-hidden="true">{{ $icon }}</span>
                            <div>
                                <dt class="text-xs text-slate-400">{{ $label }}</dt>
                                <dd class="text-lg font-bold tabular-nums">{{ $value }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- Huy hiệu --}}
            <section class="wg-card">
                <h2 class="text-lg font-bold">🏅 {{ __('Huy hiệu') }} <span class="text-slate-500">({{ $badges->count() }})</span></h2>
                @if ($badges->isEmpty())
                    <p class="mt-3 text-sm text-slate-400">{{ __('Chưa có huy hiệu nào.') }}</p>
                @else
                    <ul class="mt-3 space-y-2">
                        @foreach ($badges as $badge)
                            <li class="flex items-center gap-3 rounded-xl bg-ink-900/60 px-3 py-2 ring-1 ring-amber-500/20" title="{{ $badge->description }}">
                                <span class="text-xl" aria-hidden="true">🏅</span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold">{{ $badge->name }}</span>
                                    <span class="block text-xs text-slate-400">{{ $badge->description }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>

        {{-- Tab: cả hai phần đều có sẵn trong HTML (công cụ tìm kiếm đọc được), JS chỉ ẩn/hiện --}}
        <section class="wg-card min-w-0" x-data="{ tab: 'recent' }">
            <div class="flex flex-wrap gap-2" role="tablist">
                @foreach (['recent' => __('Chơi gần đây'), 'favorites' => __('Game yêu thích')] as $key => $label)
                    <button type="button" role="tab" x-on:click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                            class="rounded-full px-5 py-2 text-sm font-semibold ring-1 transition"
                            :class="tab === '{{ $key }}' ? 'bg-brand-400 text-ink-900 ring-brand-400' : 'ring-white/20 hover:bg-white/5'">{{ $label }}</button>
                @endforeach
            </div>

            <div x-show="tab === 'recent'" role="tabpanel" class="mt-5">
                <h2 class="sr-only">{{ __('Chơi gần đây') }}</h2>
                @if ($recent->isEmpty())
                    <p class="py-10 text-center text-sm text-slate-400">{{ __('Chưa chơi game nào.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[520px] text-left text-sm">
                            <thead class="text-slate-400">
                                <tr class="border-b border-white/10">
                                    <th class="px-3 py-2 font-medium">{{ __('Game') }}</th>
                                    <th class="px-3 py-2 font-medium">{{ __('Điểm cao nhất') }}</th>
                                    <th class="px-3 py-2 font-medium">{{ __('Lượt chơi') }}</th>
                                    <th class="px-3 py-2 font-medium">{{ __('Lần cuối') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/5">
                                @foreach ($recent as $stat)
                                    <tr class="hover:bg-white/[0.03]">
                                        <td class="px-3 py-2">
                                            <a href="{{ $stat->game->url() }}" class="flex items-center gap-3 hover:text-brand-400">
                                                <x-game-thumb :game="$stat->game" class="w-14 shrink-0 rounded-md" />
                                                <span class="font-medium">{{ $stat->game->name }}</span>
                                            </a>
                                        </td>
                                        <td class="px-3 py-2 tabular-nums">{{ $stat->best_score !== null ? $stat->game->formatScore($stat->best_score) : '—' }}</td>
                                        <td class="px-3 py-2 tabular-nums">{{ $stat->plays_count }}</td>
                                        <td class="px-3 py-2 text-slate-400">{{ $stat->last_played_at->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div x-show="tab === 'favorites'" x-cloak role="tabpanel" class="mt-5">
                <h2 class="sr-only">{{ __('Game yêu thích') }}</h2>
                @if ($favorites->isEmpty())
                    <p class="py-10 text-center text-sm text-slate-400">{{ __('Chưa có game yêu thích.') }}</p>
                @else
                    <x-game-grid :games="$favorites" />
                @endif
            </div>
        </section>
    </div>
@endsection
