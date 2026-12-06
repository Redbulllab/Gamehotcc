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
        @else
            <section class="space-y-4 rounded-xl bg-ink-800 p-5">
                <h2 class="font-semibold">Hình ảnh</h2>
                <p class="text-sm text-slate-400">PNG, JPG hoặc WebP, tối đa 2 MB mỗi ảnh.</p>
                @foreach (['logo' => 'Logo', 'favicon' => 'Favicon', 'share_image' => 'Ảnh chia sẻ mặc định'] as $field => $label)
                    <x-field :name="$field" :label="$label" type="file" accept="image/png,image/jpeg,image/webp" />
                    @if (!empty($settings[$field]))
                        <img class="h-12" src="{{ asset('storage/'.$settings[$field]) }}" alt="{{ $label }}">
                        <label class="text-sm"><input type="checkbox" name="remove_{{ $field }}" value="1"> Dùng lại ảnh mặc định</label>
                    @endif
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
