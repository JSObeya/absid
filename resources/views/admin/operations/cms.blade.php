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
        @if($posts->isNotEmpty())
            <div class="mt-5 pt-4 border-t border-slate-200 dark:border-slate-800 divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @foreach($posts->take(8) as $p)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="truncate"><strong>{{ $p->title }}</strong> <span class="text-slate-500">({{ $p->status }})</span></span>
                        @if($p->status !== 'published' && auth()->user()->can('cms.publish'))
                            <form method="POST" action="{{ route('admin.cms.posts.publish', $p) }}">
                                @csrf
                                <button type="submit" class="rounded bg-emerald-600 text-white px-2.5 py-1 font-semibold">Publish</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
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
        @if($pages->isNotEmpty())
            <div class="mt-5 pt-4 border-t border-slate-200 dark:border-slate-800 divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @foreach($pages->take(8) as $pg)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="truncate"><strong>{{ $pg->title }}</strong> <span class="font-mono text-slate-500">(/p/{{ $pg->slug }} &bull; {{ $pg->status }})</span></span>
                        @if($pg->status !== 'published' && auth()->user()->can('cms.publish'))
                            <form method="POST" action="{{ route('admin.cms.pages.publish', $pg) }}">
                                @csrf
                                <button type="submit" class="rounded bg-emerald-600 text-white px-2.5 py-1 font-semibold">Publish</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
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
                <div class="py-2.5 flex items-start justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $eq->subject }} <span class="font-normal text-slate-500">— {{ $eq->name }} ({{ $eq->email }})</span></p>
                        <p class="text-slate-600 dark:text-slate-400 mt-0.5">{{ $eq->message }}</p>
                    </div>
                    @if($eq->status !== 'resolved')
                        <form method="POST" action="{{ route('admin.cms.enquiries.resolve', $eq) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-600 text-white px-2.5 py-1 font-semibold">Resolve</button>
                        </form>
                    @else
                        <span class="text-emerald-600 font-semibold">Resolved</span>
                    @endif
                </div>
            @empty
                <p class="text-slate-500">No enquiries received yet.</p>
            @endforelse
        </div>
    </div>

    {{-- Media Gallery Upload --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Upload Media Gallery Item</h2>
        <form method="POST" action="{{ route('admin.cms.media.store') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf
            <input type="text" name="title" required placeholder="Photo Title" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <input type="text" name="alt_text" required placeholder="Accessible Alt Text (required for WCAG 2.2 AA)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <input type="text" name="caption" placeholder="Caption (optional)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <input type="file" name="image" required accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs">
            <div class="flex gap-4">
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_illustrative" value="1"> Illustrative image</label>
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_published" value="1" checked> Publish immediately</label>
            </div>
            <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-4 py-2 text-sm">Upload Media</button>
        </form>
    </div>

    {{-- FAQs & Support Tickets --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
        <div>
            <h2 class="font-bold text-base mb-3">Add FAQ</h2>
            <form method="POST" action="{{ route('admin.cms.faqs.store') }}" class="space-y-2.5 text-xs">
                @csrf
                <input type="text" name="category" value="membership" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5">
                <input type="text" name="question" required placeholder="Question" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5">
                <textarea name="answer" rows="2" required placeholder="Answer" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5"></textarea>
                <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-4 py-1.5">Save FAQ</button>
            </form>
            @if($faqs->isNotEmpty())
                <div class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800 divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                    @foreach($faqs->take(8) as $fq)
                        <div class="py-1.5 flex items-center justify-between gap-2">
                            <span class="truncate">{{ $fq->question }}</span>
                            @can('cms.publish')
                                <form method="POST" action="{{ route('admin.cms.faqs.toggle', $fq) }}">
                                    @csrf
                                    <button type="submit" class="rounded border border-slate-300 dark:border-slate-700 px-2 py-0.5 text-[11px] font-semibold">
                                        {{ $fq->is_published ? 'Hide' : 'Publish' }}
                                    </button>
                                </form>
                            @endcan
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
            <h2 class="font-bold text-base mb-3">Member Support Tickets</h2>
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
        </div>
    </div>
</div>
@endsection
