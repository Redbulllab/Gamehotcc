<?php

namespace App\Providers;

use App\Models\Category;
use App\Services\AntiCheat\SessionToken;
use App\Services\Content\ContentRepository;
use App\Services\Games\ZipInspector;
use App\Services\Multiplayer\MatchTicket;
use App\Support\CatalogCache;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ZipInspector::class, fn () => ZipInspector::fromConfig());
        $this->app->singleton(SessionToken::class, fn () => SessionToken::fromConfig());
        $this->app->singleton(MatchTicket::class, fn () => MatchTicket::fromConfig());
        $this->app->singleton(ContentRepository::class, fn () => new ContentRepository);
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.dark');

        // Danh mục cho menu header/footer (cache theo ngôn ngữ). Chỉ danh mục ĐÃ CÓ game xuất bản
        // => tạo sẵn danh mục mới không làm menu có mục rỗng; game đầu tiên xuất bản thì tự hiện (cache tự làm mới).
        View::composer('layouts.app', function ($view) {
            $view->with('navCategories', CatalogCache::remember('nav-categories:v2', 3600,
                fn () => Category::active()->whereHas('games', fn ($q) => $q->published())->get()
            ));
        });
    }
}
