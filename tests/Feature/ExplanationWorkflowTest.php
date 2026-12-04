<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Explanation;
use App\Models\ExplanationRound;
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

class ExplanationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;
    private User $restUserA;
    private Restaurant $restA;
    private Period $period;
    private ShiftRecord $cell1;
    private ShiftRecord $cell2;
    private ShiftRecord $emptyCell;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);

        $this->hr = User::query()->create([
            'name' => 'HR Test', 'email' => 'hr@t.local', 'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR, 'is_active' => true, 'must_change_password' => false,
        ]);

        $this->restUserA = User::query()->create([
            'name' => 'NH A', 'email' => 'nha@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
        ]);

        $this->restA = Restaurant::query()->create(['code' => 'WL05-HN.05', 'name' => 'Nhà hàng A', 'is_active' => true]);
        $this->restUserA->restaurants()->attach($this->restA->id, ['created_at' => now()]);

        ShiftCode::query()->create(['code' => 'S9', 'is_active' => true, 'sort_order' => 10]);
        ShiftCode::query()->create(['code' => 'P4', 'is_active' => true, 'sort_order' => 20]);
        ShiftCode::query()->create(['code' => 'N10', 'is_active' => true, 'sort_order' => 30]);

        $this->period = Period::query()->create([
            'name' => 'Kỳ 01/11 – 17/11',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-17',
            'status' => Period::STATUS_OPEN,
            'default_deadline' => now()->addDays(2),
            'created_by' => $this->hr->id,
        ]);
        PeriodRestaurant::query()->create([
            'period_id' => $this->period->id,
            'restaurant_id' => $this->restA->id,
            'status' => PeriodRestaurant::STATUS_NOT_STARTED,
        ]);

        $batch = ImportBatch::query()->create([
            'period_id' => $this->period->id,
            'file_name' => 'sample.xlsx',
            'file_hash' => str_repeat('a', 64),
            'stored_path' => 'private/excel_originals/sample.xlsx',
            'status' => ImportBatch::STATUS_IMPORTED,
            'uploaded_by' => $this->hr->id,
        ]);

        $emp = Employee::query()->create(['att_code' => '10001', 'full_name' => 'Nguyễn Văn A', 'is_active' => true]);

        $this->cell1 = ShiftRecord::query()->create([
            'period_id' => $this->period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $emp->id, 'restaurant_id' => $this->restA->id,
            'work_date' => '2026-11-01', 'original_code' => 'S9', 'current_code' => 'S9',
            'status' => ShiftRecord::STATUS_OK, 'src_row' => 3, 'src_col' => 5, 'version' => 1,
        ]);
        $this->cell2 = ShiftRecord::query()->create([
            'period_id' => $this->period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $emp->id, 'restaurant_id' => $this->restA->id,
            'work_date' => '2026-11-02', 'original_code' => 'S9', 'current_code' => 'S9',
            'status' => ShiftRecord::STATUS_OK, 'src_row' => 3, 'src_col' => 6, 'version' => 1,
        ]);
        $this->emptyCell = ShiftRecord::query()->create([
            'period_id' => $this->period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $emp->id, 'restaurant_id' => $this->restA->id,
            'work_date' => '2026-11-03', 'original_code' => null, 'current_code' => null,
            'status' => ShiftRecord::STATUS_OK, 'src_row' => 3, 'src_col' => 7, 'version' => 1,
        ]);
    }

    public function test_submit_without_image_withdraw_and_resubmit_multi_round(): void
    {
        // 1. Gui giai trinh khong can anh
        $res = $this->actingAs($this->restUserA)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'P4',
            'reason' => 'Quên chấm vân tay ca chiều',
            'versions' => [$this->cell1->id => 1],
        ]);
        $res->assertRedirect();

        $exp = Explanation::query()->where('shift_record_id', $this->cell1->id)->firstOrFail();
        $this->assertEquals(Explanation::STATUS_PENDING, $exp->status);
        $this->assertEquals($this->cell1->id, $exp->open_lock_key);
        $this->assertEquals('S9', $this->cell1->fresh()->original_code);
        $this->assertEquals('S9', $this->cell1->fresh()->current_code); // Chua doi cho den khi HR duyet
        $this->assertEquals(ShiftRecord::STATUS_PENDING, $this->cell1->fresh()->status);

        // 2. Khong cho gui them giai trinh thu 2 khi dang mo
        $this->actingAs($this->restUserA)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'N10',
            'reason' => 'Gửi trùng',
        ])->assertSessionHasErrors('shift_record_ids');

        // 3. Rut giai trinh khi dang pending -> tro ve OK va mo khoa o
        $this->actingAs($this->restUserA)->post("/explanations/{$exp->id}/withdraw")
            ->assertRedirect();

        $this->assertEquals(Explanation::STATUS_WITHDRAWN, $exp->fresh()->status);
        $this->assertNull($exp->fresh()->open_lock_key);
        $this->assertEquals(ShiftRecord::STATUS_OK, $this->cell1->fresh()->status);

        // 4. Gui lai moi va mo phong bi HR tu choi -> gui bo sung vong 2 giu lich su vong 1
        $this->actingAs($this->restUserA)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'P4',
            'reason' => 'Gửi lại lần mới',
        ])->assertRedirect();

        $exp2 = Explanation::query()->where('shift_record_id', $this->cell1->id)->whereNotNull('open_lock_key')->firstOrFail();
        $exp2->update(['status' => Explanation::STATUS_REJECTED]);
        $exp2->rounds()->first()->update([
            'decision' => ExplanationRound::DECISION_REJECTED,
            'decision_reason' => 'Thiếu xác nhận giờ ra',
            'decided_by' => $this->hr->id,
            'decided_at' => now(),
        ]);
        $this->cell1->update(['status' => ShiftRecord::STATUS_REJECTED]);

        // Gui vong 2
        $this->actingAs($this->restUserA)->post("/explanations/{$exp2->id}/resubmit", [
            'requested_code' => 'N10',
            'reason' => 'Bổ sung thông tin giờ ra ca theo sổ trực',
            'version' => $this->cell1->fresh()->version,
        ])->assertRedirect();

        $exp2->refresh();
        $this->assertEquals(2, $exp2->current_round);
        $this->assertEquals(Explanation::STATUS_PENDING, $exp2->status);
        $this->assertEquals(2, $exp2->rounds()->count()); // Vong 1 van duoc bao toan
        $this->assertTrue(AuditLog::query()->where('action', 'explanation.resubmit')->exists());
    }

    public function test_batch_submission_assigns_shared_group_key_and_blocks_invalid_rules(): void
    {
        // O trong khong duoc giai trinh
        $this->actingAs($this->restUserA)->post('/explanations', [
            'shift_record_ids' => [$this->emptyCell->id],
            'requested_code' => 'P4',
            'reason' => 'Thử giải trình ô trống',
        ])->assertSessionHasErrors('shift_record_ids');

        // Ca moi giong ca hien tai bi chan
        $this->actingAs($this->restUserA)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'S9',
            'reason' => 'Thử đổi sang cùng mã ca',
        ])->assertSessionHasErrors('requested_code');

        // Khoa lac quan: version cu bi chan
        $this->actingAs($this->restUserA)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'P4',
            'reason' => 'Version lỗi thời',
            'versions' => [$this->cell1->id => 999],
        ])->assertSessionHasErrors('version');

        // HR khong duoc gui giai trinh thay nha hang
        $this->actingAs($this->hr)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'P4',
            'reason' => 'HR thử gửi',
        ])->assertForbidden();

        // Gui hang loat 2 o -> chung group_key ULID
        $this->actingAs($this->restUserA)->postJson('/explanations', [
            'shift_record_ids' => [$this->cell1->id, $this->cell2->id],
            'requested_code' => 'P4',
            'reason' => 'Máy vân tay lỗi 2 ngày liên tiếp',
        ])->assertCreated()->assertJson(['ok' => true, 'count' => 2]);

        $exps = Explanation::query()->whereIn('shift_record_id', [$this->cell1->id, $this->cell2->id])->get();
        $this->assertCount(2, $exps);
        $this->assertNotNull($exps[0]->group_key);
        $this->assertEquals($exps[0]->group_key, $exps[1]->group_key);
    }

    public function test_deadline_blocks_submission_and_scheduler_expires_overdue(): void
    {
        // Gui khi con han -> thanh cong
        $this->actingAs($this->restUserA)->post('/explanations', [
            'shift_record_ids' => [$this->cell1->id],
            'requested_code' => 'P4',
            'reason' => 'Gửi trước hạn',
        ])->assertRedirect();

        // Cho ky qua han -> o 2 khong gui duoc
        $this->period->update(['default_deadline' => now()->subHour()]);
        $this->actingAs($this->restUserA)->post('/explanations', [
            'shift_record_ids' => [$this->cell2->id],
            'requested_code' => 'P4',
            'reason' => 'Gửi trễ hạn',
        ])->assertSessionHasErrors('deadline');

        // Chay scheduler command -> chuyen o 1 sang EXPIRED va khoa period_restaurant
        $this->artisan('shift:expire-overdue')->assertSuccessful();

        $exp = Explanation::query()->where('shift_record_id', $this->cell1->id)->firstOrFail();
        $this->assertEquals(Explanation::STATUS_EXPIRED, $exp->status);
        $this->assertNull($exp->open_lock_key);
        $this->assertEquals(ShiftRecord::STATUS_EXPIRED, $this->cell1->fresh()->status);

        // HR gia han rieng cho nha hang A -> nha hang A gui bo sung lai duoc!
        $this->actingAs($this->hr)
            ->post("/periods/{$this->period->id}/restaurants/{$this->restA->id}/extend", [
                'deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
            ])->assertRedirect();

        $this->actingAs($this->restUserA)
            ->post("/explanations/{$exp->id}/resubmit", [
                'requested_code' => 'N10',
                'reason' => 'Gửi bổ sung sau khi được HR gia hạn',
            ])->assertRedirect();

        $this->assertEquals(Explanation::STATUS_PENDING, $exp->fresh()->status);
        $this->assertEquals(2, $exp->fresh()->current_round);
    }
}
