<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Danh mục game: categories, tags, games, game_versions, screenshots.
 *
 * Các cột dịch (name, description, instructions...) là JSON dạng
 * {"vi": "...", "en": "..."} – xử lý bằng spatie/laravel-translatable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('icon', 50)->nullable();          // tên icon hoặc emoji
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->json('name');
            $table->timestamps();
        });

        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->json('instructions')->nullable();
            $table->json('meta_title')->nullable();            // SEO tùy chỉnh (nếu trống dùng name)
            $table->json('meta_description')->nullable();

            $table->string('thumbnail_path')->nullable();      // disk public
            $table->string('video_url')->nullable();           // YouTube/MP4 giới thiệu

            // Hiển thị & thiết bị
            $table->boolean('is_mobile_friendly')->default(true);
            $table->string('orientation', 20)->default('landscape'); // App\Enums\Orientation
            $table->unsignedSmallInteger('aspect_width')->default(16);
            $table->unsignedSmallInteger('aspect_height')->default(9);

            // Trạng thái xuất bản
            $table->string('status', 20)->default('draft');    // App\Enums\GameStatus
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            // Phiên bản đang chạy – FK thêm ở dưới (vòng tham chiếu với game_versions)
            $table->unsignedBigInteger('current_version_id')->nullable();

            // Bảng xếp hạng & chống gian lận
            $table->boolean('leaderboard_enabled')->default(true);
            $table->string('score_sort', 4)->default('desc');           // App\Enums\ScoreSort
            $table->string('score_format', 10)->default('number');     // App\Enums\ScoreFormat
            $table->unsignedBigInteger('score_max')->nullable();         // điểm tối đa tuyệt đối
            $table->unsignedInteger('score_max_per_second')->nullable(); // tốc độ ghi điểm tối đa
            $table->unsignedSmallInteger('score_min_seconds')->default(0); // thời gian chơi tối thiểu trước khi nộp điểm

            // Bộ đếm phi chuẩn hóa (cập nhật qua job/observer)
            $table->unsignedBigInteger('plays_count')->default(0);
            $table->unsignedInteger('favorites_count')->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('rating_sum')->default(0);
            $table->unsignedInteger('comments_count')->default(0);

            // Văn bản phẳng (tên vi+en, tag) phục vụ FULLTEXT search
            $table->text('search_text')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['status', 'is_featured']);
            $table->index(['status', 'plays_count']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE games ADD FULLTEXT games_search_fulltext (search_text)');
        }

        Schema::create('game_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');        // tự tăng theo game: 1, 2, 3...
            $table->string('label', 50)->nullable();          // nhãn tự đặt, ví dụ "1.2.0"
            $table->text('changelog')->nullable();

            $table->string('status', 20)->default('processing'); // App\Enums\VersionStatus
            $table->text('error_message')->nullable();

            $table->string('disk', 30);                       // disk lưu tại thời điểm upload
            $table->string('path');                           // thư mục trên disk: {game_id}/{hash}
            $table->string('entry_file')->default('index.html');
            $table->unsignedInteger('file_count')->default(0);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->char('zip_sha256', 64)->nullable();       // phát hiện upload trùng

            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();    // lần gần nhất được đặt làm bản hiện hành
            $table->timestamps();

            $table->unique(['game_id', 'version_number']);
        });

        Schema::table('games', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('game_versions')->nullOnDelete();
        });

        Schema::create('game_screenshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('category_game', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);    // danh mục chính (breadcrumb, Schema.org)
            $table->primary(['category_id', 'game_id']);
            $table->index('game_id');
        });

        Schema::create('game_tag', function (Blueprint $table) {
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['game_id', 'tag_id']);
            $table->index('tag_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_tag');
        Schema::dropIfExists('category_game');
        Schema::dropIfExists('game_screenshots');
        Schema::table('games', fn (Blueprint $t) => $t->dropForeign(['current_version_id']));
        Schema::dropIfExists('game_versions');
        Schema::dropIfExists('games');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
    }
};
