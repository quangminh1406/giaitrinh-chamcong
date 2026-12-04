<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EvidenceFile;
use App\Models\Explanation;
use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvidenceAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);
        Storage::fake('local');
    }

    public function test_image_compression_private_storage_mime_validation_and_anti_idor(): void
    {
        $hr = User::query()->create([
            'name' => 'HR', 'email' => 'hr@sec.local', 'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR, 'is_active' => true, 'must_change_password' => false,
        ]);
        $userA = User::query()->create([
            'name' => 'NH A', 'email' => 'nha@sec.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
        ]);
        $userB = User::query()->create([
            'name' => 'NH B', 'email' => 'nhb@sec.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
        ]);

        $restA = Restaurant::query()->create(['code' => 'R_A', 'name' => 'NH A', 'is_active' => true]);
        $restB = Restaurant::query()->create(['code' => 'R_B', 'name' => 'NH B', 'is_active' => true]);
        $userA->restaurants()->attach($restA->id, ['created_at' => now()]);
        $userB->restaurants()->attach($restB->id, ['created_at' => now()]);

        ShiftCode::query()->create(['code' => 'S9', 'is_active' => true]);
        ShiftCode::query()->create(['code' => 'P4', 'is_active' => true]);

        $period = Period::query()->create([
            'name' => 'Kỳ Sec', 'date_from' => '2026-11-01', 'date_to' => '2026-11-10',
            'status' => Period::STATUS_OPEN, 'default_deadline' => now()->addDays(2), 'created_by' => $hr->id,
        ]);
        PeriodRestaurant::query()->create(['period_id' => $period->id, 'restaurant_id' => $restA->id]);

        $batch = ImportBatch::query()->create([
            'period_id' => $period->id, 'file_name' => 's.xlsx', 'file_hash' => str_repeat('b', 64),
            'stored_path' => 'private/excel_originals/s.xlsx', 'status' => ImportBatch::STATUS_IMPORTED, 'uploaded_by' => $hr->id,
        ]);
        $emp = Employee::query()->create(['att_code' => '50001', 'full_name' => 'NV Bảo Mật', 'is_active' => true]);
        $cellA = ShiftRecord::query()->create([
            'period_id' => $period->id, 'import_batch_id' => $batch->id,
            'employee_id' => $emp->id, 'restaurant_id' => $restA->id,
            'work_date' => '2026-11-02', 'original_code' => 'S9', 'current_code' => 'S9',
            'status' => ShiftRecord::STATUS_OK, 'src_row' => 3, 'src_col' => 6,
        ]);

        // 1. Chan file gia mao duoi .jpg (noi dung la van ban/HTML gia mao anh)
        $fakeTextAsJpg = UploadedFile::fake()->createWithContent('fake_image.jpg', '<html><body>Not a real image file</body></html>');
        $this->actingAs($userA)->post('/explanations', [
            'shift_record_ids' => [$cellA->id],
            'requested_code' => 'P4',
            'reason' => 'Test upload file giả mạo định dạng ảnh',
            'evidence_files' => [$fakeTextAsJpg],
        ])->assertSessionHasErrors('evidence_files');

        // 2. Upload anh lon that (2200x1600) -> server tu dong resize <= 1600px, tao thumbnail & luu private
        $tmpJpg = tempnam(sys_get_temp_dir(), 'gt_img_') . '.jpg';
        $im = imagecreatetruecolor(2200, 1600);
        $bg = imagecolorallocate($im, 40, 120, 210);
        imagefilledrectangle($im, 0, 0, 2200, 1600, $bg);
        imagejpeg($im, $tmpJpg, 95);
        imagedestroy($im);

        $realPhoto = new UploadedFile($tmpJpg, 'bang_phan_ca.jpg', 'image/jpeg', null, true);

        $this->actingAs($userA)->post('/explanations', [
            'shift_record_ids' => [$cellA->id],
            'requested_code' => 'P4',
            'reason' => 'Có ảnh bảng phân ca đính kèm',
            'evidence_files' => [$realPhoto],
        ])->assertRedirect();

        @unlink($tmpJpg);

        $exp = Explanation::query()->firstOrFail();
        $ev = EvidenceFile::query()->firstOrFail();

        $this->assertLessThanOrEqual(1600, max($ev->width, $ev->height));
        $this->assertStringStartsWith('private/evidence/', $ev->path);
        Storage::disk('local')->assertExists($ev->path);
        Storage::disk('local')->assertExists($ev->thumb_path);

        // 3. Chong IDOR: NH A va HR xem duoc anh & chi tiet; NH B bi 403 Forbidden!
        $this->actingAs($userA)->get(route('evidence.show', $ev))->assertOk();
        $this->actingAs($userA)->get(route('evidence.thumb', $ev))->assertOk();
        $this->actingAs($hr)->get(route('evidence.show', $ev))->assertOk();
        $this->assertTrue(AuditLog::query()->where('action', 'evidence.view')->where('entity_id', $ev->id)->exists());

        $this->actingAs($userB)->get(route('evidence.show', $ev))->assertForbidden();
        $this->actingAs($userB)->get(route('evidence.thumb', $ev))->assertForbidden();
        $this->actingAs($userB)->get(route('explanations.show', $exp))->assertForbidden();
        $this->actingAs($userB)->post(route('explanations.withdraw', $exp))->assertForbidden();
        $this->actingAs($userB)->get(route('explanations.mine', ['restaurant' => $restA->id]))->assertForbidden();
    }
}
