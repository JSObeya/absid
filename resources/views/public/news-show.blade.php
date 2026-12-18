@extends('layouts.public')
@section('title', ($post->meta_title ?: $post->title).' — ABSID')
@section('meta_description', $post->meta_description ?: $post->excerpt)

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <a href="{{ route('news.index') }}" class="text-sm font-medium text-[#14532D] hover:underline">&larr; All News &amp; Announcements</a>
    <article class="mt-6 bg-white rounded-2xl border border-slate-200 p-8">
        <span class="text-xs font-bold uppercase text-[#16A34A]">{{ str_replace('_', ' ', $post->category) }}</span>
        <h1 class="text-3xl font-extrabold text-[#0F172A] mt-2">{{ $post->title }}</h1>
        <p class="text-xs text-slate-500 mt-2">Published {{ $post->published_at?->format('d M Y') }}</p>
        <div class="mt-6 prose-absid">
            {!! app(\App\Services\Security\HtmlSanitizerService::class)->sanitize($post->body) !!}
        </div>
    </article>
</div>
@endsection
