@extends('layouts.app')

@section('content')
    <article class="mx-auto max-w-3xl rounded-2xl bg-ink-800 p-6 sm:p-10
                    [&_h2]:mt-8 [&_h2]:text-lg [&_h2]:font-bold [&_li]:mt-1 [&_p]:mt-3 [&_p]:leading-relaxed [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-6 text-slate-300">
        <h1 class="text-2xl font-extrabold text-slate-100">@yield('title')</h1>
        <p class="text-sm text-slate-500">@yield('updated')</p>
        @yield('body')
    </article>
@endsection
