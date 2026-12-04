<?php
declare(strict_types=1);

/**
 * Kiem chung tu dong tinh toan ven cua file Excel sau khi va XML:
 * 1. Moi file XML/VML ben trong ZIP deu hop le (well-formed).
 * 2. Cac thanh phan dac biet (connections.xml, customXml/*, ctrlProps/*) giu nguyen TUNG BYTE (SHA-256 khop 100%).
 * 3. Form Control trong vmlDrawing1.vml (ObjectType="Button") VAN CON NGUYEN ben canh cac Note moi.
 * 4. CHI DUNG cac o da va thay doi gia tri / style; tat ca o khac giu nguyen 100%.
 * 5. Thu tu the con cua <worksheet> tuan thu ECMA-376 (khong gay loi "Excel found unreadable content").
 * 6. Che do du phong (fallback) giu nguyen vmlDrawing1.vml tung byte va tao duoc sheet "Lich su dieu chinh".
 */

$metaPath = __DIR__ . '/output/last_run_meta.json';
if (!is_file($metaPath)) {
    fwrite(STDERR, "Chua co last_run_meta.json. Hay chay run_poc.php truoc.\n");
    exit(1);
}

$meta = json_decode(file_get_contents($metaPath), true);
$sourcePath = $meta['source'];
$fullPath = $meta['out_full'];
$fallbackPath = $meta['out_fallback'];
$patches = $meta['patches'];
$sheetPath = $meta['sheet_path'];

$passed = 0;
$failed = 0;

function assertCheck(bool $cond, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " -> {$detail}" : '') . "\n";
    }
}

function readZipMap(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException("Khong mo duoc ZIP: {$path}");
    }
    $map = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        $map[$name] = $zip->getFromIndex($i);
    }
    $zip->close();
    return $map;
}

function extractSheetCells(string $sheetXml, ?string $ssXml): array
{
    $ss = [];
    if ($ssXml !== null) {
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
        $style = $c->getAttribute('s');
        $val = '';
        if ($type === 's') {
            $v = $xp->query('s:v', $c)->item(0);
            $val = $v ? ($ss[(int) $v->textContent] ?? '') : '';
        } elseif ($type === 'inlineStr') {
            foreach ($xp->query('s:is//s:t', $c) as $tn) {
                $val .= $tn->textContent;
            }
        } else {
            $v = $xp->query('s:v', $c)->item(0);
            $val = $v ? $v->textContent : '';
        }
        $cells[$ref] = ['value' => $val, 'style' => $style];
    }
    return $cells;
}

$origMap = readZipMap($sourcePath);
$fullMap = readZipMap($fullPath);
$fbMap = readZipMap($fallbackPath);

echo "=== KIEM CHUNG CHE DO FULL: " . basename($fullPath) . " ===\n";

// 1. Kiem tra XML well-formed cho tat ca file .xml / .rels / .vml
$allXmlOk = true;
$badXml = [];
foreach ($fullMap as $name => $content) {
    if (preg_match('/\.(xml|rels|vml)$/i', $name)) {
        $d = new DOMDocument();
        libxml_use_internal_errors(true);
        libxml_clear_errors();
        if (!$d->loadXML($content)) {
            $allXmlOk = false;
            $badXml[] = $name;
        }
    }
}
assertCheck($allXmlOk, 'Tat ca XML/RELS/VML trong file FULL deu hop le (well-formed)', implode(', ', $badXml));

// 2. Bao toan tung byte cac thanh phan dac biet
foreach (array_keys($origMap) as $part) {
    if (preg_match('#^(customXml/|xl/connections\.xml|xl/ctrlProps/|xl/calcChain\.xml)#i', $part)) {
        $same = isset($fullMap[$part]) && hash('sha256', $origMap[$part]) === hash('sha256', $fullMap[$part]);
        assertCheck($same, "Bao toan byte-for-byte thanh phan dac biet: {$part}");
    }
}

// 3. Kiem tra Form Control Button trong VML van con nguyen + co Note moi
if (isset($fullMap['xl/drawings/vmlDrawing1.vml'])) {
    $vml = $fullMap['xl/drawings/vmlDrawing1.vml'];
    $hasButton = str_contains($vml, 'ObjectType="Button"');
    $noteCount = substr_count($vml, 'ObjectType="Note"');
    if (isset($origMap['xl/drawings/vmlDrawing1.vml']) && str_contains($origMap['xl/drawings/vmlDrawing1.vml'], 'ObjectType="Button"')) {
        assertCheck($hasButton, 'Form Control Button goc trong vmlDrawing1.vml duoc bao toan nguyen ven');
    }
    assertCheck($noteCount >= count($patches), "VML co du {$noteCount} shape Note cho cac comment moi");
}

// 4. Kiem tra comments XML ton tai va du so luong
$commentsEntry = null;
foreach ($fullMap as $k => $v) {
    if (preg_match('#^xl/comments\d+\.xml$#', $k)) {
        $commentsEntry = $v;
        break;
    }
}
assertCheck($commentsEntry !== null, 'File xl/comments*.xml da duoc tao');
if ($commentsEntry !== null) {
    $cd = new DOMDocument();
    $cd->loadXML($commentsEntry);
    $cxp = new DOMXPath($cd);
    $cxp->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $foundRefs = [];
    foreach ($cxp->query('//s:comment') as $cm) {
        /** @var DOMElement $cm */
        $foundRefs[] = $cm->getAttribute('ref');
    }
    foreach ($patches as $p) {
        assertCheck(in_array($p['cell'], $foundRefs, true), "Co comment cho o {$p['cell']}");
    }
}

// 5. So sanh tung o giua file goc va file FULL: CHI DUNG cac o patched duoc phep thay doi!
$origCells = extractSheetCells($origMap[$sheetPath], $origMap['xl/sharedStrings.xml'] ?? null);
$fullCells = extractSheetCells($fullMap[$sheetPath], $fullMap['xl/sharedStrings.xml'] ?? null);
$patchedRefs = array_column($patches, 'cell');

$unexpectedDiffs = [];
foreach ($origCells as $ref => $origInfo) {
    if (in_array($ref, $patchedRefs, true)) {
        continue;
    }
    if (!isset($fullCells[$ref]) || $fullCells[$ref] !== $origInfo) {
        $unexpectedDiffs[] = $ref;
    }
}
assertCheck(count($unexpectedDiffs) === 0, 'Khong co o nao ngoai danh sach patch bi thay doi gia tri/style', implode(', ', $unexpectedDiffs));

foreach ($patches as $p) {
    $ref = $p['cell'];
    $valOk = isset($fullCells[$ref]) && $fullCells[$ref]['value'] === $p['new_value'];
    $styleChanged = isset($origCells[$ref], $fullCells[$ref]) && $fullCells[$ref]['style'] !== $origCells[$ref]['style'];
    assertCheck($valOk, "O {$ref} co dung gia tri moi '{$p['new_value']}'");
    assertCheck($styleChanged, "O {$ref} da duoc gan style to mau rieng (cu={$origCells[$ref]['style']}, moi={$fullCells[$ref]['style']})");
}

// 6. Kiem tra thu tu the con cua <worksheet> theo chuan ECMA-376
$order = [
    'sheetPr', 'dimension', 'sheetViews', 'sheetFormatPr', 'cols', 'sheetData',
    'sheetCalcPr', 'sheetProtection', 'protectedRanges', 'scenarios', 'autoFilter',
    'sortState', 'dataConsolidate', 'customSheetViews', 'mergeCells', 'phoneticPr',
    'conditionalFormatting', 'dataValidations', 'hyperlinks', 'printOptions',
    'pageMargins', 'pageSetup', 'headerFooter', 'rowBreaks', 'colBreaks',
    'customProperties', 'cellWatches', 'ignoredErrors', 'smartTags',
    'drawing', 'legacyDrawing', 'legacyDrawingHF', 'drawingHF', 'picture',
    'oleObjects', 'controls', 'webPublishItems', 'tableParts', 'extLst',
];
$sd = new DOMDocument();
$sd->loadXML($fullMap[$sheetPath]);
$lastPos = -1;
$orderOk = true;
$orderErr = '';
foreach ($sd->documentElement->childNodes as $ch) {
    if (!$ch instanceof DOMElement) {
        continue;
    }
    $pos = array_search($ch->localName, $order, true);
    if ($pos !== false) {
        if ($pos < $lastPos) {
            $orderOk = false;
            $orderErr = "The <{$ch->localName}> dung sai thu tu";
            break;
        }
        $lastPos = $pos;
    }
}
assertCheck($orderOk, 'Thu tu the con trong <worksheet> tuan thu ECMA-376', $orderErr);

echo "\n=== KIEM CHUNG CHE DO DU PHONG (FALLBACK + SHEET LICH SU): " . basename($fallbackPath) . " ===\n";

$fbXmlOk = true;
foreach ($fbMap as $name => $content) {
    if (preg_match('/\.(xml|rels|vml)$/i', $name)) {
        $d = new DOMDocument();
        libxml_use_internal_errors(true);
        if (!$d->loadXML($content)) {
            $fbXmlOk = false;
        }
    }
}
assertCheck($fbXmlOk, 'Tat ca XML trong file FALLBACK deu hop le');

if (isset($origMap['xl/drawings/vmlDrawing1.vml'])) {
    $vmlUnchanged = isset($fbMap['xl/drawings/vmlDrawing1.vml'])
        && hash('sha256', $origMap['xl/drawings/vmlDrawing1.vml']) === hash('sha256', $fbMap['xl/drawings/vmlDrawing1.vml']);
    assertCheck($vmlUnchanged, 'Che do FALLBACK giu nguyen vmlDrawing1.vml 100% tung byte');
}

$hasAuditSheet = str_contains($fbMap['xl/workbook.xml'], 'Lịch sử điều chỉnh');
assertCheck($hasAuditSheet, 'Che do FALLBACK da them thanh cong sheet "Lịch sử điều chỉnh"');

echo "\n========================================\n";
echo "TONG KET KIEM CHUNG POC: PASS={$passed}, FAIL={$failed}\n";
echo "========================================\n";

exit($failed > 0 ? 1 : 0);
