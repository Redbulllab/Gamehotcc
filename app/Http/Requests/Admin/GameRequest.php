<?php

namespace App\Http\Requests\Admin;

use App\Enums\GameStatus;
use App\Enums\Orientation;
use App\Enums\ScoreFormat;
use App\Enums\ScoreSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $embed = $this->input('embed_url');
        if (is_string($embed) && strlen($embed) <= 16384 && preg_match('/^\s*<iframe\b/i', $embed)) {
            $html = new \DOMDocument();
            if ($html->loadHTML($embed, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                $frame = $html->getElementsByTagName('iframe')->item(0);
                if ($frame && $frame->hasAttribute('src') && ! $frame->hasAttribute('srcdoc') && trim($frame->getAttribute('src')) !== '') {
                    $this->merge(['embed_url' => trim($frame->getAttribute('src'))]);
                }
            }
        }

        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('name_vi')),
            'is_mobile_friendly' => $this->boolean('is_mobile_friendly'),
            'is_featured' => $this->boolean('is_featured'),
            'leaderboard_enabled' => ! $this->filled('embed_url') && $this->boolean('leaderboard_enabled'),
        ]);
    }

    public function rules(): array
    {
        $gameId = $this->route('game')?->id;
        $text = ['nullable', 'string', 'max:5000'];

        return [
            'name_vi' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('games', 'slug')->ignore($gameId)],
            'description_vi' => $text, 'description_en' => $text,
            'instructions_vi' => $text, 'instructions_en' => $text,
            'meta_title_vi' => ['nullable', 'string', 'max:70'], 'meta_title_en' => ['nullable', 'string', 'max:70'],
            'meta_description_vi' => ['nullable', 'string', 'max:170'], 'meta_description_en' => ['nullable', 'string', 'max:170'],

            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'primary_category' => ['required', 'integer', 'in:'.implode(',', (array) $this->input('categories', []))],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],

            'status' => ['required', Rule::enum(GameStatus::class)],
            'is_featured' => ['boolean'],
            'is_mobile_friendly' => ['boolean'],
            'orientation' => ['required', Rule::enum(Orientation::class)],
            'aspect_width' => ['required', 'integer', 'between:1,32'],
            'aspect_height' => ['required', 'integer', 'between:1,32'],
            'embed_url' => ['nullable', 'string', 'max:4096', 'url:https', Rule::prohibitedIf($this->filled('import_token'))],
            'video_url' => ['nullable', 'url', 'max:255'],

            'leaderboard_enabled' => ['boolean'],
            'score_sort' => ['required', Rule::enum(ScoreSort::class)],
            'score_format' => ['required', Rule::enum(ScoreFormat::class)],
            'score_max' => ['nullable', 'integer', 'min:1'],
            'score_max_per_second' => ['nullable', 'integer', 'min:1'],
            'score_min_seconds' => ['required', 'integer', 'between:0,3600'],

            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'screenshots' => ['nullable', 'array', 'max:10'],
            'screenshots.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            // Video xem trước khi rê chuột (3–5 giây, không tiếng)
            'preview_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:3072'],
            'remove_preview_video' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name_vi' => 'tên (tiếng Việt)',
            'slug' => 'slug',
            'categories' => 'danh mục',
            'primary_category' => 'danh mục chính',
            'thumbnail' => 'ảnh thumbnail',
            'screenshots.*' => 'ảnh chụp màn hình',
            'preview_video' => 'video xem trước',
        ];
    }

    /** Dữ liệu cột của bảng games (đã gom bản dịch) */
    public function gameAttributes(): array
    {
        $tr = fn (string $field) => array_filter([
            'vi' => $this->input("{$field}_vi"),
            'en' => $this->input("{$field}_en"),
        ], fn ($v) => filled($v));

        return [
            'slug' => $this->input('slug'),
            'name' => $tr('name'),
            'description' => $tr('description') ?: null,
            'instructions' => $tr('instructions') ?: null,
            'meta_title' => $tr('meta_title') ?: null,
            'meta_description' => $tr('meta_description') ?: null,
            'is_featured' => $this->boolean('is_featured'),
            'is_mobile_friendly' => $this->boolean('is_mobile_friendly'),
            'orientation' => $this->input('orientation'),
            'aspect_width' => (int) $this->input('aspect_width'),
            'aspect_height' => (int) $this->input('aspect_height'),
            ...$this->only('embed_url'),
            'video_url' => $this->input('video_url'),
            'leaderboard_enabled' => $this->boolean('leaderboard_enabled'),
            'score_sort' => $this->input('score_sort'),
            'score_format' => $this->input('score_format'),
            'score_max' => $this->input('score_max'),
            'score_max_per_second' => $this->input('score_max_per_second'),
            'score_min_seconds' => (int) $this->input('score_min_seconds'),
        ];
    }
}
