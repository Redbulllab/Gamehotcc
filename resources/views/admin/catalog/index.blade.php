@extends('layouts.admin')

@section('title', 'Danh mục & tag')

@php $input = 'w-full rounded-md border border-white/10 bg-ink-900 px-2 py-1.5 text-sm mt-0.5'; @endphp

@section('content')
    <h1 class="text-xl font-bold">Danh mục ({{ $categories->count() }})</h1>
    <div class="mt-4 space-y-2">
        @foreach ($categories->push(null) as $c)
            <form method="POST" action="{{ $c ? route('admin.categories.update', $c->id) : route('admin.categories.store') }}"
                  class="flex flex-wrap items-end gap-2 rounded-xl p-3 {{ $c ? 'bg-ink-800' : 'border border-dashed border-white/15' }}">
                @csrf @if ($c) @method('PUT') @endif
                <label class="w-16 text-xs text-slate-400">Icon<input name="icon" value="{{ $c?->icon }}" class="{{ $input }}" maxlength="20"></label>
                <label class="w-40 text-xs text-slate-400">Tên (VI)<input name="name_vi" value="{{ $c?->getTranslation('name', 'vi', false) }}" required class="{{ $input }}"></label>
                <label class="w-40 text-xs text-slate-400">Tên (EN)<input name="name_en" value="{{ $c?->getTranslation('name', 'en', false) }}" class="{{ $input }}"></label>
                <label class="w-36 text-xs text-slate-400">Slug<input name="slug" value="{{ $c?->slug }}" placeholder="tự tạo" class="{{ $input }}"></label>
                <label class="min-w-48 flex-1 text-xs text-slate-400">Mô tả (VI)<input name="description_vi" value="{{ $c?->getTranslation('description', 'vi', false) }}" class="{{ $input }}"></label>
                <label class="min-w-48 flex-1 text-xs text-slate-400">Mô tả (EN)<input name="description_en" value="{{ $c?->getTranslation('description', 'en', false) }}" class="{{ $input }}"></label>
                <label class="w-16 text-xs text-slate-400">Thứ tự<input type="number" name="sort_order" value="{{ $c?->sort_order ?? 0 }}" class="{{ $input }}"></label>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-1 pb-2 text-xs"><input type="checkbox" name="is_active" value="1" @checked($c?->is_active ?? true)> Hiện</label>
                <button class="rounded-md px-3 py-1.5 text-sm font-semibold {{ $c ? 'bg-brand-500 hover:bg-brand-600' : 'bg-emerald-600 hover:bg-emerald-500' }}">{{ $c ? 'Lưu' : '+ Thêm' }}</button>
                @if ($c)<span class="pb-2 text-xs text-slate-500">{{ $c->games_count }} game</span>@endif
            </form>
            @if ($c && $c->games_count === 0)
                <form method="POST" action="{{ route('admin.categories.destroy', $c->id) }}" class="-mt-1 text-right" onsubmit="return confirm('Xóa danh mục?')">
                    @csrf @method('DELETE')<button class="text-xs text-rose-300 hover:underline">Xóa {{ $c->slug }}</button>
                </form>
            @endif
        @endforeach
    </div>

    <h1 class="mt-10 text-xl font-bold">Tag ({{ $tags->count() }})</h1>
    <div class="mt-4 grid gap-2 lg:grid-cols-2">
        @foreach ($tags->push(null) as $tg)
            <form method="POST" action="{{ $tg ? route('admin.tags.update', $tg->id) : route('admin.tags.store') }}"
                  class="flex flex-wrap items-end gap-2 rounded-xl p-3 {{ $tg ? 'bg-ink-800' : 'border border-dashed border-white/15' }}">
                @csrf @if ($tg) @method('PUT') @endif
                <label class="w-36 text-xs text-slate-400">Tên (VI)<input name="name_vi" value="{{ $tg?->getTranslation('name', 'vi', false) }}" required class="{{ $input }}"></label>
                <label class="w-36 text-xs text-slate-400">Tên (EN)<input name="name_en" value="{{ $tg?->getTranslation('name', 'en', false) }}" class="{{ $input }}"></label>
                <label class="w-32 text-xs text-slate-400">Slug<input name="slug" value="{{ $tg?->slug }}" placeholder="tự tạo" class="{{ $input }}"></label>
                <button class="rounded-md px-3 py-1.5 text-sm font-semibold {{ $tg ? 'bg-brand-500 hover:bg-brand-600' : 'bg-emerald-600 hover:bg-emerald-500' }}">{{ $tg ? 'Lưu' : '+ Thêm' }}</button>
                @if ($tg)<span class="pb-2 text-xs text-slate-500">{{ $tg->games_count }} game</span>@endif
            </form>
        @endforeach
    </div>
    <p class="mt-2 text-xs text-slate-500">Xóa tag: dùng khi tag không còn game nào (gỡ tag khỏi game trong form sửa game).</p>
    @foreach ($tags->filter(fn ($t) => $t && $t->games_count === 0) as $tg)
        <form method="POST" action="{{ route('admin.tags.destroy', $tg->id) }}" class="mt-1 inline" onsubmit="return confirm('Xóa tag?')">
            @csrf @method('DELETE')<button class="text-xs text-rose-300 hover:underline">Xóa #{{ $tg->slug }}</button>
        </form>
    @endforeach
@endsection
