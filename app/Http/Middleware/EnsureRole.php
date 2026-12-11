<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    // Allow the request only for active users whose role is in the route's role list.
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Deactivated accounts are logged out immediately.
        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'This account has been deactivated.']);
        }

        abort_unless($user && in_array($user->role, $roles, true), 403);

        return $next($request);
    }
}
