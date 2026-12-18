@extends('layouts.dashboard')
@section('title', 'CMS, News & Enquiries — ABSID Admin')
@section('page_title', 'Content Management, News & Public Enquiries')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Publish News / Post --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Create News Article / Announcement</h2>
        <form method="POST" action="{{ route('admin.cms.posts.store') }}" class="space-y-3 text-sm">
            @csrf
            <input type="text" name="title" required placeholder="Article Headline" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
            <div class="grid grid-cols-2 gap-2">
                <select name="category" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    <option value="announcement">Public Announcement</option>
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
            <textarea name="body" rows="4" required placeholder="Article body (HTML is automatically sanitized against XSS)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2"></textarea>
            <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2 text-sm">Save Article</button>
        </form>
    </div>

    {{-- Create / Edit CMS Page --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Manage CMS Page</h2>
        <form method="POST" action="{{ route('admin.cms.pages.store') }}" class="space-y-3 text-sm">
            @csrf
            <input type="text" name="title" required placeholder="Page Title" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="slug" placeholder="url-slug (optional)" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                <select name="status" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                </select>
            </div>
            <textarea name="body" rows="4" required placeholder="Page body (XSS-sanitized)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2"></textarea>
            <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2 text-sm">Save CMS Page</button>
        </form>
    </div>

    {{-- Member Announcements --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Post Member Dashboard Announcement</h2>
        <form method="POST" action="{{ route('admin.cms.announcements.store') }}" class="space-y-3 text-sm">
            @csrf
            <input type="text" name="title" required placeholder="Announcement Title" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
            <textarea name="body" rows="3" required placeholder="Announcement message..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2"></textarea>
            <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2 text-sm">Publish to Dashboard</button>
        </form>
    </div>

    {{-- Recent Contact Enquiries --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Recent Contact &amp; Directory Enquiries</h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
            @forelse($enquiries as $eq)
                <div class="py-2.5">
                    <p class="font-bold">{{ $eq->subject }} <span class="font-normal text-slate-500">— {{ $eq->name }} ({{ $eq->email }})</span></p>
                    <p class="text-slate-600 dark:text-slate-400 mt-0.5">{{ $eq->message }}</p>
                </div>
            @empty
                <p class="text-slate-500">No enquiries received yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
