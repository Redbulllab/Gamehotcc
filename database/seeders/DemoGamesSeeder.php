<?php

namespace Database\Seeders;

use App\Enums\GameStatus;
use App\Enums\Orientation;
use App\Enums\ScoreFormat;
use App\Enums\ScoreSort;
use App\Models\Category;
use App\Models\Game;
use App\Models\Tag;
use Illuminate\Database\Seeder;

/**
 * 5 game mẫu (chưa có file – tải ZIP sau), CHỈ dùng khi phát triển.
 * Để trạng thái Draft cho tới khi có phiên bản chạy được.
 */
class DemoGamesSeeder extends Seeder
{
    public function run(): void
    {
        $games = [
            [
                'slug' => 'ran-san-moi', 'vi' => 'Rắn săn mồi', 'en' => 'Snake Hunt',
                'cats' => ['arcade', 'casual'], 'tags' => ['high-score', 'keyboard', 'touch', 'pixel-art'],
                'orientation' => Orientation::Any, 'score_max_per_second' => 50,
            ],
            [
                'slug' => 'xep-gach', 'vi' => 'Xếp gạch', 'en' => 'Block Stack',
                'cats' => ['puzzle', 'arcade'], 'tags' => ['high-score', 'keyboard', 'endless'],
                'orientation' => Orientation::Portrait, 'score_max_per_second' => 200,
            ],
            [
                'slug' => 'dua-xe-toc-do', 'vi' => 'Đua xe tốc độ', 'en' => 'Speed Racer',
                'cats' => ['racing', '3d'], 'tags' => ['webgl', 'keyboard', 'single-player'],
                'orientation' => Orientation::Landscape, 'score_sort' => ScoreSort::Asc, 'score_format' => ScoreFormat::TimeMs,
            ],
            [
                'slug' => 'ban-bong-bay', 'vi' => 'Bắn bóng bay', 'en' => 'Balloon Pop',
                'cats' => ['casual', 'action'], 'tags' => ['touch', 'high-score'],
                'orientation' => Orientation::Any, 'score_max_per_second' => 30,
            ],
            [
                'slug' => 'me-cung-3d', 'vi' => 'Mê cung 3D', 'en' => 'Maze 3D',
                'cats' => ['adventure', 'puzzle', '3d'], 'tags' => ['webgl', 'single-player', 'keyboard'],
                'orientation' => Orientation::Landscape, 'score_sort' => ScoreSort::Asc, 'score_format' => ScoreFormat::TimeMs,
            ],
        ];

        foreach ($games as $i => $g) {
            $game = Game::create([
                'slug' => $g['slug'],
                'name' => ['vi' => $g['vi'], 'en' => $g['en']],
                'description' => [
                    'vi' => "{$g['vi']} – game HTML5 miễn phí do Thế giới game phát triển.",
                    'en' => "{$g['en']} – a free HTML5 game made by World Game.",
                ],
                'instructions' => ['vi' => 'Dùng phím mũi tên hoặc vuốt màn hình.', 'en' => 'Use arrow keys or swipe.'],
                'orientation' => $g['orientation'],
                'is_mobile_friendly' => true,
                'status' => GameStatus::Draft,
                'is_featured' => $i < 3,
                'published_at' => now(),
                'score_sort' => $g['score_sort'] ?? ScoreSort::Desc,
                'score_format' => $g['score_format'] ?? ScoreFormat::Number,
                'score_max_per_second' => $g['score_max_per_second'] ?? null,
                'score_min_seconds' => 5,
            ]);

            $catIds = Category::whereIn('slug', $g['cats'])->pluck('id', 'slug');
            $game->categories()->attach(
                collect($g['cats'])->mapWithKeys(fn ($slug, $idx) => [$catIds[$slug] => ['is_primary' => $idx === 0]])
            );
            $game->tags()->attach(Tag::whereIn('slug', $g['tags'])->pluck('id'));

            $game->achievements()->createMany([
                ['key' => 'first_play', 'name' => ['vi' => 'Khởi đầu', 'en' => 'First Steps'], 'description' => ['vi' => 'Hoàn thành ván đầu tiên', 'en' => 'Finish your first round'], 'xp_reward' => 10, 'sort_order' => 1],
                ['key' => 'pro', 'name' => ['vi' => 'Cao thủ', 'en' => 'Pro'], 'description' => ['vi' => 'Đạt mốc điểm cao', 'en' => 'Reach a high score milestone'], 'xp_reward' => 50, 'sort_order' => 2],
                ['key' => 'secret', 'name' => ['vi' => 'Bí mật', 'en' => 'Secret'], 'description' => ['vi' => 'Tìm ra điều bí ẩn', 'en' => 'Discover the hidden secret'], 'xp_reward' => 100, 'is_secret' => true, 'sort_order' => 3],
            ]);
        }
    }
}
