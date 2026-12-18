@extends('layouts.dashboard')
@section('title', 'Immutable Audit Logs — ABSID Admin')
@section('page_title', 'Security & Governance Audit Trail')

@section('content')
<div class="space-y-4">
    <form method="GET" action="{{ route('admin.audit.index') }}" class="flex gap-2 max-w-md">
        <input type="text" name="event" value="{{ request('event') }}" placeholder="Filter event (e.g. payment, application, security)" class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm">
        <button type="submit" class="rounded-xl bg-[#14532D] text-white px-4 py-2 text-sm font-semibold">Filter</button>
    </form>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-950 uppercase text-slate-500">
                <tr><th class="px-4 py-3">Timestamp (UTC)</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Actor</th><th class="px-4 py-3">IP</th><th class="px-4 py-3">Details</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-slate-500">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-2.5 font-mono font-bold text-[#14532D] dark:text-emerald-400">{{ $log->event }}</td>
                        <td class="px-4 py-2.5">{{ $log->actor_name }}</td>
                        <td class="px-4 py-2.5 font-mono">{{ $log->ip_address ?: 'CLI' }}</td>
                        <td class="px-4 py-2.5 font-mono text-[11px] max-w-md truncate">{{ $log->new_values ? json_encode($log->new_values) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No audit records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $logs->links() }}</div>
</div>
@endsection
