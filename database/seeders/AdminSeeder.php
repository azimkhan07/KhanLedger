<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@khanledger.com'],
            [
                'name' => 'Super Admin',
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
                'permissions' => null,
            ],
        );
    }
}
