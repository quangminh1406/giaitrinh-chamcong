<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExcelImportAndOverlapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);
        Storage::fake('local');
    }

    public function test_upload_preview_and_import_realistic_excel_fixture_and_protect_approved_on_overlap(): void
    {
        $fixturePath = base_path('poc/excel-patch/input/sample_DLVT_realistic.xlsx');
        $this->assertFileExists($fixturePath, 'Can co file mau poc/excel-patch/input/sample_DLVT_realistic.xlsx');

        $hr = User::query()->create([
            'name' => 'HR Import',
            'email' => 'hr.import@company.local',
            'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // 1. Upload file Excel
        $upload1 = new UploadedFile($fixturePath, 'DLVT_từ_1_11_đến_hết_17_11.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $resp = $this->actingAs($hr)->post('/periods/upload', ['excel_file' => $upload1]);

        $batch1 = ImportBatch::query()->latest('id')->firstOrFail();
        $resp->assertRedirect(route('periods.preview', $batch1));

        // Kiem tra file goc luu ngoai public & nhan dien dung header dong 2, loc 2 dong loi (#N/A va thieu ten)
        Storage::disk('local')->assertExists($batch1->stored_path);
        $this->assertEquals('Vân tay', $batch1->sheet_name);
        $this->assertEquals(2, $batch1->header_row);
        $this->assertEquals(50, $batch1->row_count);
        $this->assertCount(2, $batch1->errors);

        // Tai bao cao loi CSV co UTF-8 BOM
        $csvResp = $this->actingAs($hr)->get(route('periods.batch.errors', $batch1));
        $csvResp->assertOk();

        // 2. Xac nhan nhap ky 1 (01/11 -> 17/11/2026)
        $confirmResp = $this->actingAs($hr)->post(route('periods.confirm', $batch1), [
            'name' => 'Vân tay 01/11 – 17/11/2026',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-17',
            'default_deadline' => '2026-11-20 23:59:00',
            'overlap_policy' => ImportBatch::OVERLAP_SKIP,
            'run_immediately' => '1',
        ]);

        $period1 = Period::query()->latest('id')->firstOrFail();
        $confirmResp->assertRedirect(route('periods.show', $period1));

        $this->assertEquals(Period::STATUS_OPEN, $period1->status);
        $this->assertEquals(ImportBatch::STATUS_IMPORTED, $batch1->fresh()->status);
        $this->assertEquals(50, Employee::query()->count());
        $this->assertEquals(4, $period1->periodRestaurants()->count());
        $this->assertGreaterThan(500, ShiftRecord::query()->where('period_id', $period1->id)->count());
        $this->assertGreaterThan(0, ShiftCode::query()->where('auto_created', true)->count());

        // 3. Mo phong 1 o da duoc DUYET (approved) va 1 o chua giai trinh (ok) trong ky 1
        $approvedRec = ShiftRecord::query()->where('period_id', $period1->id)->firstOrFail();
        $approvedRec->update([
            'current_code' => 'CUSTOM_APPROVED',
            'status' => ShiftRecord::STATUS_APPROVED,
            'change_source' => ShiftRecord::SOURCE_EXPLANATION,
        ]);

        // Mo phong nhan vien doi ten -> kiem tra import cap nhat ten va ghi audit log
        $empFirst = Employee::query()->where('att_code', '10001')->firstOrFail();
        $empFirst->update(['full_name' => 'Tên Cũ Trước Khi Đổi']);

        // 4. Upload chong lan ky 2 voi overlap_policy = update_ok
        $upload2 = new UploadedFile($fixturePath, 'DLVT_từ_1_11_đến_hết_17_11.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($hr)->post('/periods/upload', ['excel_file' => $upload2]);
        $batch2 = ImportBatch::query()->latest('id')->firstOrFail();

        // Phat hien canh bao trung file_hash
        $warningTypes = array_column($batch2->warnings ?? [], 'type');
        $this->assertContains('duplicate_file_hash', $warningTypes);

        $this->actingAs($hr)->post(route('periods.confirm', $batch2), [
            'name' => 'Vân tay chồng lấn',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-17',
            'default_deadline' => '2026-11-25 23:59:00',
            'overlap_policy' => ImportBatch::OVERLAP_UPDATE_OK,
            'run_immediately' => '1',
        ]);

        // KHONG BAO GIO ghi de o da approved!
        $approvedRec->refresh();
        $this->assertEquals('CUSTOM_APPROVED', $approvedRec->current_code);
        $this->assertEquals(ShiftRecord::STATUS_APPROVED, $approvedRec->status);

        // Nhan vien 10001 da cap nhat lai ten goc va ghi AuditLog
        $this->assertNotEquals('Tên Cũ Trước Khi Đổi', $empFirst->fresh()->full_name);
        $this->assertTrue(
            AuditLog::query()->where('action', 'employee.updated_on_import')->where('entity_id', $empFirst->id)->exists()
        );
    }
}
