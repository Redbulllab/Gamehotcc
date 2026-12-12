<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        using: function () {
            // 1) Tên miền phụ phục vụ file game: đăng ký TRƯỚC và KHÔNG có middleware
            //    "web" (không session, không cookie, không CSRF).
            $gamesHost = parse_url(config('worldgame.games.url'), PHP_URL_HOST);
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            if ($gamesHost && $gamesHost !== $appHost) {
                Route::domain($gamesHost)->group(base_path('routes/games.php'));
            }

            // 2) Server realtime (chế độ online) gửi kết quả trận: máy với máy, ký HMAC => không session/CSRF
            Route::post('api/mp/results', \App\Http\Controllers\Api\MultiplayerResultController::class)
                ->middleware('throttle:300,1')->name('mp.results');

            // 3) Website chính
            Route::middleware('web')->group(base_path('routes/web.php'));

            Route::get('/up', fn () => response('OK'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'locale' => \App\Http\Middleware\SetLocale::class,
        ]);
        $middleware->web(prepend: [\App\Http\Middleware\CanonicalHost::class], append: [
            \App\Http\Middleware\UseSessionLocale::class,
            \App\Http\Middleware\AwardDailyLogin::class,
            \App\Http\Middleware\NoStoreHtml::class,
        ]);
        // Đứng sau proxy/CDN: đọc config lúc chạy (xem App\Http\Middleware\TrustProxies)
        $middleware->replace(\Illuminate\Http\Middleware\TrustProxies::class, \App\Http\Middleware\TrustProxies::class);
        // Cookie đồng ý: JS cần đọc/ghi trực tiếp => không mã hóa
        $middleware->encryptCookies(except: ['wg_consent']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Game đã đổi slug: /game/slug-cũ (và /leaderboard/slug-cũ) => 301 sang slug mới
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            $route = $request->route();
            $old = $route?->parameter('game');
            if (! $e->getPrevious() instanceof \Illuminate\Database\Eloquent\ModelNotFoundException || ! $request->isMethod('GET')
                || ! is_string($old) || ! $route->getName()) {
                return null;
            }
            $id = \Illuminate\Support\Facades\DB::table('game_slug_redirects')->where('old_slug', $old)->value('game_id');
            $slug = $id ? \App\Models\Game::whereKey($id)->value('slug') : null;
            if (! $slug) {
                return null;
            }
            $query = $request->getQueryString();

            return redirect(route($route->getName(), ['game' => $slug] + $route->parameters()).($query ? "?{$query}" : ''), 301);
        });
        // API của SDK: lỗi HTTP trả về {"error": "<mã>"} để host bridge xử lý thống nhất
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/play/*')) {
                return response()->json(['error' => $e->getMessage() ?: 'http_'.$e->getStatusCode()], $e->getStatusCode());
            }
            // Mã CSRF hết hạn khi gửi form (trang mở từ trước khi đăng nhập/đăng xuất, bấm Quay lại…):
            // quay về trang trước kèm thông báo thay vì trang lỗi "Page Expired"
            if ($e->getStatusCode() === 419 && ! $request->expectsJson() && ! $request->is('api/*')) {
                return redirect()->back()
                    ->withInput($request->except('password', 'password_confirmation', '_token'))
                    ->with('error', __('Phiên làm việc đã hết hạn, vui lòng thử lại.'));
            }
        });
    })->create();
