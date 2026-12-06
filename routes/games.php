<?php

use App\Http\Controllers\GameHost\GameFileController;
use Illuminate\Support\Facades\Route;

/*
| Route trên tên miền game (GAMES_URL). Chỉ dùng khi chạy local / disk local.
| Production: Nginx phục vụ thẳng thư mục storage/app/games hoặc CDN trỏ S3,
| với cùng các header như GameFileController (xem docs/DEPLOY.md ở Giai đoạn 7).
*/

// WG SDK trên cùng origin với game => game chỉ cần <script src="/sdk/wg-sdk.v1.js">
// (production: Nginx alias /sdk/ -> public/sdk/)
Route::get('sdk/{file}', [GameFileController::class, 'sdk'])
    ->where('file', 'wg-sdk\.v1\.js(\.map)?')
    ->name('games.sdk');

Route::get('{gameId}/{version}/{path?}', GameFileController::class)
    ->where(['gameId' => '[0-9]+', 'version' => '[0-9a-z]{26}', 'path' => '.*'])
    ->name('games.file');

// Mọi đường dẫn khác trên tên miền game: 404 – không dùng Route::fallback vì
// fallback được xét SAU route của website chính (sẽ lộ site chính ra origin game).
$notFound = fn () => response('Not Found', 404, ['Content-Type' => 'text/plain', 'X-Content-Type-Options' => 'nosniff']);
Route::any('/', $notFound);
Route::any('{any}', $notFound)->where('any', '.*');
