@extends('layouts.app')

@section('title', $page->title())
@section('description', $page->get('description'))

@push('jsonld')
    {!! jsonld([
        '@type' => 'AboutPage',
        'name' => $page->title(),
        'url' => lroute('about'),
        'inLanguage' => app()->getLocale(),
        'mainEntity' => array_filter([
            '@type' => 'Organization',
            'name' => config('app.name'),
            'url' => lroute('home'),
            'logo' => asset('icons/icon-512.png'),
            'description' => $page->get('description'),
            'email' => str_contains((string) config('worldgame.legal.email'), 'example.com') ? null : config('worldgame.legal.email'),
        ]),
    ]) !!}
@endpush

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="flex flex-col items-center text-center">
            <img src="{{ ($logo = \App\Support\SiteSettings::current()['logo'] ?? null) ? asset('storage/'.$logo) : asset('images/logo-mark.svg') }}" alt="" width="96" height="96" class="size-24 drop-shadow-lg">
            <h1 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">{{ $page->title() }}</h1>
            @if ($lead = $page->get('lead'))
                <p class="mt-3 max-w-2xl text-lg text-slate-400">{{ $lead }}</p>
            @endif
        </div>

        <dl class="mt-8 grid grid-cols-3 gap-3 text-center">
            @foreach ([['🎮', $stats['games'], __('game tự phát triển')], ['🗂️', $stats['categories'], __('thể loại')], ['▶️', $stats['plays'], __('lượt chơi')]] as [$icon, $value, $label])
                <div class="rounded-2xl bg-ink-800 p-4 shadow-sm ring-1 ring-white/5">
                    <dt class="sr-only">{{ $label }}</dt>
                    <dd class="text-2xl font-black sm:text-3xl">{{ $icon }} {{ number_format($value, 0, ',', '.') }}</dd>
                    <dd class="mt-1 text-xs text-slate-400 sm:text-sm">{{ $label }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="wg-prose mt-8">{!! $body !!}</div>

        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <a href="{{ lroute('home') }}" class="rounded-full bg-brand-500 px-6 py-3 font-bold text-white shadow-lg shadow-brand-500/30 hover:bg-brand-600">▶ {{ __('Chơi game ngay') }}</a>
            <a href="{{ lroute('contact') }}" class="rounded-full bg-ink-800 px-6 py-3 font-bold ring-1 ring-white/10 hover:ring-brand-500">✉️ {{ __('Liên hệ với chúng tôi') }}</a>
        </div>
    </div>
@endsection
