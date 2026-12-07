<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\Category;
use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeder_has_no_demo_accounts_and_is_idempotent(): void
    {
        $this->seed(\Database\Seeders\ProductionSeeder::class);
        $this->seed(\Database\Seeders\ProductionSeeder::class);

        $this->assertSame(8, Category::count());
        $this->assertEqualsCanonicalizing(
            ['newbie', 'explorer', 'level_5', 'level_10', 'champion'],
            Badge::pluck('key')->all()
        );
        $this->assertSame(0, User::count());
        $this->assertSame(0, Game::count());
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('worldgame:create-admin', ['email' => 'boss@gamehot.cc', '--generate' => true])->assertSuccessful();
        $admin = User::where('email', 'boss@gamehot.cc')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->hasVerifiedEmail());

        // Tài khoản có sẵn => nâng quyền, không tạo trùng
        $user = User::factory()->create(['email' => 'mod@gamehot.cc']);
        $this->artisan('worldgame:create-admin', ['email' => 'mod@gamehot.cc', '--generate' => true])->assertSuccessful();
        $this->assertTrue($user->fresh()->isAdmin());
        $this->assertSame(1, User::where('email', 'mod@gamehot.cc')->count());
    }

    public function test_trusted_proxies_are_read_from_config_at_runtime(): void
    {
        Route::get('_ip', fn () => request()->ip())->middleware('web');

        $headers = ['X-Forwarded-For' => '203.0.113.9'];
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5']);

        config(['worldgame.trusted_proxies' => '']);
        $this->get('/_ip', $headers)->assertSee('10.0.0.5'); // không tin proxy => không bị giả IP

        config(['worldgame.trusted_proxies' => '10.0.0.5']);
        $this->get('/_ip', $headers)->assertSee('203.0.113.9');
    }

    public function test_queue_retry_after_exceeds_longest_job(): void
    {
        $job = new \App\Jobs\ProcessGameVersion(1, 'x.zip');
        $this->assertGreaterThan($job->timeout, (int) env('REDIS_QUEUE_RETRY_AFTER', config('queue.connections.redis.retry_after')));
    }
}
