<?php

namespace App\Services\Seo;

use App\Models\Game;
use App\Support\Localization;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * IndexNow (https://www.indexnow.org): báo ngay cho Bing, Yandex, Seznam, Naver… khi trang mới/đổi/bị gỡ.
 * Một lần gửi tới api.indexnow.org được chia sẻ cho mọi công cụ tham gia. (Google chưa dùng IndexNow.)
 *
 * Khoá (INDEXNOW_KEY) là chuỗi CÔNG KHAI: website phải phục vụ nó tại /{key}.txt để chứng minh sở hữu tên miền.
 * Chỉ chạy ở production và khi đã đặt khoá.
 */
class IndexNow
{
    private const MAX_URLS = 10000;

    public function key(): ?string
    {
        $key = config('worldgame.indexnow.key');

        return is_string($key) && preg_match('/^[A-Za-z0-9-]{8,128}$/', $key) ? $key : null;
    }

    public function enabled(): bool
    {
        return $this->key() !== null
            && (bool) config('worldgame.indexnow.enabled')
            && app()->environment('production');
    }

    public function keyUrl(): string
    {
        return url('/'.$this->key().'.txt');
    }

    /**
     * Gửi danh sách URL (chỉ URL thuộc tên miền website). Trả về số URL đã gửi thành công.
     *
     * @param  iterable<string>  $urls
     */
    public function submit(iterable $urls, bool $force = false): int
    {
        if (! $force && ! $this->enabled()) {
            return 0;
        }
        if (! $this->key()) {
            return 0;
        }

        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $list = collect($urls)
            ->filter(fn ($u) => is_string($u) && parse_url($u, PHP_URL_HOST) === $host)
            ->unique()
            ->values();

        $sent = 0;
        foreach ($list->chunk(self::MAX_URLS) as $chunk) {
            try {
                $res = Http::timeout(15)->acceptJson()->post(config('worldgame.indexnow.endpoint'), [
                    'host' => $host,
                    'key' => $this->key(),
                    'keyLocation' => $this->keyUrl(),
                    'urlList' => $chunk->values()->all(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('IndexNow: không gửi được', ['error' => $e->getMessage()]);

                continue;
            }

            // 200 OK / 202 Accepted (đang kiểm tra khoá) đều là thành công
            if (in_array($res->status(), [200, 202], true)) {
                $sent += $chunk->count();
            } else {
                Log::warning('IndexNow: bị từ chối', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
            }
        }
        if ($sent) {
            Log::info("IndexNow: đã gửi {$sent} URL");
        }

        return $sent;
    }

    /**
     * Các trang thay đổi khi 1 game được xuất bản/sửa/gỡ: trang game (mọi ngôn ngữ), trang chủ, game mới,
     * các danh mục của game.
     *
     * @return list<string>
     */
    public function urlsForGame(Game $game): array
    {
        $urls = [];
        foreach (Localization::locales() as $locale) {
            $urls[] = $game->url($locale);
            $urls[] = lroute('home', [], $locale);
            $urls[] = lroute('games.new', [], $locale);
            foreach ($game->categories as $category) {
                $urls[] = lroute('categories.show', $category, $locale);
            }
        }

        return array_values(array_unique($urls));
    }
}
