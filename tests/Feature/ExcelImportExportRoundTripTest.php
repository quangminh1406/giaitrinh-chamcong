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

    public function test_export_handles_real_excel_vml_with_unclosed_html_tags_and_entities(): void
    {
        $fixturePath = base_path('poc/excel-patch/input/sample_DLVT_realistic.xlsx');
        $tmpDir = storage_path('framework/testing/vml_regression_' . uniqid());
        mkdir($tmpDir, 0775, true);

        $srcCopy = $tmpDir . '/real_excel_vml.xlsx';
        copy($fixturePath, $srcCopy);

        // Tai hien dung cau truc vmlDrawing1.vml thuc te do Microsoft Excel sinh ra (co the <br>, <hr>, &nbsp; trong Button)
        $excelRealVml = <<<'VML'
<xml xmlns:v="urn:schemas-microsoft-com:vml"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel">
 <o:shapelayout v:ext="edit">
  <o:idmap v:ext="edit" data="3"/>
 </o:shapelayout><v:shapetype id="_x0000_t201" coordsize="21600,21600" o:spt="201"
  path="m,l,21600r21600,l21600,xe">
  <v:stroke joinstyle="miter"/>
  <v:path shadowok="f" o:extrusionok="f" strokeok="f" fillok="f" o:connecttype="rect"/>
  <o:lock v:ext="edit" shapetype="t"/>
 </v:shapetype><v:shape id="_x0000_s3074" type="#_x0000_t201" style='position:absolute;
  margin-left:0;margin-top:15556pt;width:1pt;height:56pt;z-index:1;
  mso-wrap-style:tight' fillcolor="buttonFace [67]" strokecolor="windowText [64]"
  o:insetmode="auto">
  <v:fill color2="buttonFace [67]" o:detectmouseclick="t"/>
  <o:lock v:ext="edit" rotation="t"/>
  <v:textbox style='mso-direction-alt:auto' o:singleclick="f">
   <div style='text-align:center'><font face="Calibri" size="220"
   color="#000000">B5: Xuat<br>
      </font><font face="Calibri" size="220" color="#000000">Bang Cong&nbsp;2</font><hr></div>
  </v:textbox>
  <x:ClientData ObjectType="Button">
   <x:Anchor>0, 0, 1071, 9, 0, 2, 1075, 5</x:Anchor>
   <x:PrintObject>False</x:PrintObject>
   <x:AutoFill>False</x:AutoFill>
   <x:TextHAlign>Center</x:TextHAlign>
   <x:TextVAlign>Center</x:TextVAlign>
  </x:ClientData>
 </v:shape></xml>
VML;

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($srcCopy) === true);
        $zip->addFromString('xl/drawings/vmlDrawing1.vml', $excelRealVml);
        $zip->close();

        $patcher = app(ExcelXmlPatcher::class);
        $patches = [
            [
                'cell' => 'E3', 'old_value' => 'P10', 'new_value' => 'P6',
                'highlight' => ExcelXmlPatcher::HIGHLIGHT_APPROVED,
                'comment' => "Đã duyệt giải trình (#GT-1)\nCa gốc: P10 -> Ca mới: P6",
            ],
            [
                'cell' => 'F3', 'old_value' => 'P9', 'new_value' => 'N10',
                'highlight' => ExcelXmlPatcher::HIGHLIGHT_DIRECT_EDIT,
                'comment' => "HR sửa trực tiếp\nLý do: Điều động",
            ],
            [
                'cell' => 'G3', 'old_value' => 'N10', 'new_value' => 'N10',
                'highlight' => ExcelXmlPatcher::HIGHLIGHT_PENDING,
                'comment' => "Đang chờ duyệt (#GT-2)\nĐề nghị đổi sang: P10",
            ],
        ];

        // Truong hop 1: Co chen Comment + hop nhat VML
        $outWithComments = $tmpDir . '/out_with_comments.xlsx';
        $meta1 = $patcher->patch($srcCopy, $outWithComments, $patches, [
            'enable_comments' => true,
            'add_audit_sheet' => false,
        ]);
        $this->assertEquals('merged_existing_vml_preserving_controls', $meta1['vml_strategy']);
        $this->assertEquals(3, $meta1['comments_added']);

        $outMap1 = $this->readZipMap($outWithComments);
        $vml1 = $outMap1['xl/drawings/vmlDrawing1.vml'];
        $this->assertStringContainsString('id="_x0000_s3074"', $vml1);
        $this->assertStringContainsString('ObjectType="Button"', $vml1);
        $this->assertStringContainsString('<br/>', $vml1);
        $this->assertStringContainsString('<hr/>', $vml1);
        $this->assertStringContainsString('&#160;', $vml1);
        $this->assertStringContainsString('id="_x0000_s3075"', $vml1);
        $this->assertStringContainsString('z-index:2', $vml1);
        $this->assertStringContainsString('z-index:4', $vml1);
        $this->assertEquals(3, substr_count($vml1, 'ObjectType="Note"'));

        $domCheck = new DOMDocument();
        $this->assertTrue($domCheck->loadXML($vml1), 'vmlDrawing1.vml sau xuat phai la XML 1.0 hop le');

        // Truong hop 2: Tat Comment nhung file goc van co vmlDrawing1.vml chua <br>
        $outNoComments = $tmpDir . '/out_no_comments.xlsx';
        $meta2 = $patcher->patch($srcCopy, $outNoComments, $patches, [
            'enable_comments' => false,
            'add_audit_sheet' => false,
        ]);
        $this->assertEquals('disabled', $meta2['vml_strategy']);
        $outMap2 = $this->readZipMap($outNoComments);
        $this->assertTrue($domCheck->loadXML($outMap2['xl/drawings/vmlDrawing1.vml']));
        $this->assertStringContainsString('ObjectType="Button"', $outMap2['xl/drawings/vmlDrawing1.vml']);

        @unlink($srcCopy);
        @unlink($outWithComments);
        @unlink($outNoComments);
        @rmdir($tmpDir);
    }

    public function test_vml_note_dedup_does_not_cross_match_across_different_client_data_blocks(): void
    {
        $fixturePath = base_path('poc/excel-patch/input/sample_DLVT_realistic.xlsx');
        $tmpDir = storage_path('framework/testing/vml_dedup_' . uniqid());
        mkdir($tmpDir, 0775, true);

        $srcCopy = $tmpDir . '/multi_note_vml.xlsx';
        copy($fixturePath, $srcCopy);

        // Co san 2 Note tai (Row 2, Col 5) [F3] va (Row 10, Col 4) [E11]
        // Khi them Note moi tai E3 (Row 2, Col 4), logic khong duoc khop nham Row=2 cua Note 1 voi Col=4 cua Note 2!
        $multiNoteVml = '<xml xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">'
            . '<o:shapelayout v:ext="edit"><o:idmap v:ext="edit" data="1"/></o:shapelayout>'
            . '<v:shapetype id="_x0000_t202" coordsize="21600,21600" o:spt="202" path="m,l,21600r21600,l21600,xe"><v:stroke joinstyle="miter"/><v:path gradientshapeok="t" o:connecttype="rect"/></v:shapetype>'
            . '<v:shape id="_x0000_s1025" type="#_x0000_t202" style="z-index:1;visibility:hidden"><x:ClientData ObjectType="Note"><x:Row>2</x:Row><x:Column>5</x:Column></x:ClientData></v:shape>'
            . '<v:shape id="_x0000_s1026" type="#_x0000_t202" style="z-index:2;visibility:hidden"><x:ClientData ObjectType="Note"><x:Row>10</x:Row><x:Column>4</x:Column></x:ClientData></v:shape>'
            . '</xml>';

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($srcCopy) === true);
        $zip->addFromString('xl/drawings/vmlDrawing1.vml', $multiNoteVml);
        $zip->close();

        $outPath = $tmpDir . '/out_dedup.xlsx';
        app(ExcelXmlPatcher::class)->patch($srcCopy, $outPath, [
            ['cell' => 'E3', 'old_value' => 'P10', 'new_value' => 'P6', 'highlight' => ExcelXmlPatcher::HIGHLIGHT_APPROVED, 'comment' => 'Ghi chú mới cho E3'],
            ['cell' => 'F3', 'old_value' => 'P9', 'new_value' => 'P8', 'highlight' => ExcelXmlPatcher::HIGHLIGHT_APPROVED, 'comment' => 'Cập nhật ghi chú F3'],
        ], ['enable_comments' => true]);

        $outMap = $this->readZipMap($outPath);
        $vml = $outMap['xl/drawings/vmlDrawing1.vml'];
        // Phai co dung 3 Note: (2,5) cu, (10,4) cu, va (2,4) moi — KHONG duoc bo sot (2,4) va KHONG nhan doi (2,5)
        $this->assertEquals(3, substr_count($vml, 'ObjectType="Note"'));
        $this->assertStringContainsString('<x:Row>2</x:Row><x:Column>4</x:Column>', $vml);

        @unlink($srcCopy);
        @unlink($outPath);
        @rmdir($tmpDir);
    }

    public function test_verify_well_formed_zip_still_rejects_genuinely_corrupted_vml(): void
    {
        $fixturePath = base_path('poc/excel-patch/input/sample_DLVT_realistic.xlsx');
        $tmpDir = storage_path('framework/testing/vml_corrupt_' . uniqid());
        mkdir($tmpDir, 0775, true);

        $corruptCopy = $tmpDir . '/corrupt_vml.xlsx';
        copy($fixturePath, $corruptCopy);

        // VML bi hong cau truc XML that su (thieu the dong </v:shape>)
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($corruptCopy) === true);
        $zip->addFromString('xl/drawings/vmlDrawing1.vml', '<xml xmlns:v="urn:schemas-microsoft-com:vml"><v:shape id="_x0000_s1025"></xml>');
        $zip->close();

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('xl/drawings/vmlDrawing1.vml');
            app(ExcelXmlPatcher::class)->verifyWellFormedZip($corruptCopy);
        } finally {
            @unlink($corruptCopy);
            @rmdir($tmpDir);
        }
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
