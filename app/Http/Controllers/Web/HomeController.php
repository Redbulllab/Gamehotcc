<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Game;
use App\Support\CatalogCache;
use Illuminate\View\View;

/**
 * Trang chủ kiểu cổng game: thẻ thể loại → lưới "nổi bật & chơi nhiều" (ô đầu 2×2 là game nổi bật)
 *   → game mới → 1 lưới cho MỖI danh mục có game → blog → giới thiệu.
 */
class HomeController extends Controller
{
    /** Số game mỗi lưới (2 hàng × 6 cột) */
    private const PER_ROW = 12;

    public function __invoke(): View
    {
        $data = CatalogCache::remember('home:v3', 300, function () {
            $base = fn () => Game::published()->with('categories');

            // Ô 2×2 đầu lưới (= 4 ô) + 8 ô nhỏ = 12 ô: game nổi bật mới nhất, chưa có thì game chơi nhiều nhất
            $featured = $base()->featured()->orderByDesc('published_at')->first();
            $popular = $base()->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
                ->orderByDesc('plays_count')->limit($featured ? 8 : 9)->get();
            if ($featured) {
                $popular->prepend($featured);
            }

            $categories = Category::active()
                ->withCount(['games' => fn ($q) => $q->published()])
                ->get()
                ->where('games_count', '>', 0)
                ->values();

            // Mỗi danh mục 1 lưới: game chơi nhiều nhất của danh mục đó
            $rows = $categories->map(fn (Category $c) => [
                'category' => $c,
                'games' => $c->games()->published()->with('categories')
                    ->orderByDesc('plays_count')->limit(self::PER_ROW)->get(),
            ])->filter(fn ($row) => $row['games']->isNotEmpty())->values();

            return [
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
