{{--
    Popup đăng nhập cho khách (mở bằng sự kiện wg:login). <dialog> lo phần khóa focus, phím Esc và lớp phủ.
    Đăng nhập sai => quay lại trang đang xem kèm lỗi, popup tự mở lại (nhận ra qua ô redirect của form).
--}}
@php $redirect = url()->current(); @endphp
<dialog x-data x-on:wg:login.window="$el.showModal()" x-on:click="$event.target === $el && $el.close()"
        @if (old('redirect')) x-init="$el.showModal()" @endif
        aria-labelledby="login-modal-title"
        class="m-auto w-[calc(100%-1.5rem)] max-w-md rounded-3xl border border-white/10 bg-ink-800 p-0 text-slate-100 shadow-2xl backdrop:bg-black/70 backdrop:backdrop-blur-sm">
    <div class="relative p-6 sm:p-8">
        <button type="button" x-on:click="$el.closest('dialog').close()" aria-label="{{ __('Đóng') }}"
                class="absolute top-4 right-4 grid size-9 place-items-center rounded-full text-slate-400 hover:bg-white/5 hover:text-white">
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
        <h2 id="login-modal-title" class="text-center text-2xl font-extrabold">{{ __('Đăng nhập') }}</h2>
        <p class="mt-1 mb-6 text-center text-sm text-slate-400">{{ __('Lưu điểm, lên bảng xếp hạng và chơi tiếp trên mọi thiết bị.') }}</p>

        @include('auth.partials.social-buttons')
        @include('auth.partials.login-form')

        <p class="mt-5 text-center text-sm text-slate-400">
            {{ __('Chưa có tài khoản?') }}
            <a href="{{ route('register') }}" class="font-semibold text-brand-400 hover:underline">{{ __('Đăng ký miễn phí') }}</a>
        </p>
    </div>
</dialog>
