<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialUserSeeder extends Seeder
{
    public function run(): void
    {
        $staLucia = Barangay::create([
            'name' => 'Sta. Lucia',
            'code' => 'STA_LUCIA',
            'contact_number' => '09123456789',
            'address' => 'Sta. Lucia, Example City',
            'is_active' => true,
        ]);

        $sanIsidro = Barangay::create([
            'name' => 'San Isidro',
            'code' => 'SAN_ISIDRO',
            'contact_number' => '09987654321',
            'address' => 'San Isidro, Example City',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'barangay_id' => null,
            'contact_number' => '09999999999',
            'approval_status' => 'approved',
            'is_approved' => true,
        ]);

        User::create([
            'name' => 'Sta. Lucia Admin',
            'email' => 'admin.stalucia@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'barangay_id' => $staLucia->id,
            'contact_number' => '09111111111',
            'approval_status' => 'approved',
            'is_approved' => true,
        ]);

        User::create([
            'name' => 'San Isidro Admin',
            'email' => 'admin.sanisidro@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'barangay_id' => $sanIsidro->id,
            'contact_number' => '09222222222',
            'approval_status' => 'approved',
            'is_approved' => true,
        ]);
    }
}