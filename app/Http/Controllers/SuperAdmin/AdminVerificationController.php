<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminVerificationController extends Controller
{
    /**
     * Display all Barangay Admin applications.
     */
    public function index(Request $request)
    {
        $baseQuery = User::on('mysql')
            ->with('barangay')
            ->where('role', 'admin');

        $pendingCount = (clone $baseQuery)
            ->where('status', 'pending')
            ->count();

        $approvedCount = (clone $baseQuery)
            ->where('status', 'approved')
            ->count();

        $rejectedCount = (clone $baseQuery)
            ->where('status', 'rejected')
            ->count();

        $applications = (clone $baseQuery)
            ->orderByRaw("
                CASE status
                    WHEN 'pending' THEN 0
                    WHEN 'approved' THEN 1
                    WHEN 'rejected' THEN 2
                    ELSE 3
                END
            ")
            ->latest('created_at')
            ->get();

        // Select requested application.
        $activeApp = null;

        if ($request->filled('application')) {
            $activeApp = $applications->firstWhere(
                'id',
                (int) $request->query('application')
            );
        }

        // Default to first pending application.
        if (!$activeApp) {
            $activeApp = $applications->firstWhere(
                'status',
                'pending'
            );
        }

        // Otherwise show latest application.
        if (!$activeApp) {
            $activeApp = $applications->first();
        }

        return view(
            'superadmin.admin-verification-approval',
            compact(
                'applications',
                'activeApp',
                'pendingCount',
                'approvedCount',
                'rejectedCount'
            )
        );
    }

    /**
     * Approve a pending Barangay Admin application.
     */
    public function approve(int $id)
    {
        $admin = User::on('mysql')
            ->where('role', 'admin')
            ->where('status', 'pending')
            ->findOrFail($id);

        $admin->update([
            'status' => 'approved',
            'rejection_reason' => null,
        ]);

        return redirect()
            ->route('superadmin.admin-verification', [
                'application' => $admin->id,
            ])
            ->with(
                'success',
                'The Barangay Admin application has been approved successfully. The applicant is now eligible to log in.'
            );
    }

    /**
     * Reject a pending Barangay Admin application.
     */
    public function reject(Request $request, int $id)
    {
        $validated = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'min:10',
                'max:1000',
            ],
        ], [
            'rejection_reason.required' =>
                'A rejection reason is required.',

            'rejection_reason.min' =>
                'Please provide a meaningful rejection reason of at least 10 characters.',

            'rejection_reason.max' =>
                'The rejection reason cannot exceed 1000 characters.',
        ]);

        $admin = User::on('mysql')
            ->where('role', 'admin')
            ->where('status', 'pending')
            ->findOrFail($id);

        $admin->update([
            'status' => 'rejected',
            'rejection_reason' => trim(
                $validated['rejection_reason']
            ),
        ]);

        return redirect()
            ->route('superadmin.admin-verification', [
                'application' => $admin->id,
            ])
            ->with(
                'success',
                'The Barangay Admin application has been rejected. The rejection reason has been recorded.'
            );
    }

    /**
     * Securely display an applicant's supporting document.
     */
    public function document(int $id, string $type)
    {
        $documentFields = [
            'appointment' => [
                'field' => 'appointment_letter_path',
                'label' => 'Appointment Letter',
            ],

            'government-id' => [
                'field' => 'government_id_path',
                'label' => 'Government-issued ID',
            ],

            'authorization' => [
                'field' => 'barangay_authorization_path',
                'label' => 'Barangay Authorization',
            ],
        ];

        abort_unless(
            array_key_exists($type, $documentFields),
            404
        );

        $admin = User::on('mysql')
            ->where('role', 'admin')
            ->findOrFail($id);

        $field = $documentFields[$type]['field'];

        $path = $admin->{$field};

        abort_unless(
            is_string($path) &&
            $path !== '' &&
            Storage::disk('local')->exists($path),
            404,
            'The requested document could not be found.'
        );

        // Retrieve the stored document.
        $contents = Storage::disk('local')->get($path);

        // Detect the actual file MIME type.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        $mimeType = $finfo->buffer($contents);

        // Only allow approved document formats.
        abort_unless(
            in_array($mimeType, [
                'application/pdf',
                'image/jpeg',
                'image/png',
            ], true),
            404,
            'Unsupported document format.'
        );

        $filename = basename($path);

        return response($contents, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
