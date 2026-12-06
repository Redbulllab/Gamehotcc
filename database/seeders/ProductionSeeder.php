<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Dữ liệu nền an toàn cho production, chạy lại nhiều lần không trùng: php artisan db:seed --class=ProductionSeeder --force */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CatalogSeeder::class, BadgeSeeder::class]);
    }
}
