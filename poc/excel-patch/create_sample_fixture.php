<?php
declare(strict_types=1);

/**
 * Tao file Excel mau mo phong sat cau truc Phu luc A (DLVT_tu_1_11_den_het_17_11.xlsx):
 * - Sheet "Vân tay"
 * - Dong 1: merge E1:U1 "DỮ LIỆU VÂN TAY"
 * - Dong 2: header (Ma cham cong, Ma nhan vien, Ho ten, Nha hang, 1..31)
 * - Freeze pane tai H3
 * - Cac thanh phan dac biet: connections.xml (Power Query), customXml/item1.xml,
 *   ctrlProps/ctrlProp1.xml, vmlDrawing1.vml (Form Control Button an), calcChain.xml
 * - Dong cuoi chua #N/A va cong thuc rac ="GSF"&RIGHT(...)
 */

require_once __DIR__ . '/ExcelXmlPatcher.php';

$outPath = $argv[1] ?? (__DIR__ . '/input/sample_DLVT_realistic.xlsx');
$dir = dirname($outPath);
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
if (file_exists($outPath)) {
    unlink($outPath);
}

$sharedStrings = [];
$ssMap = [];
$addSs = function (string $text) use (&$sharedStrings, &$ssMap): int {
    if (!array_key_exists($text, $ssMap)) {
        $ssMap[$text] = count($sharedStrings);
        $sharedStrings[] = $text;
    }
    return $ssMap[$text];
};

$restaurants = ['WL05-HN.05', 'WL01-HN.01', 'KBF05-HN.15', 'WL08-HN.08'];
$shiftCodes = ['S9', 'P4', 'S8', 'S10', 'T', 'P5', 'P8', 'N10', 'S6', 'P2', 'N8'];
$names = [
    'Nguyễn Văn An', 'Trần Thị Bình', 'Lê Hoàng Cường', 'Phạm Minh Dung',
    'Hoàng Thị Em', 'Vũ Quốc Phong', 'Đặng Thu Giang', 'Bùi Đức Hải',
    'Đỗ Ngọc Lan', 'Ngô Thanh Minh', 'Dương Thảo Nguyên', 'Lý Anh Quân',
];

$rowsXml = '';

// Dong 1: Tieu de gop o E1:U1
$tIdx = $addSs('DỮ LIỆU VÂN TAY');
$rowsXml .= '<row r="1" ht="24" customHeight="1">'
    . "<c r=\"E1\" s=\"1\" t=\"s\"><v>{$tIdx}</v></c>"
    . '</row>';

// Dong 2: Header
$headerCells = [
    'A' => 'Mã chấm công',
    'B' => 'Mã nhân viên',
    'C' => 'Họ tên',
    'D' => 'Nhà hàng',
];
$row2 = '<row r="2" ht="20" customHeight="1">';
foreach ($headerCells as $col => $label) {
    $idx = $addSs($label);
    $row2 .= "<c r=\"{$col}2\" s=\"2\" t=\"s\"><v>{$idx}</v></c>";
}
for ($d = 1; $d <= 31; $d++) {
    $col = ExcelXmlPatcher::indexToColLetters(4 + $d); // E=5 .. AI=35
    $row2 .= "<c r=\"{$col}2\" s=\"2\"><v>{$d}</v></c>";
}
$row2 .= '</row>';
$rowsXml .= $row2;

// Dong 3..52: 50 nhan vien mau
for ($i = 0; $i < 50; $i++) {
    $rNum = 3 + $i;
    $attCode = (string) (10001 + $i);
    $empCode = 'GSF' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT);
    $fullName = $names[$i % count($names)] . ' #' . ($i + 1);
    $rest = $restaurants[$i % count($restaurants)];

    $rowXml = "<row r=\"{$rNum}\">";
    $rowXml .= '<c r="A' . $rNum . '" s="3" t="s"><v>' . $addSs($attCode) . '</v></c>';
    $rowXml .= '<c r="B' . $rNum . '" s="3" t="s"><v>' . $addSs($empCode) . '</v></c>';
    $rowXml .= '<c r="C' . $rNum . '" s="3" t="s"><v>' . $addSs($fullName) . '</v></c>';
    $rowXml .= '<c r="D' . $rNum . '" s="3" t="s"><v>' . $addSs($rest) . '</v></c>';

    // Du lieu tu ngay 1..17, ngay 18..31 de trong (giong file mau 1/11 -> 17/11)
    for ($d = 1; $d <= 17; $d++) {
        // Khoang 25% o trong (ngay nghi)
        if (($i + $d) % 4 === 0) {
            continue;
        }
        $col = ExcelXmlPatcher::indexToColLetters(4 + $d);
        $code = $shiftCodes[($i * 3 + $d) % count($shiftCodes)];
        $rowXml .= "<c r=\"{$col}{$rNum}\" s=\"3\" t=\"s\"><v>" . $addSs($code) . '</v></c>';
    }
    $rowXml .= '</row>';
    $rowsXml .= $rowXml;
}

// Dong 53 & 54: Dong loi #N/A + cong thuc rac giong Phu luc A
$rowsXml .= '<row r="53">'
    . '<c r="A53" s="3" t="e"><v>#N/A</v></c>'
    . '<c r="B53" s="3" t="str"><f>"GSF"&amp;RIGHT(A53,5)</f><v>#N/A</v></c>'
    . '</row>';
$rowsXml .= '<row r="54">'
    . '<c r="A54" s="3" t="s"><v>' . $addSs('99999') . '</v></c>'
    . '<c r="B54" s="3" t="str"><f>"GSF"&amp;RIGHT(A54,5)</f><v>GSF99999</v></c>'
    . '</row>';

// Tao sharedStrings.xml
$ssItems = '';
foreach ($sharedStrings as $str) {
    $escaped = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $ssItems .= "<si><t>{$escaped}</t></si>";
}
$ssCount = count($sharedStrings);
$sharedStringsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . "<sst xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\" count=\"{$ssCount}\" uniqueCount=\"{$ssCount}\">{$ssItems}</sst>";

// Tao sheet1.xml voi freeze pane H3, merge E1:U1, legacyDrawing + controls (Form Control)
$sheet1Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
    . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
    . ' xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"'
    . ' mc:Ignorable="x14ac"'
    . ' xmlns:x14ac="http://schemas.microsoft.com/office/spreadsheetml/2009/9/ac">'
    . '<dimension ref="A1:AI54"/>'
    . '<sheetViews><sheetView tabSelected="1" workbookViewId="0">'
    . '<pane xSplit="7" ySplit="2" topLeftCell="H3" activePane="bottomRight" state="frozen"/>'
    . '</sheetView></sheetViews>'
    . '<sheetFormatPr defaultRowHeight="15"/>'
    . '<sheetData>' . $rowsXml . '</sheetData>'
    . '<mergeCells count="1"><mergeCell ref="E1:U1"/></mergeCells>'
    . '<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
    . '<legacyDrawing r:id="rId1"/>'
    . '<controls><control shapeId="1025" r:id="rId2" name="Button 1"/></controls>'
    . '</worksheet>';

// styles.xml voi 4 style co ban (0: default, 1: title bold, 2: header bold border, 3: cell border)
$stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<fonts count="2">'
    . '<font><sz val="11"/><name val="Calibri"/></font>'
    . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
    . '</fonts>'
    . '<fills count="2">'
    . '<fill><patternFill patternType="none"/></fill>'
    . '<fill><patternFill patternType="gray125"/></fill>'
    . '</fills>'
    . '<borders count="2">'
    . '<border><left/><right/><top/><bottom/><diagonal/></border>'
    . '<border>'
    . '<left style="thin"><color auto="1"/></left>'
    . '<right style="thin"><color auto="1"/></right>'
    . '<top style="thin"><color auto="1"/></top>'
    . '<bottom style="thin"><color auto="1"/></bottom>'
    . '<diagonal/>'
    . '</border>'
    . '</borders>'
    . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
    . '<cellXfs count="4">'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
    . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
    . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
    . '</cellXfs>'
    . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
    . '</styleSheet>';

// vmlDrawing1.vml co san Form Control Button (nhu Phu luc A)
$vmlDrawing1 = '<xml xmlns:v="urn:schemas-microsoft-com:vml"'
    . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
    . ' xmlns:x="urn:schemas-microsoft-com:office:excel">'
    . '<o:shapelayout v:ext="edit"><o:idmap v:ext="edit" data="1"/></o:shapelayout>'
    . '<v:shapetype id="_x0000_t201" coordsize="21600,21600" o:spt="201" path="m,l,21600r21600,l21600,xe">'
    . '<v:stroke joinstyle="miter"/>'
    . '<v:path shadowok="f" o:extrusionok="f" strokeok="f" fillok="f" o:connecttype="rect"/>'
    . '<o:lock v:ext="edit" shapetype="t"/>'
    . '</v:shapetype>'
    . '<v:shape id="_x0000_s1025" type="#_x0000_t201" style="position:absolute;margin-left:10pt;margin-top:2pt;width:60pt;height:18pt;z-index:1;visibility:hidden"'
    . ' o:button="t" fillcolor="buttonFace [67]" strokecolor="windowText [64]" o:insetmode="auto">'
    . '<v:fill color2="buttonFace [67]" o:detectmouseclick="t"/>'
    . '<o:lock v:ext="edit" rotation="t"/>'
    . '<v:textbox style="mso-direction-alt:auto" o:singleclick="f"><div style="text-align:center">Refresh</div></v:textbox>'
    . '<x:ClientData ObjectType="Button">'
    . '<x:Anchor>0, 10, 0, 2, 1, 20, 0, 20</x:Anchor>'
    . '<x:PrintObject>False</x:PrintObject>'
    . '<x:AutoFill>False</x:AutoFill>'
    . '<x:TextHAlign>Center</x:TextHAlign>'
    . '<x:TextVAlign>Center</x:TextVAlign>'
    . '</x:ClientData>'
    . '</v:shape>'
    . '</xml>';

$ctrlProp1Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<formControlPr xmlns="http://schemas.microsoft.com/office/spreadsheetml/2009/9/main" objectType="Button"/>';

$connectionsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<connections xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<connection id="1" name="Query - VanTay" description="Power Query connection placeholder" type="5" refreshedVersion="7" background="1"/>'
    . '</connections>';

$customXmlItem1 = '<?xml version="1.0" encoding="UTF-8" standalone="no"?>'
    . '<DataMashupMeta xmlns="http://internal.company.local/mashup"><source>PowerQuerySample</source></DataMashupMeta>';

$calcChainXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<calcChain xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<c r="B53" i="1"/><c r="B54" i="1"/>'
    . '</calcChain>';

$contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
    . '<Default Extension="xml" ContentType="application/xml"/>'
    . '<Default Extension="vml" ContentType="application/vnd.openxmlformats-officedocument.vmlDrawing"/>'
    . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
    . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
    . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
    . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
    . '<Override PartName="/xl/connections.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.connections+xml"/>'
    . '<Override PartName="/xl/ctrlProps/ctrlProp1.xml" ContentType="application/vnd.ms-excel.controlproperties+xml"/>'
    . '<Override PartName="/xl/calcChain.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.calcChain+xml"/>'
    . '</Types>';

$rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
    . '</Relationships>';

$workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
    . '<sheets><sheet name="Vân tay" sheetId="1" r:id="rId1"/></sheets>'
    . '</workbook>';

$workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
    . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
    . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
    . '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/connections" Target="connections.xml"/>'
    . '<Relationship Id="rId5" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/calcChain" Target="calcChain.xml"/>'
    . '<Relationship Id="rId6" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/customXml" Target="../customXml/item1.xml"/>'
    . '</Relationships>';

$sheet1RelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/vmlDrawing" Target="../drawings/vmlDrawing1.vml"/>'
    . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/ctrlProp" Target="../ctrlProps/ctrlProp1.xml"/>'
    . '</Relationships>';

$zip = new ZipArchive();
if ($zip->open($outPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Khong the tao file fixture: {$outPath}\n");
    exit(1);
}

$zip->addFromString('[Content_Types].xml', $contentTypesXml);
$zip->addFromString('_rels/.rels', $rootRelsXml);
$zip->addFromString('xl/workbook.xml', $workbookXml);
$zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
$zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);
$zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $sheet1RelsXml);
$zip->addFromString('xl/styles.xml', $stylesXml);
$zip->addFromString('xl/sharedStrings.xml', $sharedStringsXml);
$zip->addFromString('xl/drawings/vmlDrawing1.vml', $vmlDrawing1);
$zip->addFromString('xl/ctrlProps/ctrlProp1.xml', $ctrlProp1Xml);
$zip->addFromString('xl/connections.xml', $connectionsXml);
$zip->addFromString('xl/calcChain.xml', $calcChainXml);
$zip->addFromString('customXml/item1.xml', $customXmlItem1);
$zip->close();

echo "Da tao file Excel mau mo phong Phu luc A tai: {$outPath}\n";
