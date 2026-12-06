@php
    // Schema.org VideoGame + BreadcrumbList – giúp Google hiểu trang là game chơi trên web
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'VideoGame',
        'name' => $game->name,
        'url' => $game->url(),
        'description' => Str::limit(strip_tags((string) $game->description), 300),
        'image' => $game->thumbnailUrl() ?: asset('images/og-default.png'),
        'inLanguage' => app()->getLocale(),
        'genre' => $game->categories->pluck('name')->values()->all(),
        'keywords' => $game->tags->pluck('name')->implode(', '),
        'gamePlatform' => ['Web browser', ...($game->is_mobile_friendly ? ['Mobile'] : [])],
        'applicationCategory' => 'Game',
        'operatingSystem' => 'Any',
        'playMode' => 'SinglePlayer',
        'isAccessibleForFree' => true,
        'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'VND', 'availability' => 'https://schema.org/InStock'],
        'publisher' => ['@type' => 'Organization', 'name' => config('app.name'), 'url' => url('/')],
        'author' => ['@type' => 'Organization', 'name' => config('app.name')],
        'datePublished' => $game->published_at?->toDateString(),
        'dateModified' => $game->updated_at?->toDateString(),
    ];
    if ($game->screenshots->isNotEmpty()) {
        $schema['screenshot'] = $game->screenshots->map(fn ($s) => $s->url())->all();
    }
    if ($game->video_url) {
        $schema['trailer'] = ['@type' => 'VideoObject', 'name' => $game->name, 'contentUrl' => $game->video_url,
            'thumbnailUrl' => $schema['image'], 'uploadDate' => $game->updated_at?->toIso8601String(), 'description' => $schema['description'] ?: $game->name];
    }
    if ($game->rating_count > 0) {
        $schema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $game->averageRating(), 'ratingCount' => $game->rating_count, 'bestRating' => 5, 'worstRating' => 1];
    }

    $crumbs = [['name' => __('Trang chủ'), 'item' => lroute('home')]];
    if ($primaryCategory) {
        $crumbs[] = ['name' => $primaryCategory->name, 'item' => lroute('categories.show', $primaryCategory)];
    }
    $crumbs[] = ['name' => $game->name, 'item' => $game->url()];
    $breadcrumb = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1] + $c)->all(),
    ];
@endphp
<script type="application/ld+json">{!! json_encode(array_filter($schema, fn ($v) => $v !== null && $v !== ''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($breadcrumb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
