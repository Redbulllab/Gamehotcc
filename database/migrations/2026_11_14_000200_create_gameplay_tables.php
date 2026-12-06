<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dữ liệu sinh ra khi chơi: phiên chơi, điểm, tiến trình, thành tích.
 *
 * Bảng xếp hạng "nóng" (ngày/tuần/mọi thời đại) nằm trong Redis sorted set;
 * bảng `scores` là nguồn sự thật để dựng lại Redis bất cứ lúc nào.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Mỗi lần mở game = 1 phiên. Token ký HMAC chứa id phiên, gửi kèm mọi
        // lệnh SDK (submitScore, unlockAchievement...) để chống giả mạo.
        Schema::create('game_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();                     // ID công khai, khó đoán
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_version_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->uuid('guest_id')->nullable();              // cookie khách, phục vụ thống kê

            $table->timestamp('started_at');
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            // Thời gian thực sự trong gameplay (tính từ gameplayStart/Stop + heartbeat)
            $table->unsignedInteger('active_seconds')->default(0);

            $table->string('ip', 45)->nullable();
            $table->string('device', 10)->nullable();          // desktop|mobile|tablet
            $table->string('country', 2)->nullable();

            $table->boolean('is_flagged')->default(false);     // nghi gian lận
            $table->boolean('xp_awarded')->default(false);
            $table->timestamps();

            $table->index(['game_id', 'started_at']);
            $table->index(['user_id', 'started_at']);
            $table->index(['guest_id', 'started_at']);
        });

        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('game_session_id')->nullable()->constrained('game_sessions')->nullOnDelete();
            $table->bigInteger('score');
            $table->string('status', 10)->default('valid');    // App\Enums\ScoreStatus
            $table->string('flag_reason')->nullable();
            $table->unsignedInteger('session_seconds')->nullable(); // thời gian chơi lúc nộp điểm
            $table->json('meta')->nullable();                  // dữ liệu phụ game gửi kèm (level, map...)
            $table->timestamp('created_at')->useCurrent();

            $table->index(['game_id', 'status', 'score']);
            $table->index(['game_id', 'created_at']);
            $table->index(['user_id', 'game_id']);
        });

        Schema::create('game_saves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('slot', 30)->default('default');
            $table->mediumText('data');                         // JSON do game tự định nghĩa (giới hạn kích thước ở API)
            $table->unsignedInteger('revision')->default(1);   // khóa lạc quan khi nhiều tab cùng lưu
            $table->timestamps();

            $table->unique(['user_id', 'game_id', 'slot']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);                         // ID mà game gọi: unlockAchievement('first_win')
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('icon_path')->nullable();
            $table->unsignedSmallInteger('xp_reward')->default(10);
            $table->boolean('is_secret')->default(false);      // ẩn mô tả tới khi mở khóa
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedInteger('unlocked_count')->default(0);
            $table->timestamps();

            $table->unique(['game_id', 'key']);
        });

        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('achievement_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('game_session_id')->nullable()->constrained('game_sessions')->nullOnDelete();
            $table->timestamp('unlocked_at');

            $table->unique(['user_id', 'achievement_id']);
        });

        // Tổng hợp theo (người chơi, game): lịch sử chơi trên hồ sơ, điểm cao nhất,
        // dữ liệu tỉ lệ quay lại. Cập nhật mỗi khi một phiên kết thúc.
        Schema::create('user_game_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('plays_count')->default(0);
            $table->unsignedBigInteger('total_seconds')->default(0);
            $table->bigInteger('best_score')->nullable();
            $table->timestamp('first_played_at');
            $table->timestamp('last_played_at');

            $table->unique(['user_id', 'game_id']);
            $table->index(['user_id', 'last_played_at']);
            $table->index(['game_id', 'first_played_at']);
        });

        // Huy hiệu toàn site (khác thành tích của từng game)
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();               // ví dụ: level_10, played_10_games
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('icon_path')->nullable();
            $table->json('criteria')->nullable();              // {"type":"level","value":10}
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('user_badges', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->timestamp('awarded_at');
            $table->primary(['user_id', 'badge_id']);
        });

        // Sổ cái XP – kiểm toán và chống cộng trùng
        Schema::create('xp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount');
            $table->string('reason', 30);                      // play|achievement|daily_login|admin
            $table->nullableMorphs('source');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xp_transactions');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('user_game_stats');
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('game_saves');
        Schema::dropIfExists('scores');
        Schema::dropIfExists('game_sessions');
    }
};
