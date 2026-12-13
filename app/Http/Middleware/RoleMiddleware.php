<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Verify role.
        if (!in_array($user->role, $roles, true)) {
            abort(403, 'Unauthorized access.');
        }

        // Verify Barangay Admin approval and activation.
        if ($user->role === 'admin') {

            if (
                $user->status !== 'approved' ||
                $user->account_status !== 'active'
            ) {
                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login');
            }
        }

        // Verify BHW activation.
        if ($user->role === 'user') {

            if (
                $user->status !== 'active' ||
                $user->account_status !== 'active'
            ) {
                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login');
            }
        }

        // Verify Super Admin activation.
        if (
            $user->role === 'superadmin' &&
            $user->status !== 'active'
        ) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}