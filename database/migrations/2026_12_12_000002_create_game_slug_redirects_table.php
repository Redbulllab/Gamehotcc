<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Slug cũ của game => game hiện tại (chuyển hướng 301 khi đổi slug) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_slug', 191)->unique();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_slug_redirects');
    }
};
