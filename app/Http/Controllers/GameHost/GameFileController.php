<?php

namespace App\Http\Controllers\GameHost;

use App\Services\Games\GameStorage;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\MimeTypes;

/**
 * Phục vụ file tĩnh của game trên origin riêng.
 *
 * Không truy vấn DB: thư mục phiên bản có tên ULID khó đoán và bất biến,
 * giống hệt cách Nginx/CDN phục vụ ở production.
 */
class GameFileController
{
    /** MIME bắt buộc đúng (trình duyệt từ chối wasm/module sai MIME khi có nosniff) */
    private const MIME = [
        'html' => 'text/html; charset=utf-8', 'htm' => 'text/html; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8', 'mjs' => 'text/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8', 'json' => 'application/json', 'map' => 'application/json',
        'wasm' => 'application/wasm', 'svg' => 'image/svg+xml', 'txt' => 'text/plain; charset=utf-8',
        'glb' => 'model/gltf-binary', 'gltf' => 'model/gltf+json', 'bin' => 'application/octet-stream',
        'ktx2' => 'image/ktx2', 'webp' => 'image/webp', 'avif' => 'image/avif',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4',
        'opus' => 'audio/ogg', 'webm' => 'video/webm', 'mp4' => 'video/mp4',
    ];

    public function __invoke(Request $request, GameStorage $storage, string $gameId, string $version, ?string $path = null): Response
    {
        $path = $path === null || $path === '' || str_ends_with($path, '/') ? ($path ?? '').'index.html' : $path;

        // Phòng thủ nhiều lớp: không cho thoát khỏi thư mục phiên bản
        if (str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0")) {
            abort(404);
        }

        $relative = "{$gameId}/{$version}/{$path}";
        $absolute = $storage->localPath($relative);

        if ($absolute === null) {
            // Disk không phải local (S3): chuyển sang URL CDN
            return redirect()->away($storage->url($relative), 301);
        }

        if (! is_file($absolute)) {
            abort(404);
        }

        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        $mime = self::MIME[$ext] ?? (MimeTypes::getDefault()->getMimeTypes($ext)[0] ?? 'application/octet-stream');

        $response = new BinaryFileResponse($absolute, 200, [], true, null, true, true);

        foreach (self::headers($mime) as $key => $value) {
            $response->headers->set($key, $value);
        }

        return $response;
    }

    public function sdk(string $file): Response
    {
        $path = public_path('sdk/'.$file);
        abort_unless(is_file($path), 404);

        $response = new BinaryFileResponse($path, 200, [], true, null, true, true);
        foreach (self::headers(str_ends_with($file, '.map') ? 'application/json' : 'text/javascript; charset=utf-8') as $key => $value) {
            $response->headers->set($key, $value);
        }
        // SDK v1 có thể được vá lỗi (không đổi API) => cache ngắn hơn file game
        $response->headers->set('Cache-Control', 'public, max-age=3600');

        return $response;
    }

    /** Header dùng chung – Nginx ở production phải đặt giống hệt */
    public static function headers(string $mime): array
    {
        $appOrigin = rtrim(config('app.url'), '/');

        return [
            'Content-Type' => $mime,
            // Thư mục phiên bản bất biến => cache vĩnh viễn
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
            // Chỉ website chính được nhúng game
            'Content-Security-Policy' => "frame-ancestors 'self' {$appOrigin}",
            'Cross-Origin-Resource-Policy' => 'cross-origin',
            'Access-Control-Allow-Origin' => '*',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
        ];
    }
}
