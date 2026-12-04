<?php

namespace Tests\Feature;

use App\Models\NotificationDigest;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\Setting;
use App\Models\User;
use App\Modules\Notifications\Mail\DigestSummaryMail;
use App\Modules\Notifications\Notifications\ShiftEventNotification;
use App\Modules\Notifications\Services\ShiftNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);
    }

    public function test_notification_service_respects_individual_user_channel_preferences(): void
    {
        Notification::fake();
        Mail::fake();

        $bothUser = User::query()->create([
            'name' => 'Both', 'email' => 'both@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
            'notify_inapp' => true, 'notify_email' => true, 'notify_email_digest' => false,
        ]);
        $inappOnly = User::query()->create([
            'name' => 'InApp', 'email' => 'inapp@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
            'notify_inapp' => true, 'notify_email' => false, 'notify_email_digest' => false,
        ]);
        $noneUser = User::query()->create([
            'name' => 'None', 'email' => 'none@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
            'notify_inapp' => false, 'notify_email' => false, 'notify_email_digest' => false,
        ]);
        $digestUser = User::query()->create([
            'name' => 'Digest', 'email' => 'digest@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
            'notify_inapp' => false, 'notify_email' => true, 'notify_email_digest' => true,
        ]);

        $svc = app(ShiftNotificationService::class);
        $svc->notifyMany([$bothUser, $inappOnly, $noneUser, $digestUser], 'test.event', 'Tiêu đề', 'Nội dung');

        Notification::assertSentTo($bothUser, ShiftEventNotification::class, function ($n, $channels) {
            return $channels === ['database', 'mail'];
        });
        Notification::assertSentTo($inappOnly, ShiftEventNotification::class, function ($n, $channels) {
            return $channels === ['database'];
        });
        Notification::assertNotSentTo($noneUser, ShiftEventNotification::class);
        Notification::assertNotSentTo($digestUser, ShiftEventNotification::class);

        // Kiem tra digest duoc gom va gui bang command
        $this->assertEquals(1, NotificationDigest::query()->where('user_id', $digestUser->id)->whereNull('sent_at')->count());
        $this->artisan('shift:send-email-digests')->assertSuccessful();
        Mail::assertQueued(DigestSummaryMail::class, fn ($m) => $m->hasTo('digest@t.local'));
        $this->assertEquals(0, NotificationDigest::query()->where('user_id', $digestUser->id)->whereNull('sent_at')->count());
    }

    public function test_deadline_reminder_command_sends_once_and_inapp_notifications_ui_works(): void
    {
        $hr = User::query()->create([
            'name' => 'HR', 'email' => 'hr.rem@t.local', 'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR, 'is_active' => true, 'must_change_password' => false,
        ]);
        $restUser = User::query()->create([
            'name' => 'NH Rem', 'email' => 'nh.rem@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
            'notify_inapp' => true, 'notify_email' => false,
        ]);
        $rest = Restaurant::query()->create(['code' => 'R_REM', 'name' => 'NH Nhắc Hạn', 'is_active' => true]);
        $restUser->restaurants()->attach($rest->id, ['created_at' => now()]);

        $period = Period::query()->create([
            'name' => 'Kỳ Nhắc Hạn', 'date_from' => '2026-11-01', 'date_to' => '2026-11-17',
            'status' => Period::STATUS_OPEN, 'default_deadline' => now()->addHours(18), 'created_by' => $hr->id,
        ]);
        $pr = PeriodRestaurant::query()->create(['period_id' => $period->id, 'restaurant_id' => $rest->id]);

        // Chay lan 1 -> gui nhac han moc 1 ngay
        $this->artisan('shift:send-deadline-reminders')->assertSuccessful();
        $this->assertNotNull($pr->fresh()->reminded_1d_at);
        $this->assertEquals(1, $restUser->unreadNotifications()->count());

        // Chay lan 2 -> KHONG gui trung
        $this->artisan('shift:send-deadline-reminders')->assertSuccessful();
        $this->assertEquals(1, $restUser->unreadNotifications()->count());

        // Xem trang /notifications va danh dau da doc tat ca
        $this->actingAs($restUser)->get('/notifications')->assertOk()->assertSee('Nhắc hạn giải trình');
        $this->actingAs($restUser)->post('/notifications/read-all')->assertRedirect();
        $this->assertEquals(0, $restUser->fresh()->unreadNotifications()->count());
    }

    public function test_admin_only_system_settings_page(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin', 'email' => 'adm.set@t.local', 'password' => Hash::make('Admin@123456'),
            'role' => User::ROLE_ADMIN, 'is_active' => true, 'must_change_password' => false,
        ]);
        $hr = User::query()->create([
            'name' => 'HR', 'email' => 'hr.set@t.local', 'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR, 'is_active' => true, 'must_change_password' => false,
        ]);

        $this->actingAs($hr)->get('/admin/settings')->assertForbidden();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();

        $this->actingAs($admin)->post('/admin/settings', [
            'default_deadline_days' => 5,
            'max_evidence_files' => 4,
            'max_evidence_mb' => 6,
            'excel_export_mode' => 'highlight_with_audit_sheet',
            'reason_templates_text' => "Mẫu 1\nMẫu 2",
        ])->assertRedirect();

        $this->assertEquals(5, Setting::getValue('default_deadline_days'));
        $this->assertEquals(4, Setting::getValue('max_evidence_files'));
        $this->assertEquals('highlight_with_audit_sheet', Setting::getValue('excel_export_mode'));
        $this->assertEquals(['Mẫu 1', 'Mẫu 2'], Setting::getValue('reason_templates'));
    }
}
