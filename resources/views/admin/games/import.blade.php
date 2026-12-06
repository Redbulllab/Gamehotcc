@extends('layouts.admin')

@section('title', 'Thêm game từ ZIP')

@section('content')
    <a href="{{ route('admin.games.index') }}" class="text-sm text-slate-400 hover:text-white">← Danh sách game</a>
    <h1 class="mt-2 text-xl font-bold">📦 Thêm game từ ZIP</h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-400">
        Tải lên bản build có file <code class="text-emerald-300">wg-game.json</code> ở gốc (cạnh index.html).
        Website đọc thông tin và điền sẵn form – bạn chỉ cần xem lại rồi bấm <strong>Tạo game</strong>.
        File ZIP này sẽ được dùng luôn làm phiên bản đầu tiên.
    </p>

    <form method="POST" action="{{ route('admin.games.import.store') }}" enctype="multipart/form-data"
          x-data="{ busy: false }" x-on:submit="busy = true"
          class="mt-5 flex flex-wrap items-end gap-3 rounded-xl border border-white/10 bg-ink-800 p-4">
        @csrf
        <div class="min-w-64 flex-1">
            <label class="text-sm text-slate-300">File ZIP (tối đa {{ config('worldgame.games.upload.max_mb') }} MB)</label>
            <input type="file" name="package" accept=".zip,application/zip" required
                   class="mt-1 block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-ink-700 file:px-3 file:py-1.5 file:text-slate-100">
            @error('package')<p class="mt-1 text-xs text-rose-300">{{ $message }}</p>@enderror
        </div>
        <button class="rounded-lg bg-emerald-600 px-5 py-2 font-semibold hover:bg-emerald-500 disabled:opacity-60" :disabled="busy">
            <span x-show="!busy">Đọc thông tin</span><span x-show="busy" x-cloak>Đang đọc…</span>
        </button>
    </form>

    <details class="mt-6 rounded-xl bg-ink-800 p-4 text-sm">
        <summary class="cursor-pointer font-semibold">Mẫu file wg-game.json</summary>
        <p class="mt-2 text-slate-400">
            Đặt trong thư mục <code>public/</code> của dự án Vite để tự nằm trong bản build.
            Danh mục dùng slug: <code>{{ \App\Models\Category::orderBy('sort_order')->pluck('slug')->implode(', ') }}</code>.
            Tag chưa có sẽ được đề nghị tạo mới. Chi tiết: <code>docs/MANIFEST.md</code>.
        </p>
        <pre class="mt-3 overflow-x-auto rounded-lg bg-ink-900 p-3 text-xs leading-relaxed text-slate-300">{
  "slug": "dem-zombie",
  "version": "0.1.0",
  "name": { "vi": "Đêm Zombie", "en": "Zombie Night" },
  "description": { "vi": "Mô tả dài…", "en": "Long description…" },
  "short_description": { "vi": "Mô tả SEO ≤ 170 ký tự", "en": "…" },
  "instructions": { "vi": ["WASD: di chuyển", "Chuột: ngắm, bắn"], "en": ["…"] },
  "categories": ["action", "arcade"],
  "primary_category": "action",
  "tags": ["zombie", "shooter", { "slug": "top-down", "name": { "vi": "Góc nhìn từ trên", "en": "Top-down" } }],
  "orientation": "landscape",
  "aspect": "16:9",
  "mobile": true,
  "leaderboard": { "enabled": true, "sort": "desc", "format": "number", "max_per_second": 150, "min_seconds": 20 },
  "achievements": [
    { "key": "first_blood", "name": { "vi": "Giọt máu đầu tiên", "en": "First Blood" },
      "description": { "vi": "Hạ zombie đầu tiên", "en": "Kill your first zombie" }, "xp": 10 }
  ],
  "thumbnail": "cover.png",
  "screenshots": ["screenshot-1.png", "screenshot-2.png"]
}</pre>
    </details>
@endsection
