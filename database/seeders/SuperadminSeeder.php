<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperadminSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@akademitari.test'],
            [
                'name' => 'Superadmin Akademi',
                'phone' => '081200000001',
                'password' => Hash::make('password'),
                'role' => UserRole::Superadmin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
