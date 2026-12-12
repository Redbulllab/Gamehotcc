<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Game;
use App\Models\Tag;
use App\Services\Content\ContentRepository;
use App\Services\Seo\IndexNow;
use App\Support\CatalogCache;
use App\Support\Localization;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** sitemap.xml (kèm hreflang), robots.txt, ads.txt */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = CatalogCache::remember('sitemap:v3', 3600, function () {
            $entries = [];
            $add = function (string $route, mixed $params = [], $lastmod = null, string $priority = '0.5', string $freq = 'weekly', array $images = []) use (&$entries) {
                $urls = [];
                foreach (Localization::locales() as $locale) {
                    $urls[$locale] = Localization::route($route, $params, $locale);
                }
                $entries[] = compact('urls', 'lastmod', 'priority', 'freq', 'images');
            };

            $games = Game::published()->with(['currentVersion:id,updated_at', 'categories:id', 'tags:id', 'screenshots'])
                ->orderByDesc('plays_count')->get();
            // Ngày đổi NỘI DUNG (xuất bản / phiên bản mới) – không dùng updated_at vì lượt chơi cũng làm đổi
            $contentDate = fn (Game $g) => collect([$g->published_at, $g->currentVersion?->updated_at])->filter()->max();
            $latest = $games->map($contentDate)->filter()->max();
            $latestOf = fn ($subset) => $subset->map($contentDate)->filter()->max() ?? $latest;

            $add('home', [], $latest, '1.0', 'daily');
            $add('games.new', [], $latest, '0.8', 'daily');
            $add('games.popular', [], $latest, '0.8', 'daily');
            $add('leaderboards.index', [], $latest, '0.6', 'daily');

            foreach ($games as $game) {
                // Ảnh bìa + ảnh chụp => Google Hình ảnh
                $images = collect([$game->thumbnailUrl()])
                    ->merge($game->screenshots->take(3)->map(fn ($s) => $s->url()))
                    ->filter()->values()->all();
                $add('games.show', $game, $contentDate($game), '0.9', 'weekly', $images);
                if ($game->leaderboard_enabled) {
                    $add('leaderboards.show', $game, $contentDate($game), '0.4', 'daily');
                }
            }
            foreach (Category::active()->whereHas('games', fn ($q) => $q->published())->get() as $category) {
                $add('categories.show', $category, $latestOf($games->filter(fn ($g) => $g->categories->contains('id', $category->id))), '0.7', 'weekly');
            }
            foreach (Tag::whereHas('games', fn ($q) => $q->published(), '>=', Tag::MIN_INDEXABLE_GAMES)->get() as $tag) {
                $add('tags.show', $tag, $latestOf($games->filter(fn ($g) => $g->tags->contains('id', $tag->id))), '0.5', 'weekly');
            }
            $add('sitemap.page', [], $latest, '0.3', 'weekly');

            // Giới thiệu + blog (bài có slug khác nhau theo ngôn ngữ => tự ghép URL từng bản dịch)
            $content = app(ContentRepository::class);
            $posts = $content->posts(Localization::default());
            $add('about', [], null, '0.4', 'monthly');
            $add('blog.index', [], collect($posts)->map(fn ($p) => $p->updated())->filter()->max(), '0.6', 'weekly');
            $covers = $content->covers($posts);
            foreach ($posts as $post) {
                $urls = array_map(fn ($d) => $d->url(), $content->translations($post->key));
                $entries[] = ['urls' => $urls, 'lastmod' => $post->updated(), 'priority' => '0.7', 'freq' => 'monthly', 'images' => array_filter([$covers[$post->key] ?? null])];
            }
            foreach (['contact', 'privacy', 'terms'] as $page) {
                $add($page, [], null, '0.2', 'yearly');
            }

            return view('seo.sitemap', ['entries' => $entries])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    /** Sơ đồ trang web cho NGƯỜI xem (liên kết nội bộ tới mọi danh mục, game, tag) */
    public function sitemapPage(): View
    {
        $data = CatalogCache::remember('sitemap-page', 3600, fn () => [
            'categories' => Category::active()->whereHas('games', fn ($q) => $q->published())
                ->with(['games' => fn ($q) => $q->published()->orderBy('slug')])->get(),
            'games' => Game::published()->orderBy('slug')->get(),
            'tags' => Tag::whereHas('games', fn ($q) => $q->published())->orderBy('slug')->get(),
        ]);

        return view('pages.sitemap', $data);
    }

    /** IndexNow: trả về khoá tại /{key}.txt để công cụ tìm kiếm xác minh tên miền */
    public function indexNowKey(string $indexNowKey, IndexNow $indexNow): Response
    {
        abort_unless($indexNow->key() !== null && hash_equals($indexNow->key(), $indexNowKey), 404);

        return response($indexNow->key(), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function robots(): Response
    {
        // Trang tìm kiếm của MỌI ngôn ngữ (tính từ route => tự đúng khi đổi ngôn ngữ mặc định / đoạn URL)
        $search = array_map(
            fn (string $locale) => 'Disallow: '.lroute('search', [], $locale, false),
            Localization::locales(),
        );

        $lines = app()->environment('production')
            ? [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /api/',
                'Disallow: '.route('account.edit', [], false),
                'Disallow: '.route('login', [], false),
                'Disallow: '.route('register', [], false),
                ...$search,
                '',
                'Sitemap: '.route('sitemap'),
            ]
            // Môi trường dev/staging: chặn index hoàn toàn
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /** ads.txt – bắt buộc để AdSense trả tiền đầy đủ */
    public function adsTxt(): Response
    {
        $client = config('worldgame.ads.adsense_client');
        abort_unless($client, 404);
        $pub = str_replace('ca-', '', $client);

        return response("google.com, {$pub}, DIRECT, f08c47fec0942fa0\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
