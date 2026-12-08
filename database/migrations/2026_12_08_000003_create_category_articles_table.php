<?php

use App\Models\Category;
use Database\Seeders\ContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bài giới thiệu + FAQ của trang danh mục: trước đây là file Markdown trong code, nay sửa ở quản trị.
 * Bảng riêng để danh sách game (nạp danh mục rất thường xuyên) không phải đọc kèm bài viết dài.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('body')->nullable();   // Markdown theo ngôn ngữ
            $table->json('faq')->nullable();    // "### Câu hỏi" + câu trả lời, theo ngôn ngữ
            $table->timestamps();
        });

        // Website đang chạy: chuyển nội dung cũ sang DB (cài mới: CatalogSeeder làm việc này sau khi tạo danh mục)
        if (Category::exists()) {
            (new ContentSeeder)->categories();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('category_articles');
    }
};
