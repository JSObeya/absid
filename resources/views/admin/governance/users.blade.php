@extends('layouts.dashboard')
@section('title', 'Users, Roles & Executive Appointments — ABSID Admin')
@section('page_title', 'Users, Roles & Active Executive Appointments')

@section('content')
<div class="space-y-6">
    {{-- Register New Official / User Account --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <details @if(isset($errors) && $errors->hasAny(['name', 'email', 'phone', 'password', 'roles', 'appointment_title'])) open @endif>
            <summary class="cursor-pointer flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-base text-[#14532D] dark:text-emerald-400">+ Register New Official / User Account</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Create an official or staff account directly, assign role(s), verify email, and optionally record an Executive Council Appointment in one step.</p>
                </div>
                <span class="rounded-lg bg-[#14532D] text-white px-3 py-1.5 text-xs font-semibold shrink-0">Open Form</span>
            </summary>

            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-5 pt-5 border-t border-slate-200 dark:border-slate-800 space-y-4 text-sm" x-data="{ recordAppt: {{ old('record_appointment') ? 'true' : 'false' }}, sendReset: {{ old('send_reset_link') ? 'true' : 'false' }}, showPass: false }">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <label class="block">
                        <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Full Name *</span>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Engr. Official Name" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    </label>
                    <label class="block">
                        <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Email Address *</span>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="official@example.com" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    </label>
                    <label class="block">
                        <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Phone Number</span>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+234 800 000 0000" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    </label>
                </div>

                {{-- Password & Verification Options --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Credentials &amp; Verification</p>
                        <button type="button" @click="showPass = !showPass" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline" x-text="showPass ? 'Hide Passwords' : 'Show Passwords'"></button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <label class="block">
                            <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Temporary Password <span class="font-normal text-slate-500" x-text="sendReset ? '(Optional when emailing setup link)' : '* (min 8 chars, upper, lower, number)'"></span></span>
                            <input :type="showPass ? 'text' : 'password'" name="password" :required="!sendReset" autocomplete="new-password" placeholder="Enter temporary password" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2">
                        </label>
                        <label class="block">
                            <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Confirm Temporary Password</span>
                            <input :type="showPass ? 'text' : 'password'" name="password_confirmation" :required="!sendReset" autocomplete="new-password" placeholder="Re-enter temporary password" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2">
                        </label>
                    </div>
                    <div class="flex flex-wrap gap-5 text-xs">
                        <label class="inline-flex items-center gap-2 font-medium">
                            <input type="hidden" name="mark_verified" value="0">
                            <input type="checkbox" name="mark_verified" value="1" @checked(old('mark_verified', '1') == '1')>
                            Mark email as verified immediately (ready to sign in)
                        </label>
                        <label class="inline-flex items-center gap-2 font-medium">
                            <input type="checkbox" name="send_reset_link" value="1" x-model="sendReset">
                            Send password setup link via email
                        </label>
                    </div>
                </div>

                {{-- Role Assignment --}}
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">Assign Role(s) *</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 text-xs">
                        @foreach($roles as $r)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-800 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer">
                                <input type="checkbox" name="roles[]" value="{{ $r->name }}" @checked(in_array($r->name, old('roles', []), true))>
                                <span class="font-medium">{{ ucwords(str_replace('_', ' ', $r->name)) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Optional Executive Council Appointment --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-[#14532D] dark:text-emerald-400 cursor-pointer">
                        <input type="checkbox" name="record_appointment" value="1" x-model="recordAppt">
                        Also record Active Executive Council Appointment (for application endorsements &amp; About page profile)
                    </label>
                    <div x-show="recordAppt" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label class="block">
                            <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Office Title *</span>
                            <input type="text" name="appointment_title" value="{{ old('appointment_title') }}" :required="recordAppt" placeholder="e.g. President, General Secretary, Treasurer" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                        </label>
                        <label class="block">
                            <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Appointment Date</span>
                            <input type="date" name="appointed_at" value="{{ old('appointed_at', now()->toDateString()) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end">
                    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-6 py-2.5 text-sm transition">
                        Register Official / User
                    </button>
                </div>
            </form>
        </details>
    </div>

    {{-- Appoint Active Executive --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-2">Record Active Executive Council Appointment</h2>
        <p class="text-xs text-slate-500 mb-4">Only users with an active Executive Appointment (and <code>applications.endorse</code> permission) may endorse membership applications.</p>
        <form method="POST" action="{{ route('admin.users.appointments.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-sm">
            @csrf
            <select name="user_id" required class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                @foreach(($allUsers ?? $users) as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach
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

    {{-- Search Users --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap items-center gap-3 text-sm">
        <input type="text" name="q" value="{{ $userSearch ?? '' }}" placeholder="Search users by name, email, or phone..." class="flex-1 min-w-[220px] rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
        <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2 text-sm">Search Users</button>
        @if(!empty($userSearch))
            <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-2 text-xs font-semibold">Reset</a>
        @endif
    </form>

    {{-- Users, Profile Editing, Password Reset & Role Assignment --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 dark:bg-slate-950 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">User Account &amp; Actions</th>
                    <th class="px-5 py-3">Current Roles</th>
                    <th class="px-5 py-3">Assign Roles</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($users as $u)
                    <tr>
                        <td class="px-5 py-4 align-top space-y-2 min-w-[300px]">
                            <div>
                                <p class="font-bold">{{ $u->name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $u->email }}
                                    @if($u->phone) &bull; {{ $u->phone }} @endif
                                </p>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                    <span class="rounded-full px-2 py-0.5 font-semibold {{ $u->is_active ? 'bg-emerald-50 text-[#14532D]' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $u->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 font-semibold {{ $u->hasVerifiedEmail() ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' : 'bg-amber-50 text-amber-800' }}">
                                        {{ $u->hasVerifiedEmail() ? 'Email Verified' : 'Email Unverified' }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 text-[11px]">
                                @if($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}">
                                        @csrf
                                        <button type="submit" class="font-semibold {{ $u->is_active ? 'text-rose-600' : 'text-emerald-600' }} hover:underline">
                                            {{ $u->is_active ? 'Deactivate Account' : 'Reactivate Account' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.delete', $u) }}" onsubmit="return confirm('Move {{ addslashes($u->name) }} to Trash? Active sessions and Executive Appointments will be revoked, and the account can be restored later.');">
                                        @csrf
                                        <button type="submit" class="font-semibold text-rose-700 dark:text-rose-400 hover:underline">
                                            Move to Trash
                                        </button>
                                    </form>
                                @endif
                                @if(!$u->hasVerifiedEmail())
                                    <form method="POST" action="{{ route('admin.users.verify-email', $u) }}">
                                        @csrf
                                        <button type="submit" class="font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">
                                            Mark Email Verified
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.users.send-reset-link', $u) }}">
                                    @csrf
                                    <button type="submit" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                        Email Password Reset Link
                                    </button>
                                </form>
                            </div>

                            {{-- Edit User Profile & Set Temporary Password --}}
                            <details class="rounded-xl bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 p-3 text-xs">
                                <summary class="cursor-pointer font-semibold text-[#14532D] dark:text-emerald-400">
                                    Edit Profile / Reset Password
                                </summary>
                                <div class="mt-3 space-y-4">
                                    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="space-y-2">
                                        @csrf
                                        <p class="font-bold text-[11px] uppercase text-slate-500">Update User Details</p>
                                        <input type="text" name="name" value="{{ $u->name }}" required placeholder="Full Name" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">
                                        <input type="email" name="email" value="{{ $u->email }}" required placeholder="Email Address" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">
                                        <input type="text" name="phone" value="{{ $u->phone }}" placeholder="Phone Number" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">
                                        <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1.5 font-semibold">Save Profile</button>
                                    </form>

                                    @if($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.reset-password', $u) }}" class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2" onsubmit="return confirm('Reset password for {{ addslashes($u->name) }} and sign out all active sessions?');">
                                            @csrf
                                            <p class="font-bold text-[11px] uppercase text-slate-500">Set Temporary Password</p>
                                            <input type="password" name="password" required autocomplete="new-password" placeholder="New password (min 8 chars, upper, lower, number)" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">
                                            <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm new password" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5">
                                            <button type="submit" class="rounded-lg bg-amber-600 hover:bg-amber-700 text-white px-3 py-1.5 font-semibold">
                                                Reset Password &amp; Sign Out User
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </details>
                        </td>
                        <td class="px-5 py-4 align-top text-xs">{{ $u->getRoleNames()->implode(', ') ?: 'none' }}</td>
                        <td class="px-5 py-4 align-top">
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
                @empty
                    <tr>
                        <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">No users match your search.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $users->links() }}</div>

    {{-- Soft-Deleted (Trashed) Users & Restore --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <details @if(($trashedUsers ?? collect())->isNotEmpty()) open @endif>
            <summary class="cursor-pointer font-bold text-sm text-slate-700 dark:text-slate-200">
                Trashed User Accounts ({{ ($trashedUsers ?? collect())->count() }})
            </summary>
            @if(($trashedUsers ?? collect())->isNotEmpty())
                <div class="mt-4 divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                    @foreach($trashedUsers as $tu)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-bold">{{ $tu->name }} <span class="font-normal text-slate-500">({{ $tu->email }})</span></p>
                                <p class="text-[11px] text-slate-500">
                                    Roles: {{ $tu->getRoleNames()->implode(', ') ?: 'none' }}
                                    &bull; Trashed {{ $tu->deleted_at?->diffForHumans() }} ({{ $tu->deleted_at?->format('d M Y H:i') }} UTC)
                                </p>
                            </div>
                            <form method="POST" action="{{ route('admin.users.restore', $tu->id) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-[#14532D] hover:bg-[#16A34A] text-white px-3 py-1.5 text-xs font-semibold">
                                    Restore Account
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-3 text-xs text-slate-500">No soft-deleted user accounts in Trash.</p>
            @endif
        </details>
    </div>
</div>
@endsection
