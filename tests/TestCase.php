<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Redis;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Bảng xếp hạng dùng Redis thật: test chạy trên DB riêng (REDIS_DB=15 trong phpunit.xml)
        // và được xóa sạch trước mỗi test. Chặn tuyệt đối việc xóa DB khác.
        if ((int) config('database.redis.default.database') === 15) {
            Redis::connection()->flushdb();
        }
    }
}
