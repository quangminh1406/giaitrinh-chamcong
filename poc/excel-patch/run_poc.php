<?php
declare(strict_types=1);

/**
 * Chay POC va file Excel goc:
 * - Su dung: php run_poc.php [duong_dan_file_xlsx]
 * - Neu khong truyen file, tu dong dung input/sample_DLVT_realistic.xlsx.
 * - Tao ra 2 file ket qua trong thu muc output/:
 *   1) *_patched_full.xlsx (doi gia tri + to mau + chen comment giu nguyen Form Control VML)
 *   2) *_patched_fallback_audit.xlsx (doi gia tri + to mau + KHONG dong VML + them sheet "Lich su dieu chinh")
 */

require_once __DIR__ . '/ExcelXmlPatcher.php';

$inputPath = $argv[1] ?? (__DIR__ . '/input/sample_DLVT_realistic.xlsx');
if (!is_file($inputPath)) {
    fwrite(STDERR, "[LOI] Khong tim thay file dau vao: {$inputPath}\n");
    exit(1);
}

$patcher = new ExcelXmlPatcher();
echo "=== 1. PHAN TICH FILE DAU VAO ===\n";
$info = $patcher->inspect($inputPath);
echo "File            : {$inputPath}\n";
echo "Sheet muc tieu  : {$info['target_sheet']['name']} ({$info['target_sheet']['path']})\n";
echo "Dong header     : " . ($info['header_row'] ?? 'KHONG TIM THAY') . "\n";
echo "So cot ngay     : " . count($info['day_columns']) . "\n";
echo "Dong loi loc ra : " . count($info['error_rows']) . "\n";
echo "Thanh phan dac biet phat hien:\n";
foreach ($info['special_parts'] as $sp) {
    echo "  - {$sp}\n";
}

if (count($info['sample_data_cells']) < 3) {
    fwrite(STDERR, "[LOI] Khong du du lieu mau trong sheet de thu nghiem va 3 o.\n");
    exit(1);
}

// Chuan bi 3 o thu nghiem (Approved, HR Direct Edit, Pending giu nguyen ca goc)
$samples = $info['sample_data_cells'];
$c0 = $samples[0];
$c1 = $samples[1];
$c2 = $samples[2];

$patches = [
    [
        'cell' => $c0['ref'],
        'old_value' => $c0['current_value'],
        'new_value' => ($c0['current_value'] === 'S9') ? 'P4' : 'S9',
        'highlight' => ExcelXmlPatcher::HIGHLIGHT_APPROVED,
        'employee' => $c0['full_name'],
        'restaurant' => $c0['restaurant'],
        'work_date' => sprintf('%02d/11/2026', $c0['day']),
        'approver' => 'Nguyen Thi HR',
        'approved_at' => '04/12/2026 21:00',
        'reason' => 'Quen cham van tay ca chieu, co xac nhan quan ly nha hang',
        'comment' => "Đã duyệt giải trình (#GT-001)\n"
            . "Ca gốc: {$c0['current_value']} -> Ca mới: " . (($c0['current_value'] === 'S9') ? 'P4' : 'S9') . "\n"
            . "Người duyệt: Nguyen Thi HR\n"
            . "Ngày duyệt: 04/12/2026 21:00\n"
            . "Lý do: Quen cham van tay ca chieu",
    ],
    [
        'cell' => $c1['ref'],
        'old_value' => $c1['current_value'],
        'new_value' => ($c1['current_value'] === 'T') ? 'S8' : 'T',
        'highlight' => ExcelXmlPatcher::HIGHLIGHT_DIRECT_EDIT,
        'employee' => $c1['full_name'],
        'restaurant' => $c1['restaurant'],
        'work_date' => sprintf('%02d/11/2026', $c1['day']),
        'approver' => 'Tran Van HR',
        'approved_at' => '04/12/2026 21:05',
        'reason' => 'HR dieu chinh truc tiep theo quyet dinh dieu dong',
        'comment' => "HR sửa trực tiếp (#HR-002)\n"
            . "Ca gốc: {$c1['current_value']} -> Ca mới: " . (($c1['current_value'] === 'T') ? 'S8' : 'T') . "\n"
            . "Người sửa: Tran Van HR\n"
            . "Lý do: Dieu chinh theo quyet dinh dieu dong",
    ],
    [
        'cell' => $c2['ref'],
        'old_value' => $c2['current_value'],
        'new_value' => $c2['current_value'], // Pending giu nguyen ca goc
        'highlight' => ExcelXmlPatcher::HIGHLIGHT_PENDING,
        'employee' => $c2['full_name'],
        'restaurant' => $c2['restaurant'],
        'work_date' => sprintf('%02d/11/2026', $c2['day']),
        'approver' => '(Chờ duyệt)',
        'approved_at' => '-',
        'reason' => 'Dang cho HR xet duyet doi sang N10',
        'comment' => "Đang chờ duyệt (#GT-003)\n"
            . "Ca hiện tại (giữ nguyên): {$c2['current_value']}\n"
            . "Đề nghị đổi sang: N10",
    ],
];

$baseName = pathinfo($inputPath, PATHINFO_FILENAME);
$outFull = __DIR__ . "/output/{$baseName}_patched_full.xlsx";
$outFallback = __DIR__ . "/output/{$baseName}_patched_fallback_audit.xlsx";

echo "\n=== 2. CHAY CHE DO FULL (GIA TRI + TO MAU + COMMENT HOP NHAT VML) ===\n";
$t0 = microtime(true);
$resFull = $patcher->patch($inputPath, $outFull, $patches, [
    'enable_comments' => true,
    'add_audit_sheet' => false,
]);
$elapsedFull = round((microtime(true) - $t0) * 1000, 1);
echo "Thanh cong trong {$elapsedFull} ms\n";
print_r($resFull);

echo "\n=== 3. CHAY CHE DO DU PHONG (GIA TRI + TO MAU + SHEET LICH SU, KHONG SUA VML) ===\n";
$t1 = microtime(true);
$resFallback = $patcher->patch($inputPath, $outFallback, $patches, [
    'enable_comments' => false,
    'add_audit_sheet' => true,
]);
$elapsedFb = round((microtime(true) - $t1) * 1000, 1);
echo "Thanh cong trong {$elapsedFb} ms\n";
print_r($resFallback);

// Luu metadata de verify_poc.php kiem chung tu dong
file_put_contents(__DIR__ . '/output/last_run_meta.json', json_encode([
    'source' => $inputPath,
    'out_full' => $outFull,
    'out_fallback' => $outFallback,
    'patches' => $patches,
    'sheet_path' => $resFull['sheet_path'],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "\nDa ghi metadata kiem thu tai output/last_run_meta.json\n";
