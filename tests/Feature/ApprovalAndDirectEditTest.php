<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Explanation;
use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ApprovalAndDirectEditTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;
    private User $restUser;
    private Restaurant $rest;
    private ShiftRecord $cell1;
    private ShiftRecord $cell2;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);
        Notification::fake();

        $this->hr = User::query()->create([
            'name' => 'HR Duyệt', 'email' => 'hr.app@t.local', 'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR, 'is_active' => true, 'must_change_password' => false,
        ]);
        $this->restUser = User::query()->create([
            'name' => 'NH Gửi', 'email' => 'nh.app@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
        ]);
        $this->rest = Restaurant::query()->create(['code' => 'WL05-HN.05', 'name' => 'NH 05', 'is_active' => true]);
        $this->restUser->restaurants()->attach($this->rest->id, ['created_at' => now()]);

        foreach (['S9', 'P4', 'N10', 'T'] as $c) {
            ShiftCode::query()->create(['code' => $c, 'is_active' => true]);
        }

        $period = Period::query()->create([
            'name' => 'Kỳ Duyệt', 'date_from' => '2026-11-01', 'date_to' => '2026-11-17',
            'status' => Period::STATUS_OPEN, 'default_deadline' => now()->addDays(3), 'created_by' => $this->hr->id,
        ]);
        PeriodRestaurant::query()->create(['period_id' => $period->id, 'restaurant_id' => $this->rest->id]);
        $batch = ImportBatch::query()->create([
            'period_id' => $period->id, 'file_name' => 'a.xlsx', 'file_hash' => str_repeat('c', 64),
            'stored_path' => 'private/excel_originals/a.xlsx', 'status' => ImportBatch::STATUS_IMPORTED, 'uploaded_by' => $this->hr->id,
        ]);
        $emp = Employee::query()->create(['att_code' => '70001', 'full_name' => 'Lê Văn Duyệt', 'is_active' => true]);

        $this->cell1 = ShiftRecord::query()->create([
            'period_id' => $period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $emp->id, 'restaurant_id' => $this->rest->id,
            'work_date' => '2026-11-01', 'original_code' => 'S9', 'current_code' => 'S9',
            'status' => ShiftRecord::STATUS_OK, 'src_row' => 3, 'src_col' => 5,
        ]);
        $this->cell2 = ShiftRecord::query()->create([
            'period_id' => $period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $emp->id, 'restaurant_id' => $this->rest->id,
            'work_date' => '2026-11-02', 'original_code' => 'S9', 'current_code' => 'S9',
            'status' => ShiftRecord::STATUS_OK, 'src_row' => 3, 'src_col' => 6,
        ]);
    }

    public function test_full_multi_round_submit_reject_resubmit_approve_flow(): void
    {
        // 1. Nha hang gui vong 1
        $this->actingAs($this->restUser)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'P4',
            'reason' => 'Quên chấm vân tay',
        ])->assertRedirect();

        $exp = Explanation::query()->firstOrFail();

        // 2. HR tu choi khong nhap ly do -> bi chan
        $this->actingAs($this->hr)->post("/approvals/{$exp->id}/reject", [
            'decision_reason' => '',
        ])->assertSessionHasErrors('decision_reason');

        // 3. HR tu choi co ly do + ghi chu noi bo
        $this->actingAs($this->hr)->post("/approvals/{$exp->id}/reject", [
            'decision_reason' => 'Thiếu xác nhận giờ vào ca',
            'hr_internal_note' => 'Kiểm tra lại sổ trực lần 2',
        ])->assertRedirect();

        $exp->refresh();
        $this->assertEquals(Explanation::STATUS_REJECTED, $exp->status);
        $this->assertEquals($this->cell1->id, $exp->open_lock_key);
        $this->assertEquals('S9', $this->cell1->fresh()->current_code); // Chua doi

        // Nha hang xem trang chi tiet -> KHONG thay ghi chu noi bo HR
        $this->actingAs($this->restUser)->get("/explanations/{$exp->id}")
            ->assertOk()
            ->assertSee('Thiếu xác nhận giờ vào ca')
            ->assertDontSee('Kiểm tra lại sổ trực lần 2');

        // 4. Nha hang gui lai vong 2 -> HR dong y duyet
        $this->actingAs($this->restUser)->post("/explanations/{$exp->id}/resubmit", [
            'requested_code' => 'N10',
            'reason' => 'Đã đối chiếu sổ trực, đổi sang N10',
        ])->assertRedirect();

        $this->actingAs($this->hr)->post("/approvals/{$exp->id}/approve", [
            'version' => $this->cell1->fresh()->version,
        ])->assertRedirect();

        $exp->refresh();
        $this->cell1->refresh();
        $this->assertEquals(Explanation::STATUS_APPROVED, $exp->status);
        $this->assertNull($exp->open_lock_key);
        $this->assertEquals('S9', $this->cell1->original_code); // Ca goc BAT BIEN
        $this->assertEquals('N10', $this->cell1->current_code); // Ca hien hanh tu cap nhat
        $this->assertEquals(ShiftRecord::STATUS_APPROVED, $this->cell1->status);
        $this->assertEquals(ShiftRecord::SOURCE_EXPLANATION, $this->cell1->change_source);
        $this->assertEquals(2, $exp->rounds()->count());
        $this->assertTrue(AuditLog::query()->where('action', 'explanation.approve')->exists());
    }

    public function test_race_condition_hr_cannot_approve_after_restaurant_withdrew(): void
    {
        $this->actingAs($this->restUser)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'P4',
            'reason' => 'Gửi thử',
        ]);
        $exp = Explanation::query()->firstOrFail();

        // Nha hang rut giai trinh truoc
        $this->actingAs($this->restUser)->post("/explanations/{$exp->id}/withdraw")->assertRedirect();

        // HR bam duyet sau do -> bi chan, ca goc khong doi
        $this->actingAs($this->hr)->post("/approvals/{$exp->id}/approve")
            ->assertSessionHasErrors('status');

        $this->assertEquals('S9', $this->cell1->fresh()->current_code);
        $this->assertEquals(ShiftRecord::STATUS_OK, $this->cell1->fresh()->status);
    }

    public function test_bulk_approve_and_bulk_reject_require_reason(): void
    {
        $this->actingAs($this->restUser)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id, $this->cell2->id],
            'requested_code' => 'P4',
            'reason' => 'Gửi 2 ô cùng lúc',
        ]);
        $ids = Explanation::query()->pluck('id')->all();

        // Tu choi hang loat khong ly do -> bi chan
        $this->actingAs($this->hr)->post('/approvals/bulk', [
            'explanation_ids' => $ids,
            'action' => 'reject',
            'decision_reason' => '',
        ])->assertSessionHasErrors('decision_reason');

        // Duyet hang loat -> ca 2 o deu duoc cap nhat
        $this->actingAs($this->hr)->post('/approvals/bulk', [
            'explanation_ids' => $ids,
            'action' => 'approve',
        ])->assertRedirect();

        $this->assertEquals('P4', $this->cell1->fresh()->current_code);
        $this->assertEquals('P4', $this->cell2->fresh()->current_code);
        $this->assertEquals(ShiftRecord::STATUS_APPROVED, $this->cell1->fresh()->status);
        $this->assertEquals(ShiftRecord::STATUS_APPROVED, $this->cell2->fresh()->status);
    }

    public function test_hr_direct_edit_requires_reason_preserves_original_and_logs_audit(): void
    {
        // Nha hang khong duoc sua truc tiep
        $this->actingAs($this->restUser)->post("/roster/{$this->cell1->id}/direct-edit", [
            'new_code' => 'T',
            'reason' => 'Thử sửa trực tiếp',
        ])->assertForbidden();

        // HR sua truc tiep thieu ly do -> bi chan
        $this->actingAs($this->hr)->post("/roster/{$this->cell1->id}/direct-edit", [
            'new_code' => 'T',
            'reason' => '',
        ])->assertSessionHasErrors('reason');

        // HR sua truc tiep hop le -> giu nguyen original_code, gan change_source = hr_direct
        $this->actingAs($this->hr)->post("/roster/{$this->cell1->id}/direct-edit", [
            'new_code' => 'T',
            'reason' => 'Điều chỉnh theo quyết định điều động nhân sự',
        ])->assertRedirect();

        $this->cell1->refresh();
        $this->assertEquals('S9', $this->cell1->original_code);
        $this->assertEquals('T', $this->cell1->current_code);
        $this->assertEquals(ShiftRecord::STATUS_APPROVED, $this->cell1->status);
        $this->assertEquals(ShiftRecord::SOURCE_HR_DIRECT, $this->cell1->change_source);
        $this->assertTrue(AuditLog::query()->where('action', 'roster.direct_edit')->where('entity_id', $this->cell1->id)->exists());
    }
}
