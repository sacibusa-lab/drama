@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
    <div class="mb-10 pb-8 border-b border-zinc-900">
        <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight mb-3">{{ $page->title }}</h1>
        <p class="text-xs text-zinc-600">Last updated: {{ $page->updated_at?->format('d M, Y') }}</p>
    </div>
    <style>
        .page-content-wrapper, .page-content-wrapper * { color: #e4e4e7 !important; }
        .page-content-wrapper h1, .page-content-wrapper h2, .page-content-wrapper h3, .page-content-wrapper h4, .page-content-wrapper h5, .page-content-wrapper h6, .page-content-wrapper strong { color: #ffffff !important; font-family: 'Outfit', sans-serif !important; }
        .page-content-wrapper a { color: #f43f5e !important; text-decoration: underline !important; }
        .page-content-wrapper a:hover { color: #fda4af !important; }
    </style>
    <div class="page-content-wrapper prose prose-invert prose-sm max-w-none prose-headings:text-white prose-headings:font-bold prose-p:text-zinc-200 prose-p:leading-relaxed prose-a:text-rose-500 prose-a:underline hover:prose-a:text-rose-300 prose-li:text-zinc-200 prose-strong:text-white prose-hr:border-zinc-800">
        {!! $page->content !!}
    </div>
    <div class="mt-12 pt-8 border-t border-zinc-900">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-500 hover:text-white transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>Back to Home
        </a>
    </div>
</div>
@endsection
