@extends('layouts.admin')
@section('title', 'Cấu hình website')
@section('content')
<h1 class="mb-4 text-2xl font-bold">Cấu hình website</h1>
<form method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @foreach (\App\Support\Localization::locales() as $locale)
        <fieldset class="space-y-3 rounded-xl bg-ink-800 p-4">
            <legend class="font-bold">SEO · {{ strtoupper($locale) }}</legend>
            @foreach (['title'=>'Tiêu đề trang chủ', 'description'=>'Mô tả mặc định'] as $field=>$label)
                @php($key = $field.'_'.$locale)
                <label class="block">{{ $label }}
                    <textarea class="mt-1 block w-full rounded-lg bg-ink-900 p-3" name="{{ $key }}" rows="{{ $field === 'title' ? 1 : 3 }}">{{ old($key, $settings[$key] ?? '') }}</textarea>
                </label>
            @endforeach
        </fieldset>
    @endforeach
    <fieldset class="space-y-4 rounded-xl bg-ink-800 p-4">
        <legend class="font-bold">Hình ảnh</legend>
        <p class="text-sm text-slate-400">PNG, JPG hoặc WebP, tối đa 2 MB mỗi ảnh. Nên dùng favicon vuông và ảnh chia sẻ ngang.</p>
        @foreach (['logo'=>'Logo', 'favicon'=>'Favicon', 'share_image'=>'Ảnh chia sẻ mặc định'] as $field=>$label)
            <label class="block">{{ $label }} <input class="block" type="file" name="{{ $field }}" accept="image/png,image/jpeg,image/webp"></label>
            @if (!empty($settings[$field]))
                <img class="h-12" src="{{ asset('storage/'.$settings[$field]) }}" alt="{{ $label }}">
                <label><input type="checkbox" name="remove_{{ $field }}" value="1"> Dùng lại ảnh mặc định</label>
            @endif
        @endforeach
    </fieldset>
    <fieldset class="space-y-3 rounded-xl bg-ink-800 p-4">
        <legend class="font-bold">Mã nhúng</legend>
        <p class="text-sm text-slate-400">Chỉ dán mã từ nguồn bạn tin cậy. Mã sẽ chạy trên các trang sử dụng giao diện website.</p>
        @foreach (['header'=>'Header · trước </head>', 'footer'=>'Footer · trước </body>'] as $field=>$label)
            <label class="block">{{ $label }}
                <textarea class="mt-1 block w-full rounded-lg bg-ink-900 p-3 font-mono" rows="5" name="{{ $field }}">{{ old($field, $settings[$field] ?? '') }}</textarea>
            </label>
        @endforeach
    </fieldset>
    <button class="rounded-lg bg-brand-500 px-4 py-2 font-bold">Lưu cấu hình</button>
</form>
@endsection
