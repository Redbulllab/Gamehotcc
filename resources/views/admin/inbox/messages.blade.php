@extends('layouts.admin')

@section('title', 'Liên hệ')

@section('content')
    <h1 class="text-xl font-bold">Tin nhắn liên hệ</h1>

    <div class="mt-4 space-y-2">
        @forelse ($messages as $m)
            <div class="rounded-xl p-3 text-sm {{ $m->read_at ? 'bg-ink-800/60 text-slate-400' : 'bg-ink-800 ring-1 ring-brand-500/40' }}">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-semibold text-slate-200">{{ $m->name }}</span>
                    <a href="mailto:{{ $m->email }}?subject={{ rawurlencode('Re: '.$m->subject) }}" class="text-brand-400 hover:underline">{{ $m->email }}</a>
                    <span class="text-slate-500">· {{ $m->created_at->format('d/m/Y H:i') }}</span>
                    <form method="POST" action="{{ route('admin.messages.read', $m) }}" class="ml-auto">@csrf
                        <button class="text-slate-400 hover:text-white">{{ $m->read_at ? 'Đánh dấu chưa đọc' : 'Đánh dấu đã đọc' }}</button>
                    </form>
                </div>
                <div class="mt-1 font-semibold">{{ $m->subject }}</div>
                <p class="mt-1 whitespace-pre-line">{{ $m->message }}</p>
            </div>
        @empty
            <p class="rounded-xl border border-dashed border-white/10 p-8 text-center text-slate-400">Chưa có tin nhắn.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $messages->links() }}</div>
@endsection
