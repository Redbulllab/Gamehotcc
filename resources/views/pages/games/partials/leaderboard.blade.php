@php
    $initialRows = $leaderboard->map(fn ($r) => [
        'rank' => $r['rank'],
        'name' => $r['user']->name,
        'avatar' => $r['user']->avatarUrl(),
        'url' => $r['user']->profileUrl(),
        'score' => $game->formatScore($r['score']),
        'me' => $r['user']->id === auth()->id(),
    ])->values();
    $initialMe = $myPosition ? ['rank' => $myPosition['rank'], 'score' => $game->formatScore($myPosition['score'])] : null;
@endphp

{{-- BXH: tab ngày/tuần/mọi thời đại; tự làm mới khi người chơi vừa gửi điểm (sự kiện wg:score) --}}
<section class="rounded-xl bg-ink-800 p-4"
         x-data="leaderboardBox({ url: @js(route('games.leaderboard', $game->id)), period: 'week', rows: @js($initialRows), me: @js($initialMe) })"
         x-on:wg:score.document="refresh()">
    <div class="flex items-center justify-between">
        <h2 class="font-bold">🏆 {{ __('Bảng xếp hạng') }}</h2>
        <a href="{{ lroute('leaderboards.show', $game) }}" class="text-xs text-brand-400 hover:underline">{{ __('Xem tất cả') }}</a>
    </div>

    <div class="mt-3 grid grid-cols-3 gap-1 rounded-lg bg-ink-900 p-1 text-xs" role="tablist">
        @foreach (['day' => __('Hôm nay'), 'week' => __('Tuần này'), 'all' => __('Mọi thời đại')] as $key => $label)
            <button type="button" role="tab" x-on:click="load('{{ $key }}')" :aria-selected="period === '{{ $key }}'"
                    class="rounded-md py-1 transition" :class="period === '{{ $key }}' ? 'bg-brand-500 font-semibold' : 'text-slate-400 hover:text-white'">{{ $label }}</button>
        @endforeach
    </div>

    <div class="relative mt-3 min-h-24" :class="loading && 'opacity-50'">
        <p x-show="rows.length === 0" class="text-sm text-slate-400" @if ($initialRows->isNotEmpty()) x-cloak @endif>{{ __('Chưa có ai ghi điểm. Hãy là người đầu tiên!') }}</p>
        <ol class="space-y-1.5 text-sm">
            <template x-for="row in rows" :key="row.rank">
                <li class="flex items-center gap-2 rounded-md px-1" :class="row.me && 'bg-brand-500/15'">
                    <span class="w-6 text-center font-bold" :class="row.rank <= 3 ? 'text-amber-400' : 'text-slate-500'" x-text="row.rank"></span>
                    <img :src="row.avatar" alt="" class="size-6 rounded-full bg-ink-700" loading="lazy" width="24" height="24">
                    <a :href="row.url" class="flex-1 truncate hover:text-brand-400" x-text="row.name"></a>
                    <span class="font-semibold tabular-nums" x-text="row.score"></span>
                </li>
            </template>
        </ol>
        {{-- Bản render sẵn cho SEO / trước khi Alpine chạy --}}
        <noscript>
            <ol class="space-y-1.5 text-sm">
                @foreach ($initialRows as $row)
                    <li>{{ $row['rank'] }}. {{ $row['name'] }} – {{ $row['score'] }}</li>
                @endforeach
            </ol>
        </noscript>
    </div>

    <div x-show="me" x-cloak class="mt-3 border-t border-white/5 pt-2 text-sm text-slate-300">
        {{ __('Hạng của bạn') }}: <strong x-text="'#' + me?.rank"></strong> · <span x-text="me?.score"></span>
    </div>
</section>
