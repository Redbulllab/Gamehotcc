<?php

namespace App\Services\Content;

use Illuminate\Support\Carbon;

/**
 * Một tài liệu nội dung (bài blog, nội dung danh mục, trang tĩnh) đã chuyển Markdown -> HTML.
 * HTML có thể chứa chỗ đặt hàng game <!--wg-games:a,b--> – hiển thị qua ContentRepository::expand().
 */
final class ContentDoc
{
    /**
     * @param  array<string,string>  $meta  front matter
     * @param  list<array{id:string,text:string}>  $toc  mục lục (các thẻ h2)
     * @param  list<array{q:string,a:string}>  $faq  câu hỏi thường gặp (a = HTML)
     */
    public function __construct(
        public readonly string $type,
        public readonly string $key,
        public readonly string $locale,
        public readonly array $meta,
        public readonly string $html,
        public readonly array $toc = [],
        public readonly array $faq = [],
        public readonly int $words = 0,
    ) {}

    public function get(string $name, ?string $default = null): ?string
    {
        $v = $this->meta[$name] ?? null;

        return $v === null || $v === '' ? $default : $v;
    }

    /** Giá trị dạng danh sách "a, b, c" @return list<string> */
    public function list(string $name): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) ($this->meta[$name] ?? '')))));
    }

    public function slug(): string
    {
        return $this->get('slug', $this->key);
    }

    public function title(): string
    {
        return $this->get('title', $this->key);
    }

    public function date(): ?Carbon
    {
        return ($d = $this->get('date')) ? Carbon::parse($d) : null;
    }

    public function updated(): ?Carbon
    {
        return ($d = $this->get('updated')) ? Carbon::parse($d) : $this->date();
    }

    public function readingMinutes(): int
    {
        return max(1, (int) round($this->words / 220));
    }

    public function isPublished(): bool
    {
        return $this->date() === null || $this->date()->lte(now());
    }

    public function url(): string
    {
        return lroute('blog.show', ['slug' => $this->slug()], $this->locale);
    }
}
