<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ImportBatch;
use App\Models\Setting;
use App\Models\ShiftCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase5SecurityPwaHealthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);
        Setting::clearCache();
        Cache::forget(ShiftCode::ACTIVE_CACHE_KEY);
    }

    public function test_security_headers_are_attached_and_authenticated_pages_disable_cache(): void
    {
        $guestRes = $this->get('/login');
        $guestRes->assertOk();
        $guestRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $guestRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $guestRes->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $guestRes->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $guestRes->headers->get('Content-Security-Policy'));

        $admin = User::query()->create([
            'name' => 'Admin Test', 'email' => 'admin.sec@t.local', 'password' => Hash::make('Admin@123456'),
            'role' => User::ROLE_ADMIN, 'is_active' => true, 'must_change_password' => false,
        ]);

        $authRes = $this->actingAs($admin)->get('/dashboard');
        $authRes->assertOk();
        $this->assertStringContainsString('no-store', (string) $authRes->headers->get('Cache-Control'));
    }

    public function test_idle_session_timeout_logs_out_user_and_records_audit_log(): void
    {
        $user = User::query()->create([
            'name' => 'NH Idle', 'email' => 'idle@t.local', 'password' => Hash::make('Pass@123456'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
        ]);

        Setting::setValue('session_idle_minutes', 15, 'int', 'security');

        // Phien hoat dong gan day -> truy cap binh thuong
        $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->subMinutes(5)->timestamp])
            ->get('/dashboard')
            ->assertOk();

        // Phien khong hoat dong qua 15 phut -> tu dong dang xuat + ghi audit log
        $res = $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->subMinutes(20)->timestamp])
            ->get('/dashboard');

        $res->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertTrue(
            AuditLog::query()->where('action', 'auth.idle_logout')->where('user_id', $user->id)->exists()
        );
    }

    public function test_pwa_manifest_service_worker_offline_page_and_icons_exist_and_are_valid(): void
    {
        $manifestPath = public_path('manifest.json');
        $swPath = public_path('sw.js');
        $offlinePath = public_path('offline.html');

        $this->assertFileExists($manifestPath);
        $this->assertFileExists($swPath);
        $this->assertFileExists($offlinePath);
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertEquals('standalone', $manifest['display']);
        $this->assertEquals('/dashboard', $manifest['start_url']);
        $this->assertNotEmpty($manifest['icons']);

        $sw = (string) file_get_contents($swPath);
        // Service Worker tuyet doi khong cache /evidence va /exports
        $this->assertStringContainsString("'/evidence'", $sw);
        $this->assertStringContainsString("'/exports'", $sw);
        $this->assertStringContainsString('/offline.html', $sw);
    }

    public function test_settings_and_shift_code_caches_invalidate_automatically_on_update(): void
    {
        Setting::setValue('default_deadline_days', 3, 'int', 'period');
        $this->assertEquals(3, Setting::getValue('default_deadline_days'));
        $this->assertTrue(Cache::has(Setting::CACHE_KEY));

        Setting::setValue('default_deadline_days', 7, 'int', 'period');
        $this->assertEquals(7, Setting::getValue('default_deadline_days'));

        ShiftCode::query()->create(['code' => 'C_OLD', 'label' => 'Ca cũ', 'is_active' => true, 'sort_order' => 1]);
        $cached1 = ShiftCode::activeCached();
        $this->assertTrue($cached1->contains('code', 'C_OLD'));
        $this->assertTrue(Cache::has(ShiftCode::ACTIVE_CACHE_KEY));

        ShiftCode::query()->create(['code' => 'C_NEW', 'label' => 'Ca mới', 'is_active' => true, 'sort_order' => 2]);
        $cached2 = ShiftCode::activeCached();
        $this->assertTrue($cached2->contains('code', 'C_NEW'));
    }

    public function test_system_health_page_is_admin_only_and_manages_failed_jobs_and_cleanup(): void
    {
        Storage::fake('local');

        $admin = User::query()->create([
            'name' => 'Admin Health', 'email' => 'admin.h@t.local', 'password' => Hash::make('Admin@123456'),
            'role' => User::ROLE_ADMIN, 'is_active' => true, 'must_change_password' => false,
        ]);
        $hr = User::query()->create([
            'name' => 'HR Health', 'email' => 'hr.h@t.local', 'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR, 'is_active' => true, 'must_change_password' => false,
        ]);
        $rest = User::query()->create([
            'name' => 'NH Health', 'email' => 'nh.h@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
        ]);

        // Chi Admin moi duoc truy cap /admin/system-health
        $this->actingAs($hr)->get('/admin/system-health')->assertForbidden();
        $this->actingAs($rest)->get('/admin/system-health')->assertForbidden();
        $this->actingAs($admin)->get('/admin/system-health')->assertOk()->assertSee('Giám sát sức khỏe');

        // Quan ly failed_jobs (xoa)
        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'TestJob']),
            'exception' => 'Simulated failure',
            'failed_at' => now(),
        ]);

        $this->actingAs($admin)->delete("/admin/system-health/failed-jobs/{$uuid}")->assertRedirect();
        $this->assertFalse(DB::table('failed_jobs')->where('uuid', $uuid)->exists());

        // Kiem thu lenh shift:cleanup-storage: xoa batch bo do cu > 7 ngay, KHONG bao gio xoa batch imported
        Storage::disk('local')->put('private/excel_originals/old_abandoned.xlsx', 'dummy');
        Storage::disk('local')->put('private/excel_originals/kept_imported.xlsx', 'important');

        $abandoned = ImportBatch::query()->create([
            'file_name' => 'old.xlsx', 'file_hash' => str_repeat('a', 64),
            'stored_path' => 'private/excel_originals/old_abandoned.xlsx',
            'status' => ImportBatch::STATUS_UPLOADED, 'uploaded_by' => $admin->id,
        ]);
        DB::table('import_batches')->where('id', $abandoned->id)->update(['created_at' => now()->subDays(10)]);

        $imported = ImportBatch::query()->create([
            'file_name' => 'good.xlsx', 'file_hash' => str_repeat('b', 64),
            'stored_path' => 'private/excel_originals/kept_imported.xlsx',
            'status' => ImportBatch::STATUS_IMPORTED, 'uploaded_by' => $admin->id,
        ]);
        DB::table('import_batches')->where('id', $imported->id)->update(['created_at' => now()->subDays(30)]);

        // Dry-run khong xoa gi
        Artisan::call('shift:cleanup-storage', ['--dry-run' => true]);
        Storage::disk('local')->assertExists('private/excel_originals/old_abandoned.xlsx');
        Storage::disk('local')->assertExists('private/excel_originals/kept_imported.xlsx');

        // Chay that: xoa batch bo do, giu nguyen file goc da imported!
        Artisan::call('shift:cleanup-storage');
        Storage::disk('local')->assertMissing('private/excel_originals/old_abandoned.xlsx');
        Storage::disk('local')->assertExists('private/excel_originals/kept_imported.xlsx');
    }
}
