@extends('layouts.dashboard')
@section('title', 'Technical Resources — ABSID Admin')
@section('page_title', 'Technical Resources & Knowledge Centre')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 h-fit">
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
            <button type="submit" class="w-full rounded-xl bg-[#14532D] text-white font-semibold py-2.5 text-sm">Save Resource</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Knowledge Library</h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            @forelse($resources as $r)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $r->title }}</p>
                        <p class="text-xs text-slate-500">{{ $r->category?->name }} &bull; {{ $r->access_level }} &bull; {{ strtoupper($r->review_status) }}</p>
                    </div>
                    @if($r->review_status === 'pending_review' && auth()->user()->can('resources.approve_safety'))
                        <form method="POST" action="{{ route('admin.resources.approve', $r) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-600 text-white px-3 py-1.5 text-xs font-semibold">Approve Technical Review</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">No resources published yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $resources->links() }}</div>
    </div>
</div>
@endsection
