<?php
declare(strict_types=1);

/**
 * POC: Direct OOXML Patcher cho file Excel (.xlsx) su dung ZipArchive + DOMDocument.
 *
 * Muc tieu:
 * - KHONG dung PhpSpreadsheet de ghi lai toan bo workbook (tranh mat Form Control, Power Query, customXml, VML).
 * - Copy byte-for-byte file .xlsx goc, chi va (patch) dung cac thanh phan XML can thiet:
 *   1. Gia tri o (qua sharedStrings.xml hoac inlineStr).
 *   2. To mau o da sua (nhan ban style goc + fill moi trong xl/styles.xml, khong anh huong o khac).
 *   3. Ghi chu o (xl/commentsN.xml + hop nhat an toan vao vmlDrawing hien co ma khong pha Form Control).
 *   4. Che do du phong: no-comments (chi to mau) hoac them sheet phu "Lich su dieu chinh".
 */
class ExcelXmlPatcher
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_PKG_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const NS_CT = 'http://schemas.openxmlformats.org/package/2006/content-types';

    public const HIGHLIGHT_APPROVED = 'approved';       // Vang nhat (#FFF3CD)
    public const HIGHLIGHT_DIRECT_EDIT = 'direct_edit'; // Xanh duong nhat (#CFE2FF)
    public const HIGHLIGHT_PENDING = 'pending';         // Cam nhat (#FFE5D0)

    private const FILL_COLORS = [
        self::HIGHLIGHT_APPROVED => 'FFFFF3CD',
        self::HIGHLIGHT_DIRECT_EDIT => 'FFCFE2FF',
        self::HIGHLIGHT_PENDING => 'FFFFE5D0',
    ];

    /**
     * Thu tu chuan ECMA-376 cua cac phan tu con trong <worksheet>.
     */
    private const WORKSHEET_ELEMENT_ORDER = [
        'sheetPr', 'dimension', 'sheetViews', 'sheetFormatPr', 'cols', 'sheetData',
        'sheetCalcPr', 'sheetProtection', 'protectedRanges', 'scenarios', 'autoFilter',
        'sortState', 'dataConsolidate', 'customSheetViews', 'mergeCells', 'phoneticPr',
        'conditionalFormatting', 'dataValidations', 'hyperlinks', 'printOptions',
        'pageMargins', 'pageSetup', 'headerFooter', 'rowBreaks', 'colBreaks',
        'customProperties', 'cellWatches', 'ignoredErrors', 'smartTags',
        'drawing', 'legacyDrawing', 'legacyDrawingHF', 'drawingHF', 'picture',
        'oleObjects', 'controls', 'webPublishItems', 'tableParts', 'extLst',
    ];

    /**
     * Phan tich nhanh file Excel goc (chi doc XML) de nhan dien sheet, dong header va cac cot ngay.
     */
    public function inspect(string $xlsxPath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($xlsxPath) !== true) {
            throw new RuntimeException("Khong the mo file ZIP: {$xlsxPath}");
        }

        try {
            $sheets = $this->listSheets($zip);
            $sharedStrings = $this->readSharedStrings($zip);
            $targetSheet = $this->resolveTargetSheet($sheets, null);
            $sheetXml = $zip->getFromName($targetSheet['path']);
            if ($sheetXml === false) {
                throw new RuntimeException("Khong doc duoc sheet: {$targetSheet['path']}");
            }

            $dom = $this->loadXml($sheetXml);
            $xp = new DOMXPath($dom);
            $xp->registerNamespace('s', self::NS_MAIN);

            $headerRow = null;
            $dayColumns = [];
            $colMap = [];
            $sampleDataCells = [];
            $errorRows = [];
            $specialParts = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('#^(customXml/|xl/connections\.xml|xl/ctrlProps/|xl/drawings/vmlDrawing|xl/calcChain\.xml)#i', $name)) {
                    $specialParts[] = $name;
                }
            }

            $rows = $xp->query('//s:sheetData/s:row');
            foreach ($rows as $rowNode) {
                /** @var DOMElement $rowNode */
                $rowNum = (int) $rowNode->getAttribute('r');
                $rowValues = [];

                foreach ($xp->query('s:c', $rowNode) as $cellNode) {
                    /** @var DOMElement $cellNode */
                    $ref = $cellNode->getAttribute('r');
                    $colLetters = preg_replace('/\d+/', '', $ref);
                    $val = $this->extractCellValue($cellNode, $xp, $sharedStrings);
                    $rowValues[$colLetters] = $val;
                }

                // Nhan dien dong header dong (chua "Ma cham cong" hoac "Ho ten" + "Nha hang")
                if ($headerRow === null && $rowNum <= 10) {
                    $joined = mb_strtolower(implode(' | ', array_map('strval', $rowValues)));
                    if (
                        (str_contains($joined, 'mã chấm công') || str_contains($joined, 'ma cham cong')) &&
                        (str_contains($joined, 'nhà hàng') || str_contains($joined, 'nha hang'))
                    ) {
                        $headerRow = $rowNum;
                        foreach ($rowValues as $col => $text) {
                            $t = trim((string) $text);
                            $tl = mb_strtolower($t);
                            if (str_contains($tl, 'mã chấm công') || str_contains($tl, 'ma cham cong')) {
                                $colMap['att_code'] = $col;
                            } elseif (str_contains($tl, 'mã nhân viên') || str_contains($tl, 'ma nhan vien')) {
                                $colMap['emp_code'] = $col;
                            } elseif (str_contains($tl, 'họ tên') || str_contains($tl, 'ho ten') || str_contains($tl, 'họ và tên')) {
                                $colMap['full_name'] = $col;
                            } elseif (str_contains($tl, 'nhà hàng') || str_contains($tl, 'nha hang')) {
                                $colMap['restaurant'] = $col;
                            } elseif (preg_match('/^\d{1,2}$/', $t) && (int) $t >= 1 && (int) $t <= 31) {
                                $dayColumns[(int) $t] = $col;
                            }
                        }
                        continue;
                    }
                }

                if ($headerRow !== null && $rowNum > $headerRow) {
                    $attCol = $colMap['att_code'] ?? 'A';
                    $nameCol = $colMap['full_name'] ?? 'C';
                    $restCol = $colMap['restaurant'] ?? 'D';

                    $attVal = trim((string) ($rowValues[$attCol] ?? ''));
                    $nameVal = trim((string) ($rowValues[$nameCol] ?? ''));
                    $restVal = trim((string) ($rowValues[$restCol] ?? ''));

                    if ($attVal === '' && $nameVal === '' && $restVal === '') {
                        continue;
                    }

                    if (str_starts_with($attVal, '#') || str_starts_with($nameVal, '#') || str_starts_with($restVal, '#')) {
                        $errorRows[] = ['row' => $rowNum, 'reason' => 'Chua gia tri loi Excel (#N/A, #REF!, ...)'];
                        continue;
                    }

                    if (count($sampleDataCells) < 5) {
                        foreach ($dayColumns as $day => $col) {
                            $code = trim((string) ($rowValues[$col] ?? ''));
                            if ($code !== '' && !str_starts_with($code, '#')) {
                                $sampleDataCells[] = [
                                    'ref' => $col . $rowNum,
                                    'row' => $rowNum,
                                    'col' => $col,
                                    'day' => $day,
                                    'att_code' => $attVal,
                                    'full_name' => $nameVal,
                                    'restaurant' => $restVal,
                                    'current_value' => $code,
                                ];
                                break;
                            }
                        }
                    }
                }
            }

            return [
                'sheets' => $sheets,
                'target_sheet' => $targetSheet,
                'header_row' => $headerRow,
                'col_map' => $colMap,
                'day_columns' => $dayColumns,
                'special_parts' => $specialParts,
                'error_rows' => $errorRows,
                'sample_data_cells' => $sampleDataCells,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Va (patch) truc tiep file .xlsx goc va luu ra $outputPath.
     *
     * @param array<int, array{
     *   cell: string,
     *   old_value: string,
     *   new_value: string,
     *   highlight: string,
     *   comment?: string,
     *   employee?: string,
     *   restaurant?: string,
     *   work_date?: string,
     *   approver?: string,
     *   approved_at?: string,
     *   reason?: string
     * }> $patches
     * @param array{
     *   sheet_name?: ?string,
     *   enable_comments?: bool,
     *   add_audit_sheet?: bool,
     *   author?: string
     * } $options
     */
    public function patch(string $sourcePath, string $outputPath, array $patches, array $options = []): array
    {
        if (!is_file($sourcePath)) {
            throw new RuntimeException("Khong tim thay file nguon: {$sourcePath}");
        }

        $outDir = dirname($outputPath);
        if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
            throw new RuntimeException("Khong the tao thu muc dau ra: {$outDir}");
        }

        if (!copy($sourcePath, $outputPath)) {
            throw new RuntimeException("Khong the sao chep file goc sang: {$outputPath}");
        }

        $enableComments = $options['enable_comments'] ?? true;
        $addAuditSheet = $options['add_audit_sheet'] ?? false;
        $authorName = $options['author'] ?? 'HR - He thong Giai trinh Ca';
        $requestedSheetName = $options['sheet_name'] ?? null;

        $zip = new ZipArchive();
        if ($zip->open($outputPath) !== true) {
            throw new RuntimeException("Khong the mo file output ZIP: {$outputPath}");
        }

        try {
            $sheets = $this->listSheets($zip);
            $targetSheet = $this->resolveTargetSheet($sheets, $requestedSheetName);
            $sheetPath = $targetSheet['path']; // vi du: xl/worksheets/sheet1.xml

            // 1. Tai cac XML can chinh sua
            $sheetXmlStr = $zip->getFromName($sheetPath);
            $stylesXmlStr = $zip->getFromName('xl/styles.xml');
            $contentTypesStr = $zip->getFromName('[Content_Types].xml');

            if ($sheetXmlStr === false || $stylesXmlStr === false || $contentTypesStr === false) {
                throw new RuntimeException('File .xlsx thieu thanh phan bat buoc (sheet / styles / Content_Types).');
            }

            $sheetDom = $this->loadXml($sheetXmlStr);
            $stylesDom = $this->loadXml($stylesXmlStr);
            $ctDom = $this->loadXml($contentTypesStr);

            $hasSharedStrings = $zip->locateName('xl/sharedStrings.xml') !== false;
            $ssDom = $hasSharedStrings ? $this->loadXml($zip->getFromName('xl/sharedStrings.xml')) : null;

            // 2. Them mau to vao xl/styles.xml
            $fillIds = $this->ensureHighlightFills($stylesDom);
            $clonedXfCache = []; // key: "{origStyleIndex}:{highlight}" => newStyleIndex

            // 3. Cap nhat tung o trong sheetN.xml
            $sheetXp = new DOMXPath($sheetDom);
            $sheetXp->registerNamespace('s', self::NS_MAIN);
            $sheetXp->registerNamespace('r', self::NS_REL);

            $patchedCount = 0;
            $removedFormulaCells = [];
            $commentsToAdd = [];

            foreach ($patches as $patch) {
                $cellRef = strtoupper(trim($patch['cell']));
                $highlight = $patch['highlight'] ?? self::HIGHLIGHT_APPROVED;
                $newValue = (string) $patch['new_value'];

                $cellNode = $this->findOrCreateCell($sheetDom, $sheetXp, $cellRef);

                // Neu o cu co cong thuc, xoa cong thuc va danh dau xu ly calcChain
                $formulaNodes = $sheetXp->query('s:f', $cellNode);
                if ($formulaNodes->length > 0) {
                    foreach (iterator_to_array($formulaNodes) as $fn) {
                        $cellNode->removeChild($fn);
                    }
                    $removedFormulaCells[] = $cellRef;
                }

                // Cap nhat gia tri o (chi doi gia tri neu khong phai pending giu nguyen ca goc)
                if ($highlight !== self::HIGHLIGHT_PENDING || $newValue !== ($patch['old_value'] ?? '')) {
                    $this->setCellStringValue($sheetDom, $sheetXp, $cellNode, $newValue, $ssDom);
                }

                // To mau o bang cach nhan ban style goc + fill moi
                if (isset($fillIds[$highlight])) {
                    $origStyleIdx = $cellNode->hasAttribute('s') ? (int) $cellNode->getAttribute('s') : 0;
                    $cacheKey = $origStyleIdx . ':' . $highlight;
                    if (!isset($clonedXfCache[$cacheKey])) {
                        $clonedXfCache[$cacheKey] = $this->cloneXfWithFill($stylesDom, $origStyleIdx, $fillIds[$highlight]);
                    }
                    $cellNode->setAttribute('s', (string) $clonedXfCache[$cacheKey]);
                }

                if ($enableComments && !empty($patch['comment'])) {
                    $commentsToAdd[] = [
                        'ref' => $cellRef,
                        'text' => (string) $patch['comment'],
                    ];
                }

                $patchedCount++;
            }

            // 4. Chen comment + hop nhat VML an toan (bao toan Form Control hien co!)
            $vmlModeUsed = 'disabled';
            if ($enableComments && count($commentsToAdd) > 0) {
                $vmlModeUsed = $this->applyCommentsAndVml($zip, $sheetDom, $ctDom, $sheetPath, $commentsToAdd, $authorName);
            }

            // 5. Neu co o cong thuc bi xoa, loai bo calcChain.xml sach se (kem ContentTypes & rels)
            if (count($removedFormulaCells) > 0 && $zip->locateName('xl/calcChain.xml') !== false) {
                $this->removeCalcChainCleanly($zip, $ctDom);
            }

            // 6. Tuy chon: Them sheet phu "Lich su dieu chinh" (phuong an du phong / tuy chon)
            if ($addAuditSheet) {
                $this->appendAuditSheet($zip, $ctDom, $patches);
            }

            // 7. Ghi nguoc cac file XML da chinh sua vao ZIP (cac file khac giu nguyen tung byte!)
            $zip->addFromString($sheetPath, $sheetDom->saveXML());
            $zip->addFromString('xl/styles.xml', $stylesDom->saveXML());
            $zip->addFromString('[Content_Types].xml', $ctDom->saveXML());
            if ($ssDom !== null) {
                $zip->addFromString('xl/sharedStrings.xml', $ssDom->saveXML());
            }

            return [
                'source' => $sourcePath,
                'output' => $outputPath,
                'sheet_name' => $targetSheet['name'],
                'sheet_path' => $sheetPath,
                'patched_cells' => $patchedCount,
                'comments_added' => count($commentsToAdd),
                'vml_strategy' => $vmlModeUsed,
                'audit_sheet_added' => $addAuditSheet,
                'cloned_styles_count' => count($clonedXfCache),
            ];
        } finally {
            $zip->close();
        }
    }

    private function loadXml(string $xml): DOMDocument
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        if (@$dom->loadXML($xml) === false) {
            throw new RuntimeException('Loi phan tich XML trong goi XLSX.');
        }
        return $dom;
    }

    private function listSheets(ZipArchive $zip): array
    {
        $wbXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wbXml === false || $relsXml === false) {
            throw new RuntimeException('Khong doc duoc xl/workbook.xml hoac xl/_rels/workbook.xml.rels');
        }

        $wbDom = $this->loadXml($wbXml);
        $wbXp = new DOMXPath($wbDom);
        $wbXp->registerNamespace('s', self::NS_MAIN);
        $wbXp->registerNamespace('r', self::NS_REL);

        $relsDom = $this->loadXml($relsXml);
        $relsXp = new DOMXPath($relsDom);
        $relsXp->registerNamespace('pr', self::NS_PKG_REL);

        $relMap = [];
        foreach ($relsXp->query('//pr:Relationship') as $rel) {
            /** @var DOMElement $rel */
            $relMap[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
        }

        $sheets = [];
        foreach ($wbXp->query('//s:sheets/s:sheet') as $sheetEl) {
            /** @var DOMElement $sheetEl */
            $rId = $sheetEl->getAttributeNS(self::NS_REL, 'id');
            $target = $relMap[$rId] ?? '';
            $normalized = ltrim($target, '/');
            if (!str_starts_with($normalized, 'xl/')) {
                $normalized = 'xl/' . $normalized;
            }
            $sheets[] = [
                'name' => $sheetEl->getAttribute('name'),
                'sheetId' => (int) $sheetEl->getAttribute('sheetId'),
                'rId' => $rId,
                'path' => $normalized,
            ];
        }
        return $sheets;
    }

    private function resolveTargetSheet(array $sheets, ?string $preferredName): array
    {
        if (empty($sheets)) {
            throw new RuntimeException('Workbook khong co sheet nao.');
        }
        if ($preferredName !== null) {
            foreach ($sheets as $s) {
                if (mb_strtolower($s['name']) === mb_strtolower($preferredName)) {
                    return $s;
                }
            }
        }
        foreach ($sheets as $s) {
            if (mb_strtolower($s['name']) === 'vân tay' || mb_strtolower($s['name']) === 'van tay') {
                return $s;
            }
        }
        return $sheets[0];
    }

    private function readSharedStrings(ZipArchive $zip): array
    {
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml === false) {
            return [];
        }
        $dom = $this->loadXml($ssXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('s', self::NS_MAIN);
        $result = [];
        foreach ($xp->query('//s:si') as $si) {
            $text = '';
            foreach ($xp->query('.//s:t', $si) as $t) {
                $text .= $t->textContent;
            }
            $result[] = $text;
        }
        return $result;
    }

    private function extractCellValue(DOMElement $cell, DOMXPath $xp, array $sharedStrings): string
    {
        $type = $cell->getAttribute('t');
        if ($type === 's') {
            $v = $xp->query('s:v', $cell)->item(0);
            if ($v !== null) {
                $idx = (int) $v->textContent;
                return $sharedStrings[$idx] ?? '';
            }
            return '';
        }
        if ($type === 'inlineStr') {
            $text = '';
            foreach ($xp->query('s:is//s:t', $cell) as $t) {
                $text .= $t->textContent;
            }
            return $text;
        }
        $v = $xp->query('s:v', $cell)->item(0);
        return $v !== null ? (string) $v->textContent : '';
    }

    private function findOrCreateCell(DOMDocument $sheetDom, DOMXPath $xp, string $cellRef): DOMElement
    {
        $existing = $xp->query("//s:sheetData/s:row/s:c[@r='{$cellRef}']")->item(0);
        if ($existing instanceof DOMElement) {
            return $existing;
        }

        if (!preg_match('/^([A-Z]+)(\d+)$/', $cellRef, $m)) {
            throw new InvalidArgumentException("Toa do o khong hop le: {$cellRef}");
        }
        $targetColIdx = self::colLettersToIndex($m[1]);
        $targetRowNum = (int) $m[2];

        $sheetData = $xp->query('//s:sheetData')->item(0);
        if (!$sheetData instanceof DOMElement) {
            throw new RuntimeException('Khong tim thay sheetData trong worksheet.');
        }

        $rowEl = $xp->query("s:row[@r='{$targetRowNum}']", $sheetData)->item(0);
        if (!$rowEl instanceof DOMElement) {
            $rowEl = $sheetDom->createElementNS(self::NS_MAIN, 'row');
            $rowEl->setAttribute('r', (string) $targetRowNum);
            $inserted = false;
            foreach ($xp->query('s:row', $sheetData) as $r) {
                /** @var DOMElement $r */
                if ((int) $r->getAttribute('r') > $targetRowNum) {
                    $sheetData->insertBefore($rowEl, $r);
                    $inserted = true;
                    break;
                }
            }
            if (!$inserted) {
                $sheetData->appendChild($rowEl);
            }
        }

        $cellEl = $sheetDom->createElementNS(self::NS_MAIN, 'c');
        $cellEl->setAttribute('r', $cellRef);
        $inserted = false;
        foreach ($xp->query('s:c', $rowEl) as $c) {
            /** @var DOMElement $c */
            $colStr = preg_replace('/\d+/', '', $c->getAttribute('r'));
            if (self::colLettersToIndex($colStr) > $targetColIdx) {
                $rowEl->insertBefore($cellEl, $c);
                $inserted = true;
                break;
            }
        }
        if (!$inserted) {
            $rowEl->appendChild($cellEl);
        }

        return $cellEl;
    }

    private function setCellStringValue(
        DOMDocument $sheetDom,
        DOMXPath $sheetXp,
        DOMElement $cellNode,
        string $value,
        ?DOMDocument $ssDom
    ): void {
        // Xoa cac node con gia tri cu (<v>, <is>)
        foreach (['s:v', 's:is'] as $tag) {
            foreach (iterator_to_array($sheetXp->query($tag, $cellNode)) as $child) {
                $cellNode->removeChild($child);
            }
        }

        if ($ssDom !== null) {
            $ssIndex = $this->findOrAddSharedString($ssDom, $value);
            $cellNode->setAttribute('t', 's');
            $vNode = $sheetDom->createElementNS(self::NS_MAIN, 'v', (string) $ssIndex);
            $cellNode->appendChild($vNode);
        } else {
            $cellNode->setAttribute('t', 'inlineStr');
            $isNode = $sheetDom->createElementNS(self::NS_MAIN, 'is');
            $tNode = $sheetDom->createElementNS(self::NS_MAIN, 't');
            if ($value !== trim($value)) {
                $tNode->setAttribute('xml:space', 'preserve');
            }
            $tNode->appendChild($sheetDom->createTextNode($value));
            $isNode->appendChild($tNode);
            $cellNode->appendChild($isNode);
        }
    }

    private function findOrAddSharedString(DOMDocument $ssDom, string $value): int
    {
        $xp = new DOMXPath($ssDom);
        $xp->registerNamespace('s', self::NS_MAIN);
        $sst = $xp->query('/s:sst')->item(0);
        if (!$sst instanceof DOMElement) {
            throw new RuntimeException('Cau truc sharedStrings.xml khong hop le.');
        }

        $items = $xp->query('s:si', $sst);
        $idx = 0;
        foreach ($items as $si) {
            // Chi tai su dung <si> thuan van ban (khong co rich text <r>)
            if ($xp->query('s:r', $si)->length === 0) {
                $t = $xp->query('s:t', $si)->item(0);
                if ($t !== null && $t->textContent === $value) {
                    return $idx;
                }
            }
            $idx++;
        }

        $si = $ssDom->createElementNS(self::NS_MAIN, 'si');
        $t = $ssDom->createElementNS(self::NS_MAIN, 't');
        if ($value !== trim($value)) {
            $t->setAttribute('xml:space', 'preserve');
        }
        $t->appendChild($ssDom->createTextNode($value));
        $si->appendChild($t);
        $sst->appendChild($si);

        $newUnique = $items->length + 1;
        $sst->setAttribute('uniqueCount', (string) $newUnique);
        $oldCount = $sst->hasAttribute('count') ? (int) $sst->getAttribute('count') : $items->length;
        $sst->setAttribute('count', (string) max($oldCount + 1, $newUnique));

        return $idx;
    }

    private function ensureHighlightFills(DOMDocument $stylesDom): array
    {
        $xp = new DOMXPath($stylesDom);
        $xp->registerNamespace('s', self::NS_MAIN);
        $fillsEl = $xp->query('//s:fills')->item(0);
        if (!$fillsEl instanceof DOMElement) {
            throw new RuntimeException('Khong tim thay <fills> trong xl/styles.xml.');
        }

        $existingFills = $xp->query('s:fill', $fillsEl);
        $nextIndex = $existingFills->length;
        $map = [];

        foreach (self::FILL_COLORS as $type => $argb) {
            $fill = $stylesDom->createElementNS(self::NS_MAIN, 'fill');
            $pattern = $stylesDom->createElementNS(self::NS_MAIN, 'patternFill');
            $pattern->setAttribute('patternType', 'solid');
            $fg = $stylesDom->createElementNS(self::NS_MAIN, 'fgColor');
            $fg->setAttribute('rgb', $argb);
            $bg = $stylesDom->createElementNS(self::NS_MAIN, 'bgColor');
            $bg->setAttribute('indexed', '64');
            $pattern->appendChild($fg);
            $pattern->appendChild($bg);
            $fill->appendChild($pattern);
            $fillsEl->appendChild($fill);

            $map[$type] = $nextIndex;
            $nextIndex++;
        }

        $fillsEl->setAttribute('count', (string) $nextIndex);
        return $map;
    }

    private function cloneXfWithFill(DOMDocument $stylesDom, int $origStyleIndex, int $fillId): int
    {
        $xp = new DOMXPath($stylesDom);
        $xp->registerNamespace('s', self::NS_MAIN);
        $cellXfs = $xp->query('//s:cellXfs')->item(0);
        if (!$cellXfs instanceof DOMElement) {
            throw new RuntimeException('Khong tim thay <cellXfs> trong xl/styles.xml.');
        }

        $xfs = $xp->query('s:xf', $cellXfs);
        $baseXf = ($origStyleIndex >= 0 && $origStyleIndex < $xfs->length)
            ? $xfs->item($origStyleIndex)
            : $xfs->item(0);

        /** @var DOMElement $cloned */
        $cloned = $baseXf !== null
            ? $baseXf->cloneNode(true)
            : $stylesDom->createElementNS(self::NS_MAIN, 'xf');

        $cloned->setAttribute('fillId', (string) $fillId);
        $cloned->setAttribute('applyFill', '1');
        $cellXfs->appendChild($cloned);

        $newIndex = $xfs->length;
        $cellXfs->setAttribute('count', (string) ($newIndex + 1));
        return $newIndex;
    }

    private function applyCommentsAndVml(
        ZipArchive $zip,
        DOMDocument $sheetDom,
        DOMDocument $ctDom,
        string $sheetPath,
        array $comments,
        string $authorName
    ): string {
        $sheetDir = dirname($sheetPath);
        $sheetFile = basename($sheetPath);
        $sheetRelsPath = "{$sheetDir}/_rels/{$sheetFile}.rels";

        // 1. Tai hoac tao sheet rels
        $relsXmlStr = $zip->getFromName($sheetRelsPath);
        if ($relsXmlStr !== false) {
            $relsDom = $this->loadXml($relsXmlStr);
        } else {
            $relsDom = $this->loadXml('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="' . self::NS_PKG_REL . '"/>');
        }
        $relsXp = new DOMXPath($relsDom);
        $relsXp->registerNamespace('pr', self::NS_PKG_REL);

        $sheetXp = new DOMXPath($sheetDom);
        $sheetXp->registerNamespace('s', self::NS_MAIN);
        $sheetXp->registerNamespace('r', self::NS_REL);

        // 2. Xac dinh comments file (tai su dung neu sheet da co comments, nguoc lai tao moi)
        $commentsRelType = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/comments';
        $existingCommentRel = $relsXp->query("//pr:Relationship[@Type='{$commentsRelType}']")->item(0);
        if ($existingCommentRel instanceof DOMElement) {
            $commentsZipPath = $this->resolveRelativeZipPath($sheetDir, $existingCommentRel->getAttribute('Target'));
        } else {
            $commentIdx = 1;
            while ($zip->locateName("xl/comments{$commentIdx}.xml") !== false) {
                $commentIdx++;
            }
            $commentsZipPath = "xl/comments{$commentIdx}.xml";
            $newRelId = $this->nextRelId($relsDom, $relsXp);
            $relEl = $relsDom->createElementNS(self::NS_PKG_REL, 'Relationship');
            $relEl->setAttribute('Id', $newRelId);
            $relEl->setAttribute('Type', $commentsRelType);
            $relEl->setAttribute('Target', "../comments{$commentIdx}.xml");
            $relsDom->documentElement->appendChild($relEl);
        }

        // Tao hoac cap nhat comments XML
        $existingCommentsXml = $zip->getFromName($commentsZipPath);
        $commentsDom = $this->mergeCommentsXml($existingCommentsXml ?: null, $comments, $authorName);
        $zip->addFromString($commentsZipPath, $commentsDom->saveXML());
        $this->ensureContentTypeOverride(
            $ctDom,
            '/' . ltrim($commentsZipPath, '/'),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.comments+xml'
        );

        // 3. Xac dinh VML Drawing (QUAN TRONG: neu sheet da co legacyDrawing vi Form Control, PHAI hop nhat!)
        $vmlRelType = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/vmlDrawing';
        $legacyNode = $sheetXp->query('//s:legacyDrawing')->item(0);
        $vmlStrategy = 'created_new_vml';

        if ($legacyNode instanceof DOMElement) {
            $legacyRId = $legacyNode->getAttributeNS(self::NS_REL, 'id');
            $vmlRel = $relsXp->query("//pr:Relationship[@Id='{$legacyRId}']")->item(0);
            if ($vmlRel instanceof DOMElement) {
                $vmlZipPath = $this->resolveRelativeZipPath($sheetDir, $vmlRel->getAttribute('Target'));
                $existingVmlStr = $zip->getFromName($vmlZipPath);
                $mergedVml = $this->mergeVmlXml($existingVmlStr ?: null, $comments);
                $zip->addFromString($vmlZipPath, $mergedVml);
                $vmlStrategy = 'merged_existing_vml_preserving_controls';
            } else {
                throw new RuntimeException("legacyDrawing rId={$legacyRId} khong khop voi sheet rels.");
            }
        } else {
            $vmlIdx = 1;
            while ($zip->locateName("xl/drawings/vmlDrawing{$vmlIdx}.vml") !== false) {
                $vmlIdx++;
            }
            $vmlZipPath = "xl/drawings/vmlDrawing{$vmlIdx}.vml";
            $newRelId = $this->nextRelId($relsDom, $relsXp);
            $relEl = $relsDom->createElementNS(self::NS_PKG_REL, 'Relationship');
            $relEl->setAttribute('Id', $newRelId);
            $relEl->setAttribute('Type', $vmlRelType);
            $relEl->setAttribute('Target', "../drawings/vmlDrawing{$vmlIdx}.vml");
            $relsDom->documentElement->appendChild($relEl);

            $mergedVml = $this->mergeVmlXml(null, $comments);
            $zip->addFromString($vmlZipPath, $mergedVml);

            // Chen <legacyDrawing r:id="..."/> vao DUNG VI TRI thu tu ECMA-376 trong <worksheet>
            $legacyEl = $sheetDom->createElementNS(self::NS_MAIN, 'legacyDrawing');
            $legacyEl->setAttributeNS(self::NS_REL, 'r:id', $newRelId);
            $this->insertWorksheetElementInOrder($sheetDom, $legacyEl, 'legacyDrawing');
        }

        $this->ensureContentTypeDefault($ctDom, 'vml', 'application/vnd.openxmlformats-officedocument.vmlDrawing');
        $zip->addFromString($sheetRelsPath, $relsDom->saveXML());

        return $vmlStrategy;
    }

    private function mergeCommentsXml(?string $existingXml, array $comments, string $authorName): DOMDocument
    {
        if ($existingXml !== null) {
            $dom = $this->loadXml($existingXml);
        } else {
            $dom = $this->loadXml(
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
                '<comments xmlns="' . self::NS_MAIN . '"><authors/><commentList/></comments>'
            );
        }

        $xp = new DOMXPath($dom);
        $xp->registerNamespace('s', self::NS_MAIN);

        $authorsEl = $xp->query('//s:authors')->item(0);
        $commentListEl = $xp->query('//s:commentList')->item(0);

        // Tim hoac them author
        $authorId = null;
        $idx = 0;
        foreach ($xp->query('s:author', $authorsEl) as $a) {
            if ($a->textContent === $authorName) {
                $authorId = $idx;
                break;
            }
            $idx++;
        }
        if ($authorId === null) {
            $aEl = $dom->createElementNS(self::NS_MAIN, 'author');
            $aEl->appendChild($dom->createTextNode($authorName));
            $authorsEl->appendChild($aEl);
            $authorId = $idx;
        }

        foreach ($comments as $c) {
            $ref = $c['ref'];
            // Xoa comment cu cua o nay neu da ton tai de tranh trung
            foreach (iterator_to_array($xp->query("s:comment[@ref='{$ref}']", $commentListEl)) as $old) {
                $commentListEl->removeChild($old);
            }

            $commentEl = $dom->createElementNS(self::NS_MAIN, 'comment');
            $commentEl->setAttribute('ref', $ref);
            $commentEl->setAttribute('authorId', (string) $authorId);

            $textEl = $dom->createElementNS(self::NS_MAIN, 'text');
            $rEl = $dom->createElementNS(self::NS_MAIN, 'r');
            $rPrEl = $dom->createElementNS(self::NS_MAIN, 'rPr');
            $szEl = $dom->createElementNS(self::NS_MAIN, 'sz');
            $szEl->setAttribute('val', '9');
            $rFontEl = $dom->createElementNS(self::NS_MAIN, 'rFont');
            $rFontEl->setAttribute('val', 'Tahoma');
            $rPrEl->appendChild($szEl);
            $rPrEl->appendChild($rFontEl);

            $tEl = $dom->createElementNS(self::NS_MAIN, 't');
            $tEl->setAttribute('xml:space', 'preserve');
            $tEl->appendChild($dom->createTextNode($c['text']));

            $rEl->appendChild($rPrEl);
            $rEl->appendChild($tEl);
            $textEl->appendChild($rEl);
            $commentEl->appendChild($textEl);
            $commentListEl->appendChild($commentEl);
        }

        return $dom;
    }

    /**
     * Hop nhat cac shape Note (comment) vao vmlDrawing hien co ma KHONG xoa Form Control.
     */
    private function mergeVmlXml(?string $existingVml, array $comments): string
    {
        $noteShapeType = '<v:shapetype id="_x0000_t202" coordsize="21600,21600" o:spt="202" path="m,l,21600r21600,l21600,xe">'
            . '<v:stroke joinstyle="miter"/>'
            . '<v:path gradientshapeok="t" o:connecttype="rect"/>'
            . '</v:shapetype>';

        if ($existingVml === null || trim($existingVml) === '') {
            $body = '<xml xmlns:v="urn:schemas-microsoft-com:vml"'
                . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
                . ' xmlns:x="urn:schemas-microsoft-com:office:excel">'
                . '<o:shapelayout v:ext="edit"><o:idmap v:ext="edit" data="1"/></o:shapelayout>'
                . $noteShapeType
                . '</xml>';
        } else {
            $body = $existingVml;
            if (!str_contains($body, 'id="_x0000_t202"')) {
                $body = preg_replace('/<\/xml>\s*$/i', $noteShapeType . '</xml>', $body, 1);
            }
        }

        // Tim max shape id hien co de tranh trung ID voi Form Control (Button, Checkbox...)
        $maxSpid = 1024;
        if (preg_match_all('/_x0000_s(\d+)/', $body, $matches)) {
            foreach ($matches[1] as $num) {
                $maxSpid = max($maxSpid, (int) $num);
            }
        }

        $shapesXml = '';
        foreach ($comments as $c) {
            if (!preg_match('/^([A-Z]+)(\d+)$/', $c['ref'], $m)) {
                continue;
            }
            $col0 = self::colLettersToIndex($m[1]) - 1; // 0-based cho VML x:Column
            $row0 = (int) $m[2] - 1;                    // 0-based cho VML x:Row

            // Bo qua neu VML da co Note cho dung (row0, col0)
            $notePattern = '/<x:ClientData[^>]*ObjectType="Note"[^>]*>.*?<x:Row>' . $row0 . '<\/x:Row>.*?<x:Column>' . $col0 . '<\/x:Column>/s';
            if (preg_match($notePattern, $body)) {
                continue;
            }

            $maxSpid++;
            $shapeId = "_x0000_s{$maxSpid}";
            $anchorColStart = $col0 + 1;
            $anchorColEnd = $col0 + 4;
            $anchorRowStart = max(0, $row0 - 1);
            $anchorRowEnd = $row0 + 4;

            $shapesXml .= '<v:shape id="' . $shapeId . '" type="#_x0000_t202"'
                . ' style="position:absolute;margin-left:59.25pt;margin-top:1.5pt;width:190pt;height:85pt;z-index:1;visibility:hidden"'
                . ' fillcolor="#ffffe1" o:insetmode="auto">'
                . '<v:fill color2="#ffffe1"/>'
                . '<v:shadow on="t" color="black" obscured="t"/>'
                . '<v:path o:connecttype="none"/>'
                . '<v:textbox style="mso-direction-alt:auto"><div style="text-align:left"></div></v:textbox>'
                . '<x:ClientData ObjectType="Note">'
                . '<x:MoveWithCells/>'
                . '<x:SizeWithCells/>'
                . "<x:Anchor>{$anchorColStart}, 15, {$anchorRowStart}, 10, {$anchorColEnd}, 31, {$anchorRowEnd}, 9</x:Anchor>"
                . '<x:AutoFill>False</x:AutoFill>'
                . "<x:Row>{$row0}</x:Row>"
                . "<x:Column>{$col0}</x:Column>"
                . '</x:ClientData>'
                . '</v:shape>';
        }

        return preg_replace('/<\/xml>\s*$/i', $shapesXml . '</xml>', $body, 1);
    }

    private function removeCalcChainCleanly(ZipArchive $zip, DOMDocument $ctDom): void
    {
        $zip->deleteName('xl/calcChain.xml');

        // Xoa Override trong [Content_Types].xml
        $ctXp = new DOMXPath($ctDom);
        $ctXp->registerNamespace('ct', self::NS_CT);
        foreach (iterator_to_array($ctXp->query("//ct:Override[@PartName='/xl/calcChain.xml']")) as $node) {
            $node->parentNode->removeChild($node);
        }

        // Xoa Relationship trong xl/_rels/workbook.xml.rels
        $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsStr !== false) {
            $relsDom = $this->loadXml($relsStr);
            $relsXp = new DOMXPath($relsDom);
            $relsXp->registerNamespace('pr', self::NS_PKG_REL);
            foreach (iterator_to_array($relsXp->query("//pr:Relationship[contains(@Target,'calcChain.xml')]")) as $node) {
                $node->parentNode->removeChild($node);
            }
            $zip->addFromString('xl/_rels/workbook.xml.rels', $relsDom->saveXML());
        }
    }

    /**
     * Phuong an du phong / tuy chon: them sheet phu "Lich su dieu chinh" ma KHONG lam hong sheet goc.
     */
    private function appendAuditSheet(ZipArchive $zip, DOMDocument $ctDom, array $patches): void
    {
        $wbDom = $this->loadXml($zip->getFromName('xl/workbook.xml'));
        $wbXp = new DOMXPath($wbDom);
        $wbXp->registerNamespace('s', self::NS_MAIN);
        $wbXp->registerNamespace('r', self::NS_REL);

        $relsDom = $this->loadXml($zip->getFromName('xl/_rels/workbook.xml.rels'));
        $relsXp = new DOMXPath($relsDom);
        $relsXp->registerNamespace('pr', self::NS_PKG_REL);

        // Tim so sheet tiep theo
        $sheetFileIdx = 1;
        while ($zip->locateName("xl/worksheets/sheet{$sheetFileIdx}.xml") !== false) {
            $sheetFileIdx++;
        }
        $maxSheetId = 0;
        foreach ($wbXp->query('//s:sheets/s:sheet') as $sh) {
            /** @var DOMElement $sh */
            $maxSheetId = max($maxSheetId, (int) $sh->getAttribute('sheetId'));
        }
        $newSheetId = $maxSheetId + 1;
        $newRId = $this->nextRelId($relsDom, $relsXp);
        $newSheetZipPath = "xl/worksheets/sheet{$sheetFileIdx}.xml";

        // Xay dung XML cho sheet "Lich su dieu chinh" dung inlineStr (khong can dong sharedStrings)
        $headers = ['STT', 'Ô Excel', 'Nhân viên', 'Nhà hàng', 'Ngày', 'Ca gốc', 'Ca mới', 'Loại thay đổi', 'Người duyệt', 'Thời gian', 'Lý do'];
        $rowsXml = $this->buildInlineRowXml(1, $headers);
        $rowNum = 2;
        foreach ($patches as $i => $p) {
            $rowsXml .= $this->buildInlineRowXml($rowNum, [
                (string) ($i + 1),
                (string) ($p['cell'] ?? ''),
                (string) ($p['employee'] ?? ''),
                (string) ($p['restaurant'] ?? ''),
                (string) ($p['work_date'] ?? ''),
                (string) ($p['old_value'] ?? ''),
                (string) ($p['new_value'] ?? ''),
                (string) ($p['highlight'] ?? ''),
                (string) ($p['approver'] ?? ''),
                (string) ($p['approved_at'] ?? ''),
                (string) ($p['reason'] ?? ($p['comment'] ?? '')),
            ]);
            $rowNum++;
        }

        $auditSheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="' . self::NS_MAIN . '">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';

        $zip->addFromString($newSheetZipPath, $auditSheetXml);

        // Dang ky trong workbook.xml
        $sheetsEl = $wbXp->query('//s:sheets')->item(0);
        $newSheetEl = $wbDom->createElementNS(self::NS_MAIN, 'sheet');
        $newSheetEl->setAttribute('name', 'Lịch sử điều chỉnh');
        $newSheetEl->setAttribute('sheetId', (string) $newSheetId);
        $newSheetEl->setAttributeNS(self::NS_REL, 'r:id', $newRId);
        $sheetsEl->appendChild($newSheetEl);
        $zip->addFromString('xl/workbook.xml', $wbDom->saveXML());

        // Dang ky trong workbook.xml.rels
        $relEl = $relsDom->createElementNS(self::NS_PKG_REL, 'Relationship');
        $relEl->setAttribute('Id', $newRId);
        $relEl->setAttribute('Type', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet');
        $relEl->setAttribute('Target', "worksheets/sheet{$sheetFileIdx}.xml");
        $relsDom->documentElement->appendChild($relEl);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $relsDom->saveXML());

        // Dang ky trong [Content_Types].xml
        $this->ensureContentTypeOverride(
            $ctDom,
            '/' . $newSheetZipPath,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml'
        );
    }

    private function buildInlineRowXml(int $rowNum, array $values): string
    {
        $cells = '';
        foreach ($values as $idx => $val) {
            $col = self::indexToColLetters($idx + 1);
            $escaped = htmlspecialchars($val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $cells .= "<c r=\"{$col}{$rowNum}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
        }
        return "<row r=\"{$rowNum}\">{$cells}</row>";
    }

    private function insertWorksheetElementInOrder(DOMDocument $sheetDom, DOMElement $newEl, string $localName): void
    {
        $root = $sheetDom->documentElement;
        $targetPos = array_search($localName, self::WORKSHEET_ELEMENT_ORDER, true);
        if ($targetPos === false) {
            $root->appendChild($newEl);
            return;
        }

        foreach ($root->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            $childPos = array_search($child->localName, self::WORKSHEET_ELEMENT_ORDER, true);
            if ($childPos !== false && $childPos > $targetPos) {
                $root->insertBefore($newEl, $child);
                return;
            }
        }
        $root->appendChild($newEl);
    }

    private function ensureContentTypeOverride(DOMDocument $ctDom, string $partName, string $contentType): void
    {
        $xp = new DOMXPath($ctDom);
        $xp->registerNamespace('ct', self::NS_CT);
        if ($xp->query("//ct:Override[@PartName='{$partName}']")->length > 0) {
            return;
        }
        $el = $ctDom->createElementNS(self::NS_CT, 'Override');
        $el->setAttribute('PartName', $partName);
        $el->setAttribute('ContentType', $contentType);
        $ctDom->documentElement->appendChild($el);
    }

    private function ensureContentTypeDefault(DOMDocument $ctDom, string $ext, string $contentType): void
    {
        $xp = new DOMXPath($ctDom);
        $xp->registerNamespace('ct', self::NS_CT);
        if ($xp->query("//ct:Default[@Extension='{$ext}']")->length > 0) {
            return;
        }
        $el = $ctDom->createElementNS(self::NS_CT, 'Default');
        $el->setAttribute('Extension', $ext);
        $el->setAttribute('ContentType', $contentType);
        $ctDom->documentElement->appendChild($el);
    }

    private function nextRelId(DOMDocument $relsDom, DOMXPath $relsXp): string
    {
        $max = 0;
        foreach ($relsXp->query('//pr:Relationship') as $rel) {
            /** @var DOMElement $rel */
            if (preg_match('/^rId(\d+)$/', $rel->getAttribute('Id'), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return 'rId' . ($max + 1);
    }

    private function resolveRelativeZipPath(string $baseDir, string $relativeTarget): string
    {
        if (str_starts_with($relativeTarget, '/')) {
            return ltrim($relativeTarget, '/');
        }
        $parts = explode('/', trim($baseDir, '/') . '/' . $relativeTarget);
        $stack = [];
        foreach ($parts as $p) {
            if ($p === '' || $p === '.') {
                continue;
            }
            if ($p === '..') {
                array_pop($stack);
            } else {
                $stack[] = $p;
            }
        }
        return implode('/', $stack);
    }

    public static function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index;
    }

    public static function indexToColLetters(int $index): string
    {
        $letters = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letters = chr(ord('A') + $mod) . $letters;
            $index = intdiv($index - 1, 26);
        }
        return $letters;
    }
}
