<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AccountActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    /**
     * Display login page.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        return view('auth.login');
    }

    /**
     * Authenticate user and redirect according to role.
     */
    public function redirectByRole(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $request->username)->first();

        // CHECK USERNAME AND PASSWORD
        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()
                ->withErrors([
                    'username' => 'Invalid username or password.',
                ])
                ->onlyInput('username');
        }

        // CHECK VALID ROLE
        if (!in_array($user->role, ['superadmin', 'admin', 'user'], true)) {
            return back()
                ->withErrors([
                    'username' => 'Invalid account role.',
                ])
                ->onlyInput('username');
        }

        // SUPER ADMIN ACTIVATION
        // Super Admin only needs status = active.
        if (
            $user->role === 'superadmin' &&
            $user->status !== 'active'
        ) {
            return back()
                ->withErrors([
                    'username' => 'Your Super Admin account is inactive.',
                ])
                ->onlyInput('username');
        }

        // ADMIN APPROVAL
        if (
            $user->role === 'admin' &&
            $user->status !== 'approved'
        ) {
            return back()
                ->withErrors([
                    'username' => $user->status === 'rejected'
                        ? 'Your account application was rejected.'
                        : 'Your account is waiting for Super Admin approval.',
                ])
                ->onlyInput('username');
        }

        // ADMIN ACTIVATION
        if (
            $user->role === 'admin' &&
            $user->account_status !== 'active'
        ) {
            return back()
                ->withErrors([
                    'username' => 'Your account has been deactivated.',
                ])
                ->onlyInput('username');
        }

        // BHW ACTIVATION
        // BHW accounts must have both fields set to active.
        if (
            $user->role === 'user' &&
            (
                $user->status !== 'active' ||
                $user->account_status !== 'active'
            )
        ) {
            return back()
                ->withErrors([
                    'username' => 'Your account is inactive or disabled. Please contact your administrator.',
                ])
                ->onlyInput('username');
        }

        // LOG IN USER
        Auth::login($user);

        // PREVENT SESSION FIXATION
        $request->session()->regenerate();

        // UPDATE LAST LOGIN FOR ALL ROLES
        $user->last_login_at = now();
        $user->save();

        // RECORD BHW LOGIN ACTIVITY
        if ($user->role === 'user') {
            AccountActivity::create([
                'actor_id' => $user->id,
                'subject_user_id' => $user->id,
                'action' => 'user_login',
                'description' => $user->name . ' logged in successfully.',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        // REDIRECT ACCORDING TO ROLE
        return $this->redirectAuthenticatedUser();
    }

    /**
     * Redirect authenticated users to their dashboards.
     */
    private function redirectAuthenticatedUser()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        switch ($user->role) {
            case 'superadmin':
                return redirect()->route('superadmin.dashboard');

            case 'admin':
                return redirect()->route('admin.dashboard');

            case 'user':
                return redirect()->route('user.dashboard');

            default:
                Auth::logout();

                return redirect()->route('login')
                    ->withErrors([
                        'username' => 'Invalid account role.',
                    ]);
        }
    }

    /**
     * Log out authenticated user.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        // RECORD BHW LOGOUT ACTIVITY
        if ($user && $user->role === 'user') {
            AccountActivity::create([
                'actor_id' => $user->id,
                'subject_user_id' => $user->id,
                'action' => 'user_logout',
                'description' => $user->name . ' logged out.',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        Auth::logout();

        // INVALIDATE OLD SESSION
        $request->session()->invalidate();

        // GENERATE NEW CSRF TOKEN
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
