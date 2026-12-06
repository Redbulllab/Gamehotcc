@props(['name', 'minHeight' => 100])

@php
    use App\Support\Ads;
    $slotId = Ads::slot($name);
@endphp

{{-- Vị trí quảng cáo hiển thị. Giữ sẵn chiều cao tối thiểu để tránh xô lệch bố cục (CLS). --}}
@if (Ads::scriptEnabled() && $slotId)
    <div {{ $attributes->class('overflow-hidden text-center') }} style="min-height: {{ $minHeight }}px">
        <div class="mb-1 text-[10px] tracking-widest text-slate-600 uppercase">{{ __('Quảng cáo') }}</div>
        <ins class="adsbygoogle block" data-ad-client="{{ Ads::client() }}" data-ad-slot="{{ $slotId }}"
             data-ad-format="auto" data-full-width-responsive="true"></ins>
        <script>(window.adsbygoogle = window.adsbygoogle || []).push({});</script>
    </div>
@elseif (Ads::placeholders())
    <div {{ $attributes->class('grid place-items-center rounded-xl border border-dashed border-white/10 text-xs text-slate-600') }}
         style="min-height: {{ $minHeight }}px">{{ __('Quảng cáo') }} · {{ $name }}</div>
@endif
