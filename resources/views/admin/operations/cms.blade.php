@extends('layouts.dashboard')
@section('title', 'CMS, News & Enquiries — ABSID Admin')
@section('page_title', 'Content Management, News & Public Enquiries')

@section('content')
@php
    $defaults = \App\Models\SystemSetting::getValue('website_defaults', []);
    $extraCategories = array_filter(array_map('trim', explode(',', $defaults['categories'] ?? 'technical_article,press_release,conference_report,partner_activity')));
@endphp
@can('cms.publish')
<details class="rounded-xl border p-4">
<summary>Website SEO and article categories</summary>
<form method="post" action="{{ route('admin.cms.defaults') }}" class="grid gap-3 py-3">
@csrf
@foreach(['title'=>'Fallback title','description'=>'Default meta description','categories'=>'Additional article categories, comma separated','tags'=>'Suggested tags, comma separated'] as $key=>$label)
<label>{{ $label }}<input class="block w-full text-slate-900" name="{{ $key }}" value="{{ $defaults[$key]??($key==='categories'?implode(',',$extraCategories):'') }}"></label>
@endforeach
<button class="underline">Save defaults</button>
</form>
</details>
@endcan
@include('admin.operations.public-information')
<a class="underline" href="{{ route('admin.cms.index',['mine'=>1]) }}">My pending reviews</a> · <a class="underline" href="{{ route('admin.cms.index') }}">All content</a>
<template id="available-images">
@foreach(\App\Models\MediaItem::where('is_published',true)->whereNull('archived_at')->where('mime','like','image/%')->get() as $image)
<option value="{{ route('media.file',$image,false) }}">{{ $image->title }}</option>
@endforeach
</template>
<div class="space-y-6">
    {{-- Global CMS Search & Status Filter --}}
    <form method="GET" action="{{ route('admin.cms.index') }}" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap items-center gap-3 text-sm">
        <input type="text" name="q" value="{{ $cmsSearch }}" placeholder="Search posts, CMS pages, or FAQs..." class="flex-1 min-w-[220px] rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
        <select name="status" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <option value="">All Statuses</option>
            <option value="draft" @selected($cmsStatus === 'draft')>Draft / Hidden</option>
            <option value="pending_review" @selected($cmsStatus === 'pending_review')>Pending Review (Posts)</option>
            <option value="pending_approval" @selected($cmsStatus === 'pending_approval')>Pending Approval (Pages)</option>
            <option value="published" @selected($cmsStatus === 'published')>Published</option>
            <option value="archived" @selected($cmsStatus === 'archived')>Archived</option>
        </select>
        <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2 text-sm">Filter Content</button>
        @if($cmsSearch !== '' || $cmsStatus !== '')
            <a href="{{ route('admin.cms.index') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-2 text-xs font-semibold">Reset</a>
        @endif
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Publish News / Post + Full Paginated Management --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-4" id="posts">News Articles &amp; Announcements ({{ $posts->total() }})</h2>
            <details class="mb-5 rounded-xl border border-slate-200 dark:border-slate-800 p-3.5">
                <summary class="cursor-pointer text-xs font-bold text-[#14532D] dark:text-emerald-400">+ Create New Article / Announcement</summary>
                <form method="POST" action="{{ route('admin.cms.posts.store') }}" enctype="multipart/form-data" class="mt-3 space-y-3 text-sm">
                    @csrf
                    <input type="text" name="title" required placeholder="Article Headline" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    <div class="grid grid-cols-2 gap-2">
                        <select name="category" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                            <option value="announcement">Public Announcement</option>
                            @foreach($extraCategories as $custom)<option>{{ $custom }}</option>@endforeach
                            <option value="news">Association News</option>
                            <option value="industry_update">Industry Update</option>
                            <option value="training_notice">Training Notice</option>
                            <option value="safety_campaign">Public Safety Campaign</option>
                        </select>
                        <select name="status" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                            <option value="draft">Draft</option>
                            <option value="pending_review">Pending Review</option>
                            <option value="published">Publish Now</option>
                        </select>
                    </div>
                    <input type="text" name="excerpt" placeholder="Short SEO Excerpt" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50 p-3 space-y-2 text-xs">
                        <p class="font-semibold text-slate-700 dark:text-slate-300">Featured Cover Image (Optional)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <label class="block">
                                <span class="text-[11px] text-slate-600 dark:text-slate-400">Upload Image (JPG, PNG, WebP, max 4 MB)</span>
                                <input type="file" name="featured_image_file" accept="image/*" class="mt-1 block w-full text-xs">
                            </label>
                            <label class="block">
                                <span class="text-[11px] text-slate-600 dark:text-slate-400">Or Select from Media Library</span>
                                <select name="featured_media_id" class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 text-xs">
                                    <option value="">-- None --</option>
                                    @foreach($publishedMediaImages as $img)
                                        <option value="{{ $img->id }}">{{ $img->title }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <input type="text" name="featured_image_alt" placeholder="Cover image alt text (accessible description)" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 text-xs">
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-400">
                            <input type="checkbox" name="featured_image_illustrative" value="1">
                            Mark uploaded image as illustrative graphic
                        </label>
                    </div>
                    <textarea data-rich-editor name="body" rows="4" required placeholder="Article body (HTML is automatically sanitized against XSS)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2"></textarea>
                    <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2 text-sm">Save Article</button>
                </form>
            </details>

            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @can('cms.publish')
<form id="bulk-posts" method="post" action="{{ route('admin.cms.bulk','posts') }}" class="flex flex-wrap gap-3 p-2">
@csrf
<select name="action" aria-label="Bulk action for posts" class="text-slate-900"><option value="unpublish">Unpublish</option><option value="archive">Archive</option></select>
<button class="underline">Apply to selected posts</button>
</form>
@endcan
@forelse($posts as $p)
@can('cms.publish')
<label><input type="checkbox" form="bulk-posts" name="ids[]" value="{{ $p->id }}"> Select {{ $p->title }}</label>
@endcan
                    <div class="py-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold truncate">{{ $p->title }}</p>
                                <p class="text-[11px] text-slate-500">{{ str_replace('_', ' ', $p->category) }} &bull; Status: <strong>{{ strtoupper($p->status) }}</strong> &bull; /news/{{ $p->slug }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <a class="underline" href="{{ route('admin.cms.history', ['posts', $p]) }}">Review and history</a> <a href="{{ route('admin.cms.posts.preview', $p) }}" target="_blank" class="rounded border border-slate-300 dark:border-slate-700 px-2 py-0.5 text-[11px] font-semibold">Preview</a>
                                @can('cms.publish')
                                    @if($p->status !== 'published')
                                        <form method="POST" action="{{ route('admin.cms.posts.publish', $p) }}">
                                            @csrf
                                            <button type="submit" class="rounded bg-emerald-600 text-white px-2 py-0.5 text-[11px] font-semibold">Publish</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.cms.posts.unpublish', $p) }}">
                                            @csrf
                                            <button type="submit" class="rounded bg-amber-600 text-white px-2 py-0.5 text-[11px] font-semibold">Unpublish</button>
                                        </form>
                                    @endif
                                    @if($p->status !== 'archived')
                                        <form method="POST" action="{{ route('admin.cms.posts.archive', $p) }}">
                                            @csrf
                                            <button type="submit" class="rounded bg-slate-600 text-white px-2 py-0.5 text-[11px] font-semibold">Archive</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.cms.posts.delete', $p) }}" onsubmit="return confirm('Move this article to Trash? You can restore it later.');">
                                        @csrf
                                        <button type="submit" class="rounded border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-400 px-2 py-0.5 text-[11px] font-semibold">Trash</button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                        <details class="rounded-lg bg-slate-50 dark:bg-slate-950/60 p-2">
                            <summary class="cursor-pointer text-[11px] font-semibold text-[#14532D] dark:text-emerald-400">Edit Article</summary>
                            <form method="POST" action="{{ route('admin.cms.posts.update', $p) }}" enctype="multipart/form-data" class="mt-2 space-y-2">
                                @csrf
                                <input type="text" name="title" value="{{ $p->title }}" required class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">
                                <div class="grid grid-cols-2 gap-2">
                                    <select name="category" class="rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1">
                                        @foreach(['announcement', 'news', 'industry_update', 'training_notice', 'safety_campaign',...$extraCategories,$p->category] as $cat)
                                            <option value="{{ $cat }}" @selected($p->category === $cat)>{{ str_replace('_', ' ', ucfirst($cat)) }}</option>
                                        @endforeach
                                    </select>
                                    <select name="status" class="rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1">
                                        @foreach(['draft', 'pending_review', 'published', 'archived'] as $st)
                                            <option value="{{ $st }}" @selected($p->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input type="text" name="excerpt" value="{{ $p->excerpt }}" placeholder="Excerpt" class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1">
                                <div class="rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/70 p-2.5 space-y-2">
                                    <p class="font-semibold text-[11px] text-slate-700 dark:text-slate-300">Featured Cover Image</p>
                                    @if($p->featuredImageUrl())
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $p->featuredImageUrl() }}" alt="{{ $p->featured_image_alt ?: $p->title }}" class="h-14 w-24 rounded object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                            <div class="space-y-1 min-w-0">
                                                <p class="text-[11px] text-slate-500 truncate">{{ $p->featured_image }}</p>
                                                <label class="inline-flex items-center gap-1.5 text-[11px] text-red-600 dark:text-red-400 font-medium">
                                                    <input type="checkbox" name="remove_featured_image" value="1">
                                                    Remove current cover image
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <label class="block">
                                            <span class="text-[11px] text-slate-500">Upload New Image (JPG, PNG, WebP)</span>
                                            <input type="file" name="featured_image_file" accept="image/*" class="mt-0.5 block w-full text-[11px]">
                                        </label>
                                        <label class="block">
                                            <span class="text-[11px] text-slate-500">Or Select from Media Library</span>
                                            <select name="featured_media_id" class="mt-0.5 w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]">
                                                <option value="">-- Keep current / None --</option>
                                                @foreach($publishedMediaImages as $img)
                                                    <option value="{{ $img->id }}" @selected($p->featuredMediaId() === $img->id)>{{ $img->title }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    </div>
                                    <input type="text" name="featured_image_alt" value="{{ $p->featured_image_alt }}" placeholder="Cover image alt text" class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1 text-[11px]">
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-500">
                                        <input type="checkbox" name="featured_image_illustrative" value="1">
                                        Mark newly uploaded image as illustrative graphic
                                    </label>
                                </div>
                                <textarea data-rich-editor name="body" rows="3" required class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">{{ $p->body }}</textarea>
                                <button type="submit" class="rounded bg-[#14532D] text-white px-3 py-1 font-semibold">Update Article</button>
                            </form>
                        </details>
                    </div>
                @empty
                    <p class="py-4 text-slate-500">No articles match your filters.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $posts->links() }}</div>
        </div>

        {{-- CMS Pages Full Paginated Management --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-4" id="pages">CMS Pages ({{ $pages->total() }})</h2>
            <details class="mb-5 rounded-xl border border-slate-200 dark:border-slate-800 p-3.5">
                <summary class="cursor-pointer text-xs font-bold text-[#14532D] dark:text-emerald-400">+ Create New CMS Page</summary>
                <form method="POST" action="{{ route('admin.cms.pages.store') }}" class="mt-3 space-y-3 text-sm">
                    @csrf
                    <input type="text" name="title" required placeholder="Page Title" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="slug" placeholder="url-slug (optional)" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                        <select name="status" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                            <option value="draft">Draft</option>
                            <option value="pending_approval">Pending Approval</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                    <input type="text" name="excerpt" placeholder="Short Meta / Excerpt" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    <textarea data-rich-editor name="body" rows="4" required placeholder="Page body (XSS-sanitized)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2"></textarea>
                    <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2 text-sm">Save CMS Page</button>
                </form>
            </details>

            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @can('cms.publish')
<form id="bulk-pages" method="post" action="{{ route('admin.cms.bulk','pages') }}" class="flex flex-wrap gap-3 p-2">
@csrf
<select name="action" aria-label="Bulk action for pages" class="text-slate-900"><option value="unpublish">Unpublish</option><option value="archive">Archive</option></select>
<button class="underline">Apply to selected pages</button>
</form>
@endcan
@forelse($pages as $pg)
@can('cms.publish')
<label><input type="checkbox" form="bulk-pages" name="ids[]" value="{{ $pg->id }}"> Select {{ $pg->title }}</label>
@endcan
                    <div class="py-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold truncate">
                                    {{ $pg->title }}
                                    @if($pg->isSitePage())
                                        <span class="ml-1 inline-block rounded bg-emerald-100 text-[#14532D] px-1.5 py-0.5 text-[10px] font-bold">Site Page</span>
                                    @elseif($pg->is_system_page)
                                        <span class="ml-1 inline-block rounded bg-slate-100 text-slate-700 px-1.5 py-0.5 text-[10px] font-bold">Governance</span>
                                    @endif
                                </p>
                                <p class="font-mono text-[11px] text-slate-500">{{ $pg->publicPath() }} &bull; <strong>{{ strtoupper($pg->status) }}</strong></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('admin.cms.pages.edit', $pg) }}" class="rounded bg-[#14532D] text-white px-2.5 py-0.5 text-[11px] font-semibold">Edit Full Page</a>
                                @if($pg->isPublished())
                                    <a href="{{ $pg->publicUrl() }}" target="_blank" class="rounded border border-emerald-300 text-[#14532D] dark:text-emerald-400 px-2 py-0.5 text-[11px] font-semibold">Live</a>
                                @endif
                                <a class="underline" href="{{ route('admin.cms.history', ['pages', $pg]) }}">Review and history</a> <a href="{{ route('admin.cms.pages.preview', $pg) }}" target="_blank" class="rounded border border-slate-300 dark:border-slate-700 px-2 py-0.5 text-[11px] font-semibold">Preview</a>
                                @can('cms.publish')
                                    @if($pg->status !== 'published')
                                        <form method="POST" action="{{ route('admin.cms.pages.publish', $pg) }}">
                                            @csrf
                                            <button type="submit" class="rounded bg-emerald-600 text-white px-2 py-0.5 text-[11px] font-semibold">Publish</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.cms.pages.unpublish', $pg) }}">
                                            @csrf
                                            <button type="submit" class="rounded bg-amber-600 text-white px-2 py-0.5 text-[11px] font-semibold">Unpublish</button>
                                        </form>
                                    @endif
                                    @if($pg->status !== 'archived')
                                        <form method="POST" action="{{ route('admin.cms.pages.archive', $pg) }}">
                                            @csrf
                                            <button type="submit" class="rounded bg-slate-600 text-white px-2 py-0.5 text-[11px] font-semibold">Archive</button>
                                        </form>
                                    @endif
                                    @if(!$pg->is_system_page && !$pg->isSitePage())
                                        <form method="POST" action="{{ route('admin.cms.pages.delete', $pg) }}" onsubmit="return confirm('Move this page to Trash? You can restore it later.');">
                                            @csrf
                                            <button type="submit" class="rounded border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-400 px-2 py-0.5 text-[11px] font-semibold">Trash</button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        </div>
                        <details class="rounded-lg bg-slate-50 dark:bg-slate-950/60 p-2">
                            <summary class="cursor-pointer text-[11px] font-semibold text-[#14532D] dark:text-emerald-400">Quick Edit Inline</summary>
                            <form method="POST" action="{{ route('admin.cms.pages.update', $pg) }}" class="mt-2 space-y-2">
                                @csrf
                                <input type="text" name="title" value="{{ $pg->title }}" required class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" name="slug" value="{{ $pg->slug }}" @if($pg->is_system_page) readonly @endif required class="rounded border border-slate-300 dark:border-slate-700 {{ $pg->is_system_page ? 'bg-slate-100 dark:bg-slate-800 text-slate-500' : 'bg-white dark:bg-slate-900' }} px-2 py-1 font-mono">
                                    <select name="status" class="rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1">
                                        @foreach(['draft', 'pending_approval', 'published', 'archived'] as $st)
                                            <option value="{{ $st }}" @selected($pg->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input type="text" name="excerpt" value="{{ $pg->excerpt }}" placeholder="Excerpt" class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1">
                                <textarea data-rich-editor name="body" rows="3" @if(!$pg->isSitePage()) required @endif class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">{{ $pg->body }}</textarea>
                                <button type="submit" class="rounded bg-[#14532D] text-white px-3 py-1 font-semibold">Update Page</button>
                            </form>
                        </details>
                    </div>
                @empty
                    <p class="py-4 text-slate-500">No CMS pages match your filters.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pages->links() }}</div>
        </div>

        {{-- FAQs Full Paginated Management with Reordering --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <h2 class="font-bold text-base" id="faqs">Frequently Asked Questions ({{ $faqs->total() }})</h2>
            <details class="rounded-xl border border-slate-200 dark:border-slate-800 p-3.5">
                <summary class="cursor-pointer text-xs font-bold text-[#14532D] dark:text-emerald-400">+ Add New FAQ</summary>
                <form method="POST" action="{{ route('admin.cms.faqs.store') }}" class="mt-3 space-y-2.5 text-xs">
                    @csrf
                    <input type="text" name="category" value="membership" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5">
                    <input type="text" name="question" required placeholder="Question" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5">
                    <textarea data-rich-editor name="answer" rows="2" required placeholder="Answer" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5"></textarea>
                    <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-4 py-1.5">Save FAQ</button>
                </form>
            </details>

            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @forelse($faqs as $fq)
                    <div class="py-2.5 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold truncate">#{{ $fq->sort_order }} &mdash; {{ $fq->question }}</p>
                                <p class="text-[11px] text-slate-500">{{ $fq->category }} &bull; {{ $fq->is_published ? 'Published' : 'Hidden' }}</p>
                            </div>
                            <div class="flex items-center gap-1">
                                <form method="POST" action="{{ route('admin.cms.faqs.reorder', $fq) }}">
                                    @csrf
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" title="Move Up" class="rounded border border-slate-300 dark:border-slate-700 px-1.5 py-0.5 text-[11px]">&uarr;</button>
                                </form>
                                <form method="POST" action="{{ route('admin.cms.faqs.reorder', $fq) }}">
                                    @csrf
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" title="Move Down" class="rounded border border-slate-300 dark:border-slate-700 px-1.5 py-0.5 text-[11px]">&darr;</button>
                                </form>
                                @can('cms.publish')
                                    <form method="POST" action="{{ route('admin.cms.faqs.toggle', $fq) }}">
                                        @csrf
                                        <button type="submit" class="rounded border border-slate-300 dark:border-slate-700 px-2 py-0.5 text-[11px] font-semibold">
                                            {{ $fq->is_published ? 'Hide' : 'Publish' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.cms.faqs.delete', $fq) }}" onsubmit="return confirm('Move this FAQ to Trash? You can restore it later.');">
                                        @csrf
                                        <button type="submit" class="rounded border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-400 px-2 py-0.5 text-[11px] font-semibold">Trash</button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                        <details class="rounded-lg bg-slate-50 dark:bg-slate-950/60 p-2">
                            <summary class="cursor-pointer text-[11px] font-semibold text-[#14532D] dark:text-emerald-400">Edit FAQ</summary>
                            <a class="underline" href="{{ route('admin.cms.history', ['faqs',$fq]) }}">Revision history</a>
                            <form method="POST" action="{{ route('admin.cms.faqs.update', $fq) }}" class="mt-2 space-y-2">
                                @csrf
                                <input type="text" name="category" value="{{ $fq->category }}" required class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1">
                                <input type="text" name="question" value="{{ $fq->question }}" required class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1">
                                <textarea data-rich-editor name="answer" rows="2" required class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1">{{ $fq->answer }}</textarea>
                                <button type="submit" class="rounded bg-[#14532D] text-white px-3 py-1 font-semibold">Update FAQ</button>
                            </form>
                        </details>
                    </div>
                @empty
                    <p class="py-4 text-slate-500">No FAQs match your filters.</p>
                @endforelse
            </div>
            <div>{{ $faqs->links() }}</div>
        </div>

        {{-- Member Announcements & Media Upload --}}
        <div class="space-y-6">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <h2 class="font-bold text-base mb-4">Post Member Dashboard Announcement</h2>
                <form method="POST" action="{{ route('admin.cms.announcements.store') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                    <label>Notice PDF <input type="file" name="attachment" accept="application/pdf"></label>
                    <label><input type="checkbox" name="hidden" value="1"> Save without publishing</label>
                    @csrf
                    <label>Audience
                        <select name="audience" class="text-slate-900">
                            @foreach(\App\Models\Announcement::AUDIENCES as $audience)<option @selected($audience==='members')>{{ $audience }}</option>@endforeach
                        </select>
                    </label>
                    <label>Category <select name="category" class="text-slate-900">
                        @foreach(\App\Models\Announcement::CATEGORIES as $category)<option>{{ $category }}</option>@endforeach
                    </select></label>
                    <label class="block">Priority <input class="text-slate-900" name="priority" type="number" min="0" max="2" value="0"></label>
                    <label class="block">Publish in Lagos time <input class="text-slate-900" type="datetime-local" name="published_at"></label>
                    <label class="block">Expire in Lagos time <input class="text-slate-900" type="datetime-local" name="expires_at"></label>
                    <input type="text" name="title" required placeholder="Announcement Title" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    <textarea name="body" rows="3" required placeholder="Announcement message..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2"></textarea>
                    <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2 text-sm">Publish to selected audience</button>
                </form>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <h2 class="font-bold text-base mb-4">Upload Media Gallery Item</h2>
                @include('admin.operations.upload')
            </div>
        </div>

        {{-- Recent Contact Enquiries --}}
        <div id="enquiries" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-4">Contact &amp; Directory Enquiries ({{ $enquiries->total() }})</h2>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @forelse($enquiries as $eq)
                    <div class="py-3 space-y-2">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $eq->status === 'resolved' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                        {{ $eq->status }}
                                    </span>
                                    <p class="font-bold">{{ $eq->subject }}</p>
                                    @if($eq->targetMember)
                                        <span class="rounded bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 text-[10px] text-slate-600 dark:text-slate-300">Directory: {{ $eq->targetMember->display_name }}</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">
                                    <strong>{{ $eq->name }}</strong>
                                    &bull; <a href="mailto:{{ $eq->email }}" class="underline hover:text-[#14532D] dark:hover:text-emerald-400">{{ $eq->email }}</a>
                                    @if($eq->phone)
                                        &bull; <a href="tel:{{ $eq->phone }}" class="underline hover:text-[#14532D] dark:hover:text-emerald-400">{{ $eq->phone }}</a>
                                    @endif
                                    &bull; {{ $eq->created_at?->format('d M Y, H:i') }}
                                </p>
                                <p class="text-slate-700 dark:text-slate-300 mt-1.5 whitespace-pre-line">{{ $eq->message }}</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if($eq->status !== 'resolved')
                                    <form method="POST" action="{{ route('admin.cms.enquiries.resolve', $eq) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 font-semibold">Resolve</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <details class="rounded-lg bg-slate-50 dark:bg-slate-950/60 p-2.5">
                            <summary class="cursor-pointer text-[11px] font-semibold text-[#14532D] dark:text-emerald-400">Reply by Email</summary>
                            <form method="POST" action="{{ route('admin.cms.enquiries.reply', $eq) }}" class="mt-2 space-y-2">
                                @csrf
                                <textarea name="reply_message" rows="3" required minlength="5" maxlength="3000" placeholder="Write official ABSID Secretariat response to {{ $eq->name }}..." class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 text-xs"></textarea>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-400">
                                        <input type="hidden" name="mark_resolved" value="0">
                                        <input type="checkbox" name="mark_resolved" value="1" checked>
                                        Mark enquiry as resolved
                                    </label>
                                    <button type="submit" class="rounded-lg bg-[#14532D] hover:bg-[#16A34A] text-white px-3 py-1 font-semibold">Send Reply</button>
                                </div>
                            </form>
                        </details>
                    </div>
                @empty
                    <p class="text-slate-500">No enquiries received yet.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $enquiries->links() }}</div>
        </div>

        {{-- Support Tickets --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-4">Member Support Tickets ({{ $tickets->total() }})</h2>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @forelse($tickets as $t)
                    <div class="py-2.5 space-y-1.5">
                        <p class="font-bold">{{ $t->subject }} <span class="font-mono text-slate-500">({{ $t->reference }} &bull; {{ $t->status }})</span></p>
                        <p class="text-slate-600 dark:text-slate-400">{{ $t->message }}</p>
                        <form method="POST" action="{{ route('admin.cms.tickets.reply', $t) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="admin_reply" value="{{ $t->admin_reply }}" required placeholder="Reply to member..." class="flex-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1">
                            <select name="status" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1">
                                <option value="resolved">Resolved</option>
                                <option value="in_progress">In Progress</option>
                                <option value="closed">Closed</option>
                            </select>
                            <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1 font-semibold">Reply</button>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-500">No support tickets submitted.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $tickets->links() }}</div>
        </div>
    </div>

    {{-- Soft-Deleted CMS Content & Restore --}}
    @can('cms.publish')
        @php
            $trashedTotal = ($trashedPosts ?? collect())->count() + ($trashedPages ?? collect())->count() + ($trashedFaqs ?? collect())->count();
        @endphp
        @if($trashedTotal > 0)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <details open>
                    <summary class="cursor-pointer font-bold text-sm text-slate-700 dark:text-slate-200">
                        Trashed CMS Content ({{ $trashedTotal }}) — Restore as Draft
                    </summary>
                    <div class="mt-4 divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        @foreach($trashedPosts as $tp)
                            <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                                <span><strong class="uppercase text-[10px] text-slate-500 mr-1.5">Post</strong> {{ $tp->title }} <span class="text-slate-400">&bull; Trashed {{ $tp->deleted_at?->diffForHumans() }}</span></span>
                                <form method="POST" action="{{ route('admin.cms.trash.restore', ['posts', $tp->id]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1 font-semibold">Restore</button>
                                </form>
                            </div>
                        @endforeach
                        @foreach($trashedPages as $tpg)
                            <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                                <span><strong class="uppercase text-[10px] text-slate-500 mr-1.5">Page</strong> {{ $tpg->title }} <span class="text-slate-400">&bull; Trashed {{ $tpg->deleted_at?->diffForHumans() }}</span></span>
                                <form method="POST" action="{{ route('admin.cms.trash.restore', ['pages', $tpg->id]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1 font-semibold">Restore</button>
                                </form>
                            </div>
                        @endforeach
                        @foreach($trashedFaqs as $tfq)
                            <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                                <span><strong class="uppercase text-[10px] text-slate-500 mr-1.5">FAQ</strong> {{ $tfq->question }} <span class="text-slate-400">&bull; Trashed {{ $tfq->deleted_at?->diffForHumans() }}</span></span>
                                <form method="POST" action="{{ route('admin.cms.trash.restore', ['faqs', $tfq->id]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1 font-semibold">Restore</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </details>
            </div>
        @endif
    @endcan
</div>
@endsection
