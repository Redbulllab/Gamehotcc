@extends('layouts.admin')

@section('title', 'Chơi thử')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-lg font-bold">
            Chơi thử: {{ $version->game->getTranslation('name', 'vi') }} · phiên bản #{{ $version->version_number }}
        </h1>
        <a href="{{ $version->entryUrl() }}" target="_blank" rel="noopener" class="text-xs text-slate-400 hover:text-white">
            {{ $version->entryUrl() }} ↗
        </a>
    </div>

    <x-game-frame :version="$version" autoplay class="wg-play-preview mx-auto mt-4 max-w-5xl" />
    <div class="mt-2 text-center">
        <button type="button" x-data x-on:click="$dispatch('wg:fullscreen')" class="wg-chip px-4">⛶ Toàn màn hình</button>
    </div>
@endsection
