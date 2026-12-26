@extends('layouts.public')
@section('title', ($post->meta_title ?: $post->title).' — ABSID')
@section('meta_description', (string) ($post->meta_description ?: $post->excerpt ?: 'Official news and announcements from the Association of Benue Solar Installers and Dealers (ABSID).'))

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    @if(!empty($isPreview))
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-xs font-semibold text-amber-900">
            CMS Preview Mode — Current Status: {{ strtoupper($post->status) }}. Unapproved drafts are not visible to the public.
        </div>
    @endif
    <a href="{{ route('news.index') }}" class="text-sm font-medium text-[#14532D] hover:underline">&larr; All News &amp; Announcements</a>
    <article class="mt-6 bg-white rounded-2xl border border-slate-200 overflow-hidden">
        @if($post->featuredImageUrl())
            <figure class="bg-slate-900">
                <img src="{{ $post->featuredImageUrl() }}" alt="{{ $post->featured_image_alt ?: $post->title }}" class="w-full max-h-[420px] object-cover">
                <figcaption class="px-6 py-2 bg-slate-50 border-b border-slate-200 text-[11px] text-slate-500">
                    @if($post->featuredImageIsIllustrative())
                        Illustrative renewable-energy graphic &mdash;
                    @endif
                    {{ $post->featured_image_alt ?: $post->title }}
                </figcaption>
            </figure>
        @endif
        <div class="p-8">
            <span class="text-xs font-bold uppercase text-[#16A34A]">{{ str_replace('_', ' ', $post->category) }}</span>
            <h1 class="text-3xl font-extrabold text-[#0F172A] mt-2">{{ $post->title }}</h1>
            <p class="text-xs text-slate-500 mt-2">Published {{ $post->published_at?->format('d M Y') }}</p>
            <div class="mt-6 prose-absid">
                {!! app(\App\Services\Security\HtmlSanitizerService::class)->sanitize($post->body) !!}
            </div>
            @if($post->tags)
                <div class="mt-8 pt-4 border-t border-slate-100 flex flex-wrap gap-1.5 text-xs">
                    @foreach(array_filter(array_map('trim', explode(',', $post->tags))) as $tag)
                        <span class="rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 font-medium">#{{ $tag }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </article>
    @foreach(\App\Models\Post::published()->where('category',$post->category)->whereKeyNot($post->id)->latest('published_at')->limit(3)->get() as $related)
        <a class="block py-2 underline" href="{{ route('news.show',$related->slug) }}">Related · {{ $related->title }}</a>
    @endforeach
</div>
@endsection
