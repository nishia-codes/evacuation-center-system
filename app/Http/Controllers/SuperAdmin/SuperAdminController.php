<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SuperAdminController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | SUPER ADMIN DASHBOARD
    |--------------------------------------------------------------------------
    | All dashboard statistics and records come directly from MySQL.
    */

    public function dashboard()
    {
        // TOTAL BARANGAYS
        $totalBarangays = DB::table('barangays')->count();

        // ACTIVE BARANGAYS
        $activeBarangays = DB::table('barangays')
            ->where('status', 'active')
            ->count();

        // PENDING ADMIN / SECRETARY / TREASURER APPLICATIONS
        $pendingAdminApprovals = DB::table('users')
            ->where('role', 'admin')
            ->where('status', 'pending')
            ->count();

        // TOTAL USERS (EXCLUDING SUPER ADMIN)
        $totalUsers = DB::table('users')
            ->where('role', '!=', 'superadmin')
            ->count();

        // ENABLED USER ACCOUNTS
        $enabledUsers = DB::table('users')
            ->where('role', '!=', 'superadmin')
            ->where('account_status', 'active')
            ->count();

        // APPROVED AND ACTIVE SECRETARY / TREASURER ACCOUNTS
        $approvedSecretaries = DB::table('users')
            ->where('role', 'admin')
            ->whereIn('position', [
                'Barangay Secretary',
                'Barangay Treasurer',
            ])
            ->where('status', 'approved')
            ->where('account_status', 'active')
            ->count();

        // TOTAL SECRETARY / TREASURER ACCOUNTS
        $totalSecretaries = DB::table('users')
            ->where('role', 'admin')
            ->whereIn('position', [
                'Barangay Secretary',
                'Barangay Treasurer',
            ])
            ->count();

        // TOTAL BHW ACCOUNTS
        $totalBhw = DB::table('users')
            ->where('role', 'user')
            ->count();

        // PENDING OR DISABLED USER ACCOUNTS
        $pendingOrDisabledUsers = DB::table('users')
            ->where('role', '!=', 'superadmin')
            ->where(function ($query) {
                $query->where('account_status', '!=', 'active')
                    ->orWhereNull('account_status')
                    ->orWhere('status', '!=', 'approved')
                    ->orWhereNull('status');
            })
            ->count();


        /*
        |--------------------------------------------------------------------------
        | BARANGAY OVERVIEW
        |--------------------------------------------------------------------------
        | Barangays are retrieved from the barangays table.
        | Assigned Secretary / Treasurer information is retrieved using barangay_id.
        */

        $barangays = DB::table('barangays as b')
            ->select('b.*')

            // ASSIGNED OFFICIAL NAME & ROLE
            ->selectSub(function ($query) {
                $query->from('users as u')
                    ->selectRaw("CONCAT(u.name, ' (', REPLACE(u.position, 'Barangay ', ''), ')')")
                    ->whereColumn('u.barangay_id', 'b.id')
                    ->where('u.role', 'admin')
                    ->whereIn('u.position', [
                        'Barangay Secretary',
                        'Barangay Treasurer',
                    ])
                    ->orderByRaw("
                        CASE
                            WHEN u.status = 'approved'
                            AND u.account_status = 'active' THEN 0
                            WHEN u.status = 'approved' THEN 1
                            WHEN u.status = 'pending' THEN 2
                            ELSE 3
                        END
                    ")
                    ->orderByDesc('u.id')
                    ->limit(1);
            }, 'secretary_name')

            // OFFICIAL APPROVAL STATUS
            ->selectSub(function ($query) {
                $query->from('users as u')
                    ->select('u.status')
                    ->whereColumn('u.barangay_id', 'b.id')
                    ->where('u.role', 'admin')
                    ->whereIn('u.position', [
                        'Barangay Secretary',
                        'Barangay Treasurer',
                    ])
                    ->orderByRaw("
                        CASE
                            WHEN u.status = 'approved'
                            AND u.account_status = 'active' THEN 0
                            WHEN u.status = 'approved' THEN 1
                            WHEN u.status = 'pending' THEN 2
                            ELSE 3
                        END
                    ")
                    ->orderByDesc('u.id')
                    ->limit(1);
            }, 'secretary_status')

            // OFFICIAL ACCOUNT STATUS
            ->selectSub(function ($query) {
                $query->from('users as u')
                    ->select('u.account_status')
                    ->whereColumn('u.barangay_id', 'b.id')
                    ->where('u.role', 'admin')
                    ->whereIn('u.position', [
                        'Barangay Secretary',
                        'Barangay Treasurer',
                    ])
                    ->orderByRaw("
                        CASE
                            WHEN u.status = 'approved'
                            AND u.account_status = 'active' THEN 0
                            WHEN u.status = 'approved' THEN 1
                            WHEN u.status = 'pending' THEN 2
                            ELSE 3
                        END
                    ")
                    ->orderByDesc('u.id')
                    ->limit(1);
            }, 'secretary_account_status')

            ->orderBy('b.name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | LATEST BARANGAY REGISTRATIONS
        |--------------------------------------------------------------------------
        */

        $latestBarangays = DB::table('barangays')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | RETURN DASHBOARD
        |--------------------------------------------------------------------------
        */

        return view('superadmin.dashboard', compact(
            'totalBarangays',
            'activeBarangays',
            'pendingAdminApprovals',
            'totalUsers',
            'enabledUsers',
            'approvedSecretaries',
            'totalSecretaries',
            'totalBhw',
            'pendingOrDisabledUsers',
            'barangays',
            'latestBarangays'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTER BARANGAY PAGE
    |--------------------------------------------------------------------------
    */

    public function registerBarangay()
    {
        return view('superadmin.register-barangay');
    }


    /*
    |--------------------------------------------------------------------------
    | BARANGAY MANAGEMENT
    |--------------------------------------------------------------------------
    */

    public function barangayManagement()
    {
        $rows = DB::table('barangays')
            ->leftJoin('users', function ($join) {
                $join->on('barangays.id', '=', 'users.barangay_id')
                    ->where('users.role', '=', 'admin')
                    ->where('users.status', '=', 'approved')
                    ->whereIn('users.position', [
                        'Barangay Secretary',
                        'Barangay Treasurer',
                    ]);
            })
            ->select(
                'barangays.id',
                'barangays.code',
                'barangays.name',
                'barangays.address',
                'barangays.status',
                'barangays.created_at',
                'users.name as official_name',
                'users.position as official_position'
            )
            ->orderBy('barangays.name')
            ->orderBy('users.id')
            ->get()
            ->groupBy('id');

        $barangays = $rows->map(function ($group) {
            $first = $group->first();

            $addressParts = array_map(
                'trim',
                explode(',', $first->address ?? '')
            );

            $assignedPositions = $group
                ->filter(fn ($u) => !empty($u->official_name))
                ->map(function ($u) {
                    $shortPos = match ($u->official_position) {
                        'Barangay Secretary' => 'Secretary',
                        'Barangay Treasurer' => 'Treasurer',
                        default => $u->official_position,
                    };

                    return $shortPos
                        ? "{$u->official_name} ({$shortPos})"
                        : $u->official_name;
                })
                ->unique()
                ->values()
                ->implode(', ');

            $rawStatus = strtolower($first->status ?? 'inactive');

            return [
                'id' => $first->id,
                'code' => $first->code,
                'name' => $first->name,
                'municipality' => $addressParts[1] ?? 'Placer',
                'province' => $addressParts[2] ?? 'Surigao del Norte',
                'assigned_position' => $assignedPositions ?: 'Not yet assigned',
                'secretary' => $assignedPositions ?: 'Not yet assigned',

                'registered' => $first->created_at
                    ? date('F d, Y', strtotime($first->created_at))
                    : '—',

                'created_at' => $first->created_at,
                'status' => $rawStatus,
                'region' => 'Caraga',
                'address' => $first->address,
            ];
        })->values();

        $activeCount = $barangays
            ->where('status', 'active')
            ->count();

        $inactiveCount = $barangays
            ->where('status', 'inactive')
            ->count();

        return view('superadmin.barangay-management', compact(
            'barangays',
            'activeCount',
            'inactiveCount'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE BARANGAY
    |--------------------------------------------------------------------------
    */

    public function updateBarangay(Request $request, $id)
    {
        $barangay = DB::table('barangays')
            ->where('id', $id)
            ->first();

        abort_unless($barangay, 404);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('barangays', 'name')->ignore($id),
            ],

            'address' => [
                'required',
                'string',
                'max:255',
            ],

            'status' => [
                'required',
                Rule::in(['active', 'inactive']),
            ],
        ]);

        DB::table('barangays')
            ->where('id', $id)
            ->update([
                'name' => $validated['name'],
                'address' => $validated['address'],
                'status' => $validated['status'],
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('superadmin.barangay-management')
            ->with('success', 'Barangay information updated successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE BARANGAY
    |--------------------------------------------------------------------------
    */

    public function destroyBarangay($id)
    {
        $barangay = DB::table('barangays')
            ->where('id', $id)
            ->first();

        abort_unless($barangay, 404);

        $hasUsers = DB::table('users')
            ->where('barangay_id', $id)
            ->exists();

        if ($hasUsers) {
            return redirect()
                ->route('superadmin.barangay-management')
                ->with(
                    'error',
                    'This barangay cannot be deleted because it has registered accounts assigned to it.'
                );
        }

        DB::table('barangays')
            ->where('id', $id)
            ->delete();

        return redirect()
            ->route('superadmin.barangay-management')
            ->with('success', 'Barangay deleted successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | ADMIN VERIFICATION PAGE
    |--------------------------------------------------------------------------
    | Application approval and rejection remain in
    | AdminVerificationController.
    */

    public function adminVerification()
    {
        return redirect()->route('superadmin.admin-verification');
    }


    /*
    |--------------------------------------------------------------------------
    | SECRETARY AND TREASURER ACCOUNT MANAGEMENT
    |--------------------------------------------------------------------------
    */

    public function secretaryAccounts()
    {
        $secretaries = DB::table('users')
            ->leftJoin(
                'barangays',
                'users.barangay_id',
                '=',
                'barangays.id'
            )
            ->where('users.role', 'admin')
            ->where('users.status', 'approved')
            ->whereIn('users.position', [
                'Barangay Secretary',
                'Barangay Treasurer',
            ])
            ->select(
                'users.id',
                'users.name',
                'users.username',
                'users.email',
                'users.contact_number',
                'users.position',
                'users.status as approval_status',
                'users.account_status',
                'users.created_at',
                'users.barangay_id',
                'barangays.name as barangay',
                'barangays.code as barangay_code'
            )
            ->orderBy('users.created_at', 'desc')
            ->get()
            ->map(function ($user) {

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,

                    'barangay' => $user->barangay
                        ? 'Brgy. ' . $user->barangay
                        : 'No barangay assigned',

                    'barangay_code' => $user->barangay_code ?? '—',
                    'position' => $user->position,
                    'approval_status' => ucfirst($user->approval_status),
                    'account_status' => ucfirst($user->account_status),
                    'email' => $user->email,
                    'contact' => $user->contact_number ?? '—',

                    'submitted' => $user->created_at
                        ? date('F d, Y', strtotime($user->created_at))
                        : '—',

                    'barangay_id' => $user->barangay_id,
                ];
            });

        $enabledCount = $secretaries
            ->where('account_status', 'Active')
            ->count();

        // This page contains approved accounts only.
        $pendingCount = 0;

        $selectedSecretary = $secretaries->first();

        return view('superadmin.secretary-accounts', compact(
            'secretaries',
            'enabledCount',
            'pendingCount',
            'selectedSecretary'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE SECRETARY ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function updateSecretaryAccount(Request $request, $id)
    {
        $user = DB::table('users')
            ->where('id', $id)
            ->where('role', 'admin')
            ->where('status', 'approved')
            ->whereIn('position', [
                'Barangay Secretary',
                'Barangay Treasurer',
            ])
            ->first();

        abort_unless($user, 404);

        $validated = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($id),
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($id),
            ],

            'contact_number' => [
                'nullable',
                'string',
                'max:30',
            ],

        ]);

        DB::table('users')
            ->where('id', $id)
            ->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'contact_number' => $validated['contact_number'] ?? null,
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('superadmin.secretary-accounts')
            ->with('success', 'Account information updated successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVATE / DEACTIVATE SECRETARY ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function toggleSecretaryAccountStatus($id)
    {
        $user = DB::table('users')
            ->where('id', $id)
            ->where('role', 'admin')
            ->where('status', 'approved')
            ->whereIn('position', [
                'Barangay Secretary',
                'Barangay Treasurer',
            ])
            ->first();

        abort_unless($user, 404);

        $newStatus = $user->account_status === 'active'
            ? 'inactive'
            : 'active';

        DB::table('users')
            ->where('id', $id)
            ->update([
                'account_status' => $newStatus,
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('superadmin.secretary-accounts')
            ->with('success', 'Account ' . $newStatus . ' successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE SECRETARY ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function destroySecretaryAccount($id)
    {
        $user = DB::table('users')
            ->where('id', $id)
            ->where('role', 'admin')
            ->where('status', 'approved')
            ->whereIn('position', [
                'Barangay Secretary',
                'Barangay Treasurer',
            ])
            ->first();

        abort_unless($user, 404);

        $hasCreatedAccounts = DB::table('users')
            ->where('created_by', $id)
            ->exists();

        if ($hasCreatedAccounts) {
            return redirect()
                ->route('superadmin.secretary-accounts')
                ->with(
                    'error',
                    'This account cannot be deleted because it has created other user accounts. Deactivate it instead.'
                );
        }

        DB::table('users')
            ->where('id', $id)
            ->delete();

        return redirect()
            ->route('superadmin.secretary-accounts')
            ->with('success', 'Account deleted successfully.');
    }
}