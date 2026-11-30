<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends access for an account that was deactivated while already signed in.
 * It is part of the "web" group, so it also covers Livewire update requests.
 */
class EnsureUserIsActive
{
    private const MESSAGE = 'Your account has been deactivated.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->isActive()) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson() || ! $request->hasSession()) {
            abort(403, self::MESSAGE);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => self::MESSAGE]);
    }
}
