<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountActivity;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BhwController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | ACCOUNT ACTIVITY LOGGER
    |--------------------------------------------------------------------------
    */

    private function logActivity(
        string $action,
        string $description,
        ?int $subjectId = null
    ): void {
        AccountActivity::create([
            'actor_id' => Auth::id(),
            'subject_user_id' => $subjectId,
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | GET BHW ACCOUNTS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $admin = Auth::user();

        abort_unless(
            $admin->barangay_id,
            403,
            'Your account has no assigned barangay.'
        );

        $query = User::where('role', 'user')
            ->where('barangay_id', $admin->barangay_id);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $status = $request->status;

            if ($status === 'active') {
                $query->where('status', 'active')
                    ->where('account_status', 'active');
            } elseif ($status === 'disabled') {
                $query->where(function ($q) {
                    $q->where('status', 'inactive')
                        ->orWhere('account_status', 'disabled');
                });
            }
        }

        $bhws = $query->latest()->paginate(10)->withQueryString();

        $baseQuery = User::where('role', 'user')
            ->where('barangay_id', $admin->barangay_id);

        $totalUsers = (clone $baseQuery)->count();

        $activeAccounts = (clone $baseQuery)
            ->where('status', 'active')
            ->where('account_status', 'active')
            ->count();

        $disabledAccounts = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('status', 'inactive')
                    ->orWhere('account_status', 'disabled');
            })->count();

        $pendingAccounts = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('status', 'pending')
                    ->orWhere('account_status', 'pending');
            })->count();

        $activities = AccountActivity::with(['actor', 'subject'])
            ->where(function ($q) use ($admin) {
                $q->whereHas('subject', function ($subject) use ($admin) {
                    $subject->where('barangay_id', $admin->barangay_id)
                        ->where('role', 'user');
                })->orWhereHas('actor', function ($actor) use ($admin) {
                    $actor->where('id', $admin->id);
                });
            })
            ->latest()
            ->take(10)
            ->get();

        $barangay = $admin->barangay;

        return view('admin.user-management', compact(
            'bhws',
            'totalUsers',
            'activeAccounts',
            'disabledAccounts',
            'pendingAccounts',
            'activities',
            'barangay'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE FORM
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        abort_unless(
            Auth::user()->barangay_id,
            403,
            'Your account has no assigned barangay.'
        );

        return view('admin.create-bhw');
    }

    /*
    |--------------------------------------------------------------------------
    | STORE BHW ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $admin = Auth::user();

        abort_unless(
            $admin->barangay_id,
            403,
            'Your account has no assigned barangay.'
        );

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                'unique:users,username',
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'contact_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]+$/',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        DB::transaction(function () use ($validated, $admin) {
            $bhw = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'contact_number' => $validated['contact_number'],
                // Model automatically hashes password.
                'password' => $validated['password'],
                'role' => 'user',
                'status' => 'active',
                'account_status' => 'active',
                'position' => 'Barangay Health Worker',
                // Automatically assigned from logged-in Admin.
                'barangay_id' => $admin->barangay_id,
                'created_by' => $admin->id,
            ]);

            $this->logActivity(
                'account_created',
                "{$bhw->name}'s BHW account was created.",
                $bhw->id
            );
        });

        return redirect()
            ->route('admin.user-management')
            ->with('success', 'BHW account created successfully. The user can now log in.');
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT FORM
    |--------------------------------------------------------------------------
    */

    public function edit(User $bhw)
    {
        $this->authorizeBhw($bhw);

        return view('admin.create-bhw', compact('bhw'));
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE BHW ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, User $bhw)
    {
        $this->authorizeBhw($bhw);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($bhw->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($bhw->id),
            ],
            'contact_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]+$/',
            ],
        ]);

        DB::transaction(function () use ($validated, $bhw) {
            $bhw->update($validated);

            $this->logActivity(
                'profile_updated',
                "{$bhw->name}'s BHW account information was updated.",
                $bhw->id
            );
        });

        return redirect()
            ->route('admin.user-management')
            ->with('success', 'BHW account updated successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | RESET PASSWORD
    |--------------------------------------------------------------------------
    */

    public function resetPassword(Request $request, User $bhw)
    {
        $this->authorizeBhw($bhw);

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        DB::transaction(function () use ($validated, $bhw) {
            $bhw->password = $validated['password'];
            $bhw->save();

            $this->logActivity(
                'password_reset',
                "{$bhw->name}'s password was reset by the administrator.",
                $bhw->id
            );
        });

        return redirect()
            ->route('admin.user-management')
            ->with('success', 'BHW password reset successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | DISABLE ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function disable(User $bhw)
    {
        $this->authorizeBhw($bhw);

        DB::transaction(function () use ($bhw) {
            $bhw->update([
                'status' => 'inactive',
                'account_status' => 'disabled',
            ]);

            $this->logActivity(
                'account_disabled',
                "{$bhw->name}'s account was disabled.",
                $bhw->id
            );
        });

        return redirect()
            ->route('admin.user-management')
            ->with('warning', "{$bhw->name}'s BHW account has been disabled.");
    }

    /*
    |--------------------------------------------------------------------------
    | ENABLE ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function enable(User $bhw)
    {
        $this->authorizeBhw($bhw);

        DB::transaction(function () use ($bhw) {
            $bhw->update([
                'status' => 'active',
                'account_status' => 'active',
            ]);

            $this->logActivity(
                'account_enabled',
                "{$bhw->name}'s account was enabled.",
                $bhw->id
            );
        });

        return redirect()
            ->route('admin.user-management')
            ->with('success', "{$bhw->name}'s BHW account has been enabled.");
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function destroy(User $bhw)
    {
        $this->authorizeBhw($bhw);

        $hasMovements = DB::table('evacuation_record_movements')
            ->where('performed_by', $bhw->id)
            ->exists();

        if ($hasMovements) {
            return redirect()
                ->route('admin.user-management')
                ->with(
                    'warning',
                    "Cannot permanently delete {$bhw->name}'s account because it has recorded evacuation movements. Disable the account instead to preserve historical records."
                );
        }

        $name = $bhw->name;
        $id = $bhw->id;

        try {
            DB::transaction(function () use ($bhw, $name, $id) {
                $bhw->delete();

                $this->logActivity(
                    'account_deleted',
                    "{$name}'s BHW account was permanently deleted.",
                    $id
                );
            });
        } catch (QueryException $e) {
            return redirect()
                ->route('admin.user-management')
                ->with(
                    'error',
                    "Unable to delete {$name}'s account because it is referenced by other system records. Disable the account instead."
                );
        }

        return redirect()
            ->route('admin.user-management')
            ->with('success', "{$name}'s BHW account was deleted successfully.");
    }

    /*
    |--------------------------------------------------------------------------
    | VIEW ACCOUNT ACTIVITY
    |--------------------------------------------------------------------------
    */

    public function activity(User $bhw)
    {
        $this->authorizeBhw($bhw);

        $activities = AccountActivity::with('actor')
            ->where('subject_user_id', $bhw->id)
            ->latest()
            ->paginate(15);

        return view('admin.bhw-activity', compact(
            'bhw',
            'activities'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | SECURITY: VERIFY BARANGAY OWNERSHIP
    |--------------------------------------------------------------------------
    */

    private function authorizeBhw(User $bhw): void
    {
        $admin = Auth::user();

        abort_unless(
            $bhw->role === 'user'
            && $bhw->barangay_id === $admin->barangay_id,
            404
        );
    }
}