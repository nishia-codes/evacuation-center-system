<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => env('SUPERADMIN_USERNAME', 'superadmin')],
            [
                'name' => 'System Super Administrator',
                'email' => env('SUPERADMIN_EMAIL'),
                'password' => Hash::make(
                    env('SUPERADMIN_PASSWORD')
                ),
                'role' => 'superadmin',
                'status' => 'active',
                'barangay_id' => null,
                'created_by' => null,
            ]
        );
    }
}
