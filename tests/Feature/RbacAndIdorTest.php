<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\ShiftRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacAndIdorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);
    }

    public function test_role_based_access_control_enforcement(): void
    {
        $admin = $this->makeUser('admin@t.local', User::ROLE_ADMIN);
        $hr = $this->makeUser('hr@t.local', User::ROLE_HR);
        $restUser = $this->makeUser('rest@t.local', User::ROLE_RESTAURANT);

        // Restaurant user khong duoc vao admin/hr routes
        $this->actingAs($restUser)->get('/periods')->assertForbidden();
        $this->actingAs($restUser)->get('/admin/users')->assertForbidden();
        $this->actingAs($restUser)->get('/admin/audit')->assertForbidden();

        // HR vao duoc periods, employees, audit, xem restaurants; nhung KHONG vao users va KHONG tao restaurant
        $this->actingAs($hr)->get('/periods')->assertOk();
        $this->actingAs($hr)->get('/admin/restaurants')->assertOk();
        $this->actingAs($hr)->get('/admin/audit')->assertOk();
        $this->actingAs($hr)->get('/admin/users')->assertForbidden();
        $this->actingAs($hr)->post('/admin/restaurants', ['code' => 'TEST', 'name' => 'Test'])->assertForbidden();

        // Admin vao duoc toan bo
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->post('/admin/restaurants', ['code' => 'R01', 'name' => 'Nhà hàng 01'])->assertRedirect();
    }

    public function test_restaurant_user_cannot_view_other_restaurant_via_url_idor(): void
    {
        $hr = $this->makeUser('hr@t.local', User::ROLE_HR);
        $restUserA = $this->makeUser('restA@t.local', User::ROLE_RESTAURANT);

        $restA = Restaurant::query()->create(['code' => 'WL05-HN.05', 'name' => 'NH A', 'is_active' => true]);
        $restB = Restaurant::query()->create(['code' => 'KBF05-HN.15', 'name' => 'NH B', 'is_active' => true]);
        $restUserA->restaurants()->attach($restA->id, ['created_at' => now()]);

        $period = Period::query()->create([
            'name' => 'Kỳ test',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-05',
            'status' => Period::STATUS_OPEN,
            'default_deadline' => now()->addDays(3),
            'created_by' => $hr->id,
        ]);
        PeriodRestaurant::query()->create(['period_id' => $period->id, 'restaurant_id' => $restA->id]);
        PeriodRestaurant::query()->create(['period_id' => $period->id, 'restaurant_id' => $restB->id]);

        $batch = ImportBatch::query()->create([
            'period_id' => $period->id,
            'file_name' => 'test.xlsx',
            'file_hash' => str_repeat('a', 64),
            'stored_path' => 'private/excel_originals/test.xlsx',
            'status' => ImportBatch::STATUS_IMPORTED,
            'uploaded_by' => $hr->id,
        ]);

        $empA = Employee::query()->create(['att_code' => '10001', 'full_name' => 'Nhân viên NH A', 'is_active' => true]);
        $empB = Employee::query()->create(['att_code' => '20001', 'full_name' => 'Nhân viên NH B', 'is_active' => true]);

        ShiftRecord::query()->create([
            'period_id' => $period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $empA->id, 'restaurant_id' => $restA->id,
            'work_date' => '2026-11-01', 'original_code' => 'S9', 'current_code' => 'S9',
            'status' => ShiftRecord::STATUS_OK, 'src_row' => 3, 'src_col' => 5,
        ]);
        ShiftRecord::query()->create([
            'period_id' => $period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $empB->id, 'restaurant_id' => $restB->id,
            'work_date' => '2026-11-01', 'original_code' => 'P4', 'current_code' => 'P4',
            'status' => ShiftRecord::STATUS_OK, 'src_row' => 4, 'src_col' => 5,
        ]);

        // Xem dung nha hang A -> OK va thay NV A, KHONG thay NV B
        $okResp = $this->actingAs($restUserA)->get("/roster?period={$period->id}&restaurant={$restA->id}");
        $okResp->assertOk();
        $okResp->assertSee('Nhân viên NH A');
        $okResp->assertDontSee('Nhân viên NH B');

        // Thu doi ID nha hang tren URL sang NH B -> 403 Forbidden (chong IDOR)
        $this->actingAs($restUserA)
            ->get("/roster?period={$period->id}&restaurant={$restB->id}")
            ->assertForbidden();

        // Kiem tra tang query scope truc tiep
        $scopedIds = ShiftRecord::query()->accessibleBy($restUserA)->pluck('employee_id')->all();
        $this->assertEquals([$empA->id], $scopedIds);
    }

    private function makeUser(string $email, string $role): User
    {
        return User::query()->create([
            'name' => $email,
            'email' => $email,
            'password' => Hash::make('Password@123'),
            'role' => $role,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }
}
