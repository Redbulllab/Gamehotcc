<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Game;
use App\Support\CatalogCache;
use Illuminate\View\View;

/**
 * Trang chủ kiểu cổng game (Poki/CrazyGames):
 *   hero (game nổi bật) → ô danh mục màu → đang hot → mới ra mắt → 1 hàng cho MỖI danh mục có game → giới thiệu.
 */
class HomeController extends Controller
{
    /** Số game mỗi hàng ngang */
    private const PER_ROW = 12;

    public function __invoke(): View
    {
        $data = CatalogCache::remember('home:v2', 300, function () {
            $base = fn () => Game::published()->with('categories');

            $popular = $base()->orderByDesc('plays_count')->limit(self::PER_ROW)->get();

            // Hero: game nổi bật (mới nhất trước); thiếu thì lấy thêm game chơi nhiều
            $hero = $base()->featured()->with('screenshots')->orderByDesc('published_at')->limit(3)->get();
            if ($hero->count() < 3) {
                $more = $base()->with('screenshots')->whereNotIn('id', $hero->pluck('id'))
                    ->orderByDesc('plays_count')->limit(3 - $hero->count())->get();
                $hero = $hero->concat($more)->values();
            }

            $categories = Category::active()
                ->withCount(['games' => fn ($q) => $q->published()])
                ->get()
                ->where('games_count', '>', 0)
                ->values();

            // Mỗi danh mục 1 hàng: game chơi nhiều nhất của danh mục đó
            $rows = $categories->map(fn (Category $c) => [
                'category' => $c,
                'games' => $c->games()->published()->with('categories')
                    ->orderByDesc('plays_count')->limit(self::PER_ROW)->get(),
            ])->filter(fn ($row) => $row['games']->isNotEmpty())->values();

            return [
                'hero' => $hero,
                'popular' => $popular,
                'new' => $base()->orderByDesc('published_at')->limit(self::PER_ROW)->get(),
                'categories' => $categories,
                'categoryRows' => $rows,
                'totalGames' => Game::published()->count(),
            ];
        });

        return view('pages.home', $data);
    }
}
