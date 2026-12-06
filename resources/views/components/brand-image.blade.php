@if ($path = \App\Support\SiteSettings::current()['logo'] ?? null)
    <img src="{{ asset('storage/'.$path) }}" alt="" {{ $attributes->class('object-contain') }}>
@endif
