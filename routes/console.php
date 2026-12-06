<?php

use Illuminate\Support\Facades\Schedule;

/*
| Lịch chạy định kỳ – cần cron: * * * * * php /path/artisan schedule:run (Giai đoạn 7)
*/

// Trao huy hiệu Nhà vô địch tuần: 00:05 sáng thứ Hai giờ Việt Nam
Schedule::command('leaderboard:award-weekly')
    ->weeklyOn(1, '00:05')
    ->timezone(config('worldgame.leaderboard.timezone'))
    ->withoutOverlapping();

// Tổng hợp thống kê ngày hôm qua (và cập nhật retention D1/D7)
Schedule::command('stats:aggregate')
    ->dailyAt('00:20')
    ->timezone(config('worldgame.leaderboard.timezone'))
    ->withoutOverlapping();

// Dọn token đặt lại mật khẩu hết hạn
Schedule::command('auth:clear-resets')->daily();
