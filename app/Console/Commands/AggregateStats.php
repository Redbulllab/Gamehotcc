<?php

namespace App\Console\Commands;

use App\Services\Analytics\StatsAggregator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class AggregateStats extends Command
{
    protected $signature = 'stats:aggregate
        {--date= : Ngày cần tổng hợp (Y-m-d, giờ địa phương). Mặc định: hôm qua}
        {--days=1 : Số ngày tính lùi từ --date (dùng để chạy bù)}';

    protected $description = 'Tổng hợp thống kê lượt chơi, thời gian chơi, tỉ lệ quay lại theo ngày';

    public function handle(StatsAggregator $stats): int
    {
        $tz = $stats->timezone();
        $end = $this->option('date')
            ? CarbonImmutable::parse($this->option('date'), $tz)
            : CarbonImmutable::now($tz)->subDay();

        $days = max(1, (int) $this->option('days'));
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $end->subDays($i);
            $stats->aggregate($day);
            $this->line('✔ '.$day->toDateString());
        }

        return self::SUCCESS;
    }
}
