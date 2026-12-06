@extends('layouts.admin')

@section('title', 'Thành tích – '.$game->getTranslation('name', 'vi'))

@php $input = 'w-full rounded-md border border-white/10 bg-ink-900 px-2 py-1.5 text-sm'; @endphp

@section('content')
    <a href="{{ route('admin.games.edit', $game->id) }}" class="text-sm text-slate-400 hover:text-white">← {{ $game->getTranslation('name', 'vi') }}</a>
    <h1 class="mt-2 text-xl font-bold">Thành tích ({{ $achievements->count() }})</h1>
    <p class="mt-1 text-sm text-slate-400">Game mở khóa bằng <code class="rounded bg-ink-800 px-1">WG.unlockAchievement('key')</code>. Đổi key sau khi đã phát hành sẽ làm game cũ không mở được thành tích.</p>

    @php
        $fields = function ($a = null) use ($input) {
            return [
                ['key', 'Key', $a?->key, 'w-36', 'first_win'],
                ['name_vi', 'Tên (VI)', $a?->getTranslation('name', 'vi', false), 'w-40', ''],
                ['name_en', 'Tên (EN)', $a?->getTranslation('name', 'en', false), 'w-40', ''],
                ['description_vi', 'Mô tả (VI)', $a?->getTranslation('description', 'vi', false), 'flex-1 min-w-48', ''],
                ['description_en', 'Mô tả (EN)', $a?->getTranslation('description', 'en', false), 'flex-1 min-w-48', ''],
            ];
        };
    @endphp

    <div class="mt-5 space-y-3">
        @foreach ($achievements as $a)
            <div class="rounded-xl bg-ink-800 p-3">
                <form method="POST" action="{{ route('admin.achievements.update', $a) }}" class="flex flex-wrap items-end gap-2">
                    @csrf @method('PUT')
                    @foreach ($fields($a) as [$name, $text, $value, $w])
                        <label class="{{ $w }} text-xs text-slate-400">{{ $text }}<input name="{{ $name }}" value="{{ $value }}" class="{{ $input }} mt-0.5" @if (in_array($name, ['key', 'name_vi'])) required @endif></label>
                    @endforeach
                    <label class="w-20 text-xs text-slate-400">XP<input type="number" name="xp_reward" value="{{ $a->xp_reward }}" min="0" max="1000" class="{{ $input }} mt-0.5"></label>
                    <label class="w-16 text-xs text-slate-400">Thứ tự<input type="number" name="sort_order" value="{{ $a->sort_order }}" class="{{ $input }} mt-0.5"></label>
                    <label class="flex items-center gap-1 pb-2 text-xs"><input type="checkbox" name="is_secret" value="1" @checked($a->is_secret)> Bí mật</label>
                    <button class="rounded-md bg-brand-500 px-3 py-1.5 text-sm font-semibold hover:bg-brand-600">Lưu</button>
                    <span class="pb-2 text-xs text-slate-500">{{ $a->unlocked_count }} người đã mở</span>
                </form>
                <form method="POST" action="{{ route('admin.achievements.destroy', $a) }}" class="mt-1 text-right" onsubmit="return confirm('Xóa thành tích {{ $a->key }}? Người chơi sẽ mất thành tích này.')">
                    @csrf @method('DELETE')
                    <button class="text-xs text-rose-300 hover:underline">Xóa</button>
                </form>
            </div>
        @endforeach
    </div>

    <h2 class="mt-8 font-semibold">Thêm thành tích</h2>
    <form method="POST" action="{{ route('admin.games.achievements.store', $game->id) }}" class="mt-3 flex flex-wrap items-end gap-2 rounded-xl border border-dashed border-white/15 p-3">
        @csrf
        @foreach ($fields() as [$name, $text, $value, $w, $placeholder])
            <label class="{{ $w }} text-xs text-slate-400">{{ $text }}<input name="{{ $name }}" value="{{ old($name) }}" placeholder="{{ $placeholder }}" class="{{ $input }} mt-0.5" @if (in_array($name, ['key', 'name_vi'])) required @endif></label>
        @endforeach
        <label class="w-20 text-xs text-slate-400">XP<input type="number" name="xp_reward" value="{{ old('xp_reward', 10) }}" min="0" max="1000" class="{{ $input }} mt-0.5"></label>
        <label class="flex items-center gap-1 pb-2 text-xs"><input type="checkbox" name="is_secret" value="1"> Bí mật</label>
        <button class="rounded-md bg-emerald-600 px-3 py-1.5 text-sm font-semibold hover:bg-emerald-500">+ Thêm</button>
    </form>
@endsection
