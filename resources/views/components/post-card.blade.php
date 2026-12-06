@props(['post', 'cover' => null, 'eager' => false])
{{-- Thẻ bài viết blog --}}
<a href="{{ $post->url() }}" {{ $attributes->class('group flex flex-col overflow-hidden rounded-2xl bg-ink-800 shadow-sm ring-1 ring-white/5 transition hover:-translate-y-1 hover:shadow-xl hover:ring-brand-500/60') }}>
    <div class="aspect-video overflow-hidden bg-ink-700">
        @if ($cover)
            <img src="{{ $cover }}" alt="" @if (! $eager) loading="lazy" @endif class="size-full object-cover transition duration-500 group-hover:scale-105">
        @endif
    </div>
    <div class="flex flex-1 flex-col p-4">
        <h3 class="line-clamp-2 font-bold leading-snug group-hover:text-brand-400">{{ $post->title() }}</h3>
        <p class="mt-1.5 line-clamp-2 text-sm text-slate-400">{{ $post->get('description') }}</p>
        <div class="mt-auto pt-3 text-xs text-slate-500">
            @if ($post->date())<time datetime="{{ $post->date()->toDateString() }}">{{ $post->date()->translatedFormat(app()->getLocale() === 'vi' ? 'd/m/Y' : 'M j, Y') }}</time> · @endif
            {{ __(':n phút đọc', ['n' => $post->readingMinutes()]) }}
        </div>
    </div>
</a>
