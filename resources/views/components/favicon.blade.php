@php($path = \App\Support\SiteSettings::current()['favicon'] ?? null)
<link rel="icon" href="{{ $path ? asset('storage/'.$path) : 'data:,' }}">
