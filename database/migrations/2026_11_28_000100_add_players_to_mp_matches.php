<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Trận online 3–4 người: player1/player2 vẫn là 2 người đầu, đủ danh sách nằm ở players (id user theo thứ tự slot) */
    public function up(): void
    {
        Schema::table('mp_matches', function (Blueprint $table) {
            $table->unsignedTinyInteger('player_count')->default(2)->after('mode');
            $table->json('players')->nullable()->after('player2_id');
        });
    }

    public function down(): void
    {
        Schema::table('mp_matches', function (Blueprint $table) {
            $table->dropColumn(['player_count', 'players']);
        });
    }
};
