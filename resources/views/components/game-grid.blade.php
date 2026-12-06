@props(['games', 'title' => null, 'moreUrl' => null, 'eager' => 0])

@if ($games->isNotEmpty())
    <section {{ $attributes->class('mt-8 first:mt-0') }}>
        @if ($title)
            <div class="mb-3 flex items-end justify-between">
                <h2 class="text-lg font-bold sm:text-xl">{{ $title }}</h2>
                @if ($moreUrl)
                    <a href="{{ $moreUrl }}" class="text-sm text-brand-400 hover:underline">{{ __('Xem tất cả') }} →</a>
                @endif
            </div>
        @endif
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
            @foreach ($games as $i => $game)
                <x-game-card :game="$game" :eager="$i < $eager" />
            @endforeach
        </div>
    </section>
@endif
