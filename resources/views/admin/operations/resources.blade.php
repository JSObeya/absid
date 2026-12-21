@extends('layouts.dashboard')
@section('title', 'Technical Resources — ABSID Admin')
@section('page_title', 'Technical Resources & Knowledge Centre')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 h-fit">
        @can('resources.manage')
        <h2 class="font-bold text-base mb-4">Add Technical Resource</h2>
        <form method="POST" action="{{ route('admin.resources.store') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf
            <select name="resource_category_id" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Resource Title" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <select name="resource_type" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                <option value="article">Article</option>
                <option value="pdf">PDF Document</option>
                <option value="link">External Reference Link</option>
                <option value="video">Video Guide</option>
                @foreach(array_slice(\App\Models\TechnicalResource::TYPES,4) as $type)
                    <option value="{{ $type }}">{{ ucfirst(str_replace('_',' ',$type)) }}</option>
                @endforeach
            </select>
            <select name="access_level" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                <option value="public">Public Access</option>
                <option value="members_only">Active Members Only</option>
            </select>
            <input type="text" name="author_name" placeholder="Author / Technical Contributor" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <input type="text" name="source_attribution" placeholder="Source Attribution" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <input type="url" name="external_url" placeholder="External URL (optional)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <textarea name="summary" rows="2" placeholder="Summary" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm"></textarea>
            <textarea name="body" rows="4" placeholder="Content (sanitized HTML allowed)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm"></textarea>
            <input type="file" name="resource_file" accept=".pdf" class="w-full text-xs">
            <label class="flex items-center gap-2"><input type="checkbox" name="is_safety_critical" value="1"> Safety-critical guidance (requires technical review)</label>
            <label><input type="checkbox" name="draft" value="1" checked> Save as draft</label>
            <button type="submit" class="w-full rounded-xl bg-[#14532D] text-white font-semibold py-2.5 text-sm">Save Resource</button>
        </form>
        @else
            <p>Filter the library to find submitted resources.</p>
        @endcan
    </div>

    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Knowledge Library</h2>
        @canany(['resources.manage','resources.manage_categories'])
        <form method="post" action="{{ route('admin.resources.category') }}" class="mb-4 flex flex-wrap gap-3">
            @csrf <input class="rounded text-slate-900" required name="name" placeholder="New category"><button>Add category</button>
        </form>
        @endcanany
        <form class="flex flex-wrap gap-2">
            <input class="rounded text-slate-900" name="q" value="{{ request('q') }}" placeholder="Find title">
            <select class="rounded text-slate-900" name="resource_category_id"><option value="">Every category</option>
                @foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('resource_category_id')==$category->id)>{{ $category->name }}</option>@endforeach
            </select>
            <select class="rounded text-slate-900" name="review_status"><option value="">All states</option>
                @foreach(['draft','pending_review','corrections_required','approved','rejected','superseded','archived'] as $status)
                    <option @selected(request('review_status')===$status)>{{ $status }}</option>
                @endforeach
            </select>
            <button>Filter</button>
        </form>
        <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            @forelse($resources as $r)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $r->title }}</p>
                        <p class="text-xs text-slate-500">{{ $r->category?->name }} &bull; {{ $r->access_level }} &bull; {{ strtoupper($r->review_status) }}</p>
                    </div>
                    @canany(['resources.manage','resources.approve_safety'])<a class="underline" href="{{ route('admin.resources.review', $r) }}">Version {{ $r->version }} · Review</a>@endcanany
                </div>
            @empty
                <p class="text-sm text-slate-500">No resources published yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $resources->links() }}</div>
    </div>
</div>
@endsection
