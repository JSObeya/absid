@extends('layouts.dashboard')
@section('title', 'Account & 2FA Security — ABSID')
@section('page_title', 'Account & Security Settings')

@section('content')
<div class="space-y-6">
    {{-- Account Profile, Notification Preferences & NDPA Data Access --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <div class="flex flex-wrap items-start justify-between gap-4 mb-4">
            <div>
                <h2 class="text-lg font-bold">Account Profile &amp; Notification Preferences</h2>
                <p class="text-sm text-slate-600 dark:text-slate-400">Keep your contact details accurate and control email notifications.</p>
            </div>
            <a href="{{ route('account.data-export') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                Download My Personal Data (NDPA JSON)
            </a>
        </div>
        <form method="POST" action="{{ route('account.profile.update') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label for="prof_name" class="block text-sm font-medium mb-1">Full Name</label>
                <input id="prof_name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="prof_phone" class="block text-sm font-medium mb-1">Phone Number</label>
                <input id="prof_phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div class="flex items-center justify-between gap-3">
                <label class="flex items-center gap-2 text-xs font-medium">
                    <input type="checkbox" name="email_notifications" value="1" @checked(($user->notification_preferences['email_enabled'] ?? true) !== false)>
                    Receive email notifications
                </label>
                <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2 text-sm font-semibold">Save</button>
            </div>
        </form>
    </div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Two-Factor Authentication Card --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div>
                <h2 class="text-lg font-bold">Two-Factor Authentication (TOTP)</h2>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
                    Protect your ABSID account with an authenticator app (Google Authenticator, Authy, 1Password).
                </p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $user->hasTwoFactorEnabled() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $user->hasTwoFactorEnabled() ? 'Enabled' : 'Disabled' }}
            </span>
        </div>

        @if($recoveryCodes)
            <div class="mb-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4">
                <p class="text-xs font-bold uppercase text-amber-900 dark:text-amber-300 mb-2">Save These Single-Use Recovery Codes Now</p>
                <div class="grid grid-cols-2 gap-2 font-mono text-xs text-slate-900 dark:text-slate-100">
                    @foreach($recoveryCodes as $rc)
                        <div class="rounded bg-white dark:bg-slate-900 px-2.5 py-1.5 border border-amber-200 dark:border-slate-700">{{ $rc }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($user->hasTwoFactorEnabled())
            <form method="POST" action="{{ route('two-factor.disable') }}" class="space-y-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                @csrf
                <p class="text-xs text-slate-600 dark:text-slate-400">Confirm your password to disable 2FA.</p>
                <input type="password" name="password" required placeholder="Current password"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-sm font-semibold">
                    Disable Two-Factor Authentication
                </button>
            </form>
        @elseif($pendingSecret)
            <div class="space-y-4">
                <div class="p-4 rounded-xl bg-white border border-slate-200 w-56 h-56 [&_svg]:w-full [&_svg]:h-full">
                    {!! $qrSvg !!}
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-400">Manual setup key: <code class="font-mono font-bold text-[#14532D] dark:text-emerald-400">{{ $pendingSecret }}</code></p>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="code" required maxlength="6" placeholder="6-digit code"
                           class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm font-mono">
                    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2 text-sm font-semibold">
                        Confirm &amp; Enable
                    </button>
                </form>
            </div>
        @else
            <form method="POST" action="{{ route('two-factor.begin') }}">
                @csrf
                <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2.5 text-sm font-semibold">
                    Set Up Authenticator App
                </button>
            </form>
        @endif
    </div>

    {{-- Password Update Card --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="text-lg font-bold mb-1">Change Password</h2>
        <p class="text-sm text-slate-600 dark:text-slate-400 mb-4">Use a strong password you do not reuse on any other website.</p>
        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4">
            @csrf
            <div>
                <label for="current_password" class="block text-sm font-medium mb-1">Current Password</label>
                <input id="current_password" name="current_password" type="password" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="new_password" class="block text-sm font-medium mb-1">New Password</label>
                <input id="new_password" name="password" type="password" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="new_password_confirmation" class="block text-sm font-medium mb-1">Confirm New Password</label>
                <input id="new_password_confirmation" name="password_confirmation" type="password" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2.5 text-sm font-semibold">
                Update Password
            </button>
        </form>
    </div>
</div>
</div>
@endsection
