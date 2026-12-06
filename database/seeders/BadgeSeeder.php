<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            ['newbie', 'Tân binh', 'Rookie', 'Chơi game đầu tiên', 'Play your first game', ['type' => 'games_played', 'value' => 1]],
            ['explorer', 'Nhà thám hiểm', 'Explorer', 'Chơi 5 game khác nhau', 'Play 5 different games', ['type' => 'games_played', 'value' => 5]],
            ['level_5', 'Cấp 5', 'Level 5', 'Đạt cấp độ 5', 'Reach level 5', ['type' => 'level', 'value' => 5]],
            ['level_10', 'Cấp 10', 'Level 10', 'Đạt cấp độ 10', 'Reach level 10', ['type' => 'level', 'value' => 10]],
            ['collector', 'Nhà sưu tầm', 'Collector', 'Mở khóa 10 thành tích', 'Unlock 10 achievements', ['type' => 'achievements', 'value' => 10]],
            ['champion', 'Nhà vô địch', 'Champion', 'Đứng top 1 bảng xếp hạng tuần', 'Rank #1 on a weekly leaderboard', ['type' => 'weekly_top', 'value' => 1]],
        ];

        foreach ($badges as $i => [$key, $vi, $en, $dvi, $den, $criteria]) {
            Badge::updateOrCreate(['key' => $key], [
                'name' => ['vi' => $vi, 'en' => $en],
                'description' => ['vi' => $dvi, 'en' => $den],
                'criteria' => $criteria,
                'sort_order' => $i,
            ]);
        }
    }
}
