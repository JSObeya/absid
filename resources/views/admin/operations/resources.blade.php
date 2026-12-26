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
            <input type="file" name="resource_file" accept="application/pdf" class="w-full text-xs">
            <label>Tags, comma separated <input class="w-full text-slate-900" name="tags" maxlength="500"></label>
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
        <details class="my-4">
            <summary class="cursor-pointer">Manage categories</summary>
            @foreach($categories as $category)
                <form method="post" action="{{ route('admin.resources.category.update',$category) }}" class="my-3 grid gap-2 text-slate-900">
                    @csrf
                    <input name="name" value="{{ $category->name }}" required aria-label="Category name">
                    <input name="sort_order" type="number" value="{{ $category->sort_order }}" min="0" required aria-label="Category order">
                    <textarea name="description" aria-label="Category description">{{ $category->description }}</textarea>
                    <button class="bg-[#14532D] p-2 text-white">Update category</button>
                </form>
            @endforeach
        </details>
        @endcanany
        @if(auth()->user()->can('settings.manage') && auth()->user()->can('resources.approve_safety'))
            <details class="my-4">
                <summary class="cursor-pointer">Review checklist and reminder settings</summary>
                <form action="{{ route('admin.resources.policy') }}" method="post" class="grid gap-3">
                    @csrf
                    <label>One review check per line
                        <textarea rows="6" required name="checklist" class="block w-full text-slate-900">{{ implode("\n",\App\Models\SystemSetting::getValue('review_checklist',\App\Http\Controllers\Admin\ResourceReviewController::CHECKS)) }}</textarea>
                    </label>
                    <label>Reminder lead days <input type="number" min="0" max="365" name="lead" class="text-slate-900" required value="{{ \App\Models\SystemSetting::getValue('review_lead_days',0) }}"></label>
                    <p>Use only approved review intervals in days. Leave blank for a reviewer-selected date. Changes affect future approvals.</p>
                    @foreach($categories as $category)
                        <label>{{ $category->name }} <input type="number" min="1" max="3650" name="intervals[{{ $category->id }}]" class="text-slate-900" value="{{ \App\Models\SystemSetting::getValue('review_intervals',[])[$category->id] ?? '' }}"></label>
                    @endforeach
                    <button>Save review settings</button>
                </form>
            </details>
        @endif
        <form class="flex flex-wrap gap-2">
            <a class="underline" href="{{ route('admin.resources.index',['assigned'=>1,'review_status'=>'pending_review']) }}">My pending technical reviews</a>
            <label>Published since <input type="date" name="published_from" class="text-slate-900" value="{{ request('published_from') }}"></label>
            <label>Review by <input type="date" name="review_by" class="text-slate-900" value="{{ request('review_by') }}"></label>
            <select aria-label="Publication" name="release" class="text-slate-900"><option value="">Any publication state</option>
            @foreach(['live','scheduled','unpublished'] as $state)<option @selected(request('release')===$state)>{{ $state }}</option>@endforeach
            </select>
            <label><input type="checkbox" value="1" name="assigned" @checked(request('assigned'))> Assigned to me</label>
            <label><input type="checkbox" value="1" name="overdue" @checked(request('overdue'))> Overdue</label>
            <input name="author" class="rounded text-slate-900" value="{{ request('author') }}" placeholder="Author">
            @foreach(['resource_type'=>\App\Models\TechnicalResource::TYPES,'access_level'=>['public','members_only']] as $field=>$options)
                <select name="{{ $field }}" class="rounded text-slate-900" aria-label="{{ $field }}">
                    <option value="">Any {{ str_replace('_',' ',$field) }}</option>
                    @foreach($options as $option)<option @selected(request($field)===$option)>{{ $option }}</option>@endforeach
                </select>
            @endforeach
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
