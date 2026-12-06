<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Tài khoản quản trị mặc định – ĐỔI MẬT KHẨU ngay trên production
        User::factory()->create([
            'name' => 'Quản trị viên',
            'username' => 'admin',
            'email' => 'admin@worldgame.test',
            'password' => 'password',
            'role' => UserRole::Admin,
        ]);

        User::factory()->create([
            'name' => 'Người chơi thử',
            'username' => 'player',
            'email' => 'player@worldgame.test',
            'password' => 'password',
        ]);

        if (app()->environment('local')) {
            User::factory(20)->create();
        }
    }
}
