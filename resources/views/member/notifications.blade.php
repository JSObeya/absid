@extends('layouts.dashboard')
@section('title', 'Notifications — ABSID')
@section('page_title', 'Notification Centre')

@section('content')
<div class="space-y-6">
    {{-- Email Delivery Preference --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold">Notification Delivery Preferences</h2>
            <p class="text-xs text-slate-500 mt-0.5">In-portal alerts are always active. Choose whether you also receive email copies of portal notifications.</p>
        </div>
        <form method="POST" action="{{ route('member.notifications.preferences') }}" class="flex items-center gap-3 text-xs">
            @csrf
            <input type="hidden" name="email_enabled" value="0">
            <label class="inline-flex items-center gap-2 font-semibold cursor-pointer">
                <input type="checkbox" name="email_enabled" value="1" @checked($emailEnabled ?? true)>
                Receive Email Copies
            </label>
            <button type="submit" class="rounded-lg bg-[#14532D] hover:bg-[#16A34A] text-white px-3.5 py-1.5 font-semibold">Save</button>
        </form>
    </div>

    {{-- Admin Targeted Notification Broadcast --}}
    @if(!empty($canBroadcast))
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <details>
                <summary class="cursor-pointer font-bold text-sm text-[#14532D] dark:text-emerald-400">
                    + Send Portal &amp; Email Notification Broadcast (Officials)
                </summary>
                <form method="POST" action="{{ route('admin.notifications.broadcast') }}" class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3 text-xs" x-data="{ audience: 'all_active_members' }">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="block">
                            <span class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Target Audience *</span>
                            <select name="audience" x-model="audience" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                                <option value="all_active_members">All Active Registered Members</option>
                                <option value="officials">All Officials &amp; Executive Council</option>
                                <option value="category">Specific Membership Category</option>
                                <option value="all_users">All Active Portal Users</option>
                            </select>
                        </label>
                        <label class="block" x-show="audience === 'category'" x-cloak>
                            <span class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Membership Category *</span>
                            <select name="category_id" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                                @foreach($categories ?? [] as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <label class="block">
                        <span class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Notification Title *</span>
                        <input type="text" name="title" required maxlength="160" placeholder="e.g. Scheduled Q1 Installer Safety Briefing" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                    </label>
                    <label class="block">
                        <span class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Message *</span>
                        <textarea name="message" rows="3" required maxlength="2000" placeholder="Enter the official message to send to recipients..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm"></textarea>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="action_label" maxlength="60" placeholder="Optional Button Label (e.g. View Training)" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                        <input type="url" name="action_url" maxlength="500" placeholder="Optional Action URL (https://absid.org/...)" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-5 py-2 font-semibold text-sm">
                        Queue Notification Broadcast
                    </button>
                </form>
            </details>
        </div>
    @endif

    {{-- Notification Inbox --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-lg font-bold">
                Recent Notifications
                @if(($unreadCount ?? 0) > 0)
                    <span class="ml-1.5 rounded-full bg-[#FACC15] text-[#0F172A] px-2 py-0.5 text-xs font-extrabold">{{ $unreadCount }} unread</span>
                @endif
            </h2>
            @if(($unreadCount ?? 0) > 0)
                <form method="POST" action="{{ route('member.notifications.read') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">Mark all as read</button>
                </form>
            @endif
        </div>
        <div class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($notifications as $n)
                @php
                    $isUnread = $n->read_at === null;
                    $category = $n->data['category'] ?? 'general';
                @endphp
                <div class="py-4 flex flex-wrap items-start justify-between gap-3 {{ $isUnread ? '' : 'opacity-75' }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($isUnread)
                                <span class="h-2 w-2 rounded-full bg-[#16A34A] shrink-0" aria-label="Unread"></span>
                            @endif
                            <p class="text-sm font-bold">{{ $n->data['title'] ?? 'Portal Notification' }}</p>
                            <span class="rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 px-2 py-0.5 text-[10px] font-semibold uppercase">{{ $category }}</span>
                        </div>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ $n->data['message'] ?? '' }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                            <span class="text-slate-400">{{ $n->created_at->diffForHumans() }}</span>
                            @if(!empty($n->data['action_url']))
                                <a href="{{ $n->data['action_url'] }}" class="font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">
                                    {{ $n->data['action_label'] ?? 'Open Link' }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                    @if($isUnread)
                        <form method="POST" action="{{ route('member.notifications.read-one', $n->id) }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-300 dark:border-slate-700 px-2.5 py-1 text-[11px] font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                                Mark read
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500 py-4">No notifications yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $notifications->links() }}</div>
    </div>
</div>
@endsection
