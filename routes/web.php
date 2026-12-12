<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Web;
use App\Support\Localization as L;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Trang công khai – đăng ký 1 lần cho mỗi ngôn ngữ
|--------------------------------------------------------------------------
| en (mặc định): /, /game/{slug}, /category/{slug}, /tag/{slug}, /search, /new, /popular
| vi:           /vi, /vi/game/{slug}, /vi/the-loai/{slug}, /vi/tag/{slug}, /vi/tim-kiem, /vi/game-moi, /vi/choi-nhieu
*/
foreach (L::locales() as $locale) {
    $isDefault = $locale === L::default();
    $seg = fn (string $key) => L::segment($key, $locale);

    Route::middleware("locale:{$locale}")
        ->prefix($isDefault ? '' : $locale)
        ->name($isDefault ? '' : "{$locale}.")
        ->group(function () use ($seg) {
            Route::get('/', Web\HomeController::class)->name('home');
            Route::get($seg('game').'/{game:slug}', [Web\GameController::class, 'show'])->name('games.show');
            Route::get($seg('category').'/{category:slug}', [Web\GameListController::class, 'category'])->name('categories.show');
            Route::get($seg('tag').'/{tag:slug}', [Web\GameListController::class, 'tag'])->name('tags.show');
            Route::get($seg('new'), [Web\GameListController::class, 'newest'])->name('games.new');
            Route::get($seg('popular'), [Web\GameListController::class, 'popular'])->name('games.popular');
            Route::get($seg('search'), [Web\GameListController::class, 'search'])->name('search');
            Route::get($seg('leaderboard'), [Web\LeaderboardController::class, 'index'])->name('leaderboards.index');
            Route::get($seg('leaderboard').'/{game:slug}', [Web\LeaderboardController::class, 'show'])->name('leaderboards.show');
            Route::get($seg('contact'), [Web\PageController::class, 'contact'])->name('contact');
            Route::get($seg('privacy'), [Web\PageController::class, 'privacy'])->name('privacy');
            Route::get($seg('terms'), [Web\PageController::class, 'terms'])->name('terms');
            Route::get($seg('sitemap'), [Web\SeoController::class, 'sitemapPage'])->name('sitemap.page');
            Route::get($seg('about'), [Web\PageController::class, 'about'])->name('about');
            Route::get($seg('blog'), [Web\BlogController::class, 'index'])->name('blog.index');
            Route::get($seg('blog').'/{slug}', [Web\BlogController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');
        });
}

/*
| URL cũ (trước 11/2026: tiếng Việt ở gốc, tiếng Anh ở /en) => chuyển hướng 301 để link cũ/Google không bị lỗi 404:
|   /en, /en/...                        -> /, /...            (tiếng Anh giờ ở gốc, đoạn URL giữ nguyên)
|   /the-loai/x, /tim-kiem, /game-moi…  -> /vi/the-loai/x…   (đoạn URL chỉ tiếng Việt có => chắc chắn là link tiếng Việt)
| /game/{slug}, /tag/{slug} trùng đoạn ở 2 ngôn ngữ => giờ là bản tiếng Anh (có hreflang trỏ sang /vi).
*/
$legacy = function (string $to) {
    return function (Request $request, ?string $rest = null) use ($to) {
        $url = rtrim($to.($rest !== null && $rest !== '' ? '/'.$rest : ''), '/') ?: '/';
        $query = $request->getQueryString();

        return redirect($url.($query ? "?{$query}" : ''), 301);
    };
};
Route::get('en/{rest?}', $legacy(''))->where('rest', '.*');
foreach (L::segments('vi') as $key => $viSegment) {
    if ($viSegment !== L::segment($key, 'en')) {
        Route::get($viSegment.'/{rest?}', $legacy("/vi/{$viSegment}"))->where('rest', '.*');
    }
}

// Site cũ "Game Hot 24h": /game-category/{slug tiếng Việt} => thể loại tương ứng (bản tiếng Việt)
Route::get('game-category/{slug}', function (string $slug) {
    $map = ['dua-xe' => 'racing', 'ban-sung' => 'shooter', 'hanh-dong' => 'action', 'phieu-luu' => 'adventure',
        'giai-do' => 'puzzle', 'tri-tue' => 'puzzle', 'the-thao' => 'sports', 'chien-thuat' => 'strategy',
        'kinh-di' => 'horror', 'game-3d' => '3d', 'co-tuong' => 'co', 'co-vua' => 'co', 'game-co' => 'co'];
    $category = \App\Models\Category::active()->where('slug', $map[$slug] ?? $slug)->firstOrFail();

    return redirect(lroute('categories.show', ['category' => $category->slug], 'vi'), 301);
})->where('slug', '[a-z0-9-]+');

// Web App Manifest ("Thêm vào Màn hình chính") – ngôn ngữ qua ?lang=
Route::get('manifest.webmanifest', Web\ManifestController::class)->name('manifest');

// Gợi ý tìm kiếm (JSON) – nhận ngôn ngữ qua ?locale=
Route::get('search/suggest', [Web\GameListController::class, 'suggest'])
    ->middleware('throttle:60,1')->name('search.suggest');

// Mã CSRF mới cho JS (host bridge gặp 419 vì trang mở từ trước khi đăng nhập/đăng xuất ở tab khác)
Route::get('csrf-token', fn () => response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store'))
    ->middleware('throttle:30,1')->name('csrf.token');

// ---- API cho host bridge (WG SDK) – cùng origin, dùng cookie phiên + CSRF ----
Route::prefix('api/play')->name('play.')->middleware('throttle:120,1')->group(function () {
    Route::post('sessions', [Api\PlayController::class, 'start'])->middleware('throttle:30,1')->name('start');
    Route::post('heartbeat', [Api\PlayController::class, 'heartbeat'])->name('heartbeat');
    Route::post('scores', [Api\PlayController::class, 'score'])->name('score');
    Route::post('saves/load', [Api\PlayController::class, 'loadSave'])->name('saves.load');
    Route::post('saves', [Api\PlayController::class, 'storeSave'])->name('saves.store');
    // Vé vào server realtime (chế độ online 1v1) – chỉ người đã đăng nhập
    Route::post('mp/ticket', [Api\PlayController::class, 'multiplayerTicket'])->middleware('throttle:20,1')->name('mp.ticket');
});

Route::get('games/{game:id}/leaderboard', [Web\LeaderboardController::class, 'json'])
    ->middleware('throttle:60,1')->name('games.leaderboard');

// ---- SEO ----
Route::get('sitemap.xml', [Web\SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [Web\SeoController::class, 'robots']);
Route::get('ads.txt', [Web\SeoController::class, 'adsTxt']);
// Khoá IndexNow (chứng minh sở hữu tên miền): /{INDEXNOW_KEY}.txt
Route::get('{indexNowKey}.txt', [Web\SeoController::class, 'indexNowKey'])->where('indexNowKey', '[A-Za-z0-9-]{8,128}');

// ---- Liên hệ & báo lỗi (khách cũng gửi được) ----
Route::post('contact', [Web\PageController::class, 'sendContact'])->middleware('throttle:3,10')->name('contact.send');
Route::post('games/{game:id}/report', [Web\ReportController::class, 'store'])->middleware('throttle:5,10')->name('games.report');

// ---- Hồ sơ công khai ----
Route::get('u/{user:username}', [Web\ProfileController::class, 'show'])->name('profile.show');

// ---- Tương tác (cần đăng nhập) ----
Route::middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::post('games/{game:id}/favorite', [Web\InteractionController::class, 'toggleFavorite'])->name('games.favorite');
    Route::post('games/{game:id}/rating', [Web\InteractionController::class, 'rate'])->name('games.rate');
    // Bình luận: cần email đã xác minh
    Route::post('games/{game:id}/comments', [Web\CommentController::class, 'store'])->middleware('verified')->name('comments.store');
    Route::delete('comments/{comment}', [Web\CommentController::class, 'destroy'])->name('comments.destroy');
});

// ---- Tài khoản ----
Route::prefix('tai-khoan')->name('account.')->middleware('auth')->group(function () {
    Route::get('/', [Web\AccountController::class, 'edit'])->name('edit');
    Route::get('yeu-thich', [Web\AccountController::class, 'favorites'])->name('favorites');
    Route::put('profile', [Web\AccountController::class, 'updateProfile'])->name('profile');
    Route::post('avatar', [Web\AccountController::class, 'updateAvatar'])->middleware('throttle:10,1')->name('avatar');
    Route::delete('avatar', [Web\AccountController::class, 'destroyAvatar'])->name('avatar.destroy');
    Route::put('password', [Web\AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password');
    Route::delete('/', [Web\AccountController::class, 'destroy'])->middleware('throttle:6,1')->name('destroy');
});

// ---- Xác thực ----
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:20,1');
    Route::get('register', [Auth\RegisterController::class, 'show'])->name('register');
    Route::post('register', [Auth\RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [Auth\PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [Auth\PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');

    Route::get('auth/{provider}', [Auth\SocialLoginController::class, 'redirect'])->whereIn('provider', array_keys(Auth\SocialLoginController::PROVIDERS))->name('auth.social');
    Route::get('auth/{provider}/callback', [Auth\SocialLoginController::class, 'callback'])->whereIn('provider', array_keys(Auth\SocialLoginController::PROVIDERS))->name('auth.social.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('email/verify', [Auth\EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [Auth\EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [Auth\EmailVerificationController::class, 'resend'])
        ->middleware('throttle:3,1')->name('verification.send');
});

// ---- Quản trị ----
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('settings', [Admin\SiteSettingsController::class, 'edit'])->name('settings.edit');
    Route::post('settings', [Admin\SiteSettingsController::class, 'update'])->name('settings.update');
    Route::get('stats', [Admin\DashboardController::class, 'stats'])->name('stats');

    // Game
    Route::get('games', [Admin\GameController::class, 'index'])->name('games.index');
    Route::get('games/create', [Admin\GameController::class, 'create'])->name('games.create');
    // Thêm game từ ZIP có wg-game.json (tự điền form)
    Route::get('games/import', [Admin\GameImportController::class, 'create'])->name('games.import');
    Route::post('games/import', [Admin\GameImportController::class, 'store'])->name('games.import.store');
    Route::get('games/import/{token}/{file}', [Admin\GameImportController::class, 'image'])->name('games.import.image');
    Route::post('games', [Admin\GameController::class, 'store'])->name('games.store');
    Route::get('games/{game:id}/edit', [Admin\GameController::class, 'edit'])->name('games.edit');
    Route::put('games/{game:id}', [Admin\GameController::class, 'update'])->name('games.update');
    Route::delete('games/{game:id}', [Admin\GameController::class, 'destroy'])->name('games.destroy');
    Route::patch('games/{game:id}/status', [Admin\GameController::class, 'updateStatus'])->name('games.status');
    Route::delete('screenshots/{screenshot}', [Admin\GameController::class, 'destroyScreenshot'])->name('screenshots.destroy');

    // Phiên bản
    Route::get('games/{game:id}/versions', [Admin\GameVersionController::class, 'index'])->name('games.versions.index');
    Route::post('games/{game:id}/versions', [Admin\GameVersionController::class, 'store'])->name('games.versions.store');
    Route::post('games/{game:id}/rollback', [Admin\GameVersionController::class, 'rollback'])->name('games.rollback');
    Route::get('versions/{version}/status', [Admin\GameVersionController::class, 'status'])->name('versions.status');
    Route::get('versions/{version}/preview', [Admin\GameVersionController::class, 'preview'])->name('versions.preview');
    Route::post('versions/{version}/activate', [Admin\GameVersionController::class, 'activate'])->name('versions.activate');
    Route::delete('versions/{version}', [Admin\GameVersionController::class, 'destroy'])->name('versions.destroy');

    // Danh mục & tag
    Route::get('catalog', [Admin\CatalogController::class, 'index'])->name('catalog.index');
    Route::post('categories', [Admin\CatalogController::class, 'storeCategory'])->name('categories.store');
    Route::put('categories/{category:id}', [Admin\CatalogController::class, 'updateCategory'])->name('categories.update');
    Route::delete('categories/{category:id}', [Admin\CatalogController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('tags', [Admin\CatalogController::class, 'storeTag'])->name('tags.store');
    Route::put('tags/{tag:id}', [Admin\CatalogController::class, 'updateTag'])->name('tags.update');
    Route::delete('tags/{tag:id}', [Admin\CatalogController::class, 'destroyTag'])->name('tags.destroy');

    // Trang nội dung (chân trang)
    Route::get('pages', [Admin\PageController::class, 'index'])->name('pages.index');
    Route::get('pages/{page:key}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
    Route::put('pages/{page:key}', [Admin\PageController::class, 'update'])->name('pages.update');

    // Điểm & người dùng
    Route::get('scores', [Admin\ScoreController::class, 'index'])->name('scores.index');
    Route::patch('scores/{score}', [Admin\ScoreController::class, 'update'])->name('scores.update');
    Route::post('scores/{score}/purge-user', [Admin\ScoreController::class, 'purgeUser'])->name('scores.purge');
    Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('users/{user:id}/ban', [Admin\UserController::class, 'ban'])->name('users.ban');
    Route::post('users/{user:id}/unban', [Admin\UserController::class, 'unban'])->name('users.unban');

    // Cộng đồng & hộp thư
    Route::get('comments', [Admin\CommentController::class, 'index'])->name('comments.index');
    Route::patch('comments/{comment}', [Admin\CommentController::class, 'update'])->name('comments.update');
    Route::get('reports', [Admin\InboxController::class, 'reports'])->name('reports.index');
    Route::patch('reports/{report}', [Admin\InboxController::class, 'updateReport'])->name('reports.update');
    Route::get('messages', [Admin\InboxController::class, 'messages'])->name('messages.index');
    Route::post('messages/{message}/read', [Admin\InboxController::class, 'readMessage'])->name('messages.read');
});
