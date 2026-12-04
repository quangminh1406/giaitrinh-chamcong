<?php

namespace App\Modules\Export\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Direct OOXML Patcher cho file Excel (.xlsx) su dung ZipArchive + DOMDocument.
 *
 * Nguyen tac bat bien:
 * - KHONG dung PhpSpreadsheet de ghi lai toan bo workbook (tranh mat Form Control, Power Query, customXml, VML).
 * - Copy byte-for-byte file .xlsx goc, chi va dung cac thanh phan XML can thiet:
 *   1. Gia tri o (sharedStrings.xml hoac inlineStr).
 *   2. To mau o da sua (nhan ban <xf> goc + <fill> moi trong xl/styles.xml).
 *   3. Ghi chu o (xl/commentsN.xml + hop nhat an toan vao vmlDrawing hien co bao toan Form Control).
 *   4. Che do du phong: tat comment va/hoac them sheet phu "Lich su dieu chinh".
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
            throw new RuntimeException("Không tìm thấy file Excel gốc tại: {$sourcePath}");
        }

        $outDir = dirname($outputPath);
        if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
            throw new RuntimeException("Không thể tạo thư mục xuất file: {$outDir}");
        }

        if (!copy($sourcePath, $outputPath)) {
            throw new RuntimeException("Không thể sao chép file gốc sang đường dẫn xuất.");
        }

        $enableComments = (bool) ($options['enable_comments'] ?? true);
        $addAuditSheet = (bool) ($options['add_audit_sheet'] ?? false);
        $authorName = (string) ($options['author'] ?? 'HR - Hệ thống Giải trình Ca');
        $requestedSheetName = $options['sheet_name'] ?? null;

        $zip = new ZipArchive();
        if ($zip->open($outputPath) !== true) {
            throw new RuntimeException("Không thể mở gói XLSX để vá XML.");
        }

        try {
            $sheets = $this->listSheets($zip);
            $targetSheet = $this->resolveTargetSheet($sheets, $requestedSheetName);
            $sheetPath = $targetSheet['path'];

            $sheetXmlStr = $zip->getFromName($sheetPath);
            $stylesXmlStr = $zip->getFromName('xl/styles.xml');
            $contentTypesStr = $zip->getFromName('[Content_Types].xml');

            if ($sheetXmlStr === false || $stylesXmlStr === false || $contentTypesStr === false) {
                throw new RuntimeException('File Excel gốc thiếu thành phần OOXML bắt buộc (sheet / styles / Content_Types).');
            }

            $sheetDom = $this->loadXml($sheetXmlStr);
            $stylesDom = $this->loadXml($stylesXmlStr);
            $ctDom = $this->loadXml($contentTypesStr);

            $hasSharedStrings = $zip->locateName('xl/sharedStrings.xml') !== false;
            $ssDom = $hasSharedStrings ? $this->loadXml((string) $zip->getFromName('xl/sharedStrings.xml')) : null;

            $fillIds = $this->ensureHighlightFills($stylesDom);
            $clonedXfCache = [];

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

                $formulaNodes = $sheetXp->query('s:f', $cellNode);
                if ($formulaNodes && $formulaNodes->length > 0) {
                    foreach (iterator_to_array($formulaNodes) as $fn) {
                        $cellNode->removeChild($fn);
                    }
                    $removedFormulaCells[] = $cellRef;
                }

                // O cho duyet (pending) giu nguyen ca goc, chi to mau + comment
                if ($highlight !== self::HIGHLIGHT_PENDING) {
                    $this->setCellStringValue($sheetDom, $sheetXp, $cellNode, $newValue, $ssDom);
                }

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

            $vmlStrategy = 'disabled';
            if ($enableComments && count($commentsToAdd) > 0) {
                $vmlStrategy = $this->applyCommentsAndVml($zip, $sheetDom, $ctDom, $sheetPath, $commentsToAdd, $authorName);
            }

            if (count($removedFormulaCells) > 0 && $zip->locateName('xl/calcChain.xml') !== false) {
                $this->removeCalcChainCleanly($zip, $ctDom);
            }

            if ($addAuditSheet) {
                $this->appendAuditSheet($zip, $ctDom, $patches);
            }

            $zip->addFromString($sheetPath, (string) $sheetDom->saveXML());
            $zip->addFromString('xl/styles.xml', (string) $stylesDom->saveXML());
            $zip->addFromString('[Content_Types].xml', (string) $ctDom->saveXML());
            if ($ssDom !== null) {
                $zip->addFromString('xl/sharedStrings.xml', (string) $ssDom->saveXML());
            }
        } finally {
            $zip->close();
        }

        // Tu kiem chung XML sau khi dong goi ZIP de dam bao Excel mo khong loi
        $this->verifyWellFormedZip($outputPath);

        return [
            'sheet_name' => $targetSheet['name'],
            'sheet_path' => $sheetPath,
            'patched_cells' => $patchedCount,
            'comments_added' => count($commentsToAdd),
            'vml_strategy' => $vmlStrategy,
            'audit_sheet_added' => $addAuditSheet,
        ];
    }

    public function verifyWellFormedZip(string $xlsxPath): void
    {
        $zip = new ZipArchive();
        if ($zip->open($xlsxPath) !== true) {
            throw new RuntimeException('Kiểm chứng sau xuất thất bại: không mở lại được file ZIP.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('/\.(xml|rels|vml)$/i', $name)) {
                    $content = $zip->getFromIndex($i);
                    $dom = new DOMDocument();
                    libxml_use_internal_errors(true);
                    libxml_clear_errors();
                    if ($content === false || !$dom->loadXML($content)) {
                        throw new RuntimeException("Kiểm chứng sau xuất thất bại: XML không hợp lệ tại {$name}.");
                    }
                }
            }
        } finally {
            $zip->close();
        }
    }

    public static function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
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

    private function loadXml(string $xml): DOMDocument
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        if (@$dom->loadXML($xml) === false) {
            throw new RuntimeException('Lỗi phân tích cấu trúc XML trong gói XLSX.');
        }

        return $dom;
    }

    private function listSheets(ZipArchive $zip): array
    {
        $wbXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wbXml === false || $relsXml === false) {
            throw new RuntimeException('Không đọc được xl/workbook.xml hoặc workbook.xml.rels.');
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
            $target = ltrim((string) ($relMap[$rId] ?? ''), '/');
            if (!str_starts_with($target, 'xl/')) {
                $target = 'xl/' . $target;
            }
            $sheets[] = [
                'name' => $sheetEl->getAttribute('name'),
                'sheetId' => (int) $sheetEl->getAttribute('sheetId'),
                'rId' => $rId,
                'path' => $target,
            ];
        }

        return $sheets;
    }

    private function resolveTargetSheet(array $sheets, ?string $preferredName): array
    {
        if (empty($sheets)) {
            throw new RuntimeException('Workbook không có sheet nào.');
        }
        if ($preferredName !== null && $preferredName !== '') {
            foreach ($sheets as $s) {
                if (mb_strtolower($s['name']) === mb_strtolower($preferredName)) {
                    return $s;
                }
            }
        }
        foreach ($sheets as $s) {
            if (in_array(mb_strtolower($s['name']), ['vân tay', 'van tay'], true)) {
                return $s;
            }
        }

        return $sheets[0];
    }

    private function findOrCreateCell(DOMDocument $sheetDom, DOMXPath $xp, string $cellRef): DOMElement
    {
        $existing = $xp->query("//s:sheetData/s:row/s:c[@r='{$cellRef}']")->item(0);
        if ($existing instanceof DOMElement) {
            return $existing;
        }

        if (!preg_match('/^([A-Z]+)(\d+)$/', $cellRef, $m)) {
            throw new InvalidArgumentException("Tọa độ ô không hợp lệ: {$cellRef}");
        }
        $targetColIdx = self::colLettersToIndex($m[1]);
        $targetRowNum = (int) $m[2];

        $sheetData = $xp->query('//s:sheetData')->item(0);
        if (!$sheetData instanceof DOMElement) {
            throw new RuntimeException('Không tìm thấy sheetData trong worksheet.');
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
            if (self::colLettersToIndex((string) $colStr) > $targetColIdx) {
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

    private function setCellStringValue(DOMDocument $sheetDom, DOMXPath $sheetXp, DOMElement $cellNode, string $value, ?DOMDocument $ssDom): void
    {
        foreach (['s:v', 's:is'] as $tag) {
            foreach (iterator_to_array($sheetXp->query($tag, $cellNode)) as $child) {
                $cellNode->removeChild($child);
            }
        }

        if ($ssDom !== null) {
            $ssIndex = $this->findOrAddSharedString($ssDom, $value);
            $cellNode->setAttribute('t', 's');
            $cellNode->appendChild($sheetDom->createElementNS(self::NS_MAIN, 'v', (string) $ssIndex));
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
            throw new RuntimeException('Cấu trúc sharedStrings.xml không hợp lệ.');
        }

        $items = $xp->query('s:si', $sst);
        $idx = 0;
        foreach ($items as $si) {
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
            throw new RuntimeException('Không tìm thấy <fills> trong xl/styles.xml.');
        }

        $nextIndex = $xp->query('s:fill', $fillsEl)->length;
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
            throw new RuntimeException('Không tìm thấy <cellXfs> trong xl/styles.xml.');
        }

        $xfs = $xp->query('s:xf', $cellXfs);
        $baseXf = ($origStyleIndex >= 0 && $origStyleIndex < $xfs->length) ? $xfs->item($origStyleIndex) : $xfs->item(0);

        /** @var DOMElement $cloned */
        $cloned = $baseXf !== null ? $baseXf->cloneNode(true) : $stylesDom->createElementNS(self::NS_MAIN, 'xf');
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

        $relsXmlStr = $zip->getFromName($sheetRelsPath);
        $relsDom = $relsXmlStr !== false
            ? $this->loadXml($relsXmlStr)
            : $this->loadXml('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="' . self::NS_PKG_REL . '"/>');

        $relsXp = new DOMXPath($relsDom);
        $relsXp->registerNamespace('pr', self::NS_PKG_REL);

        $sheetXp = new DOMXPath($sheetDom);
        $sheetXp->registerNamespace('s', self::NS_MAIN);
        $sheetXp->registerNamespace('r', self::NS_REL);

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
            $newRelId = $this->nextRelId($relsXp);
            $relEl = $relsDom->createElementNS(self::NS_PKG_REL, 'Relationship');
            $relEl->setAttribute('Id', $newRelId);
            $relEl->setAttribute('Type', $commentsRelType);
            $relEl->setAttribute('Target', "../comments{$commentIdx}.xml");
            $relsDom->documentElement->appendChild($relEl);
        }

        $existingCommentsXml = $zip->getFromName($commentsZipPath);
        $commentsDom = $this->mergeCommentsXml($existingCommentsXml ?: null, $comments, $authorName);
        $zip->addFromString($commentsZipPath, (string) $commentsDom->saveXML());
        $this->ensureContentTypeOverride(
            $ctDom,
            '/' . ltrim($commentsZipPath, '/'),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.comments+xml'
        );

        $vmlRelType = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/vmlDrawing';
        $legacyNode = $sheetXp->query('//s:legacyDrawing')->item(0);
        $vmlStrategy = 'created_new_vml';

        if ($legacyNode instanceof DOMElement) {
            $legacyRId = $legacyNode->getAttributeNS(self::NS_REL, 'id');
            $vmlRel = $relsXp->query("//pr:Relationship[@Id='{$legacyRId}']")->item(0);
            if (!$vmlRel instanceof DOMElement) {
                throw new RuntimeException("legacyDrawing rId={$legacyRId} không khớp với sheet rels.");
            }
            $vmlZipPath = $this->resolveRelativeZipPath($sheetDir, $vmlRel->getAttribute('Target'));
            $existingVmlStr = $zip->getFromName($vmlZipPath);
            $zip->addFromString($vmlZipPath, $this->mergeVmlXml($existingVmlStr ?: null, $comments));
            $vmlStrategy = 'merged_existing_vml_preserving_controls';
        } else {
            $vmlIdx = 1;
            while ($zip->locateName("xl/drawings/vmlDrawing{$vmlIdx}.vml") !== false) {
                $vmlIdx++;
            }
            $vmlZipPath = "xl/drawings/vmlDrawing{$vmlIdx}.vml";
            $newRelId = $this->nextRelId($relsXp);
            $relEl = $relsDom->createElementNS(self::NS_PKG_REL, 'Relationship');
            $relEl->setAttribute('Id', $newRelId);
            $relEl->setAttribute('Type', $vmlRelType);
            $relEl->setAttribute('Target', "../drawings/vmlDrawing{$vmlIdx}.vml");
            $relsDom->documentElement->appendChild($relEl);

            $zip->addFromString($vmlZipPath, $this->mergeVmlXml(null, $comments));

            $legacyEl = $sheetDom->createElementNS(self::NS_MAIN, 'legacyDrawing');
            $legacyEl->setAttributeNS(self::NS_REL, 'r:id', $newRelId);
            $this->insertWorksheetElementInOrder($sheetDom, $legacyEl, 'legacyDrawing');
        }

        $this->ensureContentTypeDefault($ctDom, 'vml', 'application/vnd.openxmlformats-officedocument.vmlDrawing');
        $zip->addFromString($sheetRelsPath, (string) $relsDom->saveXML());

        return $vmlStrategy;
    }

    private function mergeCommentsXml(?string $existingXml, array $comments, string $authorName): DOMDocument
    {
        $dom = $existingXml !== null
            ? $this->loadXml($existingXml)
            : $this->loadXml('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><comments xmlns="' . self::NS_MAIN . '"><authors/><commentList/></comments>');

        $xp = new DOMXPath($dom);
        $xp->registerNamespace('s', self::NS_MAIN);
        $authorsEl = $xp->query('//s:authors')->item(0);
        $commentListEl = $xp->query('//s:commentList')->item(0);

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
                $body = (string) preg_replace('/<\/xml>\s*$/i', $noteShapeType . '</xml>', $body, 1);
            }
        }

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
            $col0 = self::colLettersToIndex($m[1]) - 1;
            $row0 = (int) $m[2] - 1;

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
                . ' style="position:absolute;margin-left:59.25pt;margin-top:1.5pt;width:200pt;height:90pt;z-index:1;visibility:hidden"'
                . ' fillcolor="#ffffe1" o:insetmode="auto">'
                . '<v:fill color2="#ffffe1"/>'
                . '<v:shadow on="t" color="black" obscured="t"/>'
                . '<v:path o:connecttype="none"/>'
                . '<v:textbox style="mso-direction-alt:auto"><div style="text-align:left"></div></v:textbox>'
                . '<x:ClientData ObjectType="Note">'
                . '<x:MoveWithCells/><x:SizeWithCells/>'
                . "<x:Anchor>{$anchorColStart}, 15, {$anchorRowStart}, 10, {$anchorColEnd}, 31, {$anchorRowEnd}, 9</x:Anchor>"
                . '<x:AutoFill>False</x:AutoFill>'
                . "<x:Row>{$row0}</x:Row>"
                . "<x:Column>{$col0}</x:Column>"
                . '</x:ClientData></v:shape>';
        }

        return (string) preg_replace('/<\/xml>\s*$/i', $shapesXml . '</xml>', $body, 1);
    }

    private function removeCalcChainCleanly(ZipArchive $zip, DOMDocument $ctDom): void
    {
        $zip->deleteName('xl/calcChain.xml');

        $ctXp = new DOMXPath($ctDom);
        $ctXp->registerNamespace('ct', self::NS_CT);
        foreach (iterator_to_array($ctXp->query("//ct:Override[@PartName='/xl/calcChain.xml']")) as $node) {
            $node->parentNode->removeChild($node);
        }

        $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsStr !== false) {
            $relsDom = $this->loadXml($relsStr);
            $relsXp = new DOMXPath($relsDom);
            $relsXp->registerNamespace('pr', self::NS_PKG_REL);
            foreach (iterator_to_array($relsXp->query("//pr:Relationship[contains(@Target,'calcChain.xml')]")) as $node) {
                $node->parentNode->removeChild($node);
            }
            $zip->addFromString('xl/_rels/workbook.xml.rels', (string) $relsDom->saveXML());
        }
    }

    private function appendAuditSheet(ZipArchive $zip, DOMDocument $ctDom, array $patches): void
    {
        $wbDom = $this->loadXml((string) $zip->getFromName('xl/workbook.xml'));
        $wbXp = new DOMXPath($wbDom);
        $wbXp->registerNamespace('s', self::NS_MAIN);
        $wbXp->registerNamespace('r', self::NS_REL);

        $relsDom = $this->loadXml((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));
        $relsXp = new DOMXPath($relsDom);
        $relsXp->registerNamespace('pr', self::NS_PKG_REL);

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
        $newRId = $this->nextRelId($relsXp);
        $newSheetZipPath = "xl/worksheets/sheet{$sheetFileIdx}.xml";

        $headers = ['STT', 'Ô Excel', 'Nhân viên', 'Nhà hàng', 'Ngày', 'Ca gốc', 'Ca hiện hành', 'Loại thay đổi', 'Người duyệt/Sửa', 'Thời gian', 'Lý do'];
        $rowsXml = $this->buildInlineRowXml(1, $headers);
        $rowNum = 2;
        foreach ($patches as $i => $p) {
            $typeLabel = match ($p['highlight'] ?? '') {
                self::HIGHLIGHT_APPROVED => 'Đã duyệt giải trình',
                self::HIGHLIGHT_DIRECT_EDIT => 'HR sửa trực tiếp',
                self::HIGHLIGHT_PENDING => 'Đang chờ duyệt (giữ ca gốc)',
                default => (string) ($p['highlight'] ?? ''),
            };
            $rowsXml .= $this->buildInlineRowXml($rowNum, [
                (string) ($i + 1),
                (string) ($p['cell'] ?? ''),
                (string) ($p['employee'] ?? ''),
                (string) ($p['restaurant'] ?? ''),
                (string) ($p['work_date'] ?? ''),
                (string) ($p['old_value'] ?? ''),
                (string) ($p['new_value'] ?? ''),
                $typeLabel,
                (string) ($p['approver'] ?? ''),
                (string) ($p['approved_at'] ?? ''),
                (string) ($p['reason'] ?? ''),
            ]);
            $rowNum++;
        }

        $auditSheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="' . self::NS_MAIN . '">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';

        $zip->addFromString($newSheetZipPath, $auditSheetXml);

        $sheetsEl = $wbXp->query('//s:sheets')->item(0);
        $newSheetEl = $wbDom->createElementNS(self::NS_MAIN, 'sheet');
        $newSheetEl->setAttribute('name', 'Lịch sử điều chỉnh');
        $newSheetEl->setAttribute('sheetId', (string) $newSheetId);
        $newSheetEl->setAttributeNS(self::NS_REL, 'r:id', $newRId);
        $sheetsEl->appendChild($newSheetEl);
        $zip->addFromString('xl/workbook.xml', (string) $wbDom->saveXML());

        $relEl = $relsDom->createElementNS(self::NS_PKG_REL, 'Relationship');
        $relEl->setAttribute('Id', $newRId);
        $relEl->setAttribute('Type', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet');
        $relEl->setAttribute('Target', "worksheets/sheet{$sheetFileIdx}.xml");
        $relsDom->documentElement->appendChild($relEl);
        $zip->addFromString('xl/_rels/workbook.xml.rels', (string) $relsDom->saveXML());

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

    private function nextRelId(DOMXPath $relsXp): string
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
}
