{{-- Nút báo lỗi game (khách cũng gửi được) – gửi kèm thông tin thiết bị để dễ tái hiện lỗi --}}
<div x-data="{
        open: false, type: 'not_loading', message: '', sending: false, done: '',
        async send() {
            this.sending = true;
            const client = {
                screen: `${screen.width}x${screen.height}@${devicePixelRatio}`,
                viewport: `${innerWidth}x${innerHeight}`,
                webgl: !!document.createElement('canvas').getContext('webgl2') || !!document.createElement('canvas').getContext('webgl'),
                touch: matchMedia('(pointer: coarse)').matches,
                lang: navigator.language,
            };
            try {
                const res = await fetch(@js(route('games.report', $game->id)), {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ type: this.type, message: this.message, client }),
                });
                const data = await res.json();
                this.done = res.ok ? data.message : (data.message || 'Error');
            } catch (e) { this.done = 'Error'; }
            this.sending = false;
        },
     }" class="relative">
    <button type="button" x-on:click="open = true; done = ''" class="wg-chip" aria-label="{{ __('Báo lỗi') }}" title="{{ __('Báo lỗi') }}">
        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4m0 0h11l-2 4 2 4H5"/></svg>
    </button>

    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[70] grid place-items-center bg-black/60 p-4" x-on:keydown.escape.window="open = false">
        <div class="w-full max-w-md rounded-2xl bg-ink-800 p-5 shadow-2xl" x-on:click.outside="open = false" role="dialog" aria-modal="true" aria-labelledby="report-title">
            <h2 id="report-title" class="text-lg font-bold">{{ __('Báo lỗi game') }}</h2>
            <template x-if="!done">
                <form x-on:submit.prevent="send()" class="mt-4 space-y-3">
                    <div class="space-y-1.5 text-sm">
                        @foreach (['not_loading' => __('Game không tải được'), 'bug' => __('Lỗi trong khi chơi'), 'performance' => __('Giật, lag'), 'inappropriate' => __('Nội dung không phù hợp'), 'other' => __('Khác')] as $key => $label)
                            <label class="flex items-center gap-2"><input type="radio" value="{{ $key }}" x-model="type"> {{ $label }}</label>
                        @endforeach
                    </div>
                    <textarea x-model="message" rows="3" maxlength="2000" placeholder="{{ __('Mô tả thêm (không bắt buộc)') }}"
                              class="w-full rounded-lg border border-white/10 bg-ink-900 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none"></textarea>
                    <div class="flex justify-end gap-2">
                        <button type="button" x-on:click="open = false" class="rounded-lg px-3 py-1.5 text-sm text-slate-300">{{ __('Hủy') }}</button>
                        <button :disabled="sending" class="rounded-lg bg-brand-500 px-4 py-1.5 text-sm font-semibold hover:bg-brand-600 disabled:opacity-50">{{ __('Gửi báo lỗi') }}</button>
                    </div>
                </form>
            </template>
            <template x-if="done">
                <div class="mt-4">
                    <p class="text-sm text-slate-300" x-text="done"></p>
                    <div class="mt-4 text-right"><button type="button" x-on:click="open = false" class="rounded-lg bg-ink-700 px-4 py-1.5 text-sm">{{ __('Đóng') }}</button></div>
                </div>
            </template>
        </div>
    </div>
</div>
