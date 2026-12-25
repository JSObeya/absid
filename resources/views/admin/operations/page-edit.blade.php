@extends('layouts.dashboard')
@section('title', 'Edit Page: '.$page->title.' — ABSID Admin')
@section('page_title', 'Edit Website Page')

@section('content')
<template id="available-images">
@foreach(\App\Models\MediaItem::where('is_published', true)->whereNull('archived_at')->where('mime', 'like', 'image/%')->get() as $image)
<option value="{{ route('media.file', $image, false) }}">{{ $image->title }}</option>
@endforeach
</template>

<div class="max-w-5xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $page->isSitePage() ? 'bg-emerald-100 text-[#14532D]' : 'bg-slate-100 text-slate-700' }}">
                    {{ $page->isSitePage() ? 'Core Site Page' : ($page->is_system_page ? 'Governance Page' : 'Custom Page') }}
                </span>
                <span class="font-mono text-xs text-slate-500">{{ $page->publicPath() }}</span>
                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-[11px] font-semibold uppercase">{{ $page->status }}</span>
            </div>
            <h2 class="text-xl font-extrabold text-[#0F172A] dark:text-white mt-1.5">{{ $page->title }}</h2>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('admin.cms.index') }}#pages" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                &larr; All Pages
            </a>
            <a href="{{ route('admin.cms.history', ['pages', $page]) }}" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                Revisions &amp; Workflow
            </a>
            <a href="{{ route('admin.cms.pages.preview', $page) }}" target="_blank" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                Preview
            </a>
            @if($page->isPublished())
                <a href="{{ $page->publicUrl() }}" target="_blank" class="rounded-lg bg-[#14532D] text-white px-3.5 py-2 font-semibold hover:bg-[#16A34A]">
                    View Live Page &rarr;
                </a>
            @endif
        </div>
    </div>

    @if($page->slug === 'home')
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-950/30 dark:border-emerald-900 p-4 text-sm text-emerald-900 dark:text-emerald-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <strong>Homepage Layout, Banners &amp; Navigation:</strong> Edit the title, intro, and optional announcement content below, or manage hero banners, section order, and header/footer menus in the Layout Editor.
            </div>
            <a href="{{ route('admin.cms.layout') }}" class="shrink-0 rounded-lg bg-[#14532D] text-white px-3.5 py-2 text-xs font-bold hover:bg-[#16A34A]">
                Open Homepage Layout &amp; Menus &rarr;
            </a>
        </div>
    @elseif($page->isSitePage())
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 p-4 text-xs text-slate-600 dark:text-slate-300">
            <strong>Core Site Page:</strong> Updates to the <strong>Page Title</strong>, <strong>Subtitle / Excerpt</strong>, <strong>Page Body</strong>, and <strong>SEO Metadata</strong> appear directly on <code>{{ $page->publicPath() }}</code> once published, while preserving live interactive portal components (forms, tables, search, and verified records).
        </div>
    @endif

    <form method="POST" action="{{ route('admin.cms.pages.update', $page) }}" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5 text-sm">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label for="page_title" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">Page Heading / Title</label>
                <input id="page_title" type="text" name="title" value="{{ old('title', $page->title) }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label for="page_status" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">Publication Status</label>
                <select id="page_status" name="status" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2.5 text-sm">
                    @foreach(['draft', 'pending_approval', 'published', 'archived'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $page->status) === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="page_slug" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">URL Slug</label>
                <input id="page_slug" type="text" name="slug" value="{{ old('slug', $page->slug) }}" @if($page->is_system_page) readonly @endif required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 {{ $page->is_system_page ? 'bg-slate-100 dark:bg-slate-800 text-slate-500 cursor-not-allowed' : 'bg-white dark:bg-slate-950' }} px-3.5 py-2.5 text-sm font-mono">
                @if($page->is_system_page)
                    <p class="text-[11px] text-slate-500 mt-1">System page URL slug is locked to keep navigation links working.</p>
                @endif
            </div>

            <div class="md:col-span-2">
                <label for="page_excerpt" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">Subtitle / Lead Summary</label>
                <textarea id="page_excerpt" name="excerpt" rows="2" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('excerpt', $page->excerpt) }}</textarea>
            </div>
        </div>

        <div>
            <label for="page_body" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                Page Content {{ $page->isSitePage() ? '(Optional Rich Text Block — Automatically Sanitized)' : '(Rich Text — Automatically Sanitized)' }}
            </label>
            <textarea id="page_body" data-rich-editor name="body" rows="12" @if(!$page->isSitePage()) required @endif class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2.5 text-sm">{{ old('body', $page->body) }}</textarea>
        </div>

        @if(in_array($page->slug, ['home', 'about'], true) && (auth()->user()->can('settings.manage') || auth()->user()->can('cms.publish')))
            @php
                $vmoVision = \App\Models\SystemSetting::getValue('org_vision', '');
                $vmoMission = \App\Models\SystemSetting::getValue('org_mission', '');
                $vmoObjectives = \App\Models\SystemSetting::getValue('org_objectives', []);
                $vmoObjectivesText = is_array($vmoObjectives) ? implode("\n", $vmoObjectives) : '';
            @endphp
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-[#14532D] dark:text-emerald-400">Official Vision, Mission &amp; Objectives (Shared Across Home &amp; About Pages)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Changes saved here update the Vision, Mission, and 7 Objectives cards on both the Homepage and About ABSID page.</p>
                </div>
                <div>
                    <label for="org_vision" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">A. Vision</label>
                    <textarea id="org_vision" name="org_vision" rows="2" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('org_vision', $vmoVision) }}</textarea>
                </div>
                <div>
                    <label for="org_mission" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">B. Mission</label>
                    <textarea id="org_mission" name="org_mission" rows="2" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('org_mission', $vmoMission) }}</textarea>
                </div>
                <div>
                    <label for="org_objectives_text" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">C. Objectives (One Objective Per Line)</label>
                    <textarea id="org_objectives_text" name="org_objectives_text" rows="7" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('org_objectives_text', $vmoObjectivesText) }}</textarea>
                </div>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-200 dark:border-slate-800 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="meta_title" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">SEO Browser Tab Title (Optional)</label>
                <input id="meta_title" type="text" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" placeholder="{{ $page->title }} — ABSID" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="meta_description" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">SEO Meta Description (Optional)</label>
                <input id="meta_description" type="text" name="meta_description" value="{{ old('meta_description', $page->meta_description) }}" placeholder="Short summary for search engines" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-500">Every save records a version snapshot in Revision History and logs an audit entry.</p>
            <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-bold px-6 py-2.5 text-sm transition">
                Save Page Changes
            </button>
        </div>
    </form>
</div>
@endsection
