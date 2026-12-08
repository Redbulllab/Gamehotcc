@extends('layouts.app')

@section('title', __('Game yêu thích'))
@section('noindex', '1')

@section('content')
    <h1 class="flex items-center gap-2 text-2xl font-extrabold sm:text-3xl">
        <span class="text-rose-400" aria-hidden="true">♥</span> {{ __('Game yêu thích') }}
        <span class="text-base font-semibold text-slate-500 tabular-nums">{{ $games->total() }}</span>
    </h1>

    @if ($games->isEmpty())
        <div class="wg-card mt-6 py-12 text-center">
            <p class="text-slate-300">{{ __('Chưa có game yêu thích.') }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ __('Bấm ♥ trên trang game để lưu vào đây.') }}</p>
            <a href="{{ lroute('home') }}" class="wg-chip mt-5 px-5">{{ __('Khám phá game') }}</a>
        </div>
    @else
        <x-game-grid :games="$games->getCollection()" class="mt-6" />
        <div class="mt-6">{{ $games->links() }}</div>
    @endif
@endsection
