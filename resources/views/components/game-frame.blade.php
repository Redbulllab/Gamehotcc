@props(['version', 'game' => null, 'autoplay' => false])

@php
    $game ??= $version->game;
    $gamesUrl = parse_url(config('worldgame.games.url'));
    // 'adsense' (AdSense for Games) | 'dev' (khung giả lập khi APP_DEBUG) | 'none'
    $adMode = \App\Support\Ads::interstitialMode();

    $config = [
        // ?lang=: game biết ngôn ngữ trang ngay khi khởi động (trước cả khi WG SDK sẵn sàng)
        'src' => $version->entryUrl().'?lang='.app()->getLocale(),
        'orientation' => $game->orientation->value,
        'autoplay' => (bool) $autoplay,
        'host' => [
            'gameId' => $game->id,
            'locale' => app()->getLocale(),
            'gamesOrigin' => $gamesUrl['scheme'].'://'.$gamesUrl['host'].(isset($gamesUrl['port']) ? ':'.$gamesUrl['port'] : ''),
            'endpoints' => [
                'start' => route('play.start'),
                'heartbeat' => route('play.heartbeat'),
                'score' => route('play.score'),
                'achievement' => route('play.achievement'),
                'saveLoad' => route('play.saves.load'),
                'saveStore' => route('play.saves.store'),
                'mpTicket' => route('play.mp.ticket'),
            ],
            'ads' => [
                'mode' => $adMode,
                // Chế độ dev rút ngắn để dễ thử
                'minInterval' => $adMode === 'dev' ? 30 : config('worldgame.ads.interstitial_min_interval'),
                'grace' => $adMode === 'dev' ? 10 : config('worldgame.ads.interstitial_grace_period'),
            ],
            'i18n' => [
                'loginToSave' => __('Đăng nhập để lưu điểm lên bảng xếp hạng!'),
                'loginToPlayOnline' => __('Đăng nhập để chơi online với người khác!'),
                'newBest' => __('🎉 Kỷ lục mới!'),
                'levelUp' => __('⬆️ Lên cấp :level!'),
                'newBadge' => __('🏅 Huy hiệu mới: :name'),
            ],
        ],
    ];
@endphp

{{--
    Khung chơi game: iframe sandbox trên origin riêng (GAMES_URL).
    autoplay: máy tính tải game ngay; điện thoại vẫn hiện nút "Chơi ngay" (cần cú chạm để bật toàn màn hình).
    Host bridge (resources/js/game-host.js) nhận lệnh WG SDK qua postMessage.
--}}
<div x-data="gameFrame(@js($config))" {{ $attributes->class('w-full') }}>
    {{-- theme-dark: khung chơi luôn tối kể cả khi trang ở giao diện sáng --}}
    <div x-ref="wrap"
         class="theme-dark relative mx-auto aspect-(--game-ratio) w-full max-w-(--game-max-w) overflow-hidden rounded-xl bg-black"
         {{-- "!" bắt buộc: class tĩnh relative/mx-auto/max-w… đứng sau trong CSS sẽ thắng fixed/inset nếu không có !important
              (lỗi cũ: chế độ phủ kín trên iPhone/Zalo không phủ được, khung vẫn nằm trong trang) --}}
         :class="(fullscreen || pseudo) && 'wg-fs fixed! inset-0! z-[60]! m-0! h-[100dvh]! w-full! aspect-auto! max-w-none! rounded-none!'"
         {{-- Rộng hết cột, nhưng không cao quá màn hình (trừ header ~9rem) => không phải cuộn khi chơi --}}
         @style([
             '--game-ratio: '.$game->aspect_width.' / '.$game->aspect_height,
             '--game-max-w: max(360px, calc((100dvh - 9rem) * '.round($game->aspect_width / max(1, $game->aspect_height), 4).'))',
         ])>

        <iframe x-ref="frame"
                title="{{ $game->name }}"
                class="absolute inset-0 h-full w-full border-0"
                sandbox="{{ config('worldgame.games.iframe_sandbox') }}"
                allow="{{ config('worldgame.games.iframe_allow') }}"
                referrerpolicy="strict-origin-when-cross-origin"></iframe>

        {{-- Màn hình chờ: bấm để chơi --}}
        <div x-show="!playing" class="absolute inset-0">
            {{-- Bọc riêng: không truyền "absolute" vào component vì nó đã có "relative" (relative thắng trong CSS) --}}
            <div class="absolute inset-0 scale-110 opacity-40 blur-md" aria-hidden="true">
                <x-game-thumb :game="$game" eager class="aspect-auto! size-full" />
            </div>
            <div class="relative flex h-full flex-col items-center justify-center gap-4 p-4 text-center">
                <x-game-thumb :game="$game" eager class="w-28 rounded-2xl shadow-2xl ring-2 ring-white/20 sm:w-40" />
                <div class="text-xl font-extrabold drop-shadow sm:text-2xl">{{ $game->name }}</div>
                <button type="button" x-on:click="play()"
                        class="rounded-full bg-brand-500 px-8 py-3 text-lg font-bold shadow-lg shadow-brand-500/30 transition hover:scale-105 hover:bg-brand-600">
                    ▶ {{ __('Chơi ngay') }}
                </button>
                @unless ($game->is_mobile_friendly)
                    <p x-show="touch" class="max-w-xs rounded-lg bg-amber-500/20 px-3 py-2 text-xs text-amber-200">
                        {{ __('Game này chơi tốt nhất trên máy tính có bàn phím.') }}
                    </p>
                @endunless
            </div>
        </div>

        {{-- Nhắc xoay ngang trên điện thoại --}}
        <div x-show="needsRotate" x-cloak class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-ink-900/95 p-6 text-center">
            <div class="animate-pulse text-5xl">📱↻</div>
            <p class="font-semibold">{{ __('Xoay ngang điện thoại để chơi tốt hơn') }}</p>
        </div>

        {{-- Quảng cáo (chế độ dev: khung giả lập). Quảng cáo có thưởng có nút bỏ qua => không nhận thưởng --}}
        <div x-show="ad.visible" x-cloak class="absolute inset-0 z-30 flex flex-col items-center justify-center gap-3 bg-ink-900 p-4 text-center">
            <div class="text-xs tracking-widest text-slate-500 uppercase">{{ __('Quảng cáo') }}</div>
            <div class="grid h-40 w-full max-w-sm place-items-center rounded-xl border border-dashed border-white/20 text-slate-400">
                <span x-text="ad.skippable ? @js(__('Quảng cáo có thưởng (thử nghiệm)')) : @js(__('Vị trí quảng cáo xen giữa (thử nghiệm)'))"></span>
            </div>
            <div class="text-sm text-slate-400">
                <span x-show="!ad.skippable">{{ __('Tiếp tục sau') }}</span>
                <span x-show="ad.skippable">{{ __('Nhận thưởng sau') }}</span>
                <span x-text="ad.seconds"></span>s
            </div>
            <button type="button" x-show="ad.skippable" x-on:click="ad.skip && ad.skip()"
                    class="rounded-lg px-3 py-1.5 text-xs text-slate-400 ring-1 ring-white/10 hover:text-white">{{ __('Bỏ qua (không nhận thưởng)') }}</button>
        </div>

        {{-- Hỏi xác nhận trước quảng cáo có thưởng (chỉ hiện khi có quảng cáo sẵn sàng) --}}
        <div x-show="reward.visible" x-cloak x-transition.opacity class="absolute inset-0 z-30 grid place-items-center bg-ink-900/90 p-4">
            <div class="w-full max-w-sm rounded-2xl bg-ink-800 p-5 text-center shadow-2xl ring-1 ring-white/10" role="dialog" aria-modal="true">
                <div class="text-4xl">🎁</div>
                <h3 class="mt-2 text-lg font-bold">{{ __('Xem quảng cáo để nhận thưởng?') }}</h3>
                <p class="mt-1 text-sm text-amber-300" x-show="reward.label" x-text="reward.label"></p>
                <p class="mt-2 text-xs text-slate-400">{{ __('Xem hết quảng cáo ngắn để nhận phần thưởng.') }}</p>
                <div class="mt-4 flex justify-center gap-2">
                    <button type="button" x-on:click="reward.answer(false)" class="rounded-lg bg-ink-700 px-4 py-2 text-sm hover:bg-ink-900">{{ __('Không, cảm ơn') }}</button>
                    <button type="button" x-on:click="reward.answer(true)" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold hover:bg-brand-600">▶ {{ __('Xem quảng cáo') }}</button>
                </div>
            </div>
        </div>

        {{-- Thông báo: thành tích, kỷ lục, nhắc đăng nhập --}}
        <div class="pointer-events-none absolute top-3 right-3 z-40 flex w-64 max-w-[80%] flex-col gap-2" aria-live="polite">
            <template x-for="t in toasts" :key="t.id">
                <div x-transition class="pointer-events-auto rounded-lg px-3 py-2 text-sm font-semibold shadow-xl backdrop-blur"
                     :class="{ 'bg-amber-500/90 text-ink-900': t.type === 'achievement', 'bg-emerald-500/90 text-ink-900': t.type === 'success', 'bg-ink-800/95 text-slate-100': t.type === 'info' || t.type === 'login' }">
                    <span x-text="t.text"></span>
                    <a x-show="t.type === 'login'" href="{{ route('login', ['redirect' => url()->current()]) }}" class="ml-1 underline">{{ __('Đăng nhập') }}</a>
                </div>
            </template>
        </div>

        {{-- Nút thoát toàn màn hình (cần cho chế độ phủ kín trên iOS) --}}
        <button type="button" x-show="fullscreen || pseudo" x-cloak x-on:click="exitFullscreen()"
                class="absolute top-2 left-2 z-20 grid size-9 place-items-center rounded-full bg-black/60 text-lg backdrop-blur"
                aria-label="{{ __('Thoát toàn màn hình') }}">✕</button>
    </div>

    <div class="mt-2 flex items-center justify-end gap-2">
        {{ $slot }}
        <button type="button" x-on:click="toggleFullscreen()"
                class="rounded-lg bg-ink-700 px-3 py-1.5 text-sm hover:bg-ink-800" aria-label="{{ __('Toàn màn hình') }}">
            ⛶ <span class="hidden sm:inline">{{ __('Toàn màn hình') }}</span>
        </button>
    </div>
</div>
