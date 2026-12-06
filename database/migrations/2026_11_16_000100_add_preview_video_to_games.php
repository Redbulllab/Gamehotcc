<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Video xem trước 3–5 giây (MP4/WebM, không tiếng) – phát khi rê chuột vào thẻ game */
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->string('preview_video_path')->nullable()->after('thumbnail_path');
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('preview_video_path');
        });
    }
};
