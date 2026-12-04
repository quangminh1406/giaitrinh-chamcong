<?php

namespace Tests\Feature;

use App\Models\Explanation;
use App\Models\ExportLog;
use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Models\User;
use App\Modules\Export\Services\ExcelXmlPatcher;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ExcelImportExportRoundTripTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shift.require_2fa_for_admin_hr' => false]);
        Notification::fake();
        Storage::fake('local');
    }

    public function test_full_import_explain_approve_direct_edit_export_preserves_original_workbook_byte_for_byte(): void
    {
        $fixturePath = base_path('poc/excel-patch/input/sample_DLVT_realistic.xlsx');
        $this->assertFileExists($fixturePath);

        $hr = User::query()->create([
            'name' => 'Nguyễn Thị HR', 'email' => 'hr.exp@t.local', 'password' => Hash::make('Hr@123456'),
            'role' => User::ROLE_HR, 'is_active' => true, 'must_change_password' => false,
        ]);
        $restUser = User::query()->create([
            'name' => 'Quản lý NH', 'email' => 'nh.exp@t.local', 'password' => Hash::make('Pass@1234'),
            'role' => User::ROLE_RESTAURANT, 'is_active' => true, 'must_change_password' => false,
        ]);

        // 1. HR upload & import file mau sat Phu luc A (co Form Control, Power Query, customXml, ctrlProps)
        $upload = new UploadedFile($fixturePath, 'DLVT_từ_1_11_đến_hết_17_11.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($hr)->post('/periods/upload', ['excel_file' => $upload])->assertRedirect();
        $batch = ImportBatch::query()->latest('id')->firstOrFail();

        $this->actingAs($hr)->post(route('periods.confirm', $batch), [
            'name' => 'Kỳ RoundTrip 01/11 – 17/11',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-17',
            'default_deadline' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'overlap_policy' => ImportBatch::OVERLAP_SKIP,
            'run_immediately' => '1',
        ])->assertRedirect();

        $period = Period::query()->latest('id')->firstOrFail();
        $records = ShiftRecord::query()->where('period_id', $period->id)->orderBy('src_row')->orderBy('src_col')->limit(3)->get();
        $this->assertCount(3, $records);

        // Gan tat ca nha hang cua 3 o cho restUser
        $restUser->restaurants()->syncWithoutDetaching($records->pluck('restaurant_id')->unique()->all());
        ShiftCode::query()->firstOrCreate(['code' => 'Z_NEW'], ['is_active' => true]);
        ShiftCode::query()->firstOrCreate(['code' => 'Z_HR'], ['is_active' => true]);
        ShiftCode::query()->firstOrCreate(['code' => 'Z_PEND'], ['is_active' => true]);

        [$recApproved, $recDirect, $recPending] = [$records[0], $records[1], $records[2]];

        // 2A. O 1: Nha hang gui -> HR DONG Y DUYET
        $this->actingAs($restUser)->post('/explanations', [
            'shift_record_ids' => [$recApproved->id],
            'requested_code' => 'Z_NEW',
            'reason' => 'Quên chấm vân tay lúc ra ca',
        ])->assertRedirect();
        $exp1 = Explanation::query()->where('shift_record_id', $recApproved->id)->firstOrFail();
        $this->actingAs($hr)->post("/approvals/{$exp1->id}/approve")->assertRedirect();

        // 2B. O 2: HR sua truc tiep
        $this->actingAs($hr)->post("/roster/{$recDirect->id}/direct-edit", [
            'new_code' => 'Z_HR',
            'reason' => 'Điều động đột xuất',
        ])->assertRedirect();

        // 2C. O 3: Nha hang gui (de nguyen trang thai PENDING)
        $this->actingAs($restUser)->post('/explanations', [
            'shift_record_ids' => [$recPending->id],
            'requested_code' => 'Z_PEND',
            'reason' => 'Đang chờ HR kiểm tra',
        ])->assertRedirect();

        // 3. Nha hang KHONG duoc phep xuat Excel goc -> 403
        $this->actingAs($restUser)->post("/periods/{$period->id}/export-excel")->assertForbidden();

        // 4. HR xuat Excel che do FULL (gom ca o pending + chen comment hop nhat VML)
        $this->actingAs($hr)->post("/periods/{$period->id}/export-excel", [
            'include_pending' => '1',
            'enable_comments' => '1',
            'add_audit_sheet' => '0',
        ])->assertRedirect();

        $logFull = ExportLog::query()->latest('id')->firstOrFail();
        $this->assertTrue($logFull->is_provisional); // Con o pending -> danh dau BAN_TAM
        $this->assertStringContainsString('_BAN_TAM', $logFull->file_name);
        $this->assertEquals(3, $logFull->patched_cell_count);
        Storage::disk('local')->assertExists($logFull->stored_path);

        // Tai file qua route bao mat
        $this->actingAs($restUser)->get(route('exports.download', $logFull))->assertForbidden();
        $this->actingAs($hr)->get(route('exports.download', $logFull))->assertOk();

        // 5. SO SANH TUNG BYTE & TUNG O GIUA FILE GOC VA FILE XUAT FULL
        $origPath = Storage::disk('local')->path($batch->stored_path);
        $outFullPath = Storage::disk('local')->path($logFull->stored_path);

        $origMap = $this->readZipMap($origPath);
        $outMap = $this->readZipMap($outFullPath);

        // Bao toan 100% tung byte cac thanh phan dac biet
        foreach (['xl/connections.xml', 'customXml/item1.xml', 'xl/ctrlProps/ctrlProp1.xml', 'xl/calcChain.xml'] as $part) {
            $this->assertArrayHasKey($part, $outMap);
            $this->assertEquals(hash('sha256', $origMap[$part]), hash('sha256', $outMap[$part]), "Thanh phan {$part} bi thay doi!");
        }

        // Form Control Button goc trong vmlDrawing1.vml van con nguyen + co du 3 Note moi
        $vml = $outMap['xl/drawings/vmlDrawing1.vml'];
        $this->assertStringContainsString('ObjectType="Button"', $vml);
        $this->assertEquals(3, substr_count($vml, 'ObjectType="Note"'));

        // Kiem tra dung 3 o da va thay doi, 0 o nao khac thay doi!
        $refApproved = ExcelXmlPatcher::indexToColLetters($recApproved->src_col) . $recApproved->src_row;
        $refDirect = ExcelXmlPatcher::indexToColLetters($recDirect->src_col) . $recDirect->src_row;
        $refPending = ExcelXmlPatcher::indexToColLetters($recPending->src_col) . $recPending->src_row;
        $patchedRefs = [$refApproved, $refDirect, $refPending];

        $origCells = $this->extractCells($origMap['xl/worksheets/sheet1.xml'], $origMap['xl/sharedStrings.xml']);
        $outCells = $this->extractCells($outMap['xl/worksheets/sheet1.xml'], $outMap['xl/sharedStrings.xml']);

        foreach ($origCells as $ref => $info) {
            if (in_array($ref, $patchedRefs, true)) {
                continue;
            }
            $this->assertEquals($info, $outCells[$ref], "O {$ref} ngoai danh sach sua bi bien doi!");
        }

        $this->assertEquals('Z_NEW', $outCells[$refApproved]['value']);
        $this->assertEquals('Z_HR', $outCells[$refDirect]['value']);
        $this->assertEquals($recPending->original_code, $outCells[$refPending]['value']); // Pending GIU NGUYEN ca goc!
        $this->assertNotEquals($origCells[$refApproved]['style'], $outCells[$refApproved]['style']);
        $this->assertNotEquals($origCells[$refDirect]['style'], $outCells[$refDirect]['style']);
        $this->assertNotEquals($origCells[$refPending]['style'], $outCells[$refPending]['style']);

        // 6. Kiem thu che do du phong (khong sua VML + them sheet "Lich su dieu chinh")
        $this->actingAs($hr)->post("/periods/{$period->id}/export-excel", [
            'include_pending' => '1',
            'enable_comments' => '0',
            'add_audit_sheet' => '1',
        ])->assertRedirect();

        $logFallback = ExportLog::query()->latest('id')->firstOrFail();
        $fbMap = $this->readZipMap(Storage::disk('local')->path($logFallback->stored_path));
        $this->assertEquals(
            hash('sha256', $origMap['xl/drawings/vmlDrawing1.vml']),
            hash('sha256', $fbMap['xl/drawings/vmlDrawing1.vml']),
            'Che do du phong phai giu nguyen vmlDrawing1.vml tung byte'
        );
        $this->assertStringContainsString('Lịch sử điều chỉnh', $fbMap['xl/workbook.xml']);
    }

    private function readZipMap(string $path): array
    {
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $map = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $map[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }
        $zip->close();

        return $map;
    }

    private function extractCells(string $sheetXml, string $ssXml): array
    {
        $ss = [];
        $d = new DOMDocument();
        $d->loadXML($ssXml);
        $x = new DOMXPath($d);
        $x->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        foreach ($x->query('//s:si') as $si) {
            $t = '';
            foreach ($x->query('.//s:t', $si) as $tn) {
                $t .= $tn->textContent;
            }
            $ss[] = $t;
        }

        $dom = new DOMDocument();
        $dom->loadXML($sheetXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $cells = [];
        foreach ($xp->query('//s:sheetData/s:row/s:c') as $c) {
            /** @var DOMElement $c */
            $ref = $c->getAttribute('r');
            $type = $c->getAttribute('t');
            $v = $xp->query('s:v', $c)->item(0);
            $val = $type === 's' && $v ? ($ss[(int) $v->textContent] ?? '') : ($v ? $v->textContent : '');
            $cells[$ref] = ['value' => $val, 'style' => $c->getAttribute('s')];
        }

        return $cells;
    }
}
