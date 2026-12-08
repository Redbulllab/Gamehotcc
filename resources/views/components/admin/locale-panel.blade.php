@props(['locale', 'optional' => false])

{{-- Khung nhập nội dung 1 ngôn ngữ; đặt 2 khung VI/EN cạnh nhau để đối chiếu bản dịch --}}
<div {{ $attributes->class('space-y-3 rounded-lg bg-ink-900/60 p-4 ring-1 ring-white/5') }}>
    <div class="flex items-center gap-2 text-sm font-semibold">
        <span class="rounded bg-white/10 px-1.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-300">{{ $locale }}</span>
        {{ config("worldgame.locales.$locale.name") }}
        @if ($optional)<span class="text-xs font-normal text-slate-500">· không bắt buộc</span>@endif
    </div>
    {{ $slot }}
</div>
