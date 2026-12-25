@extends('layouts.dashboard')
@section('title', 'Content overview — ABSID')
@section('page_title', 'Content overview')
@section('content')
<div class="space-y-6">
    @can('cms.manage')
    <a class="underline" href="{{ route('admin.cms.layout') }}">Homepage and navigation</a>
    <a class="ml-4 underline" href="{{ route('admin.cms.media.index') }}">Media library</a>
    <nav aria-label="Content management" class="flex flex-wrap gap-4 rounded-xl bg-[#14532D] p-5 text-white">
        @foreach(['pages' => 'Pages', 'posts' => 'News and articles', 'faqs' => 'FAQs'] as $key => $label)
            <a class="hover:underline" href="{{ route('admin.cms.index') }}#{{ $key }}">{{ $label }}</a>
        @endforeach
        @can('resources.manage')<a href="{{ route('admin.resources.index') }}">Technical resources</a>@endcan
        @can('reports.view')<a href="{{ route('admin.cms.report') }}">Reports</a>@endcan
        <a class="ml-auto font-bold" href="{{ route('admin.cms.index') }}">Create or edit content →</a>
    </nav>
    @endcan
    <dl class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
        @foreach($stats as $label => $count)
            <div class="rounded-xl border bg-white p-4 dark:bg-slate-900">
                <dt class="text-sm">{{ $label }}</dt><dd class="mt-2 text-2xl font-bold">{{ number_format($count) }}</dd>
            </div>
        @endforeach
    </dl>
    @can('cms.manage')
    @php
        $editablePages = \App\Models\Page::where('is_system_page', true)->orderBy('id')->get();
    @endphp
    @if($editablePages->isNotEmpty())
        <section class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-bold text-base">Website Pages (1-Click Edit)</h2>
                    <p class="text-xs text-slate-500">Edit headings, subtitles, rich content, and SEO metadata for every public page on absid.org.</p>
                </div>
                <a href="{{ route('admin.cms.index') }}#pages" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">Manage all pages &rarr;</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                @foreach($editablePages as $sp)
                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-3 flex flex-col justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white truncate">{{ $sp->title }}</p>
                            <p class="font-mono text-[11px] text-slate-500">{{ $sp->publicPath() }}</p>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <a href="{{ route('admin.cms.pages.edit', $sp) }}" class="rounded-lg bg-[#14532D] text-white px-2.5 py-1 font-semibold hover:bg-[#16A34A]">Edit Page</a>
                            @if($sp->isPublished())
                                <a href="{{ $sp->publicUrl() }}" target="_blank" class="text-slate-500 hover:underline">View &rarr;</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    <form action="{{ route('admin.cms.index') }}" class="flex flex-wrap gap-3">
        <input name="q" aria-label="Search content" placeholder="Search pages, news and FAQs" class="min-w-0 flex-1 rounded-lg dark:bg-slate-900">
        <select name="status" aria-label="Publication status" class="rounded-lg dark:bg-slate-900">
            <option value="">All states</option>
            @foreach(['draft','pending_review','pending_approval','published','archived'] as $state)
                <option value="{{ $state }}">{{ ucfirst(str_replace('_',' ', $state)) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-[#14532D] px-5 py-2 text-white">Search</button>
    </form>
    <div class="grid gap-5 lg:grid-cols-3">
        @foreach($lists as $heading => $groups)
            <section class="rounded-xl border bg-white p-5 dark:bg-slate-900">
                <h2 class="mb-3 font-bold">{{ $heading }}</h2>
                @foreach($groups as $type => $items)
                    @foreach($items as $item)
                        <a href="{{ route('admin.cms.'.$type.'.preview', $item) }}" class="block break-words border-t py-3 hover:underline">
                            {{ $item->title }}
                            <small class="block">{{ ucfirst($type) }} · {{ ($heading === 'Scheduled' ? $item->published_at : $item->updated_at)?->timezone('Africa/Lagos')->format('j M Y, H:i') }} WAT</small>
                        </a>
                    @endforeach
                @endforeach
                @if(!$groups['pages']->count() && !$groups['posts']->count())<p>No matching content.</p>@endif
            </section>
        @endforeach
    </div>
    @endcan
    @if($events->isNotEmpty())
        <h2 class="font-bold">Recent CMS activity</h2>
        @foreach($events as $entry)<p>{{ $entry->event }} · {{ $entry->created_at->diffForHumans() }}</p>@endforeach
    @endif
</div>
@endsection
