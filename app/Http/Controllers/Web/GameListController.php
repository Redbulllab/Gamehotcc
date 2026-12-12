<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Game;
use App\Models\Tag;
use App\Services\Content\ContentRepository;
use App\Services\Games\GameSearch;
use App\Support\Localization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Các trang danh sách game: danh mục, tag, game mới, chơi nhiều, tìm kiếm */
class GameListController extends Controller
{
    private const PER_PAGE = 24;

    private const SORTS = ['popular', 'new', 'rating'];

    public function category(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        $query = Game::whereHas('categories', fn ($q) => $q->whereKey($category->id));

        // Bài giới thiệu + FAQ (sửa ở quản trị) chỉ ở trang 1, tránh trùng nội dung giữa các trang phân trang
        $content = app(ContentRepository::class);
        $locale = app()->getLocale();
        $article = $request->integer('page', 1) <= 1 && ($a = $category->article)
            ? $content->markdown('categories', $category->slug, $a->getTranslation('body', $locale, false), $a->getTranslation('faq', $locale, false))
            : null;

        // Tiêu đề có từ khoá: "Game Hành động miễn phí – Chơi online ngay" / "Free Action Games – Play Online Now"
        $name = $category->name;
        $title = Str::contains(mb_strtolower($name), 'game')
            ? __(':name miễn phí – Chơi online ngay', ['name' => $name])
            : __('Game :name miễn phí – Chơi online ngay', ['name' => $name]);

        return $this->render($request, $query, [
            'title' => $title,
            'heading' => $category->name,
            'category' => $category,
            'description' => $category->description ?: __('Chơi game :name miễn phí trên trình duyệt: không cần tải, chơi ngay trên máy tính và điện thoại. Cập nhật game mới liên tục.', ['name' => mb_strtolower($name)]),
            'routeName' => 'categories.show',
            'routeParams' => $category,
            'article' => $article,
            'articleHtml' => $article ? $content->expand($article->html) : null,
            'faq' => array_map(fn ($f) => ['q' => $f['q'], 'a' => $content->expand($f['a'])], $article->faq ?? []),
            'posts' => $content->postsForCategory($category->slug, 3),
            'otherCategories' => Category::active()->whereKeyNot($category->id)
                ->whereHas('games', fn ($q) => $q->published())->get(),
        ]);
    }

    public function tag(Request $request, Tag $tag): View
    {
        $query = Game::whereHas('tags', fn ($q) => $q->whereKey($tag->id));
        $names = $tag->games()->published()->orderByDesc('plays_count')->limit(3)->get()->map(fn (Game $g) => $g->name);

        return $this->render($request, $query, [
            'title' => __('Game :tag', ['tag' => $tag->name]),
            'heading' => '#'.$tag->name,
            'description' => $names->isEmpty() ? null : __('Game :tag miễn phí trên :site: :games. Chơi ngay trên trình duyệt, không cần tải.',
                ['tag' => $tag->name, 'site' => config('app.name'), 'games' => $names->implode(', ')]),
            'minGames' => Tag::MIN_INDEXABLE_GAMES,
            'routeName' => 'tags.show',
            'routeParams' => $tag,
        ]);
    }

    public function newest(Request $request): View
    {
        return $this->render($request, Game::query(), [
            'title' => __('Game mới'),
            'heading' => '✨ '.__('Game mới'),
            'description' => __('Những game vừa ra mắt trên :site.', ['site' => config('app.name')]),
            'defaultSort' => 'new',
            'sortable' => false,
            'routeName' => 'games.new',
        ]);
    }

    public function popular(Request $request): View
    {
        return $this->render($request, Game::query(), [
            'title' => __('Game chơi nhiều'),
            'heading' => '🔥 '.__('Game chơi nhiều'),
            'description' => __('Những game được chơi nhiều nhất.'),
            'sortable' => false,
            'routeName' => 'games.popular',
        ]);
    }

    public function search(Request $request, GameSearch $search): View
    {
        $term = $search->clean((string) $request->query('q', ''));
        $query = $search->apply(Game::query(), $term);

        return $this->render($request, $query, [
            'title' => $term !== '' ? __('Tìm kiếm: :q', ['q' => $term]) : __('Tìm kiếm'),
            'heading' => __('Kết quả cho “:q”', ['q' => $term]),
            'description' => null,
            'sortable' => false,
            'defaultSort' => 'relevance',
            'routeName' => 'search',
            'searchTerm' => $term,
            'noindex' => true,
        ]);
    }

    /** Gợi ý nhanh cho ô tìm kiếm trên header */
    public function suggest(Request $request, GameSearch $search): JsonResponse
    {
        if (in_array($request->query('locale'), Localization::locales(), true)) {
            app()->setLocale($request->query('locale'));
        }

        $term = $search->clean((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $games = $search->apply(Game::published(), $term)->orderByDesc('plays_count')->limit(6)->get();

        return response()->json($games->map(fn (Game $g) => [
            'name' => $g->name,
            'url' => $g->url(),
            'thumbnail' => $g->thumbnailUrl(),
        ]));
    }

    private function render(Request $request, Builder $query, array $page): View
    {
        $page += ['defaultSort' => 'popular', 'sortable' => true, 'routeParams' => [], 'searchTerm' => null, 'noindex' => false,
            'article' => null, 'articleHtml' => null, 'faq' => [], 'posts' => [], 'otherCategories' => collect(), 'category' => null, 'minGames' => 1];

        $sort = in_array($request->query('sort'), self::SORTS, true) && $page['sortable']
            ? $request->query('sort')
            : $page['defaultSort'];

        $query->published();

        match ($sort) {
            'new' => $query->orderByDesc('games.published_at'),
            'rating' => $query->orderByRaw('CASE WHEN games.rating_count = 0 THEN 0 ELSE games.rating_sum / games.rating_count END DESC'),
            default => $query->orderByDesc('games.plays_count'), // 'relevance': sau điểm MATCH đã đặt trong GameSearch
        };

        $games = $query->paginate(self::PER_PAGE)->withQueryString();
        // Trang quá ít game (tag mỏng, thể loại trống) và bản sắp xếp ?sort= (trùng nội dung trang gốc): không index
        $page['noindex'] = $page['noindex'] || $games->isEmpty() || $games->total() < $page['minGames'] || $request->has('sort');

        return view('pages.games.list', $page + ['games' => $games, 'sort' => $sort]);
    }
}
