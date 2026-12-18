@extends('layouts.public')
@section('title', ($page->meta_title ?: $page->title).' — ABSID')
@section('meta_description', $page->meta_description ?: $page->excerpt)

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <article class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-10">
        <h1 class="text-3xl font-extrabold text-[#0F172A]">{{ $page->title }}</h1>
        @if($page->excerpt)
            <p class="text-slate-600 mt-2 text-base">{{ $page->excerpt }}</p>
        @endif
        <div class="mt-8 prose-absid">
            {!! app(\App\Services\Security\HtmlSanitizerService::class)->sanitize($page->body) !!}
        </div>
    </article>
</div>
@endsection
