<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryArticle;
use App\Models\Page;
use App\Services\Content\ContentRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Nội dung ban đầu từ database/content/{categories,pages}/<key>.<locale>.md (bản gốc trước khi chuyển sang quản trị).
 * Chỉ tạo khi chưa có => chạy lại không ghi đè nội dung đã sửa ở quản trị.
 */
class ContentSeeder extends Seeder
{
    /** Ngày cập nhật của chính sách / điều khoản bản gốc */
    private const LEGAL_UPDATED = '2026-11-14';

    public function run(): void
    {
        $this->categories();
        $this->pages();
    }

    public function categories(): void
    {
        foreach ($this->read('categories') as $slug => $locales) {
            // Danh mục chưa tạo (ví dụ board, shooting, strategy) thì bỏ qua; tạo xong chạy lại:
            // php artisan db:seed --class=ContentSeeder --force
            $category = Category::firstWhere('slug', $slug);
            if (! $category || CategoryArticle::where('category_id', $category->id)->exists()) {
                continue;
            }
            $article = new CategoryArticle(['category_id' => $category->id]);
            foreach ($locales as $locale => [$meta, $body]) {
                [$main, $faq] = array_pad(preg_split('/^<!--\s*faq\s*-->\s*$/mi', $body, 2), 2, '');
                $article->setTranslation('body', $locale, trim($main))->setTranslation('faq', $locale, trim($faq));
                // Đoạn intro là mô tả đang hiện dưới tiêu đề danh mục
                if (filled($meta['intro'] ?? null)) {
                    $category->setTranslation('description', $locale, $meta['intro']);
                }
            }
            $article->save();
            $category->save();
        }
    }

    public function pages(): void
    {
        $legal = config('worldgame.legal');
        $replace = [':app' => config('app.name'), ':owner' => $legal['owner'], ':email' => $legal['email'], ':address' => $legal['address']];

        foreach ($this->read('pages') as $key => $locales) {
            if (Page::where('key', $key)->exists()) {
                continue;
            }
            $page = new Page(['key' => $key]);
            foreach ($locales as $locale => [$meta, $body]) {
                foreach (['title', 'description', 'lead'] as $field) {
                    if (filled($meta[$field] ?? null)) {
                        $page->setTranslation($field, $locale, strtr($meta[$field], $replace));
                    }
                }
                if (filled($body = trim($body))) {
                    $page->setTranslation('body', $locale, strtr($body, $replace));
                }
            }
            if (in_array($key, ['privacy', 'terms'], true)) {
                $page->created_at = $page->updated_at = Carbon::parse(self::LEGAL_UPDATED);
                $page->timestamps = false;
            }
            $page->save();
        }
    }

    /** @return array<string, array<string, array{0: array<string,string>, 1: string}>> key => locale => [meta, body] */
    private function read(string $type): array
    {
        $out = [];
        foreach (glob(database_path("content/{$type}/*.md")) ?: [] as $file) {
            if (preg_match('/^(.+)\.([a-z]{2})\.md$/', basename($file), $n)) {
                $out[$n[1]][$n[2]] = ContentRepository::splitFrontMatter((string) file_get_contents($file));
            }
        }

        return $out;
    }
}
