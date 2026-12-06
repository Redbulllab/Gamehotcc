<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Trận online 1v1 – server realtime gửi kết quả về (dùng cho thống kê, sau này xếp hạng ELO) */
    public function up(): void
    {
        Schema::create('mp_matches', function (Blueprint $table) {
            $table->id();
            $table->uuid('room_id')->unique(); // id phòng ở server realtime => gửi lại không tạo trùng
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 10); // quick | private
            $table->foreignId('player1_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('player2_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            // win | surrender | left | draw | desync | unconfirmed | abandoned | not_ready | timeout
            $table->string('reason', 16);
            $table->unsignedInteger('turns')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['game_id', 'ended_at']);
            $table->index(['player1_id', 'ended_at']);
            $table->index(['player2_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mp_matches');
    }
};
