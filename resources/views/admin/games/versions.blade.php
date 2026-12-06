@extends('layouts.admin')

@section('title', 'Phiên bản – '.$game->getTranslation('name', 'vi'))

@section('content')
    <a href="{{ route('admin.games.index') }}" class="text-sm text-slate-400 hover:text-white">← Danh sách game</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold">{{ $game->getTranslation('name', 'vi') }} · Phiên bản</h1>
        @if ($game->currentVersion)
            <form method="POST" action="{{ route('admin.games.rollback', $game->id) }}"
                  onsubmit="return confirm('Quay lại phiên bản sẵn sàng liền trước?')">
                @csrf
                <button class="rounded-md border border-amber-500/50 px-3 py-1.5 text-sm text-amber-300 hover:bg-amber-500/10">
                    ↩ Quay lại bản trước
                </button>
            </form>
        @endif
    </div>

    {{-- Upload ZIP --}}
    <form x-data="gameUploader('{{ route('admin.games.versions.store', $game->id) }}')" x-on:submit.prevent="submit($el)"
          class="mt-5 grid gap-3 rounded-xl border border-white/10 bg-ink-800 p-4 md:grid-cols-[2fr_1fr_2fr_auto] md:items-end">
        <div>
            <label class="text-sm text-slate-300">File ZIP (chứa index.html, tối đa {{ config('worldgame.games.upload.max_mb') }} MB)</label>
            <input type="file" name="package" accept=".zip,application/zip" required
                   class="mt-1 block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-ink-700 file:px-3 file:py-1.5 file:text-slate-100">
        </div>
        <div>
            <label class="text-sm text-slate-300">Nhãn (tùy chọn)</label>
            <input name="label" maxlength="50" placeholder="1.0.0"
                   class="mt-1 w-full rounded-md border border-white/10 bg-ink-900 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="text-sm text-slate-300">Ghi chú thay đổi</label>
            <input name="changelog" maxlength="2000"
                   class="mt-1 w-full rounded-md border border-white/10 bg-ink-900 px-3 py-1.5 text-sm">
        </div>
        <button :disabled="busy" class="rounded-md bg-brand-500 px-4 py-2 text-sm font-semibold hover:bg-brand-600 disabled:opacity-50">
            <span x-text="busy ? 'Đang tải ' + progress + '%' : 'Tải lên'"></span>
        </button>
        <label class="flex items-start gap-2 text-sm text-slate-300 md:col-span-4">
            <input type="checkbox" name="sync_info" value="1" class="mt-0.5 rounded border-white/20 bg-ink-900">
            <span>
                Cập nhật thông tin game từ <code>wg-game.json</code>
                <span class="block text-xs text-slate-500">
                    Ghi đè tên, mô tả, hướng dẫn, SEO, ảnh bìa, ảnh chụp, danh mục, tag, khung chơi, bảng xếp hạng và thành tích đã có
                    theo file (mục nào file không khai báo thì giữ nguyên; không đổi slug và trạng thái). Áp dụng ngay khi tải lên, trước khi kích hoạt.
                </span>
            </span>
        </label>
        <div class="md:col-span-4" x-show="busy" x-cloak>
            <div class="h-1.5 overflow-hidden rounded bg-ink-900"><div class="h-full bg-brand-500 transition-all" :style="`width:${progress}%`"></div></div>
        </div>
        <p class="whitespace-pre-line text-sm text-rose-400 md:col-span-4" x-show="error" x-text="error" x-cloak></p>
    </form>

    {{-- Danh sách phiên bản --}}
    <div class="mt-6 space-y-3">
        @forelse ($game->versions as $version)
            @php $isCurrent = $game->current_version_id === $version->id; @endphp
            <div class="rounded-xl border {{ $isCurrent ? 'border-emerald-500/50 bg-emerald-500/5' : 'border-white/10 bg-ink-800' }} p-4"
                 @if ($version->status->value === 'processing') x-data="versionPoller('{{ route('admin.versions.status', $version) }}')" @endif>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <div class="text-lg font-semibold">#{{ $version->version_number }}</div>
                    @if ($version->label)<span class="text-slate-300">{{ $version->label }}</span>@endif

                    @switch($version->status->value)
                        @case('ready')
                            <span class="rounded bg-emerald-500/20 px-2 py-0.5 text-xs text-emerald-300">Sẵn sàng</span> @break
                        @case('processing')
                            <span class="animate-pulse rounded bg-amber-500/20 px-2 py-0.5 text-xs text-amber-300">Đang xử lý…</span> @break
                        @default
                            <span class="rounded bg-rose-500/20 px-2 py-0.5 text-xs text-rose-300">Lỗi</span>
                    @endswitch
                    @if ($isCurrent)<span class="rounded bg-emerald-500 px-2 py-0.5 text-xs font-semibold text-ink-900">ĐANG CHẠY</span>@endif

                    <div class="text-xs text-slate-400">
                        {{ $version->file_count }} file · {{ number_format($version->size_bytes / 1048576, 2) }} MB ·
                        {{ $version->created_at->format('d/m/Y H:i') }} · {{ $version->uploader?->name ?? 'CLI' }}
                    </div>

                    <div class="ml-auto flex flex-wrap gap-2">
                        @if ($version->isReady())
                            <a href="{{ route('admin.versions.preview', $version) }}" target="_blank"
                               class="rounded-md border border-white/15 px-3 py-1 text-xs hover:bg-white/5">▶ Chơi thử</a>
                            @unless ($isCurrent)
                                <form method="POST" action="{{ route('admin.versions.activate', $version) }}">
                                    @csrf
                                    <button class="rounded-md bg-emerald-600 px-3 py-1 text-xs font-semibold hover:bg-emerald-500">Kích hoạt</button>
                                </form>
                            @endunless
                        @endif
                        @unless ($isCurrent)
                            <form method="POST" action="{{ route('admin.versions.destroy', $version) }}"
                                  onsubmit="return confirm('Xóa vĩnh viễn phiên bản #{{ $version->version_number }} và toàn bộ file?')">
                                @csrf @method('DELETE')
                                <button class="rounded-md px-3 py-1 text-xs text-rose-300 hover:bg-rose-500/10">Xóa</button>
                            </form>
                        @endunless
                    </div>
                </div>
                @if ($version->changelog)<p class="mt-2 text-sm text-slate-300">{{ $version->changelog }}</p>@endif
                @if ($version->error_message)
                    <pre class="mt-2 whitespace-pre-wrap rounded bg-rose-950/40 p-2 text-xs text-rose-300">{{ $version->error_message }}</pre>
                @endif
            </div>
        @empty
            <p class="text-slate-400">Chưa có phiên bản nào. Hãy tải lên file ZIP đầu tiên.</p>
        @endforelse
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('gameUploader', (url) => ({
                busy: false, progress: 0, error: '',
                async submit(form) {
                    this.busy = true; this.progress = 0; this.error = '';
                    try {
                        await window.axios.post(url, new FormData(form), {
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                            onUploadProgress: (e) => { this.progress = e.total ? Math.round(e.loaded * 100 / e.total) : 0; },
                        });
                        window.location.reload();
                    } catch (err) {
                        const data = err.response?.data;
                        this.error = data?.errors ? Object.values(data.errors).flat().join('\n') : (data?.message || 'Tải lên thất bại.');
                        this.busy = false;
                    }
                },
            }));

            // Tự tải lại trang khi phiên bản xử lý xong
            Alpine.data('versionPoller', (url) => ({
                init() {
                    const timer = setInterval(async () => {
                        const { data } = await window.axios.get(url);
                        if (data.status !== 'processing') { clearInterval(timer); window.location.reload(); }
                    }, 2000);
                },
            }));
        });
    </script>
@endsection
