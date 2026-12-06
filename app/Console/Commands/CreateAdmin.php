<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Tạo (hoặc nâng quyền) tài khoản quản trị – dùng trên production thay cho seeder.
 *
 *   php artisan worldgame:create-admin you@gameworldhot.com --name="Quản trị"
 */
class CreateAdmin extends Command
{
    protected $signature = 'worldgame:create-admin
        {email : Email đăng nhập}
        {--name=Quản trị viên : Tên hiển thị}
        {--username= : Tên người dùng (mặc định sinh từ tên)}
        {--generate : Tự sinh mật khẩu ngẫu nhiên thay vì nhập}';

    protected $description = 'Tạo tài khoản quản trị, hoặc nâng quyền + đặt lại mật khẩu cho tài khoản có sẵn';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email không hợp lệ.');

            return self::FAILURE;
        }

        if ($this->option('generate')) {
            $password = Str::password(16, symbols: false);
        } else {
            $password = (string) $this->secret('Mật khẩu (ít nhất 12 ký tự)');
            if (strlen($password) < 12 || $password !== (string) $this->secret('Nhập lại mật khẩu')) {
                $this->error('Mật khẩu quá ngắn hoặc không khớp.');

                return self::FAILURE;
            }
        }

        $user = User::firstWhere('email', $email);
        $created = ! $user;

        if ($created) {
            $user = User::create([
                'name' => $this->option('name'),
                'username' => $this->option('username') ?: User::generateUsername($this->option('name')),
                'email' => $email,
                'password' => $password,
            ]);
        } else {
            $user->password = $password;
        }

        $user->forceFill([
            'role' => UserRole::Admin,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'banned_at' => null,
        ])->save();

        $this->info(($created ? '✔ Đã tạo' : '✔ Đã nâng quyền & đặt lại mật khẩu cho')." admin {$user->email} (@{$user->username})");
        if ($this->option('generate')) {
            $this->warn("Mật khẩu: {$password}   ← lưu lại ngay, sẽ không hiển thị lần nữa");
        }

        return self::SUCCESS;
    }
}
