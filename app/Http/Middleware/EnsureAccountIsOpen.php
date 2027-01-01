<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a closed account that still holds a session. Requests without a session pass straight through, so
 * edge-cached guest pages stay stateless.
 */
class EnsureAccountIsOpen
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user instanceof User || ! $user->isClosed()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        abort_if($request->expectsJson(), 403, (string) $user->restrictionMessage());

        return redirect()->route('login')->withErrors(['email' => $user->restrictionMessage()]);
    }
}
