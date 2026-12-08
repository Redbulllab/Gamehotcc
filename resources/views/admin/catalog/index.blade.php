@extends('layouts.admin')

@section('title', 'Danh mục & tag')

@php
    $input = 'w-full rounded-lg border border-white/10 bg-ink-900 px-3 py-2 text-sm placeholder:text-slate-600 focus:border-brand-400 focus:outline-none';
    $label = 'mb-1 block text-xs font-medium text-slate-400';
@endphp

@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Danh mục & tag</h1>
    <p class="mt-1 text-sm text-slate-400">Tên và mô tả hiện trên website theo ngôn ngữ người xem. Bấm vào một dòng để sửa.</p>

    <section class="mt-6" aria-labelledby="categories-title">
        <h2 id="categories-title" class="text-lg font-semibold">Danh mục <span class="text-slate-500 tabular-nums">{{ $categories->count() }}</span></h2>
        <div class="mt-3 space-y-2">
            @foreach ($categories->push(null) as $category)
                @include('admin.catalog.category')
            @endforeach
        </div>
    </section>

    <section class="mt-10" aria-labelledby="tags-title">
        <h2 id="tags-title" class="text-lg font-semibold">Tag <span class="text-slate-500 tabular-nums">{{ $tags->count() }}</span></h2>
        <p class="mt-1 text-sm text-slate-400">Chỉ xóa được tag không còn game nào (gỡ tag trong form sửa game).</p>

        <div class="mt-3 overflow-hidden rounded-xl border border-white/10 bg-ink-800 shadow-sm">
            <div class="hidden grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,12rem)_4rem_11rem] gap-3 border-b border-white/10 px-4 py-2 text-xs font-medium text-slate-400 md:grid">
                <span>Tên tiếng Việt <span class="text-rose-400">*</span></span><span>Tên tiếng Anh</span><span>Slug</span><span>Game</span><span></span>
            </div>
            @foreach ($tags->prepend(null) as $tag)
                @php
                    $form = $tag ? 'tag-'.$tag->id : 'tag-new';
                    $failed = old('_form') === $form;
                    $value = fn (string $field, $saved) => $failed ? old($field) : $saved;
                @endphp
                <form method="POST" action="{{ $tag ? route('admin.tags.update', $tag->id) : route('admin.tags.store') }}"
                      class="grid items-center gap-3 border-b border-white/5 px-4 py-3 last:border-0 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,12rem)_4rem_11rem] {{ $failed ? 'bg-rose-500/10' : ($tag ? '' : 'bg-white/[0.02]') }}">
                    @csrf
                    @if ($tag) @method('PUT') @endif
                    <input type="hidden" name="_form" value="{{ $form }}">
                    <input name="name_vi" value="{{ $value('name_vi', $tag?->getTranslation('name', 'vi', false)) }}" required maxlength="40"
                           aria-label="Tên tiếng Việt" placeholder="{{ $tag ? 'Tên tiếng Việt' : 'Tag mới (tiếng Việt)' }}" class="{{ $input }}">
                    <input name="name_en" value="{{ $value('name_en', $tag?->getTranslation('name', 'en', false)) }}" maxlength="40"
                           aria-label="Tên tiếng Anh" placeholder="Tên tiếng Anh" class="{{ $input }}">
                    <input name="slug" value="{{ $value('slug', $tag?->slug) }}" maxlength="80"
                           aria-label="Slug" placeholder="Tự tạo" class="{{ $input }}">
                    <span class="text-sm text-slate-400 tabular-nums">{{ $tag ? $tag->games_count.' game' : '' }}</span>
                    <div class="flex items-center justify-end gap-2">
                        @if ($tag && $tag->games_count === 0)
                            <button form="delete-{{ $form }}" onclick="return confirm('Xóa tag #{{ $tag->slug }}?')"
                                    class="rounded-lg px-3 py-2 text-sm text-rose-300 hover:bg-rose-500/10">Xóa</button>
                        @endif
                        <button class="rounded-lg bg-brand-500 px-3 py-2 text-sm font-semibold hover:bg-brand-600">{{ $tag ? 'Lưu' : '+ Thêm tag' }}</button>
                    </div>
                </form>
                @if ($tag && $tag->games_count === 0)
                    <form id="delete-{{ $form }}" method="POST" action="{{ route('admin.tags.destroy', $tag->id) }}" class="hidden">@csrf @method('DELETE')</form>
                @endif
            @endforeach
        </div>
    </section>
@endsection
