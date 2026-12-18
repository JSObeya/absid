@extends('layouts.dashboard')
@section('title', 'Registered Members — ABSID Admin')
@section('page_title', 'Registered ABSID Members')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.members.index') }}" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search registration number or name..." class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
        <select name="status" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <option value="">All Statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-4 py-2 text-sm">Filter</button>
    </form>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 dark:bg-slate-950 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Reg Number</th>
                    <th class="px-5 py-3">Member / Entity</th>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Registered</th>
                    <th class="px-5 py-3 text-right">Governance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($members as $member)
                    <tr>
                        <td class="px-5 py-3 font-mono text-xs font-bold text-[#14532D] dark:text-emerald-400">{{ $member->registration_number }}</td>
                        <td class="px-5 py-3 font-semibold">{{ $member->display_name }}</td>
                        <td class="px-5 py-3 text-xs">{{ $member->category->name }}</td>
                        <td class="px-5 py-3"><span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-xs font-bold">{{ $member->status->label() }}</span></td>
                        <td class="px-5 py-3 text-xs text-slate-500">{{ $member->registered_at?->format('d M Y') }}</td>
                        <td class="px-5 py-3 text-right">
                            @can('members.change_status')
                                <form method="POST" action="{{ route('admin.members.status', $member) }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    <select name="status" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1 text-xs">
                                        @foreach($statuses as $st)
                                            <option value="{{ $st->value }}" @selected($member->status === $st)>{{ $st->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="reason" required placeholder="Constitutional reason..." class="w-36 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1 text-xs">
                                    <button type="submit" class="rounded-lg bg-slate-800 text-white px-2.5 py-1 text-xs font-semibold">Update</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No registered members yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $members->links() }}</div>
</div>
@endsection
