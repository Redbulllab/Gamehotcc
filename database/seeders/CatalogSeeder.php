<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Database\Seeder;

/** Danh mục & tag mặc định – chạy được cả ở production (idempotent theo slug) */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['action', '⚔️', 'Hành động', 'Action'],
            ['puzzle', '🧩', 'Giải đố', 'Puzzle'],
            ['arcade', '🕹️', 'Arcade', 'Arcade'],
            ['racing', '🏎️', 'Đua xe', 'Racing'],
            ['sports', '⚽', 'Thể thao', 'Sports'],
            ['adventure', '🗺️', 'Phiêu lưu', 'Adventure'],
            ['casual', '🎈', 'Giải trí nhẹ', 'Casual'],
            ['3d', '🧊', 'Game 3D', '3D Games'],
        ];
        foreach ($categories as $i => [$slug, $icon, $vi, $en]) {
            // firstOrCreate: chạy lại không ghi đè tên, mô tả đã sửa ở quản trị
            Category::firstOrCreate(['slug' => $slug], [
                'icon' => $icon,
                'name' => ['vi' => $vi, 'en' => $en],
                'description' => ['vi' => "Tuyển tập game $vi miễn phí, chơi ngay trên trình duyệt.", 'en' => "Free $en games to play instantly in your browser."],
                'sort_order' => $i,
            ]);
        }

        $tags = [
            ['single-player', 'Một người chơi', 'Single player'],
            ['high-score', 'Phá kỷ lục', 'High score'],
            ['physics', 'Vật lý', 'Physics'],
            ['pixel-art', 'Pixel art', 'Pixel art'],
            ['keyboard', 'Bàn phím', 'Keyboard'],
            ['touch', 'Cảm ứng', 'Touch'],
            ['endless', 'Vô tận', 'Endless'],
            ['webgl', 'WebGL', 'WebGL'],
        ];
        foreach ($tags as [$slug, $vi, $en]) {
            Tag::updateOrCreate(['slug' => $slug], ['name' => ['vi' => $vi, 'en' => $en]]);
        }

        // Bài giới thiệu + FAQ ban đầu của các danh mục (bỏ qua danh mục đã có bài)
        (new ContentSeeder)->categories();
    }
}
