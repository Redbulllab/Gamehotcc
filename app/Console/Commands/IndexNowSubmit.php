<?php

namespace App\Console\Commands;

use App\Http\Controllers\Web\SeoController;
use App\Services\Seo\IndexNow;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * php artisan seo:indexnow --make-key      tạo khoá mới (dán vào INDEXNOW_KEY trong .env)
 * php artisan seo:indexnow --all           gửi MỌI URL trong sitemap.xml (lần đầu / sau khi đổi cấu trúc URL)
 * php artisan seo:indexnow https://...     gửi vài URL cụ thể
 */
class IndexNowSubmit extends Command
{
    protected $signature = 'seo:indexnow {urls?*} {--all : Gửi toàn bộ URL trong sitemap} {--make-key : Tạo khoá IndexNow mới}';

    protected $description = 'Báo cho Bing/Yandex… (IndexNow) các trang mới hoặc vừa thay đổi';

    public function handle(IndexNow $indexNow, SeoController $seo): int
    {
        if ($this->option('make-key')) {
            $this->line(Str::lower(Str::random(32)));
            $this->info('Dán vào .env: INDEXNOW_KEY=<chuỗi trên>, rồi php artisan optimize + reload php-fpm.');

            return self::SUCCESS;
        }

        if (! $indexNow->key()) {
            $this->error('Chưa đặt INDEXNOW_KEY trong .env (tạo bằng --make-key).');

            return self::FAILURE;
        }

        $urls = $this->argument('urls');
        if ($this->option('all')) {
            preg_match_all('#<loc>([^<]+)</loc>#', $seo->sitemap()->getContent(), $m);
            $urls = array_merge($urls, array_map('html_entity_decode', $m[1]));
        }
        if (! $urls) {
            $this->warn('Không có URL nào. Dùng --all hoặc truyền URL.');

            return self::INVALID;
        }

        // Lệnh chạy tay => gửi kể cả khi không phải production (để thử); kiểm tra khoá tại:
        $this->line('Khoá: '.$indexNow->keyUrl());
        $sent = $indexNow->submit($urls, force: true);
        $this->info("Đã gửi {$sent}/".count(array_unique($urls)).' URL tới IndexNow.');

        return $sent > 0 ? self::SUCCESS : self::FAILURE;
    }
}
