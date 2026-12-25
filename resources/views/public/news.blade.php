@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'News & Announcements — ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Official ABSID news, public announcements, and solar industry updates.'))

@section('content')
<div class="bg-[#0F172A] text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold">{{ $cmsPage?->title ?: 'News, Announcements & Industry Updates' }}</h1>
        <p class="text-slate-300 mt-2 text-sm">{{ $cmsPage?->excerpt ?: 'Official association notices, training updates, safety campaigns, and renewable-energy industry news.' }}</p>
    </div>
</div>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
        <div class="mb-8 bg-white rounded-2xl border border-slate-200 p-6 prose-absid">
            {!! $cmsPage->sanitizedBody() !!}
        </div>
    @endif
    <form class="mb-6 flex flex-wrap items-end gap-3">
        @foreach(['q' => 'Title or tag', 'category' => 'Category', 'author' => 'Author'] as $key => $label)
            <label class="text-xs font-medium text-slate-600">{{ $label }} <input class="mt-1 block max-w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900" name="{{ $key }}" value="{{ request($key) }}"></label>
        @endforeach
        <button class="rounded-lg bg-[#14532D] hover:bg-[#16A34A] px-4 py-2 text-sm font-semibold text-white transition">Search news</button>
    </form>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse($posts as $post)
            <article class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col justify-between shadow-xs">
                <div class="p-6">
                    <span class="text-xs font-semibold text-[#16A34A]">{{ ucfirst(str_replace('_', ' ', $post->category)) }}</span>
                    <h2 class="text-lg font-bold text-[#0F172A] mt-1.5">{{ $post->title }}</h2>
                    <p class="text-xs text-slate-500 mt-1">{{ $post->published_at?->format('d M Y') }}</p>
                    @if($post->excerpt)<p class="text-sm text-slate-600 mt-3 line-clamp-3">{{ $post->excerpt }}</p>@endif
                </div>
                <div class="px-6 py-4 border-t border-slate-100">
                    <a href="{{ route('news.show', $post->slug) }}" class="text-sm font-semibold text-[#14532D] hover:underline">Read full update &rarr;</a>
                </div>
            </article>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-600">
                No published news articles or announcements yet.
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $posts->links() }}</div>
</div>
@endsection
