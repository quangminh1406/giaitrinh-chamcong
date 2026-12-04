<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use App\Models\ShiftCode;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Danh muc nha hang mau theo Phu luc A
        $restaurantsData = [
            ['code' => 'WL05-HN.05', 'name' => 'Nhà hàng WL05 Hà Nội 05'],
            ['code' => 'WL01-HN.01', 'name' => 'Nhà hàng WL01 Hà Nội 01'],
            ['code' => 'KBF05-HN.15', 'name' => 'Nhà hàng KBF05 Hà Nội 15'],
            ['code' => 'WL08-HN.08', 'name' => 'Nhà hàng WL08 Hà Nội 08'],
        ];

        $restaurants = [];
        foreach ($restaurantsData as $r) {
            $restaurants[$r['code']] = Restaurant::query()->firstOrCreate(
                ['code' => $r['code']],
                ['name' => $r['name'], 'is_active' => true]
            );
        }

        // Danh muc ma ca mo pho bien theo Phu luc A
        $codes = ['S6', 'S7', 'S8', 'S9', 'S10', 'S11', 'S12', 'P2', 'P4', 'P5', 'P8', 'P10', 'N8', 'N9', 'N10', 'N11', 'T'];
        foreach ($codes as $idx => $code) {
            ShiftCode::query()->firstOrCreate(
                ['code' => $code],
                ['label' => null, 'sort_order' => ($idx + 1) * 10, 'is_active' => true, 'auto_created' => false]
            );
        }

        // Tai khoan HR demo
        User::query()->firstOrCreate(
            ['email' => 'hr@company.local'],
            [
                'name' => 'Nguyễn Thị Nhân Sự (HR)',
                'username' => 'hr',
                'password' => Hash::make('Hr@123456'),
                'role' => User::ROLE_HR,
                'is_active' => true,
                'must_change_password' => false,
                'notify_email' => true,
                'notify_inapp' => true,
            ]
        );

        // Tai khoan Nha hang 1 (phu trach 2 nha hang de test da nha hang & xem gop)
        $restUser1 = User::query()->firstOrCreate(
            ['email' => 'nhahang1@company.local'],
            [
                'name' => 'Quản lý cụm WL05 & WL01',
                'username' => 'nhahang1',
                'password' => Hash::make('Nhahang@123'),
                'role' => User::ROLE_RESTAURANT,
                'is_active' => true,
                'must_change_password' => false,
                'notify_email' => true,
                'notify_inapp' => true,
            ]
        );
        $restUser1->restaurants()->syncWithoutDetaching([
            $restaurants['WL05-HN.05']->id => ['created_at' => now()],
            $restaurants['WL01-HN.01']->id => ['created_at' => now()],
        ]);

        // Tai khoan Nha hang 2 (chi phu trach KBF05-HN.15 -> de test phan quyen doc lap & chong IDOR)
        $restUser2 = User::query()->firstOrCreate(
            ['email' => 'nhahang2@company.local'],
            [
                'name' => 'Quản lý KBF05-HN.15',
                'username' => 'nhahang2',
                'password' => Hash::make('Nhahang@123'),
                'role' => User::ROLE_RESTAURANT,
                'is_active' => true,
                'must_change_password' => false,
                'notify_email' => false,
                'notify_inapp' => true,
            ]
        );
        $restUser2->restaurants()->syncWithoutDetaching([
            $restaurants['KBF05-HN.15']->id => ['created_at' => now()],
        ]);
    }
}
