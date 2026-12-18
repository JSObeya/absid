@extends('layouts.public')
@section('title', $resource->title.' — ABSID Technical Resources')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <a href="{{ route('resources.index') }}" class="text-sm font-medium text-[#14532D] hover:underline">&larr; Back to Technical Resources</a>
    <article class="mt-6 bg-white rounded-2xl border border-slate-200 p-8">
        <div class="flex flex-wrap items-center gap-2 text-xs mb-3">
            <span class="rounded-full bg-emerald-50 text-[#14532D] px-3 py-1 font-bold">{{ $resource->category?->name }}</span>
            @if($resource->is_safety_critical)
                <span class="rounded-full bg-amber-100 text-amber-900 px-3 py-1 font-semibold">Technically Reviewed Safety Guidance</span>
            @endif
        </div>
        <h1 class="text-3xl font-extrabold text-[#0F172A]">{{ $resource->title }}</h1>
        <p class="text-xs text-slate-500 mt-2">
            Published {{ $resource->published_at?->format('d M Y') }}
            @if($resource->author_name) &bull; Author: {{ $resource->author_name }} @endif
            @if($resource->source_attribution) &bull; Source: {{ $resource->source_attribution }} @endif
        </p>

        @if($resource->external_url)
            <div class="mt-5">
                <a href="{{ $resource->external_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl bg-[#14532D] text-white px-4 py-2 text-sm font-semibold">
                    Open External Resource &rarr;
                </a>
            </div>
        @endif

        <div class="mt-6 prose-absid">
            {!! app(\App\Services\Security\HtmlSanitizerService::class)->sanitize($resource->body ?: '<p>'.e($resource->summary).'</p>') !!}
        </div>
    </article>
</div>
@endsection
