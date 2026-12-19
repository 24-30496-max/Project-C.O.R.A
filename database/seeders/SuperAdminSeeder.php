<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => 'adminadmin@projectcora.local']);

        $user->forceFill([
            'name' => 'Super Admin',
            'email' => 'adminadmin@projectcora.local',
            'password' => Hash::make('AdminAdminSecretPassword'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_approved' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();
    }
}
