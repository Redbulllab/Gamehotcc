<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('username', 30)->unique();          // URL hồ sơ: /u/{username}
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();           // null nếu chỉ đăng nhập Google
            $table->string('google_id')->nullable()->unique();
            $table->string('avatar_path')->nullable();         // ảnh tải lên, hoặc URL avatar Google
            $table->string('bio', 300)->nullable();
            $table->string('role', 20)->default('user');       // App\Enums\UserRole
            $table->string('locale', 5)->default('vi');

            // Tiến trình người chơi (level suy ra từ xp, lưu lại để truy vấn/sắp xếp nhanh)
            $table->unsignedInteger('xp')->default(0);
            $table->unsignedSmallInteger('level')->default(1);

            // Khóa tài khoản (gian lận, spam)
            $table->timestamp('banned_at')->nullable();
            $table->string('ban_reason')->nullable();

            $table->timestamp('last_seen_at')->nullable();
            $table->date('last_daily_xp_on')->nullable();      // chống cộng XP đăng nhập 2 lần/ngày
            $table->rememberToken();
            $table->timestamps();

            $table->index(['xp']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
