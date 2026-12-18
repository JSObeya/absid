@extends('layouts.dashboard')
@section('title', 'Training Attendance — '.$programme->title)
@section('page_title', 'Registrations & Attendance: '.$programme->title)

@section('content')
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
    <div class="flex items-center justify-between mb-4">
        <a href="{{ route('admin.training.index') }}" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">&larr; Back to Training</a>
        <a href="{{ route('admin.training.export.csv', $programme) }}" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold">Export Attendance CSV</a>
    </div>
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 dark:bg-slate-950 text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-2.5">Participant</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5">Cert No.</th><th class="px-4 py-2.5 text-right">Action</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($registrations as $r)
                <tr>
                    <td class="px-4 py-3"><p class="font-semibold">{{ $r->participant_name }}</p><p class="text-xs text-slate-500">{{ $r->participant_email }}</p></td>
                    <td class="px-4 py-3 text-xs font-bold uppercase">{{ $r->status }}</td>
                    <td class="px-4 py-3 font-mono text-xs">{{ $r->certificate_number ?: '—' }}</td>
                    <td class="px-4 py-3 text-right">
                        @if($r->status !== 'attended')
                            <form method="POST" action="{{ route('admin.training.attend', $r) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-600 text-white px-3 py-1 text-xs font-semibold">Mark Attended &amp; Issue Cert</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No registrations yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
