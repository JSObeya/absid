<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isActiveMember()) {
            return redirect()->route('member.dashboard')
                ->with('error', 'This feature is available only to active registered ABSID members.');
        }

        return $next($request);
    }
}
