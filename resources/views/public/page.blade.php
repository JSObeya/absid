@extends('layouts.public')
@section('title', ($page->meta_title ?: $page->title).' — ABSID')
@section('meta_description', (string) ($page->meta_description ?: $page->excerpt ?: 'Official information from the Association of Benue Solar Installers and Dealers (ABSID).'))

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    @if(!empty($isPreview))
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-xs font-semibold text-amber-900">
            CMS Page Preview Mode — Current Status: {{ strtoupper($page->status) }}. Unapproved drafts are not visible to the public.
        </div>
    @endif
    <article class="{{ $page->template==='reading'?'max-w-2xl mx-auto':'' }} bg-white rounded-2xl border border-slate-200 p-8 sm:p-10">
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
