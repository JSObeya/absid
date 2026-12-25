@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Media Gallery — ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Official ABSID photo albums and approved media gallery.'))

@section('content')
<div class="bg-[#0F172A] text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold">{{ $cmsPage?->title ?: 'Media Gallery' }}</h1>
        <p class="text-slate-300 mt-2 text-sm">{{ $cmsPage?->excerpt ?: 'Authentic uploaded association photographs and approved media. Any illustrative imagery is clearly labeled.' }}</p>
    </div>
</div>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
        <div class="mb-8 bg-white rounded-2xl border border-slate-200 p-6 prose-absid">
            {!! $cmsPage->sanitizedBody() !!}
        </div>
    @endif
    <nav aria-label="Albums" class="mb-6 flex flex-wrap gap-3">
    <a class="underline" href="{{ route('gallery.index') }}">All photos</a>
    @foreach($albums as $album)
        <a class="underline" href="{{ route('gallery.index',['collection'=>$album->id]) }}">
            @if($album->cover_id)<img alt="" class="h-16 w-24 object-cover" src="{{ route('media.file',[$album->cover_id,'width'=>360]) }}">@endif
            {{ $album->name }}
        </a>
    @endforeach
    </nav>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($items as $item)
            <figure class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <img srcset="{{ route('media.file',[$item,'width'=>360]) }} 360w, {{ route('media.file',[$item,'width'=>1080]) }} 1080w" sizes="(max-width: 640px) 100vw, 33vw" src="{{ route('media.file', $item) }}" alt="{{ $item->alt_text }}" loading="lazy" class="w-full h-52 object-cover">
                <figcaption class="p-4">
                    <p class="font-bold text-sm text-[#0F172A]">{{ $item->title }}</p>
                    @if($item->caption)<p class="text-xs text-slate-600 mt-1">{{ $item->caption }}</p>@endif
                    @if($item->is_illustrative)<span class="inline-block mt-2 text-[10px] font-semibold uppercase bg-slate-100 text-slate-600 px-2 py-0.5 rounded">Illustrative Image</span>@endif
                </figcaption>
            </figure>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-600">
                Association photographs will appear here once uploaded and approved by ABSID administrators.
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $items->links() }}</div>
</div>
@endsection
