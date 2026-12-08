@props(['user', 'heading' => 'h1', 'avatarHref' => null, 'avatarFor' => null])

{{--
    Đầu trang hồ sơ / cài đặt tài khoản: ảnh bìa (họa tiết CSS, không tải ảnh) + ảnh đại diện đè mép dưới.
    Nút máy ảnh trên ảnh đại diện: avatarHref (link sang trang cài đặt) hoặc avatarFor (id ô chọn file). Slot "actions": nút bên phải.
--}}
<section aria-labelledby="profile-name">
    <div class="h-32 rounded-2xl bg-ink-800 bg-[radial-gradient(circle_at_15%_20%,rgb(242_143_54/0.45),transparent_45%),radial-gradient(circle_at_85%_30%,rgb(99_102_241/0.35),transparent_45%),radial-gradient(circle_at_50%_120%,rgb(16_185_129/0.3),transparent_55%)] ring-1 ring-white/5 sm:h-52" aria-hidden="true"></div>

    <div class="flex flex-wrap items-end gap-x-5 gap-y-3 px-3 sm:px-6">
        <div class="relative -mt-14 shrink-0 sm:-mt-20">
            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" width="160" height="160"
                 class="size-28 rounded-2xl bg-ink-700 object-cover ring-4 ring-ink-900 sm:size-40">
            @if ($avatarHref || $avatarFor)
                <{{ $avatarFor ? 'label' : 'a' }} @if ($avatarFor) for="{{ $avatarFor }}" @else href="{{ $avatarHref }}" @endif
                    aria-label="{{ __('Đổi ảnh đại diện') }}" title="{{ __('Đổi ảnh đại diện') }}"
                    class="absolute right-2 bottom-2 grid size-9 cursor-pointer place-items-center rounded-full bg-white text-ink-900 shadow-lg transition hover:scale-105">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                </{{ $avatarFor ? 'label' : 'a' }}>
            @endif
        </div>
        <div class="min-w-0 flex-1 basis-48 pb-1">
            <{{ $heading }} id="profile-name" class="truncate text-2xl font-extrabold sm:text-3xl">{{ $user->name }}</{{ $heading }}>
            <div class="text-sm text-slate-400">{{ '@'.$user->username }}</div>
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-2 pb-1">{{ $actions }}</div>
        @endisset
    </div>
</section>
