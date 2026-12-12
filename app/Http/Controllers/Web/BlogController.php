<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\Content\ContentDoc;
use App\Services\Content\ContentRepository;
use App\Support\Localization;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Blog: hướng dẫn, mẹo, tổng hợp game (nội dung Markdown trong resources/content/blog) */
class BlogController extends Controller
{
    private const GAMES = 8;

    /** Tên danh mục trong front matter bài viết => slug danh mục thật */
    private const CATEGORY_ALIASES = ['shooting' => 'shooter', 'board' => 'co'];

    public function __construct(private ContentRepository $content) {}

    public function index(): View
    {
        $posts = $this->content->posts();

        return view('pages.blog.index', [
            'posts' => $posts,
            'covers' => $this->content->covers($posts),
        ]);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $post = $this->content->post($slug);
        if (! $post) {
            // Slug của ngôn ngữ khác (người dùng đổi ngôn ngữ / link cũ) => chuyển sang đúng slug
            foreach (Localization::locales() as $locale) {
                if ($other = $this->content->post($slug, $locale)) {
                    $mine = $this->content->translations($other->key)[app()->getLocale()] ?? null;
                    abort_unless($mine, 404);

                    return redirect($mine->url(), 301);
                }
            }
            abort(404);
        }

        Localization::setAlternates(array_map(fn (ContentDoc $d) => $d->url(), $this->content->translations($post->key)));

        $related = $this->content->related($post, 3);
        $games = Game::published()->whereIn('slug', $post->list('games'))->get()
            ->sortBy(fn (Game $g) => array_search($g->slug, $post->list('games'), true))->values();
        // Game nhắc trong bài chưa đăng => bù bằng game đang có cùng danh mục của bài
        $inArticle = $games->isNotEmpty();
        if ($games->count() < self::GAMES) {
            $categories = array_map(fn ($c) => self::CATEGORY_ALIASES[$c] ?? $c, $post->list('categories'));
            $games = $games->concat(Game::published()->whereKeyNot($games->modelKeys())
                ->whereHas('categories', fn ($q) => $q->whereIn('slug', $categories))
                ->orderByDesc('plays_count')->orderByDesc('id')->limit(self::GAMES - $games->count())->get());
        }

        return view('pages.blog.show', [
            'post' => $post,
            'body' => $this->content->expand($post->html),
            'cover' => $this->content->covers([$post])[$post->key] ?? null,
            'games' => $games->take(self::GAMES),
            'gamesTitle' => $inArticle ? __('Game trong bài viết') : __('Game liên quan'),
            'related' => $related,
            'relatedCovers' => $this->content->covers($related),
        ]);
    }
}
