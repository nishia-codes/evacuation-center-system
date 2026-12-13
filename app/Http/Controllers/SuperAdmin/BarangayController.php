<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BarangayController extends Controller
{
    // Display barangay registration page
    public function create()
    {
        $barangays = Barangay::on('mysql')
            ->orderBy('name')
            ->get();

        return view('superadmin.register-barangay', compact('barangays'));
    }

    // Save registered barangay
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:15',
                'regex:/^BLGU-[0-9]{10}$/',
                Rule::unique('mysql.barangays', 'code'),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('mysql.barangays', 'name'),
            ],

            'address' => [
                'nullable',
                'string',
                'max:255',
            ],
        ], [
            'code.regex' => 'Barangay code must start with BLGU- followed by exactly 10 digits.',
            'code.unique' => 'This barangay code is already registered.',
            'name.unique' => 'This barangay name is already registered.',
        ]);

        DB::connection('mysql')->transaction(function () use ($validated) {

            Barangay::on('mysql')->create([
                'code' => $validated['code'],
                'name' => $validated['name'],
                'address' => $validated['address'] ?? null,
                'status' => 'active',
            ]);

        });

        return redirect()
            ->route('superadmin.register-barangay')
            ->with('success', 'Barangay registered successfully!');
    }
}