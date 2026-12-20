<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\AuditLogService;
use App\Services\Security\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    private const PASSWORD_CONFIRM_TTL_SECONDS = 900; // 15 minutes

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

        $request->session()->regenerate();
        $request->session()->put('two_factor_verified', true);
        $this->audit->log('auth.2fa_verified', $user, null, null, $user);

        return redirect()->intended($user->can('admin.access') ? route('admin.dashboard') : route('member.dashboard'));
    }

    public function showSecurity(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($this->requiresTwoFactorChallenge($request, $user)) {
            return redirect()->route('two-factor.challenge');
        }

        $pendingSecret = $request->session()->get('pending_2fa_secret');
        $qrSvg = $pendingSecret ? $this->twoFactor->getQrCodeSvg($user, $pendingSecret) : null;

        return view('account.security', [
            'user' => $user,
            'pendingSecret' => $pendingSecret,
            'pendingIsReplacement' => (bool) $request->session()->get('pending_2fa_is_replacement', false),
            'qrSvg' => $qrSvg,
            'recoveryCodes' => $request->session()->get('fresh_recovery_codes'),
            'remainingRecoveryCount' => is_array($user->two_factor_recovery_codes) ? count($user->two_factor_recovery_codes) : 0,
            'passwordRecentlyConfirmed' => $this->hasRecentPasswordConfirmation($request),
        ]);
    }

    public function beginEnrollment(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Defense-in-depth: never allow an unverified 2FA session to initiate enrollment or replacement
        if ($this->requiresTwoFactorChallenge($request, $user)) {
            $this->audit->log('security.2fa_unverified_enrollment_blocked', $user, null, null, $user);

            return redirect()->route('two-factor.challenge')
                ->with('error', 'You must complete your active two-factor challenge before modifying authenticator settings.');
        }

        $isReplacing = $user->hasTwoFactorEnabled();

        if (! $this->confirmCurrentPassword($request, $user, 'current_password')) {
            return back()->withErrors(['current_password' => 'Please confirm your current password to set up or replace two-factor authentication.']);
        }

        if ($isReplacing) {
            $request->validate([
                'current_code' => ['required', 'string', 'min:6', 'max:20'],
            ]);

            if (! $this->twoFactor->verifyOrConsumeRecoveryCode($user, (string) $request->input('current_code'))) {
                $this->audit->log('security.2fa_replacement_denied', $user, null, null, $user);

                return back()->withErrors(['current_code' => 'Your existing 2FA authenticator or recovery code could not be verified.']);
            }
        }

        $secret = $this->twoFactor->generateSecret();
        $request->session()->put('pending_2fa_secret', $secret);
        $request->session()->put('pending_2fa_is_replacement', $isReplacing);
        $request->session()->put('pending_2fa_verified_current', $isReplacing);
        $request->session()->put('pending_2fa_started_at', now()->timestamp);

        return redirect()->route('account.security')
            ->with('info', $isReplacing
                ? 'Scan the new QR code with your replacement authenticator app and enter the 6-digit code to complete replacement.'
                : 'Scan the QR code with your authenticator app and enter the 6-digit code to activate 2FA.');
    }

    public function confirmEnrollment(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->requiresTwoFactorChallenge($request, $user)) {
            $this->audit->log('security.2fa_unverified_confirm_blocked', $user, null, null, $user);

            return redirect()->route('two-factor.challenge')
                ->with('error', 'You must complete your active two-factor challenge before confirming authenticator changes.');
        }

        $request->validate(['code' => ['required', 'string', 'size:6']]);

        $isReplacing = $user->hasTwoFactorEnabled();
        if ($isReplacing && ! $request->session()->get('pending_2fa_verified_current', false)) {
            return redirect()->route('account.security')
                ->with('error', 'Replacing an existing authenticator requires verifying your current password and current 2FA code first.');
        }

        $startedAt = (int) $request->session()->get('pending_2fa_started_at', 0);
        if ($startedAt === 0 || (now()->timestamp - $startedAt) > self::PASSWORD_CONFIRM_TTL_SECONDS) {
            $request->session()->forget(['pending_2fa_secret', 'pending_2fa_is_replacement', 'pending_2fa_verified_current', 'pending_2fa_started_at']);

            return redirect()->route('account.security')
                ->with('error', 'Your 2FA setup session expired. Please initiate setup again.');
        }

        $secret = (string) $request->session()->get('pending_2fa_secret');
        if ($secret === '' || ! $this->twoFactor->verifyCode($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'The 6-digit verification code was invalid. Please try again.']);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();
        $user->two_factor_secret = $secret;
        $user->two_factor_recovery_codes = $codes;
        $user->two_factor_confirmed_at = now();
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->forget(['pending_2fa_secret', 'pending_2fa_is_replacement', 'pending_2fa_verified_current', 'pending_2fa_started_at']);
        $this->refreshSecuritySession($request, $user);
        $request->session()->put('two_factor_verified', true);
        $request->session()->flash('fresh_recovery_codes', $codes);

        $this->audit->log($isReplacing ? 'security.2fa_replaced' : 'security.2fa_enabled', $user, null, null, $user);

        return redirect()->route('account.security')
            ->with('success', $isReplacing
                ? 'Your authenticator app has been replaced and new single-use recovery codes have been generated. Other active sessions were signed out.'
                : 'Two-factor authentication is now enabled. Store your recovery codes safely.');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->requiresTwoFactorChallenge($request, $user)) {
            return redirect()->route('two-factor.challenge');
        }

        if (! $user->hasTwoFactorEnabled()) {
            return back()->with('error', 'Enable two-factor authentication before regenerating recovery codes.');
        }

        if (! $this->confirmCurrentPassword($request, $user, 'current_password')) {
            return back()->withErrors(['current_password' => 'Incorrect current password.']);
        }

        $request->validate(['current_code' => ['required', 'string', 'size:6']]);
        if (! $this->twoFactor->verifyCode((string) $user->two_factor_secret, (string) $request->input('current_code'))) {
            return back()->withErrors(['current_code' => 'A valid 6-digit authenticator code is required to regenerate recovery codes.']);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();
        $user->two_factor_recovery_codes = $codes;
        $user->save();

        $request->session()->flash('fresh_recovery_codes', $codes);
        $this->audit->log('security.2fa_recovery_codes_regenerated', $user, null, null, $user);

        return redirect()->route('account.security')
            ->with('success', 'New recovery codes generated. Previous recovery codes are now invalid.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->requiresTwoFactorChallenge($request, $user)) {
            return redirect()->route('two-factor.challenge');
        }

        $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'min:6', 'max:20'],
        ]);

        if (! Hash::check((string) $request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Incorrect password.']);
        }

        if ($user->hasTwoFactorEnabled() && ! $this->twoFactor->verifyOrConsumeRecoveryCode($user, (string) $request->input('code'))) {
            $this->audit->log('security.2fa_disable_denied', $user, null, null, $user);

            return back()->withErrors(['code' => 'Invalid authenticator or recovery code.']);
        }

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->forget([
            'two_factor_verified',
            'pending_2fa_secret',
            'pending_2fa_is_replacement',
            'pending_2fa_verified_current',
            'pending_2fa_started_at',
        ]);
        $this->refreshSecuritySession($request, $user);

        $this->audit->log('security.2fa_disabled', $user, null, null, $user);

        return redirect()->route('account.security')->with('success', 'Two-factor authentication has been disabled and other sessions were signed out.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->requiresTwoFactorChallenge($request, $user)) {
            return redirect()->route('two-factor.challenge');
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $user->password = Hash::make($validated['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->refreshSecuritySession($request, $user);
        $request->session()->put('auth.password_confirmed_at', now()->timestamp);
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put('two_factor_verified', true);
        }

        $this->audit->log('security.password_changed', $user, null, null, $user);

        return back()->with('success', 'Password updated successfully. All other active sessions have been signed out.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->requiresTwoFactorChallenge($request, $user)) {
            return redirect()->route('two-factor.challenge');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email_notifications' => ['nullable', 'boolean'],
        ]);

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
        $user = $request->user();

        if ($this->requiresTwoFactorChallenge($request, $user)) {
            return redirect()->route('two-factor.challenge');
        }

        // Require recent password confirmation or explicit current_password submission
        if (! $this->confirmCurrentPassword($request, $user, 'current_password')) {
            return redirect()->route('account.security')
                ->withErrors(['export_password' => 'Confirm your current password to download your personal data export.']);
        }

        $user->load([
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

    private function requiresTwoFactorChallenge(Request $request, User $user): bool
    {
        return $user->hasTwoFactorEnabled() && ! $request->session()->get('two_factor_verified', false);
    }

    private function hasRecentPasswordConfirmation(Request $request): bool
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        return $confirmedAt > 0 && (now()->timestamp - $confirmedAt) <= self::PASSWORD_CONFIRM_TTL_SECONDS;
    }

    private function confirmCurrentPassword(Request $request, User $user, string $field = 'current_password'): bool
    {
        $supplied = (string) $request->input($field, '');
        if ($supplied !== '') {
            if (! Hash::check($supplied, $user->password)) {
                return false;
            }
            $request->session()->put('auth.password_confirmed_at', now()->timestamp);

            return true;
        }

        return $this->hasRecentPasswordConfirmation($request);
    }

    private function refreshSecuritySession(Request $request, User $user): void
    {
        $request->session()->regenerate();

        // Purge any other persisted database sessions for this user
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
    }
}
