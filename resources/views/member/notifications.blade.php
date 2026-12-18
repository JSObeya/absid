@extends('layouts.dashboard')
@section('title', 'Notifications — ABSID')
@section('page_title', 'Notification Centre')

@section('content')
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold">Recent Notifications</h2>
        <form method="POST" action="{{ route('member.notifications.read') }}">
            @csrf
            <button type="submit" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">Mark all as read</button>
        </form>
    </div>
    <div class="divide-y divide-slate-200 dark:divide-slate-800">
        @forelse($notifications as $n)
            <div class="py-3.5 {{ $n->read_at ? 'opacity-75' : '' }}">
                <p class="text-sm font-bold">{{ $n->data['title'] ?? 'Portal Notification' }}</p>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5">{{ $n->data['message'] ?? '' }}</p>
                <p class="text-xs text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-500 py-4">No notifications yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
