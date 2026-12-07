<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Bỏ tính năng thành tích: xóa bảng và huy hiệu "collector" (tiêu chí số thành tích). Không khôi phục được dữ liệu. */
return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievements');
        DB::table('badges')->where('key', 'collector')->delete();
        cache()->forget('badges:all');
    }

    public function down(): void {}
};
