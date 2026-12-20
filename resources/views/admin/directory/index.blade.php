@extends('layouts.dashboard')
@section('title', 'Directory Listing Moderation — ABSID Admin')
@section('page_title', 'Public Directory Listing Approvals')

@section('content')
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 dark:bg-slate-950 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-5 py-3">Member / Business</th>
                <th class="px-5 py-3">Consent</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Moderation</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($listings as $l)
                <tr>
                    <td class="px-5 py-3">
                        <p class="font-bold">{{ $l->business_name ?: $l->member->display_name }}</p>
                        <p class="text-xs text-slate-500">{{ $l->member->registration_number }} &bull; {{ $l->state }}</p>
                    </td>
                    <td class="px-5 py-3 text-xs">{{ $l->consent_given ? 'Opted In' : 'Withdrawn' }}</td>
                    <td class="px-5 py-3 text-xs font-semibold uppercase">{{ str_replace('_', ' ', $l->approval_status) }}</td>
                    <td class="px-5 py-3 text-right space-x-2">
                        <form method="POST" action="{{ route('admin.directory.moderate', $l) }}" class="inline-flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="action" value="approve">
                            <label class="inline-flex items-center gap-1 text-xs"><input type="checkbox" name="is_featured" value="1" @checked($l->is_featured)> Featured</label>
                            <button type="submit" class="rounded-lg bg-emerald-600 text-white px-3 py-1 text-xs font-semibold">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.directory.moderate', $l) }}" class="inline">
                            @csrf
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="rounded-lg border border-rose-300 text-rose-600 px-3 py-1 text-xs font-semibold">Reject</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No member directory submissions yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $listings->links() }}</div>
@endsection
