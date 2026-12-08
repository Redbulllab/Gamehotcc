@extends('layouts.admin')

@section('title', 'Cấu hình website')

@section('content')
    <h1 class="text-xl font-bold">Cấu hình website</h1>
    <nav aria-label="Nhóm cấu hình" class="mt-4 flex flex-wrap gap-2 text-sm">
        @foreach (['vi' => 'Tiếng Việt', 'en' => 'English', 'general' => 'Cấu hình chung'] as $key => $label)
            <a href="{{ route('admin.settings.edit', ['tab' => $key]) }}"
               @if ($tab === $key) aria-current="page" @endif
               class="rounded-md px-3 py-1.5 {{ $tab === $key ? 'bg-brand-500 font-semibold' : 'bg-ink-700 hover:bg-ink-800' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}" class="mt-5 space-y-5">
        @csrf
        @if ($tab !== 'general')
            <section class="space-y-4 rounded-xl bg-ink-800 p-5">
                <x-field :name="'title_'.$tab" label="Tiêu đề trang chủ" maxlength="250"
                         :value="$settings['title_'.$tab] ?? null"
                         :placeholder="__('website.title', ['name' => config('app.name')], $tab)" />
                <x-field :name="'description_'.$tab" label="Mô tả mặc định" type="textarea" maxlength="500"
                         :value="$settings['description_'.$tab] ?? null" :placeholder="__('website.description', [], $tab)" />
            </section>
            <section class="space-y-4 rounded-xl bg-ink-800 p-5">
                <div>
                    <h2 class="font-semibold">Đoạn giới thiệu cuối trang chủ</h2>
                    <p class="mt-1 text-sm text-slate-400"><code>:app</code> = tên website, <code>:count</code> = số game đang hiện. Xóa trắng rồi lưu để quay về nội dung mặc định.</p>
                </div>
                <x-field :name="'home_heading_'.$tab" label="Tiêu đề" maxlength="200"
                         :value="($settings['home_heading_'.$tab] ?? null) ?: __('website.home_heading', [], $tab)" />
                <x-field :name="'home_intro_'.$tab" label="Nội dung" type="textarea" maxlength="3000" class="min-h-32"
                         :value="($settings['home_intro_'.$tab] ?? null) ?: __('website.home_intro', [], $tab)" />
            </section>
        @else
            <section class="space-y-4 rounded-xl bg-ink-800 p-5">
                <h2 class="font-semibold">Hiển thị trên Google</h2>
                <input type="hidden" name="hide_from_search" value="0">
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="hide_from_search" value="1" class="mt-1"
                           @checked(old('hide_from_search', $settings['hide_from_search'] ?? false))>
                    Ẩn website khỏi Google và các công cụ tìm kiếm
                </label>
                <p class="text-sm text-slate-400">Áp dụng cho cả tiếng Việt và tiếng Anh. Google cập nhật kết quả sau khi thu thập lại từng trang.</p>
            </section>
            <section class="space-y-4 rounded-xl bg-ink-800 p-5">
                <h2 class="font-semibold">Hình ảnh</h2>
                <p class="text-sm text-slate-400">PNG, JPG hoặc WebP, tối đa 2 MB mỗi ảnh.</p>
                @foreach (['logo' => 'Logo', 'favicon' => 'Favicon', 'share_image' => 'Ảnh chia sẻ mặc định'] as $field => $label)
                    @php($saved = empty($settings[$field]) ? null : asset('storage/'.$settings[$field]))
                    <div class="space-y-2" x-data="{ preview: null, remove: false }">
                        <x-field :name="$field" :label="$label" type="file" accept="image/png,image/jpeg,image/webp"
                                 x-ref="upload" x-on:change="if (preview) URL.revokeObjectURL(preview); preview = $el.files[0] ? URL.createObjectURL($el.files[0]) : null; remove = false" />
                        <img alt="{{ $label }}" class="h-12 max-w-full object-contain"
                             x-cloak x-show="!remove && (preview || @js($saved))" :src="preview || @js($saved)">
                        @if ($saved)
                            <label class="text-sm"><input type="checkbox" name="remove_{{ $field }}" value="1" x-model="remove"
                                @change="if (remove) { $refs.upload.value = ''; if (preview) URL.revokeObjectURL(preview); preview = null }"> Xóa {{ $label }}</label>
                        @endif
                    </div>
                @endforeach
            </section>
            <section class="space-y-4 rounded-xl bg-ink-800 p-5">
                <h2 class="font-semibold">Mã nhúng</h2>
                <x-field name="header" label="Header · trước &lt;/head&gt;" type="textarea" class="font-mono" :value="$settings['header'] ?? null" />
                <x-field name="footer" label="Footer · trước &lt;/body&gt;" type="textarea" class="font-mono" :value="$settings['footer'] ?? null" />
            </section>
        @endif
        <button class="rounded-lg bg-brand-500 px-4 py-2 font-semibold hover:bg-brand-600">Lưu cấu hình</button>
    </form>
@endsection
