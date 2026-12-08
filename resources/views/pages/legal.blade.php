{{-- Chính sách bảo mật / điều khoản sử dụng (nội dung sửa ở Quản trị › Trang nội dung) --}}
@extends('layouts.app')

@section('title', $page->title)
@section('description', $page->description)

@section('content')
    <article class="mx-auto max-w-3xl rounded-2xl bg-ink-800 p-6 sm:p-10">
        <h1 class="text-2xl font-extrabold text-slate-100">{{ $page->title }}</h1>
        <p class="text-sm text-slate-500">{{ __('Cập nhật lần cuối: :date', ['date' => $page->updated_at->format(app()->getLocale() === 'vi' ? 'd/m/Y' : 'M j, Y')]) }}</p>
        <div class="wg-prose mt-6">{!! $body !!}</div>
    </article>
@endsection
