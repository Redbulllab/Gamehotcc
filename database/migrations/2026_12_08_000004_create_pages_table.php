<?php

use Database\Seeders\ContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trang nội dung ở chân trang (giới thiệu, liên hệ, chính sách, điều khoản): sửa ở quản trị thay vì trong code */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('title')->nullable();
            $table->json('description')->nullable();   // mô tả SEO
            $table->json('lead')->nullable();          // câu dẫn dưới tiêu đề
            $table->json('body')->nullable();          // Markdown
            $table->timestamps();
        });

        (new ContentSeeder)->pages();
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
