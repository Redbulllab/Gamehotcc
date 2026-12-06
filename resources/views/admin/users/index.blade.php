@extends('layouts.admin')

@section('title', 'Người dùng')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold">Người dùng ({{ $users->total() }})</h1>
        <form class="flex gap-2 text-sm">
            <input name="q" value="{{ request('q') }}" placeholder="Tên, username, email…" class="rounded-md border border-white/10 bg-ink-800 px-3 py-1.5">
            <select name="filter" class="rounded-md border border-white/10 bg-ink-800 px-2 py-1.5" onchange="this.form.submit()">
                @foreach (['' => 'Tất cả', 'flagged' => 'Có điểm nghi vấn', 'banned' => 'Đã khóa', 'admins' => 'Quản trị viên'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('filter') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="mt-4 overflow-x-auto rounded-xl border border-white/10">
        <table class="w-full min-w-[860px] text-left text-sm">
            <thead class="bg-ink-800 text-slate-400">
                <tr>
                    <th class="px-3 py-2">Người dùng</th>
                    <th class="px-3 py-2">Email</th>
                    <th class="px-3 py-2 text-right">Cấp / XP</th>
                    <th class="px-3 py-2">Ngày tạo</th>
                    <th class="px-3 py-2">Trạng thái</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-3 py-2">
                            <a href="{{ $user->profileUrl() }}" target="_blank" class="flex items-center gap-2 hover:text-brand-400">
                                <img src="{{ $user->avatarUrl() }}" alt="" class="size-7 rounded-full" loading="lazy">
                                <span><span class="block font-medium">{{ $user->name }}</span><span class="text-xs text-slate-500">{{ '@'.$user->username }}</span></span>
                            </a>
                        </td>
                        <td class="px-3 py-2 text-xs">
                            {{ $user->email }}
                            @unless ($user->email_verified_at)<span class="text-amber-300">(chưa xác minh)</span>@endunless
                            @if ($user->google_id)<span class="text-slate-500">· Google</span>@endif
                        </td>
                        <td class="px-3 py-2 text-right tabular-nums">Lv {{ $user->level }} · {{ number_format($user->xp, 0, ',', '.') }}</td>
                        <td class="px-3 py-2 text-xs text-slate-400">{{ $user->created_at->format('d/m/Y') }}</td>
                        <td class="px-3 py-2 text-xs">
                            @if ($user->isAdmin())<span class="rounded bg-brand-500/30 px-1.5 py-0.5">admin</span>@endif
                            @if ($user->banned_at)
                                <span class="rounded bg-rose-500/20 px-1.5 py-0.5 text-rose-300" title="{{ $user->ban_reason }}">đã khóa {{ $user->banned_at->format('d/m') }}</span>
                            @endif
                            @if ($user->flagged_scores_count)
                                <a href="{{ route('admin.scores.index', ['user' => $user->username]) }}" class="text-amber-300 hover:underline">{{ $user->flagged_scores_count }} điểm nghi vấn</a>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @unless ($user->isAdmin())
                                @if ($user->banned_at)
                                    <form method="POST" action="{{ route('admin.users.unban', $user->id) }}" class="text-right">@csrf
                                        <button class="rounded bg-emerald-600 px-2 py-1 text-xs hover:bg-emerald-500">Mở khóa</button></form>
                                @else
                                    <form method="POST" action="{{ route('admin.users.ban', $user->id) }}" class="flex justify-end gap-1" x-data="{ open: false }">@csrf
                                        <input x-show="open" x-cloak name="reason" required placeholder="Lý do khóa" class="w-40 rounded border border-white/10 bg-ink-900 px-2 py-1 text-xs">
                                        <button type="button" x-show="!open" x-on:click="open = true" class="rounded bg-ink-700 px-2 py-1 text-xs hover:bg-rose-700">Khóa…</button>
                                        <button x-show="open" x-cloak class="rounded bg-rose-600 px-2 py-1 text-xs hover:bg-rose-500">Khóa</button>
                                    </form>
                                @endif
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
