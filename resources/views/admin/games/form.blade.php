@extends('layouts.admin')

@php
    $editing = $game->exists;
    $import ??= null; // có giá trị khi tạo từ ZIP có wg-game.json
    $t = fn ($field, $locale) => old("{$field}_{$locale}", $editing || $import ? $game->getTranslation($field, $locale, false) : '');
    $input = 'mt-1 w-full rounded-lg border border-white/10 bg-ink-900 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none';
    $label = 'text-sm font-medium text-slate-300';
@endphp

@section('title', $editing ? 'Sửa: '.$game->getTranslation('name', 'vi') : 'Thêm game')

@section('content')
    <a href="{{ route('admin.games.index') }}" class="text-sm text-slate-400 hover:text-white">← Danh sách game</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold">{{ $editing ? 'Sửa game: '.$game->getTranslation('name', 'vi') : 'Thêm game mới' }}</h1>
        @if ($editing)
            <div class="flex gap-2 text-sm">
                <a href="{{ route('admin.games.versions.index', $game->id) }}" class="rounded-md bg-brand-500 px-3 py-1.5 font-semibold hover:bg-brand-600">Phiên bản</a>
                <a href="{{ route('admin.games.achievements.index', $game->id) }}" class="rounded-md bg-ink-700 px-3 py-1.5">Thành tích ({{ $game->achievements->count() }})</a>
            </div>
        @endif
    </div>

    <form method="POST" enctype="multipart/form-data" x-data="{ tab: 'vi' }"
          action="{{ $editing ? route('admin.games.update', $game->id) : route('admin.games.store') }}" class="mt-5 space-y-5">
        @csrf
        @unless ($import)
            <section class="space-y-2 rounded-xl bg-ink-800 p-5">
                <x-field name="embed_url" label="Nhúng game từ nguồn ngoài" type="textarea" :value="$game->embed_url"
                         hint="Dán URL HTTPS hoặc mã iframe do nhà cung cấp cho phép nhúng. Để trống để dùng bản ZIP." />
                @if ($editing && $game->embed_url)
                    <a href="{{ lroute('games.show', $game) }}" class="text-sm text-brand-400">Xem thử game ↗</a>
                @endif
            </section>
        @endunless
        @if ($editing) @method('PUT') @endif

        @if ($import)
            <input type="hidden" name="import_token" value="{{ $import['token'] }}">
            <section class="space-y-4 rounded-xl border border-emerald-500/40 bg-emerald-500/5 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold">📦 Thông tin từ <code>wg-game.json</code></h2>
                    <span class="text-xs text-slate-400">{{ $import['file_name'] }}@if ($import['version']) · phiên bản {{ $import['version'] }}@endif</span>
                </div>
                <p class="text-sm text-slate-300">Các tab bên dưới đã được điền sẵn. Kiểm tra lại rồi bấm <strong>Tạo game</strong>: website tạo game, các mục được chọn ở đây, và dùng file ZIP này làm phiên bản đầu tiên (tự kích hoạt khi xử lý xong).</p>

                @if ($import['warnings'])
                    <ul class="list-inside list-disc rounded-lg bg-amber-500/10 px-4 py-2 text-sm text-amber-300">
                        @foreach ($import['warnings'] as $w)<li>{{ $w }}</li>@endforeach
                    </ul>
                @endif

                <div class="grid gap-4 lg:grid-cols-2">
                    <div class="rounded-lg bg-ink-900 p-3">
                        <label class="flex items-center gap-2 text-sm font-medium">
                            <input type="checkbox" name="import_achievements" value="1" @checked(old('import_achievements', true))>
                            Tạo {{ count($import['achievements']) }} thành tích
                        </label>
                        @if ($import['achievements'])
                            <ul class="mt-2 max-h-56 space-y-1 overflow-y-auto text-xs">
                                @foreach ($import['achievements'] as $a)
                                    <li class="flex gap-2">
                                        <code class="shrink-0 text-emerald-300">{{ $a['key'] }}</code>
                                        <span class="text-slate-200">{{ $a['name']['vi'] }}</span>
                                        <span class="truncate text-slate-500">{{ $a['description']['vi'] }}</span>
                                        <span class="ml-auto shrink-0 text-amber-300">+{{ $a['xp'] }} XP</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-1 text-xs text-slate-500">File không khai báo thành tích.</p>
                        @endif
                    </div>
                    <div class="space-y-3">
                        @if ($import['new_tags'])
                            <div class="rounded-lg bg-ink-900 p-3">
                                <div class="text-sm font-medium">Tag mới (chưa có trên website) – tick để tạo:</div>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($import['new_tags'] as $tag)
                                        <label class="flex items-center gap-1.5 rounded-full bg-ink-800 px-3 py-1 text-sm">
                                            <input type="checkbox" name="import_new_tags[]" value="{{ $tag['slug'] }}" @checked(in_array($tag['slug'], old('import_new_tags', array_column($import['new_tags'], 'slug'))))>
                                            {{ $tag['vi'] }} <span class="text-xs text-slate-500">({{ $tag['slug'] }})</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if ($import['preview_video_url'] ?? null)
                            <div class="flex flex-wrap items-center gap-3 rounded-lg bg-ink-900 p-3 text-sm">
                                <video src="{{ $import['preview_video_url'] }}" muted loop autoplay playsinline class="h-20 rounded-md ring-2 ring-emerald-500/60"></video>
                                <input type="hidden" name="import_preview_video" value="0">
                                <label class="flex items-center gap-2"><input type="checkbox" name="import_preview_video" value="1" @checked(old('import_preview_video', true))> 🎬 Dùng video xem trước trong ZIP (phát khi rê chuột vào game)</label>
                            </div>
                        @endif
                        @if ($import['thumbnail_url'] || $import['screenshot_urls'])
                            <div class="rounded-lg bg-ink-900 p-3">
                                <div class="flex flex-wrap items-end gap-2">
                                    @if ($import['thumbnail_url'])<img src="{{ $import['thumbnail_url'] }}" alt="Ảnh bìa" class="h-20 rounded-md ring-2 ring-emerald-500/60">@endif
                                    @foreach ($import['screenshot_urls'] as $url)<img src="{{ $url }}" alt="" class="h-14 rounded-md">@endforeach
                                </div>
                                <div class="mt-2 flex flex-wrap gap-4 text-sm">
                                    <input type="hidden" name="import_thumbnail" value="0">
                                    <input type="hidden" name="import_screenshots" value="0">
                                    @if ($import['thumbnail_url'])<label class="flex items-center gap-2"><input type="checkbox" name="import_thumbnail" value="1" @checked(old('import_thumbnail', true))> Dùng ảnh bìa trong ZIP</label>@endif
                                    @if ($import['screenshot_urls'])<label class="flex items-center gap-2"><input type="checkbox" name="import_screenshots" value="1" @checked(old('import_screenshots', true))> Dùng {{ count($import['screenshot_urls']) }} ảnh chụp</label>@endif
                                </div>
                            </div>
                        @endif
                        <label class="flex items-center gap-2 rounded-lg bg-ink-900 p-3 text-sm font-medium">
                            <input type="checkbox" name="publish_when_ready" value="1" @checked(old('publish_when_ready', true))>
                            🚀 Xuất bản ngay khi xử lý xong
                        </label>
                    </div>
                </div>
            </section>
        @endif

        <nav class="flex flex-wrap gap-1 rounded-lg bg-ink-800 p-1 text-sm">
            @foreach (['vi' => 'Nội dung (VI)', 'en' => 'Nội dung (EN)', 'meta' => 'Phân loại & hiển thị', 'score' => 'Điểm & chống gian lận', 'media' => 'Ảnh & video'] as $key => $text)
                <button type="button" x-on:click="tab = '{{ $key }}'" class="rounded-md px-3 py-1.5" :class="tab === '{{ $key }}' ? 'bg-brand-500 font-semibold' : 'text-slate-300 hover:text-white'">{{ $text }}</button>
            @endforeach
        </nav>

        {{-- Nội dung theo ngôn ngữ --}}
        @foreach (['vi' => 'Tiếng Việt', 'en' => 'English'] as $loc => $locName)
            <section x-show="tab === '{{ $loc }}'" @if ($loc !== 'vi') x-cloak @endif class="space-y-4 rounded-xl bg-ink-800 p-5">
                <div>
                    <label class="{{ $label }}">Tên game ({{ $locName }}) @if ($loc === 'vi')<span class="text-rose-400">*</span>@endif</label>
                    <input name="name_{{ $loc }}" value="{{ $t('name', $loc) }}" maxlength="120" @if ($loc === 'vi') required @endif class="{{ $input }}">
                    @if ($loc === 'en')<p class="mt-1 text-xs text-slate-500">Để trống sẽ dùng tên tiếng Việt.</p>@endif
                </div>
                @if ($loc === 'vi')
                    <div>
                        <label class="{{ $label }}">Slug (URL)</label>
                        <input name="slug" value="{{ old('slug', $game->slug) }}" maxlength="120" placeholder="tự tạo từ tên nếu để trống" class="{{ $input }}">
                        <p class="mt-1 text-xs text-slate-500">{{ url('/game') }}/<strong>slug</strong> — đổi slug sẽ làm hỏng link cũ đã chia sẻ.</p>
                    </div>
                @endif
                <div>
                    <label class="{{ $label }}">Mô tả</label>
                    <textarea name="description_{{ $loc }}" rows="4" class="{{ $input }}">{{ $t('description', $loc) }}</textarea>
                </div>
                <div>
                    <label class="{{ $label }}">Hướng dẫn chơi</label>
                    <textarea name="instructions_{{ $loc }}" rows="3" class="{{ $input }}">{{ $t('instructions', $loc) }}</textarea>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">Tiêu đề SEO <span class="text-xs text-slate-500">(≤ 70 ký tự, trống = "Tên – Chơi miễn phí")</span></label>
                        <input name="meta_title_{{ $loc }}" value="{{ $t('meta_title', $loc) }}" maxlength="70" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Mô tả SEO <span class="text-xs text-slate-500">(≤ 170 ký tự, trống = mô tả)</span></label>
                        <input name="meta_description_{{ $loc }}" value="{{ $t('meta_description', $loc) }}" maxlength="170" class="{{ $input }}">
                    </div>
                </div>
            </section>
        @endforeach

        {{-- Phân loại & hiển thị --}}
        <section x-show="tab === 'meta'" x-cloak class="space-y-5 rounded-xl bg-ink-800 p-5">
            <div>
                <div class="{{ $label }}">Danh mục <span class="text-rose-400">*</span> <span class="text-xs text-slate-500">(tick để chọn, ◉ = danh mục chính dùng cho breadcrumb & SEO)</span></div>
                <div class="mt-2 grid gap-2 sm:grid-cols-2 md:grid-cols-4">
                    @foreach ($categories as $category)
                        <div class="flex items-center gap-2 rounded-lg bg-ink-900 px-3 py-2 text-sm">
                            <input type="checkbox" name="categories[]" value="{{ $category->id }}" id="cat-{{ $category->id }}" @checked(in_array($category->id, $selectedCategories))>
                            <label for="cat-{{ $category->id }}" class="flex-1">{{ $category->icon }} {{ $category->getTranslation('name', 'vi') }}</label>
                            <input type="radio" name="primary_category" value="{{ $category->id }}" title="Danh mục chính" @checked($primaryCategory === $category->id)>
                        </div>
                    @endforeach
                </div>
            </div>
            <div>
                <div class="{{ $label }}">Tag</div>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($tags as $tag)
                        <label class="flex items-center gap-1.5 rounded-full bg-ink-900 px-3 py-1 text-sm">
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags))> {{ $tag->getTranslation('name', 'vi') }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-4">
                <div>
                    <label class="{{ $label }}">Trạng thái</label>
                    <select name="status" class="{{ $input }}" @unless ($editing) disabled @endunless>
                        @foreach (['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'] as $k => $v)
                            <option value="{{ $k }}" @selected(old('status', $game->status?->value) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    @unless ($editing)<input type="hidden" name="status" value="draft"><p class="mt-1 text-xs text-slate-500">Lưu nháp rồi xuất bản sau khi thêm nguồn iframe hoặc phiên bản ZIP.</p>@endunless
                </div>
                <div>
                    <label class="{{ $label }}">Hướng màn hình</label>
                    <select name="orientation" class="{{ $input }}">
                        @foreach (['landscape' => 'Ngang', 'portrait' => 'Dọc', 'any' => 'Cả hai'] as $k => $v)
                            <option value="{{ $k }}" @selected(old('orientation', $game->orientation?->value) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Tỉ lệ khung (rộng : cao)</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input type="number" name="aspect_width" min="1" max="32" value="{{ old('aspect_width', $game->aspect_width) }}" class="{{ $input }} mt-0!">
                        <span>:</span>
                        <input type="number" name="aspect_height" min="1" max="32" value="{{ old('aspect_height', $game->aspect_height) }}" class="{{ $input }} mt-0!">
                    </div>
                </div>
                <div class="space-y-2 pt-6 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_mobile_friendly" value="1" @checked(old('is_mobile_friendly', $game->is_mobile_friendly))> Chơi được trên điện thoại</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $game->is_featured))> ⭐ Nổi bật trên trang chủ</label>
                </div>
            </div>
        </section>

        {{-- Điểm & chống gian lận --}}
        <section x-show="tab === 'score'" x-cloak class="space-y-4 rounded-xl bg-ink-800 p-5">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="leaderboard_enabled" value="1" @checked(old('leaderboard_enabled', $game->leaderboard_enabled))> Có bảng xếp hạng</label>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Thứ tự điểm</label>
                    <select name="score_sort" class="{{ $input }}">
                        <option value="desc" @selected(old('score_sort', $game->score_sort?->value) === 'desc')>Cao là tốt (điểm số)</option>
                        <option value="asc" @selected(old('score_sort', $game->score_sort?->value) === 'asc')>Thấp là tốt (đua thời gian)</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Định dạng hiển thị</label>
                    <select name="score_format" class="{{ $input }}">
                        <option value="number" @selected(old('score_format', $game->score_format?->value) === 'number')>Số (1.234)</option>
                        <option value="time_ms" @selected(old('score_format', $game->score_format?->value) === 'time_ms')>Thời gian, game gửi mili giây (1:23.456)</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Thời gian chơi tối thiểu (giây)</label>
                    <input type="number" name="score_min_seconds" min="0" max="3600" value="{{ old('score_min_seconds', $game->score_min_seconds) }}" class="{{ $input }}">
                    <p class="mt-1 text-xs text-slate-500">Ván ngắn hơn không được ghi nhận. Game đua thời gian: thời gian hoàn thành không thể nhanh hơn mức này.</p>
                </div>
                <div>
                    <label class="{{ $label }}">Điểm tối đa tuyệt đối</label>
                    <input type="number" name="score_max" min="1" value="{{ old('score_max', $game->score_max) }}" placeholder="không giới hạn" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}">Tốc độ ghi điểm tối đa (điểm/giây)</label>
                    <input type="number" name="score_max_per_second" min="1" value="{{ old('score_max_per_second', $game->score_max_per_second) }}" placeholder="không giới hạn" class="{{ $input }}">
                    <p class="mt-1 text-xs text-slate-500">Điểm vượt <em>tốc độ × thời gian chơi thực × 1,2</em> sẽ bị đánh dấu nghi vấn. Đặt sát thực tế của game.</p>
                </div>
            </div>
        </section>

        {{-- Ảnh & video --}}
        <section x-show="tab === 'media'" x-cloak class="space-y-5 rounded-xl bg-ink-800 p-5">
            <div class="flex flex-wrap items-start gap-5">
                <x-game-thumb :game="$game->exists ? $game : new \App\Models\Game(['name' => ['vi' => '?']])" class="w-48 rounded-lg" />
                <div>
                    <label class="{{ $label }}">Thumbnail (tự cắt 4:3, 640×480 WebP)</label>
                    <input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" class="mt-1 block text-sm file:mr-3 file:rounded-md file:border-0 file:bg-ink-700 file:px-3 file:py-1.5 file:text-slate-100">
                </div>
            </div>
            <div>
                <label class="{{ $label }}">Thêm ảnh chụp màn hình (tối đa 10 ảnh/lần)</label>
                <input type="file" name="screenshots[]" multiple accept="image/jpeg,image/png,image/webp" class="mt-1 block text-sm file:mr-3 file:rounded-md file:border-0 file:bg-ink-700 file:px-3 file:py-1.5 file:text-slate-100">
            </div>
            <div class="flex flex-wrap items-start gap-5">
                @if ($game->previewVideoUrl())
                    <video src="{{ $game->previewVideoUrl() }}" muted loop autoplay playsinline class="w-48 rounded-lg bg-black"></video>
                @endif
                <div>
                    <label class="{{ $label }}">Video xem trước khi rê chuột (MP4/WebM, 3–5 giây, ≤ 3 MB)</label>
                    <input type="file" name="preview_video" accept="video/mp4,video/webm" class="mt-1 block text-sm file:mr-3 file:rounded-md file:border-0 file:bg-ink-700 file:px-3 file:py-1.5 file:text-slate-100">
                    <p class="mt-1 text-xs text-slate-500">Phát không tiếng, lặp lại khi rê chuột vào thẻ game (máy tính). Game tạo bằng game-template: quay bằng phím F8 khi <code>npm run dev</code>.</p>
                    @if ($game->previewVideoUrl())
                        <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_preview_video" value="1"> Xoá video xem trước</label>
                    @endif
                </div>
            </div>
            <div>
                <label class="{{ $label }}">Video giới thiệu (URL file MP4/WebM)</label>
                <input type="url" name="video_url" value="{{ old('video_url', $game->video_url) }}" placeholder="https://…" class="{{ $input }}">
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button class="rounded-lg bg-brand-500 px-6 py-2 font-semibold hover:bg-brand-600">{{ $editing ? 'Lưu thay đổi' : ($import ? 'Tạo game + phiên bản đầu tiên' : 'Tạo game') }}</button>
            <span class="text-xs text-slate-500">Lưu ý: lỗi ở tab đang ẩn sẽ hiện ở đầu trang.</span>
        </div>
    </form>

    {{-- Ảnh chụp màn hình hiện có (form xóa riêng, không lồng form) --}}
    @if ($editing && $game->screenshots->isNotEmpty())
        <section class="mt-6 rounded-xl bg-ink-800 p-5">
            <h2 class="font-semibold">Ảnh chụp màn hình ({{ $game->screenshots->count() }})</h2>
            <div class="mt-3 flex flex-wrap gap-3">
                @foreach ($game->screenshots as $shot)
                    <div class="relative">
                        <img src="{{ $shot->url() }}" alt="" class="h-28 rounded-lg" loading="lazy">
                        <form method="POST" action="{{ route('admin.screenshots.destroy', $shot) }}" class="absolute top-1 right-1" onsubmit="return confirm('Xóa ảnh này?')">
                            @csrf @method('DELETE')
                            <button class="grid size-7 place-items-center rounded-full bg-black/70 text-xs hover:bg-rose-600" aria-label="Xóa ảnh">✕</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($editing)
        <form method="POST" action="{{ route('admin.games.destroy', $game->id) }}" class="mt-8" onsubmit="return confirm('Xóa game này khỏi website? (xóa mềm, có thể khôi phục)')">
            @csrf @method('DELETE')
            <button class="text-sm text-rose-300 hover:underline">Xóa game</button>
        </form>
    @endif
@endsection
