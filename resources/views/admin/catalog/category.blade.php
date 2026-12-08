{{-- Một danh mục (sửa) hoặc ô thêm mới ($category = null). Dòng tóm tắt bấm để mở form. --}}
@php
    $form = $category ? 'category-'.$category->id : 'category-new';
    $failed = old('_form') === $form;
    $value = fn (string $field, $saved = null) => $failed ? old($field) : $saved;
    $text = fn (string $attr, string $locale) => $value($attr.'_'.$locale, $category?->getTranslation($attr, $locale, false));
    $article = fn (string $attr, string $locale) => $value($attr.'_'.$locale, $category?->article?->getTranslation($attr, $locale, false));
@endphp

<details @if ($failed) open @endif
         class="group rounded-xl border bg-ink-800 shadow-sm {{ $failed ? 'border-rose-500/50' : ($category ? 'border-white/10' : 'border-dashed border-white/20') }}">
    <summary class="flex cursor-pointer list-none items-center gap-4 rounded-xl px-4 py-3 hover:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
        @if ($category)
            <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-ink-900 text-2xl ring-1 ring-white/10" aria-hidden="true"><x-category-icon :category="$category" /></span>
            <span class="min-w-0 flex-1">
                <span class="block truncate font-semibold">{{ $category->getTranslation('name', 'vi', false) }}</span>
                <span class="block truncate text-xs text-slate-400">
                    {{ $category->getTranslation('name', 'en', false) ?: 'Chưa có tên tiếng Anh' }} · /{{ $category->slug }}
                </span>
            </span>
            <span class="hidden text-sm text-slate-400 tabular-nums sm:block">{{ $category->games_count }} game</span>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $category->is_active ? 'bg-emerald-500/15 text-emerald-300' : 'bg-white/5 text-slate-400' }}">
                {{ $category->is_active ? 'Đang hiện' : 'Đang ẩn' }}
            </span>
        @else
            <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-ink-900 text-2xl text-slate-400 ring-1 ring-white/10" aria-hidden="true">+</span>
            <span class="flex-1 font-semibold">Thêm danh mục</span>
        @endif
        <svg class="size-4 shrink-0 text-slate-500 transition group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4z"/></svg>
    </summary>

    <form method="POST" enctype="multipart/form-data" class="border-t border-white/10 p-4 sm:p-5"
          action="{{ $category ? route('admin.categories.update', $category->id) : route('admin.categories.store') }}"
          x-data="{ saved: @js($category?->iconUrl()), preview: null, remove: false, emoji: @js($value('icon', $category?->icon)) }">
        @csrf
        @if ($category) @method('PUT') @endif
        <input type="hidden" name="_form" value="{{ $form }}">

        <div class="grid gap-4 lg:grid-cols-[10rem_minmax(0,1fr)_minmax(0,1fr)]">
            {{-- Icon: ảnh tải lên, không có ảnh thì dùng emoji --}}
            <div class="space-y-2">
                <span class="wg-label">Icon</span>
                <label class="grid aspect-square w-28 cursor-pointer place-items-center rounded-xl border border-dashed border-white/15 bg-ink-900 transition hover:border-brand-400/60 lg:w-full">
                    <img x-cloak x-show="preview || (saved && !remove)" :src="preview || saved" alt="" class="size-16 object-contain">
                    <span x-show="!preview && (!saved || remove)" class="text-center">
                        <span class="block text-4xl leading-none" x-text="emoji"></span>
                        <span class="mt-1 block text-xs text-slate-400" x-show="!emoji">Chọn ảnh</span>
                    </span>
                    <input type="file" name="icon_file" accept=".svg,.png,.jpg,.jpeg,image/svg+xml,image/png,image/jpeg" class="sr-only"
                           x-ref="file" @change="if (preview) URL.revokeObjectURL(preview); preview = $el.files[0] ? URL.createObjectURL($el.files[0]) : null; remove = false">
                </label>
                <p class="text-xs text-slate-500">SVG, PNG, JPG · tối đa 1 MB · nên dùng ảnh vuông</p>
                @if ($category?->icon_path)
                    <label class="flex items-center gap-2 text-xs text-slate-300">
                        <input type="checkbox" name="remove_icon" value="1" x-model="remove"
                               @change="if (remove) { $refs.file.value = ''; if (preview) URL.revokeObjectURL(preview); preview = null }">
                        Bỏ ảnh, dùng emoji
                    </label>
                @endif
                <label class="block w-28 lg:w-full">
                    <span class="wg-label">Emoji dự phòng</span>
                    <input name="icon" x-model="emoji" maxlength="20" placeholder="🎮" class="wg-input">
                </label>
            </div>

            {{-- Nội dung theo ngôn ngữ, hai cột cạnh nhau để đối chiếu bản dịch --}}
            @foreach (['vi', 'en'] as $locale)
                <x-admin.locale-panel :locale="$locale" :optional="$locale === 'en'">
                    <label class="block">
                        <span class="wg-label">Tên @if ($locale === 'vi')<span class="text-rose-400">*</span>@endif</span>
                        <input name="name_{{ $locale }}" value="{{ $text('name', $locale) }}" maxlength="60" @required($locale === 'vi')
                               placeholder="{{ $locale === 'vi' ? 'Ví dụ: Hành động' : 'e.g. Action' }}" class="wg-input">
                    </label>
                    <label class="block">
                        <span class="wg-label">Mô tả ngắn <span class="text-slate-500">· hiện dưới tên danh mục, dùng làm mô tả SEO · tối đa 300 ký tự</span></span>
                        <textarea name="description_{{ $locale }}" rows="3" maxlength="300" class="wg-input resize-y">{{ $text('description', $locale) }}</textarea>
                    </label>
                    <label class="block">
                        <span class="wg-label">Bài giới thiệu <span class="text-slate-500">· Markdown, hiện cuối trang danh mục</span></span>
                        <textarea name="body_{{ $locale }}" rows="10" maxlength="50000" class="wg-input resize-y font-mono text-xs leading-relaxed">{{ $article('body', $locale) }}</textarea>
                    </label>
                    <label class="block">
                        <span class="wg-label">Câu hỏi thường gặp <span class="text-slate-500">· mỗi câu hỏi bắt đầu bằng ###</span></span>
                        <textarea name="faq_{{ $locale }}" rows="6" maxlength="20000" placeholder="### Câu hỏi?&#10;Câu trả lời." class="wg-input resize-y font-mono text-xs leading-relaxed">{{ $article('faq', $locale) }}</textarea>
                    </label>
                </x-admin.locale-panel>
            @endforeach
        </div>
        @include('admin.partials.markdown-help')

        <div class="mt-4 flex flex-wrap items-end gap-4 border-t border-white/10 pt-4">
            <label class="block w-full sm:w-60">
                <span class="wg-label">Slug (đường dẫn)</span>
                <input name="slug" value="{{ $value('slug', $category?->slug) }}" maxlength="80" placeholder="Tự tạo từ tên tiếng Việt" class="wg-input">
            </label>
            <label class="block w-24">
                <span class="wg-label">Thứ tự</span>
                <input type="number" name="sort_order" min="0" max="999" value="{{ $value('sort_order', $category?->sort_order ?? 0) }}" class="wg-input">
            </label>
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 pb-2.5 text-sm">
                <input type="checkbox" name="is_active" value="1" class="size-4" @checked((bool) $value('is_active', $category?->is_active ?? true))>
                Hiện trên website
            </label>
            <div class="ml-auto flex flex-wrap items-center gap-3">
                @if ($category && $category->games_count === 0)
                    <button form="delete-{{ $form }}" onclick="return confirm('Xóa danh mục {{ $category->slug }}?')"
                            class="rounded-lg px-3 py-2 text-sm text-rose-300 hover:bg-rose-500/10">Xóa danh mục</button>
                @elseif ($category)
                    <span class="text-xs text-slate-500">Gỡ khỏi {{ $category->games_count }} game để có thể xóa</span>
                @endif
                <button class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold hover:bg-brand-600">{{ $category ? 'Lưu thay đổi' : 'Thêm danh mục' }}</button>
            </div>
        </div>
    </form>
</details>
@if ($category && $category->games_count === 0)
    <form id="delete-{{ $form }}" method="POST" action="{{ route('admin.categories.destroy', $category->id) }}" class="hidden">@csrf @method('DELETE')</form>
@endif
