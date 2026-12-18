<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        // If user has 2FA enabled, require verification in current session
        if ($user->hasTwoFactorEnabled() && ! $request->session()->get('two_factor_verified', false)) {
            if (! $request->routeIs('two-factor.challenge*', 'logout')) {
                return redirect()->route('two-factor.challenge');
            }
        }

        // Enforce 2FA enrollment for privileged accounts when configured
        if (config('absid.require_admin_2fa') && $user->isPrivilegedUser() && ! $user->hasTwoFactorEnabled()) {
            if (! $request->routeIs('account.security*', 'two-factor.*', 'logout')) {
                return redirect()->route('account.security')
                    ->with('warning', 'Two-factor authentication is mandatory for administrative accounts. Please enable 2FA to continue.');
            }
        }

        return $next($request);
    }
}
