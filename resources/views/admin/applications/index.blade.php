@extends('layouts.dashboard')
@section('title', 'Membership Applications — ABSID Admin')
@section('page_title', 'Membership Applications & Endorsements')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.applications.index') }}" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 grid grid-cols-1 sm:grid-cols-5 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search reference, name, email..." class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
        <select name="status" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <option value="">All Statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
        <select name="category_id" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected((int) request('category_id') === $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-4 py-2 text-sm">Filter</button>
        <a href="{{ route('admin.applications.export.csv', request()->query()) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">Export Filtered CSV</a>
    </form>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 dark:bg-slate-950 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Reference</th>
                    <th class="px-5 py-3">Applicant</th>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Rev</th>
                    <th class="px-5 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($applications as $app)
                    <tr>
                        <td class="px-5 py-3.5 font-mono text-xs font-bold">{{ $app->reference }}</td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold">{{ $app->displayName() }}</p>
                            <p class="text-xs text-slate-500">{{ $app->user?->email }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs">{{ $app->category->name }}</td>
                        <td class="px-5 py-3.5"><span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-semibold">{{ $app->status->label() }}</span></td>
                        <td class="px-5 py-3.5 text-xs">v{{ $app->current_revision }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('admin.applications.show', $app) }}" class="rounded-lg bg-[#14532D] text-white px-3 py-1.5 text-xs font-semibold hover:bg-[#16A34A]">Review</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No applications found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $applications->links() }}</div>
</div>
@endsection
