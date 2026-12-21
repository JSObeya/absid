@extends('layouts.dashboard')
@section('title','Media library')
@section('page_title','Media library')
@section('content')
<form class="mb-5 flex flex-wrap gap-3">
    <input name="q" value="{{ $q }}" placeholder="Title or album" aria-label="Search media" class="rounded text-slate-900">
    <button>Search</button>
    <a href="#upload" class="underline">Upload a photograph or approved PDF</a>
</form>
<details class="mb-5" open><summary class="cursor-pointer">Upload media</summary>@include('admin.operations.upload')</details>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
@foreach($items as $item)
    <article class="min-w-0 rounded-xl border p-4">
        <a href="{{ route('media.file',$item) }}" class="underline">
            @if($item->mime !== 'application/pdf')
                <img loading="lazy" class="h-40 w-full object-contain" alt="{{ $item->alt_text }}" src="{{ route('media.file',$item) }}">
            @endif
            {{ $item->title }}
        </a>
        <p>{{ $item->archived_at ? 'Archived' : ($item->is_published ? 'Published' : 'Private') }} · {{ $item->mime }} {{ $item->bytes ? number_format($item->bytes/1024).' KB' : '' }}</p>
        <details>
            <summary class="cursor-pointer py-3">Edit details</summary>
            <form method="post" action="{{ route('admin.cms.media.change',$item) }}">
                @csrf
                @foreach(['title','alt_text','source','album','position','caption'] as $field)
                    <label class="block">{{ ucfirst(str_replace('_',' ',$field)) }}<input class="block w-full rounded text-slate-900" name="{{ $field }}" value="{{ $item->$field }}"></label>
                @endforeach
                <button name="operation" value="edit" class="py-3 font-bold">Save</button>
            </form>
        </details>
        @can('cms.publish')
            <form class="flex flex-wrap gap-3" method="post" action="{{ route('admin.cms.media.change',$item) }}">
                @csrf
                @if(!$item->is_published)<button name="operation" value="publish">Publish</button>@endif
                @if(!$item->archived_at)<button name="operation" value="archive">Archive</button>
                @else<button name="operation" value="delete" class="text-red-600">Remove from library</button>@endif
            </form>
            @unless($item->is_published)
                <form enctype="multipart/form-data" class="mt-3" method="post" action="{{ route('admin.cms.media.change',$item) }}">
                    @csrf
                    <input name="image" class="w-full" type="file" required aria-label="Replacement file">
                    <button name="operation" value="replace">Replace file</button>
                </form>
            @endunless
        @endcan
    </article>
@endforeach
</div>
{{ $items->links() }}
@endsection
