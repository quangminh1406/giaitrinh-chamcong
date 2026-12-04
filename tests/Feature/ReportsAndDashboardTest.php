<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportsAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);
    }

    public function test_reports_filtering_table_export_hr_dashboard_and_anti_idor(): void
    {
        $hr = User::query()->create([
            'name' => 'HR Report', 'email' => 'hr.rep@t.local', 'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR, 'is_active' => true, 'must_change_password' => false,
        ]);
        $userA = User::query()->create([
            'name' => 'NH A', 'email' => 'nha.rep@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
        ]);

        $restA = Restaurant::query()->create(['code' => 'REP-A', 'name' => 'Nhà hàng A', 'is_active' => true]);
        $restB = Restaurant::query()->create(['code' => 'REP-B', 'name' => 'Nhà hàng B', 'is_active' => true]);
        $userA->restaurants()->attach($restA->id, ['created_at' => now()]);

        ShiftCode::query()->create(['code' => 'S9', 'is_active' => true]);
        ShiftCode::query()->create(['code' => 'P4', 'is_active' => true]);

        $period = Period::query()->create([
            'name' => 'Kỳ Báo Cáo', 'date_from' => '2026-11-01', 'date_to' => '2026-11-10',
            'status' => Period::STATUS_OPEN, 'default_deadline' => now()->subHours(2), 'created_by' => $hr->id,
        ]);
        PeriodRestaurant::query()->create(['period_id' => $period->id, 'restaurant_id' => $restA->id]);
        PeriodRestaurant::query()->create(['period_id' => $period->id, 'restaurant_id' => $restB->id]);

        $batch = ImportBatch::query()->create([
            'period_id' => $period->id, 'file_name' => 'r.xlsx', 'file_hash' => str_repeat('d', 64),
            'stored_path' => 'private/excel_originals/r.xlsx', 'status' => ImportBatch::STATUS_IMPORTED, 'uploaded_by' => $hr->id,
        ]);

        $empA = Employee::query()->create(['att_code' => '80001', 'full_name' => 'Nhân viên Báo Cáo A', 'is_active' => true]);
        $empB = Employee::query()->create(['att_code' => '80002', 'full_name' => 'Nhân viên Báo Cáo B', 'is_active' => true]);

        ShiftRecord::query()->create([
            'period_id' => $period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $empA->id, 'restaurant_id' => $restA->id,
            'work_date' => '2026-11-02', 'original_code' => 'S9', 'current_code' => 'P4',
            'status' => ShiftRecord::STATUS_APPROVED, 'change_source' => ShiftRecord::SOURCE_EXPLANATION,
            'src_row' => 3, 'src_col' => 6,
        ]);
        ShiftRecord::query()->create([
            'period_id' => $period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $empB->id, 'restaurant_id' => $restB->id,
            'work_date' => '2026-11-03', 'original_code' => 'S9', 'current_code' => 'S9',
            'status' => ShiftRecord::STATUS_PENDING, 'change_source' => ShiftRecord::SOURCE_NONE,
            'src_row' => 4, 'src_col' => 7,
        ]);

        // 1. HR xem bao cao thay ca A va B + Dashboard HR thay bang tien do & canh bao tre han
        $this->actingAs($hr)->get('/reports')
            ->assertOk()
            ->assertSee('Nhân viên Báo Cáo A')
            ->assertSee('Nhân viên Báo Cáo B');

        $this->actingAs($hr)->get('/dashboard')
            ->assertOk()
            ->assertSee('Tiến độ theo nhà hàng')
            ->assertSee('Trễ hạn');

        // 2. Xuat bang bao cao Excel (.xlsx)
        $expResp = $this->actingAs($hr)->get('/reports/export');
        $expResp->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $expResp->headers->get('content-type'));

        // 3. Chong IDOR cho user Nha hang A tren /reports va /reports/export
        $this->actingAs($userA)->get('/reports')
            ->assertOk()
            ->assertSee('Nhân viên Báo Cáo A')
            ->assertDontSee('Nhân viên Báo Cáo B');

        $this->actingAs($userA)->get("/reports?restaurant={$restB->id}")->assertForbidden();
        $this->actingAs($userA)->get("/reports/export?restaurant={$restB->id}")->assertForbidden();
    }
}
