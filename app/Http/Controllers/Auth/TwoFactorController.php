<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Security\AuditLogService;
use App\Services\Security\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly AuditLogService $audit
    ) {}

    public function showChallenge(): View
    {
        return view('auth.two-factor-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'min:6', 'max:20']]);

        $user = $request->user();
        if (! $this->twoFactor->verifyOrConsumeRecoveryCode($user, (string) $request->input('code'))) {
            $this->audit->log('auth.2fa_failed', $user, null, null, $user);

            return back()->withErrors(['code' => 'Invalid authentication or recovery code.']);
        }

        $request->session()->put('two_factor_verified', true);
        $this->audit->log('auth.2fa_verified', $user, null, null, $user);

        return redirect()->intended($user->can('admin.access') ? route('admin.dashboard') : route('member.dashboard'));
    }

    public function showSecurity(Request $request): View
    {
        $user = $request->user();
        $pendingSecret = $request->session()->get('pending_2fa_secret');
        $qrSvg = $pendingSecret ? $this->twoFactor->getQrCodeSvg($user, $pendingSecret) : null;

        return view('account.security', [
            'user' => $user,
            'pendingSecret' => $pendingSecret,
            'qrSvg' => $qrSvg,
            'recoveryCodes' => $request->session()->get('fresh_recovery_codes'),
        ]);
    }

    public function beginEnrollment(Request $request): RedirectResponse
    {
        $secret = $this->twoFactor->generateSecret();
        $request->session()->put('pending_2fa_secret', $secret);

        return redirect()->route('account.security')
            ->with('info', 'Scan the QR code with your authenticator app and enter the 6-digit code to activate 2FA.');
    }

    public function confirmEnrollment(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'size:6']]);

        $secret = (string) $request->session()->get('pending_2fa_secret');
        if ($secret === '' || ! $this->twoFactor->verifyCode($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'The 6-digit verification code was invalid. Please try again.']);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();
        $user = $request->user();
        $user->two_factor_secret = $secret;
        $user->two_factor_recovery_codes = $codes;
        $user->two_factor_confirmed_at = now();
        $user->save();

        $request->session()->forget('pending_2fa_secret');
        $request->session()->put('two_factor_verified', true);
        $request->session()->flash('fresh_recovery_codes', $codes);

        $this->audit->log('security.2fa_enabled', $user, null, null, $user);

        return redirect()->route('account.security')
            ->with('success', 'Two-factor authentication is now enabled. Store your recovery codes safely.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();

        if (! Hash::check((string) $request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Incorrect password.']);
        }

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        $this->audit->log('security.2fa_disabled', $user, null, null, $user);

        return redirect()->route('account.security')->with('success', 'Two-factor authentication has been disabled.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->mixedCase()->numbers()],
        ]);

        $user = $request->user();
        $user->update(['password' => Hash::make($validated['password'])]);

        $this->audit->log('security.password_changed', $user, null, null, $user);

        return back()->with('success', 'Password updated successfully.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email_notifications' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $user->update([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ? trim($validated['phone']) : null,
            'notification_preferences' => [
                'email_enabled' => $request->boolean('email_notifications'),
            ],
        ]);

        $this->audit->log('account.profile_updated', $user, null, [
            'email_enabled' => $request->boolean('email_notifications'),
        ], $user);

        return back()->with('success', 'Account profile and notification preferences updated.');
    }

    public function exportPersonalData(Request $request)
    {
        $user = $request->user()->load([
            'applications.profile', 'member.category', 'member.directoryListing',
            'invoices', 'supportTickets',
        ]);

        $payload = [
            'exported_at_utc' => now()->toIso8601String(),
            'notice' => 'Personal data export prepared in support of NDPA 2023 data access rights.',
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'privacy_accepted_at' => $user->privacy_accepted_at?->toIso8601String(),
                'notification_preferences' => $user->notification_preferences,
            ],
            'membership' => $user->member ? [
                'registration_number' => $user->member->registration_number,
                'category' => $user->member->category?->name,
                'status' => $user->member->status->label(),
                'registered_at' => $user->member->registered_at?->toIso8601String(),
                'directory_consent' => (bool) $user->member->directoryListing?->consent_given,
            ] : null,
            'applications' => $user->applications->map(fn ($a) => [
                'reference' => $a->reference,
                'status' => $a->status->label(),
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'profile' => $a->profile?->only(['full_name', 'business_name', 'phone', 'email', 'state', 'lga', 'address', 'occupation', 'specialization_summary']),
            ])->all(),
            'invoices' => $user->invoices->map(fn ($i) => [
                'invoice_number' => $i->invoice_number,
                'description' => $i->description,
                'amount_kobo' => $i->amount_kobo,
                'currency' => $i->currency,
                'status' => $i->status->label(),
            ])->all(),
        ];

        $this->audit->log('privacy.personal_data_exported', $user, null, null, $user);

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, 'absid-personal-data-export-'.now()->format('Ymd').'.json', ['Content-Type' => 'application/json']);
    }
}
