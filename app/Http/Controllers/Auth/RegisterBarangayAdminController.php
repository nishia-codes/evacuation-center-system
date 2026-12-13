<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;
use RuntimeException;

class RegisterBarangayAdminController extends Controller
{
    /**
     * Display Barangay Admin registration form.
     */
    public function create()
    {
        $barangays = Barangay::on('mysql')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('auth.register-barangay-admin', compact('barangays'));
    }

    /**
     * Submit Barangay Admin application.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([

            'full_name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                'unique:mysql.users,email',
            ],

            'position' => [
                'required',
                Rule::in([
                    'Barangay Secretary',
                    'Barangay Treasurer',
                ]),
            ],

            'barangay_id' => [
                'required',
                'integer',
                Rule::exists('mysql.barangays', 'id')
                    ->where('status', 'active'),
            ],

            'contact_number' => [
                'required',
                'string',
                'max:20',
            ],

            'username' => [
                'required',
                'string',
                'max:50',
                'unique:mysql.users,username',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

            'appointment_letter' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],

            'government_id' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],

            'barangay_authorization' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],

            'declaration' => [
                'accepted',
            ],

        ]);

        $barangay = Barangay::on('mysql')
            ->where('id', $validated['barangay_id'])
            ->where('status', 'active')
            ->firstOrFail();

        $storedFiles = [];

        try {

            // Store appointment letter.
            $appointmentPath = $request
                ->file('appointment_letter')
                ->store('admin-documents/appointments', 'local');

            if (!$appointmentPath) {
                throw new RuntimeException(
                    'Unable to save the appointment letter.'
                );
            }

            $storedFiles[] = $appointmentPath;

            // Store government-issued ID.
            $governmentIdPath = $request
                ->file('government_id')
                ->store('admin-documents/government-ids', 'local');

            if (!$governmentIdPath) {
                throw new RuntimeException(
                    'Unable to save the government ID.'
                );
            }

            $storedFiles[] = $governmentIdPath;

            // Store barangay authorization.
            $authorizationPath = $request
                ->file('barangay_authorization')
                ->store('admin-documents/authorizations', 'local');

            if (!$authorizationPath) {
                throw new RuntimeException(
                    'Unable to save the barangay authorization.'
                );
            }

            $storedFiles[] = $authorizationPath;

            // Save application in MySQL.
            DB::connection('mysql')->transaction(function () use (
                $validated,
                $barangay,
                $appointmentPath,
                $governmentIdPath,
                $authorizationPath
            ) {

                User::on('mysql')->create([

                    'name' => $validated['full_name'],

                    'email' => strtolower($validated['email']),

                    'username' => $validated['username'],

                    'password' => Hash::make($validated['password']),

                    'role' => 'admin',

                    'status' => 'pending',

                    'barangay_id' => $barangay->id,

                    'contact_number' => $validated['contact_number'],

                    'position' => $validated['position'],

                    'appointment_letter_path' => $appointmentPath,

                    'government_id_path' => $governmentIdPath,

                    'barangay_authorization_path' => $authorizationPath,

                    'rejection_reason' => null,

                ]);

            });

        } catch (Throwable $exception) {

            // Remove uploaded documents if registration fails.
            foreach ($storedFiles as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('register.barangay-admin.submitted')
            ->with('application_submitted', true);
    }
}
