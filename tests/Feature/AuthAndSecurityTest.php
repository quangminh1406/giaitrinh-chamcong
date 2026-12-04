<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_by_email_and_username_and_blocks_inactive(): void
    {
        config(['shift.require_2fa_for_admin_hr' => false]);

        $user = User::query()->create([
            'name' => 'Nhân sự test',
            'email' => 'hr.test@company.local',
            'username' => 'hrtest',
            'password' => Hash::make('Secret@123'),
            'role' => User::ROLE_HR,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // Dang nhap bang username
        $res = $this->post('/login', ['login' => 'hrtest', 'password' => 'Secret@123']);
        $res->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // Dang xuat
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        // Khoa tai khoan -> khong dang nhap duoc
        $user->update(['is_active' => false]);
        $resLocked = $this->post('/login', ['login' => 'hr.test@company.local', 'password' => 'Secret@123']);
        $resLocked->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_rate_limit_blocks_after_five_failed_attempts(): void
    {
        User::query()->create([
            'name' => 'User Lockout',
            'email' => 'lock@company.local',
            'password' => Hash::make('Correct@123'),
            'role' => User::ROLE_RESTAURANT,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'lock@company.local', 'password' => 'WrongPass'])
                ->assertSessionHasErrors('login');
        }

        // Lan thu 6 ke ca nhap dung mat khau van bi khoa tam
        $res = $this->post('/login', ['login' => 'lock@company.local', 'password' => 'Correct@123']);
        $res->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_must_change_password_redirects_until_updated(): void
    {
        $user = User::query()->create([
            'name' => 'First Login',
            'email' => 'first@company.local',
            'password' => Hash::make('OldPass@123'),
            'role' => User::ROLE_RESTAURANT,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/profile/password');

        $this->actingAs($user)->post('/profile/password', [
            'current_password' => 'OldPass@123',
            'password' => 'NewPass@456',
            'password_confirmation' => 'NewPass@456',
        ])->assertRedirect('/dashboard');

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_mandatory_2fa_for_admin_and_totp_challenge_flow(): void
    {
        config(['shift.require_2fa_for_admin_hr' => true]);

        $admin = User::query()->create([
            'name' => 'Admin 2FA',
            'email' => 'admin2fa@company.local',
            'password' => Hash::make('Admin@123456'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // Chua bat 2FA -> bi chuyen huong den trang cai dat 2FA
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/profile/two-factor');

        // Bat 2FA va xac thuc challenge
        $totp = new TotpService();
        $secret = $totp->generateSecret();
        $admin->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(['ABCD-1234'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        // Dang nhap -> chuyen sang challenge
        $this->post('/logout');
        $this->post('/login', ['login' => 'admin2fa@company.local', 'password' => 'Admin@123456'])
            ->assertRedirect('/two-factor-challenge');

        // Chua nhap OTP khong vao duoc dashboard
        $this->get('/dashboard')->assertRedirect('/two-factor-challenge');

        // Nhap dung OTP -> vao duoc dashboard
        $code = $totp->getCode($secret);
        $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    public function test_user_can_configure_notification_channels_independently(): void
    {
        $user = User::query()->create([
            'name' => 'Notify User',
            'email' => 'notify@company.local',
            'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT,
            'is_active' => true,
            'must_change_password' => false,
            'notify_email' => true,
            'notify_inapp' => true,
        ]);

        // Tat ca 2 kenh (khong nhan thong bao)
        $this->actingAs($user)
            ->post('/profile/notification-settings', [])
            ->assertRedirect();

        $user->refresh();
        $this->assertFalse($user->notify_email);
        $this->assertFalse($user->notify_inapp);
    }
}
