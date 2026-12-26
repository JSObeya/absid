@extends('layouts.dashboard')
@section('title', 'Training & Events Management — ABSID Admin')
@section('page_title', 'Training Programmes & Events')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 h-fit">
        <h2 class="font-bold text-base mb-4">Create Training / Event</h2>
        <form method="POST" action="{{ route('admin.training.store') }}" class="space-y-3 text-xs">
            @csrf
            <input type="text" name="title" required placeholder="Programme Title" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <select name="type" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                <option value="installer_training">Installer Training</option>
                <option value="refresher_course">Refresher Course</option>
                <option value="workshop">Workshop</option>
                <option value="seminar">Seminar</option>
                <option value="conference">Conference</option>
                <option value="mentorship">Mentorship Programme</option>
                <option value="safety_awareness">Safety Awareness</option>
            </select>
            <input type="datetime-local" name="starts_at" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <input type="text" name="venue" placeholder="Venue (or leave blank if online)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <input type="text" name="instructor_name" placeholder="Instructor Name" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <input type="number" name="capacity" min="1" placeholder="Participant Capacity (optional)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
            <textarea name="summary" rows="2" placeholder="Summary" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm"></textarea>
            <select name="status" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                <option value="published">Published</option>
                <option value="draft">Draft</option>
            </select>
            <div class="flex gap-4">
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_online" value="1"> Online</label>
                <label class="flex items-center gap-1.5"><input type="checkbox" name="members_only" value="1"> Members Only</label>
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#14532D] text-white font-semibold py-2.5 text-sm">Save Programme</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">All Programmes</h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            @forelse($programmes as $p)
                <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $p->title }}</p>
                        <p class="text-xs text-slate-500">{{ $p->starts_at->format('d M Y, H:i') }} &bull; {{ $p->registrations_count }} registered &bull; {{ strtoupper($p->status) }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.training.registrations', $p) }}" class="rounded-lg bg-[#14532D] text-white px-3 py-1.5 text-xs font-semibold">Attendance</a>
                        <a href="{{ route('admin.training.export.csv', $p) }}" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold">CSV</a>
                        <form method="POST" action="{{ route('admin.training.delete', $p) }}" onsubmit="return confirm('Move this training programme to Trash? It can be restored later.');">
                            @csrf
                            <button type="submit" class="rounded-lg border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-400 px-2.5 py-1.5 text-xs font-semibold">Trash</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">No training programmes created yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $programmes->links() }}</div>

        @if(($trashedProgrammes ?? collect())->isNotEmpty())
            <details class="mt-6 pt-4 border-t border-slate-200 dark:border-slate-800">
                <summary class="cursor-pointer text-xs font-bold text-slate-600 dark:text-slate-300">
                    Trashed Programmes ({{ $trashedProgrammes->count() }}) — Restore Anytime
                </summary>
                <div class="mt-3 divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                    @foreach($trashedProgrammes as $tp)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold">{{ $tp->title }}</p>
                                <p class="text-[11px] text-slate-500">Trashed {{ $tp->deleted_at?->diffForHumans() }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.training.restore', $tp->id) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1 font-semibold">Restore</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</div>
@endsection
