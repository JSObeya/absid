@extends('layouts.dashboard')
@section('title', 'Account & 2FA Security — ABSID')
@section('page_title', 'Account & Security Settings')

@section('content')
<div class="space-y-6">
    {{-- Account Profile, Notification Preferences & NDPA Data Access --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold">Account Profile &amp; Notification Preferences</h2>
                <p class="text-sm text-slate-600 dark:text-slate-400">Keep your contact details accurate and control email notifications.</p>
            </div>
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

        {{-- Protected NDPA Personal Data Export --}}
        <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
            <h3 class="text-sm font-bold mb-1">Download Personal Data (NDPA 2023 JSON)</h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 mb-3">For your privacy, confirm your current password before exporting personal account, application, and invoice records.</p>
            <form method="POST" action="{{ route('account.data-export.post') }}" class="flex flex-wrap items-center gap-3">
                @csrf
                @unless($passwordRecentlyConfirmed)
                    <input type="password" name="current_password" required placeholder="Confirm current password"
                           class="w-64 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-xs">
                @endunless
                <button type="submit" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                    Download My Personal Data (JSON)
                </button>
            </form>
            @error('export_password')
                <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Two-Factor Authentication Card --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
            <div class="flex items-start justify-between gap-3">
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
                <div class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4">
                    <p class="text-xs font-bold uppercase text-amber-900 dark:text-amber-300 mb-2">Save These Single-Use Recovery Codes Now (Shown Once)</p>
                    <div class="grid grid-cols-2 gap-2 font-mono text-xs text-slate-900 dark:text-slate-100">
                        @foreach($recoveryCodes as $rc)
                            <div class="rounded bg-white dark:bg-slate-900 px-2.5 py-1.5 border border-amber-200 dark:border-slate-700">{{ $rc }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($pendingSecret)
                <div class="space-y-4 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <p class="text-xs font-semibold text-[#14532D] dark:text-emerald-400">
                        {{ $pendingIsReplacement ? 'Complete Authenticator Replacement' : 'Complete Authenticator Setup' }}
                    </p>
                    <div class="p-4 rounded-xl bg-white border border-slate-200 w-56 h-56 [&_svg]:w-full [&_svg]:h-full">
                        {!! $qrSvg !!}
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-400">Manual setup key: <code class="font-mono font-bold text-[#14532D] dark:text-emerald-400">{{ $pendingSecret }}</code></p>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="code" required maxlength="6" placeholder="New 6-digit code"
                               class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm font-mono">
                        <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2 text-sm font-semibold">
                            {{ $pendingIsReplacement ? 'Confirm Replacement' : 'Confirm & Enable' }}
                        </button>
                    </form>
                </div>
            @elseif($user->hasTwoFactorEnabled())
                <div class="space-y-4 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <p class="text-xs text-slate-600 dark:text-slate-400">
                        Remaining unused recovery codes: <strong>{{ $remainingRecoveryCount }}</strong>.
                        Modifying 2FA requires both your current password and a valid code from your existing authenticator.
                    </p>

                    {{-- Regenerate Recovery Codes --}}
                    <details class="rounded-xl border border-slate-200 dark:border-slate-800 p-3.5">
                        <summary class="cursor-pointer text-xs font-bold text-[#14532D] dark:text-emerald-400">Regenerate Recovery Codes</summary>
                        <form method="POST" action="{{ route('two-factor.recovery-codes') }}" class="mt-3 space-y-2.5">
                            @csrf
                            <input type="password" name="current_password" required placeholder="Current password"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-xs">
                            <input type="text" name="current_code" required maxlength="6" placeholder="Current 6-digit authenticator code"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-xs font-mono">
                            <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2 text-xs font-semibold">
                                Generate Fresh Recovery Codes
                            </button>
                        </form>
                    </details>

                    {{-- Replace Authenticator App --}}
                    <details class="rounded-xl border border-slate-200 dark:border-slate-800 p-3.5">
                        <summary class="cursor-pointer text-xs font-bold text-slate-700 dark:text-slate-300">Replace Authenticator Device</summary>
                        <form method="POST" action="{{ route('two-factor.begin') }}" class="mt-3 space-y-2.5">
                            @csrf
                            <input type="password" name="current_password" required placeholder="Current password"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-xs">
                            <input type="text" name="current_code" required maxlength="20" placeholder="Current 6-digit TOTP or recovery code"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-xs font-mono">
                            <button type="submit" class="rounded-xl bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 text-xs font-semibold">
                                Begin Authenticator Replacement
                            </button>
                        </form>
                    </details>

                    {{-- Disable 2FA --}}
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="space-y-2.5 pt-3 border-t border-slate-200 dark:border-slate-800">
                        @csrf
                        <p class="text-xs font-semibold text-rose-700 dark:text-rose-400">Disable Two-Factor Authentication</p>
                        <input type="password" name="password" required placeholder="Current password"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                        <input type="text" name="code" required maxlength="20" placeholder="Current 6-digit TOTP or recovery code"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm font-mono">
                        <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-sm font-semibold">
                            Disable Two-Factor Authentication
                        </button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('two-factor.begin') }}" class="space-y-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                    @csrf
                    @unless($passwordRecentlyConfirmed)
                        <div>
                            <label for="begin_2fa_password" class="block text-xs font-medium mb-1">Confirm Current Password</label>
                            <input id="begin_2fa_password" type="password" name="current_password" required placeholder="Current password"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                        </div>
                    @endunless
                    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2.5 text-sm font-semibold">
                        Set Up Authenticator App
                    </button>
                </form>
            @endif
        </div>

        {{-- Password Update Card --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="text-lg font-bold mb-1">Change Password</h2>
            <p class="text-sm text-slate-600 dark:text-slate-400 mb-4">Use a strong password you do not reuse on any other website. Changing your password signs out other active sessions.</p>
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
