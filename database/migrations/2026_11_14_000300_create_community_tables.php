<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tương tác cộng đồng & vận hành: yêu thích, đánh giá, bình luận, báo lỗi,
 * liên hệ, nhật ký quản trị, thống kê theo ngày.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'game_id']);
            $table->index('game_id');
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('stars');              // 1..5
            $table->timestamps();
            $table->unique(['user_id', 'game_id']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->text('body');
            $table->string('status', 10)->default('pending');  // App\Enums\CommentStatus
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['game_id', 'status', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('game_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_version_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('guest_id')->nullable();
            $table->string('type', 20);                        // App\Enums\ReportType
            $table->text('message')->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->json('client_info')->nullable();           // kích thước màn hình, WebGL, lỗi JS gần nhất...
            $table->string('status', 10)->default('open');     // App\Enums\ReportStatus
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['game_id', 'status']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('email');
            $table->string('subject', 200);
            $table->text('message');
            $table->string('ip', 45)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);                      // game.version.activate, user.ban, score.remove...
            $table->nullableMorphs('subject');
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['action', 'created_at']);
        });

        // Thống kê tổng hợp mỗi đêm (job) – trang admin chỉ đọc bảng này, không quét game_sessions
        Schema::create('game_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('plays')->default(0);
            $table->unsignedInteger('unique_players')->default(0); // user + guest
            $table->unsignedInteger('new_players')->default(0);
            $table->unsignedInteger('returning_players')->default(0);
            $table->unsignedBigInteger('total_seconds')->default(0);
            $table->unsignedInteger('avg_seconds')->default(0);
            // Tỉ lệ quay lại của nhóm người chơi mới ngày `date` (điền sau 1 / 7 ngày)
            $table->decimal('retention_d1', 5, 2)->nullable();
            $table->decimal('retention_d7', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['game_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_daily_stats');
        Schema::dropIfExists('admin_logs');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('game_reports');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('favorites');
    }
};
