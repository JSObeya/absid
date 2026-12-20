@extends('layouts.dashboard')
@section('title', 'Users, Roles & Executive Appointments — ABSID Admin')
@section('page_title', 'Users, Roles & Active Executive Appointments')

@section('content')
<div class="space-y-6">
    {{-- Appoint Active Executive --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-2">Record Active Executive Council Appointment</h2>
        <p class="text-xs text-slate-500 mb-4">Only users with an active Executive Appointment (and `applications.endorse` permission) may endorse membership applications.</p>
        <form method="POST" action="{{ route('admin.users.appointments.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-sm">
            @csrf
            <select name="user_id" required class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Office Title (e.g. Vice President)" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
            <input type="date" name="appointed_at" value="{{ now()->toDateString() }}" required class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
            <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold py-2 px-4">Add Appointment</button>
        </form>

        @if($appointments->isNotEmpty())
            <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-800 divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @foreach($appointments as $appt)
                    <div class="py-2 flex items-center justify-between gap-3">
                        <span><strong>{{ $appt->user?->name }}</strong> — {{ $appt->title }} ({{ $appt->is_active ? 'Active' : 'Ended' }})</span>
                        <form method="POST" action="{{ route('admin.users.appointments.toggle', $appt) }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-300 dark:border-slate-700 px-2.5 py-1 font-semibold">
                                {{ $appt->is_active ? 'Deactivate' : 'Reactivate' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Users & Role Assignment --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 dark:bg-slate-950 text-xs uppercase text-slate-500">
                <tr><th class="px-5 py-3">User</th><th class="px-5 py-3">Current Roles</th><th class="px-5 py-3">Assign Roles</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @foreach($users as $u)
                    <tr>
                        <td class="px-5 py-3">
                            <p class="font-bold">{{ $u->name }}</p>
                            <p class="text-xs text-slate-500">{{ $u->email }} &bull; {{ $u->is_active ? 'Active' : 'Inactive' }}</p>
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}" class="mt-1">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold {{ $u->is_active ? 'text-rose-600' : 'text-emerald-600' }} hover:underline">
                                        {{ $u->is_active ? 'Deactivate Account' : 'Reactivate Account' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-xs">{{ $u->getRoleNames()->implode(', ') ?: 'none' }}</td>
                        <td class="px-5 py-3">
                            <form method="POST" action="{{ route('admin.users.roles.sync', $u) }}" class="flex flex-wrap gap-2 items-center text-xs">
                                @csrf
                                <select name="roles[]" multiple class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1 h-16">
                                    @foreach($roles as $r)
                                        <option value="{{ $r->name }}" @selected($u->hasRole($r->name))>{{ $r->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1.5 font-semibold">Save Roles</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div>{{ $users->links() }}</div>
</div>
@endsection
