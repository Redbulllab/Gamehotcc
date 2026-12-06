@props(['autoShow' => true])

{{--
    Gợi ý "Cài ứng dụng" (Android/Chrome) hoặc hướng dẫn "Thêm vào Màn hình chính" (iPhone/iPad).
    Logic: resources/js/install-app.js. Mở thủ công: window.dispatchEvent(new Event('wg:install')).
--}}
<div x-data="installApp({ autoShow: @js((bool) $autoShow) })" x-show="open && mode" x-cloak x-transition.opacity
     class="fixed inset-x-0 bottom-0 z-50 p-3 sm:inset-x-auto sm:right-4 sm:bottom-4 sm:w-96 sm:p-0"
     role="dialog" aria-live="polite" aria-label="{{ __('Cài ứng dụng') }}">
    <div class="rounded-2xl border border-white/10 bg-ink-800/95 p-4 shadow-2xl backdrop-blur">
        <div class="flex items-start gap-3">
            <img src="{{ asset('icons/icon-192.png') }}" alt="" width="48" height="48" class="size-12 shrink-0 rounded-xl">
            <div class="min-w-0 flex-1">
                <div class="font-bold">{{ __('Cài :app lên máy', ['app' => config('app.name')]) }}</div>
                <p class="mt-0.5 text-sm text-slate-400">{{ __('Mở nhanh từ màn hình chính, chơi toàn màn hình như ứng dụng – miễn phí, không cần tải từ kho ứng dụng.') }}</p>
            </div>
            <button type="button" x-on:click="later()" class="-mt-1 -mr-1 grid size-8 shrink-0 place-items-center rounded-full text-slate-400 hover:bg-white/5" aria-label="{{ __('Đóng') }}">✕</button>
        </div>

        {{-- Android / Chrome: cài bằng 1 chạm --}}
        <div x-show="mode === 'prompt'" class="mt-3 flex justify-end gap-2">
            <button type="button" x-on:click="later()" class="rounded-lg bg-ink-700 px-3 py-2 text-sm hover:bg-ink-900">{{ __('Để sau') }}</button>
            <button type="button" x-on:click="install()" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold hover:bg-brand-600">📲 {{ __('Cài ngay') }}</button>
        </div>

        {{-- Trình duyệt khác (Firefox, Safari máy Mac, trình duyệt trong Zalo/Facebook…) --}}
        <div x-show="mode === 'other'" class="mt-3">
            <p class="text-sm text-slate-300">{{ __('Mở menu của trình duyệt (⋮ hoặc ⋯) rồi chọn "Cài đặt ứng dụng" hoặc "Thêm vào màn hình chính". Trong Zalo/Facebook: chọn "Mở bằng trình duyệt" trước.') }}</p>
            <div class="mt-3 flex justify-end">
                <button type="button" x-on:click="later()" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold hover:bg-brand-600">{{ __('Đã hiểu') }}</button>
            </div>
        </div>

        {{-- iPhone / iPad: hướng dẫn tay --}}
        <div x-show="mode === 'ios'" class="mt-3">
            <ol class="space-y-2 text-sm">
                <li class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-500 text-xs font-bold">1</span>
                    <span>{{ __('Bấm nút Chia sẻ') }}</span>
                    <svg class="size-5 shrink-0 text-brand-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M8 7l4-4 4 4"/><path d="M6 11H5a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-8a1 1 0 0 0-1-1h-1"/></svg>
                    <span class="basis-full pl-8 text-xs text-slate-500">{{ __('(thanh dưới cùng trên Safari, góc trên bên phải trên Chrome)') }}</span>
                </li>
                <li class="flex items-center gap-2">
                    <span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-500 text-xs font-bold">2</span>
                    <span>{!! __('Chọn :item', ['item' => '<b>'.e(__('Thêm vào MH chính')).'</b>']) !!}</span>
                    <svg class="size-5 shrink-0 text-brand-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M12 8v8M8 12h8"/></svg>
                </li>
                <li class="flex items-center gap-2">
                    <span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-500 text-xs font-bold">3</span>
                    <span>{!! __('Bấm :item – biểu tượng 🎮 sẽ nằm trên màn hình chính', ['item' => '<b>'.e(__('Thêm')).'</b>']) !!}</span>
                </li>
            </ol>
            <div class="mt-3 flex justify-end">
                <button type="button" x-on:click="later()" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold hover:bg-brand-600">{{ __('Đã hiểu') }}</button>
            </div>
        </div>
    </div>
</div>
