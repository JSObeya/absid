@extends('layouts.dashboard')
@section('title', 'Immutable Audit Logs — ABSID Admin')
@section('page_title', 'Security & Governance Audit Trail')

@section('content')
@php
    $f = $filters ?? ['event' => request('event', ''), 'category' => request('category', ''), 'actor' => request('actor', ''), 'date_from' => request('date_from', ''), 'date_to' => request('date_to', '')];
    $hasFilters = collect($f)->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty();
@endphp
<div class="space-y-4">
    {{-- Multi-Filter Bar & Filtered CSV Export --}}
    <form method="GET" action="{{ route('admin.audit.index') }}" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-3 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
            <select name="category" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                <option value="">All Categories</option>
                @foreach([
                    'security' => 'Security & Accounts',
                    'governance' => 'Executive Governance',
                    'application' => 'Membership Applications',
                    'payment' => 'Payments & Finance',
                    'certificate' => 'Certificates & IDs',
                    'cms' => 'CMS & Content',
                    'training' => 'Training & Events',
                    'resource' => 'Technical Resources',
                    'notification' => 'Notifications',
                    'settings' => 'System Settings',
                    'audit' => 'Audit Exports',
                ] as $catKey => $catLabel)
                    <option value="{{ $catKey }}" @selected($f['category'] === $catKey)>{{ $catLabel }}</option>
                @endforeach
            </select>
            <input type="text" name="event" value="{{ $f['event'] }}" placeholder="Event keyword (e.g. soft_deleted, login)" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
            <input type="text" name="actor" value="{{ $f['actor'] }}" placeholder="Actor name or email" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
            <input type="date" name="date_from" value="{{ $f['date_from'] }}" aria-label="From date" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
            <input type="date" name="date_to" value="{{ $f['date_to'] }}" aria-label="To date" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2 font-semibold">Apply Filters</button>
                @if($hasFilters)
                    <a href="{{ route('admin.audit.index') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-2 font-semibold">Reset</a>
                @endif
                <span class="text-slate-500">Showing <strong>{{ number_format($totalMatching ?? $logs->total()) }}</strong> immutable audit record(s)</span>
            </div>
            <a href="{{ route('admin.audit.export.csv', request()->query()) }}" data-no-spinner class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-2 font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                Export Filtered CSV
            </a>
        </div>
    </form>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-950 uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Timestamp (UTC)</th>
                    <th class="px-4 py-3">Event</th>
                    <th class="px-4 py-3">Actor</th>
                    <th class="px-4 py-3">Entity</th>
                    <th class="px-4 py-3">IP</th>
                    <th class="px-4 py-3">Change Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-slate-500 whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-2.5 font-mono font-bold text-[#14532D] dark:text-emerald-400 whitespace-nowrap">{{ $log->event }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap">{{ $log->actor_name }}</td>
                        <td class="px-4 py-2.5 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                            {{ $log->auditable_type ? class_basename($log->auditable_type).'#'.$log->auditable_id : '—' }}
                        </td>
                        <td class="px-4 py-2.5 font-mono whitespace-nowrap">{{ $log->ip_address ?: 'CLI' }}</td>
                        <td class="px-4 py-2.5 max-w-md">
                            @if($log->old_values || $log->new_values)
                                <details>
                                    <summary class="cursor-pointer font-mono text-[11px] text-slate-600 dark:text-slate-300 truncate max-w-sm">
                                        {{ $log->new_values ? json_encode($log->new_values) : json_encode($log->old_values) }}
                                    </summary>
                                    <div class="mt-2 space-y-1.5 text-[11px]">
                                        @if($log->old_values)
                                            <div>
                                                <span class="font-bold text-rose-600 dark:text-rose-400">Before:</span>
                                                <pre class="mt-0.5 rounded bg-slate-100 dark:bg-slate-950 p-2 overflow-x-auto">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </div>
                                        @endif
                                        @if($log->new_values)
                                            <div>
                                                <span class="font-bold text-emerald-700 dark:text-emerald-400">After:</span>
                                                <pre class="mt-0.5 rounded bg-slate-100 dark:bg-slate-950 p-2 overflow-x-auto">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </div>
                                        @endif
                                    </div>
                                </details>
                            @else
                                <span class="text-slate-400">&mdash;</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No audit records match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $logs->links() }}</div>
</div>
@endsection
