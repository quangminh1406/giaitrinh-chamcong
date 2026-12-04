<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@company.local'],
            [
                'name' => 'Quản trị hệ thống',
                'username' => 'admin',
                'password' => Hash::make('Admin@123456'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'must_change_password' => false,
                'notify_email' => true,
                'notify_inapp' => true,
            ]
        );
    }
}
