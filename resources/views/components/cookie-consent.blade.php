@php use App\Support\Ads; @endphp

{{--
    Thông báo cookie. Lựa chọn lưu ở cookie wg_consent (1 năm, không mã hóa để JS đọc được).
    "Đồng ý tất cả": quảng cáo cá nhân hóa. "Chỉ cần thiết": quảng cáo không cá nhân hóa.
    Mở lại từ liên kết "Cài đặt cookie" ở chân trang (sự kiện wg:cookie-settings).
--}}
<div x-data="cookieConsent({ chosen: @js(Ads::consent()), client: @js(Ads::client()), h5: @js((bool) config('worldgame.ads.h5_games')), test: @js((bool) config('worldgame.ads.test_mode')) })"
     x-on:wg:cookie-settings.window="open = true"
     x-show="open" x-cloak x-transition.opacity
     class="fixed inset-x-0 bottom-0 z-50 p-3 sm:p-4" role="dialog" aria-live="polite" aria-label="{{ __('Thông báo cookie') }}">
    <div class="mx-auto max-w-3xl rounded-2xl border border-white/10 bg-ink-800/95 p-4 shadow-2xl backdrop-blur sm:flex sm:items-center sm:gap-4">
        <p class="text-sm text-slate-300">
            🍪 {{ __('Chúng tôi dùng cookie để đăng nhập, lưu tiến trình chơi và hiển thị quảng cáo giúp duy trì website miễn phí.') }}
            <a href="{{ lroute('privacy') }}" class="text-brand-400 underline">{{ __('Tìm hiểu thêm') }}</a>
        </p>
        <div class="mt-3 flex shrink-0 gap-2 sm:mt-0">
            <button type="button" x-on:click="choose('necessary')" class="rounded-lg bg-ink-700 px-3 py-2 text-sm hover:bg-ink-900">{{ __('Chỉ cần thiết') }}</button>
            <button type="button" x-on:click="choose('all')" class="rounded-lg bg-brand-500 px-3 py-2 text-sm font-semibold hover:bg-brand-600">{{ __('Đồng ý tất cả') }}</button>
        </div>
    </div>
</div>
