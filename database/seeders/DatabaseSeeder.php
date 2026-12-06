<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Không dùng WithoutModelEvents: model Game cần sự kiện `saving` để sinh search_text.
     *
     * Production: chỉ dữ liệu nền (danh mục, tag, huy hiệu) – tạo admin bằng `php artisan worldgame:create-admin`.
     * Môi trường khác: thêm tài khoản mẫu (mật khẩu "password") và 5 game mẫu.
     */
    public function run(): void
    {
        $this->call(ProductionSeeder::class);

        if (! app()->environment('production')) {
            $this->call([UserSeeder::class, DemoGamesSeeder::class]);
        }
    }
}
