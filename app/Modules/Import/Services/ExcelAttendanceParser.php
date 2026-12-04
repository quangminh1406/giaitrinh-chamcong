<?php

namespace App\Modules\Import\Services;

use App\Models\Employee;
use App\Models\Restaurant;
use App\Models\ShiftCode;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class ExcelAttendanceParser
{
    private const EXCEL_ERROR_PREFIXES = ['#N/A', '#REF!', '#VALUE!', '#NAME?', '#DIV/0!', '#NUM!', '#NULL!'];

    /**
     * Phan tich file Excel bang PhpSpreadsheet (read-only + chunked) de xem truoc va kiem tra loi.
     *
     * @return array{
     *   sheet_name: string,
     *   header_row: int,
     *   col_map: array<string, int>,
     *   day_columns: array<int, int>,
     *   row_count: int,
     *   cell_count: int,
     *   restaurants_found: array<int, string>,
     *   new_restaurants: array<int, string>,
     *   new_shift_codes: array<int, string>,
     *   shift_codes_found: array<int, string>,
     *   days_with_data: array<int, int>,
     *   suggested_date_from: ?string,
     *   suggested_date_to: ?string,
     *   warnings: array<int, array<string, mixed>>,
     *   errors: array<int, array<string, mixed>>,
     *   sample_rows: array<int, array<string, mixed>>,
     *   att_codes: array<int, string>
     * }
     */
    public function analyze(string $absolutePath, string $originalFileName): array
    {
        $meta = $this->detectStructure($absolutePath);

        $existingRestaurants = Restaurant::query()->pluck('code')->map(fn ($c) => mb_strtoupper(trim((string) $c)))->all();
        $existingShiftCodes = ShiftCode::query()->pluck('code')->map(fn ($c) => trim((string) $c))->all();
        $existingEmployees = Employee::query()->pluck('full_name', 'att_code')->all();

        $restaurantsFound = [];
        $newRestaurants = [];
        $shiftCodesFound = [];
        $newShiftCodes = [];
        $daysWithData = [];
        $attCodeRestaurantMap = [];
        $attCodes = [];
        $warnings = [];
        $errors = [];
        $sampleRows = [];
        $validRowCount = 0;
        $filledCellCount = 0;

        $this->iterateDataRows($absolutePath, $meta, function (array $row) use (
            &$restaurantsFound,
            &$newRestaurants,
            &$shiftCodesFound,
            &$newShiftCodes,
            &$daysWithData,
            &$attCodeRestaurantMap,
            &$attCodes,
            &$warnings,
            &$errors,
            &$sampleRows,
            &$validRowCount,
            &$filledCellCount,
            $existingRestaurants,
            $existingShiftCodes,
            $existingEmployees
        ) {
            if ($row['error'] !== null) {
                $errors[] = [
                    'row' => $row['row_num'],
                    'type' => 'skipped_row',
                    'message' => $row['error'],
                ];

                return;
            }

            $validRowCount++;
            $attCode = $row['att_code'];
            $restCode = $row['restaurant_code'];
            $fullName = $row['full_name'];

            $attCodes[$attCode] = true;
            $restaurantsFound[$restCode] = true;

            if (!in_array(mb_strtoupper($restCode), $existingRestaurants, true)) {
                $newRestaurants[$restCode] = true;
            }

            if (isset($attCodeRestaurantMap[$attCode]) && $attCodeRestaurantMap[$attCode] !== $restCode) {
                $warnings[] = [
                    'row' => $row['row_num'],
                    'type' => 'duplicate_employee_different_restaurant',
                    'message' => "Mã chấm công {$attCode} ({$fullName}) xuất hiện ở cả {$attCodeRestaurantMap[$attCode]} và {$restCode} trong cùng file.",
                ];
            }
            $attCodeRestaurantMap[$attCode] = $restCode;

            if (isset($existingEmployees[$attCode]) && $existingEmployees[$attCode] !== $fullName) {
                $warnings[] = [
                    'row' => $row['row_num'],
                    'type' => 'employee_renamed',
                    'message' => "Mã chấm công {$attCode} đổi tên từ \"{$existingEmployees[$attCode]}\" sang \"{$fullName}\" (sẽ cập nhật và ghi nhật ký).",
                ];
            }

            foreach ($row['shifts'] as $day => $shiftInfo) {
                $code = $shiftInfo['code'];
                $filledCellCount++;
                $daysWithData[$day] = true;
                $shiftCodesFound[$code] = true;
                if (!in_array($code, $existingShiftCodes, true)) {
                    $newShiftCodes[$code] = true;
                }
            }

            if (count($sampleRows) < 12) {
                $sampleRows[] = [
                    'row_num' => $row['row_num'],
                    'att_code' => $attCode,
                    'emp_code' => $row['emp_code'],
                    'full_name' => $fullName,
                    'restaurant_code' => $restCode,
                    'shift_count' => count($row['shifts']),
                ];
            }
        });

        $daysList = array_keys($daysWithData);
        sort($daysList);

        [$suggestedFrom, $suggestedTo] = $this->suggestDateRange($originalFileName, $daysList);

        return [
            'sheet_name' => $meta['sheet_name'],
            'header_row' => $meta['header_row'],
            'col_map' => $meta['col_map'],
            'day_columns' => $meta['day_columns'],
            'row_count' => $validRowCount,
            'cell_count' => $filledCellCount,
            'restaurants_found' => array_values(array_keys($restaurantsFound)),
            'new_restaurants' => array_values(array_keys($newRestaurants)),
            'new_shift_codes' => array_values(array_keys($newShiftCodes)),
            'shift_codes_found' => array_values(array_keys($shiftCodesFound)),
            'days_with_data' => $daysList,
            'suggested_date_from' => $suggestedFrom,
            'suggested_date_to' => $suggestedTo,
            'warnings' => $warnings,
            'errors' => $errors,
            'sample_rows' => $sampleRows,
            'att_codes' => array_values(array_keys($attCodes)),
        ];
    }

    /**
     * Nhan dien sheet muc tieu, dong header dong va anh xa cot ngay 1..31.
     */
    public function detectStructure(string $absolutePath): array
    {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $sheetNames = $reader->listWorksheetNames($absolutePath);

        if (empty($sheetNames)) {
            throw new RuntimeException('File Excel không có sheet nào.');
        }

        $targetSheet = $sheetNames[0];
        foreach ($sheetNames as $name) {
            $normalized = mb_strtolower(trim($name));
            if ($normalized === 'vân tay' || $normalized === 'van tay') {
                $targetSheet = $name;
                break;
            }
        }

        $filter = new ExcelChunkReadFilter();
        $filter->setRows(1, 12);
        $reader->setLoadSheetsOnly([$targetSheet]);
        $reader->setReadFilter($filter);

        $spreadsheet = $reader->load($absolutePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestColIdx = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $headerRow = null;
        $colMap = [];
        $dayColumns = [];

        for ($r = 1; $r <= 12; $r++) {
            $rowVals = [];
            for ($c = 1; $c <= $highestColIdx; $c++) {
                $cellRef = Coordinate::stringFromColumnIndex($c) . $r;
                $raw = $sheet->getCell($cellRef)->getValue();
                $val = trim((string) ($raw ?? ''));
                if ($val !== '') {
                    $rowVals[$c] = $val;
                }
            }

            $joined = mb_strtolower(implode(' | ', $rowVals));
            $hasAtt = str_contains($joined, 'mã chấm công') || str_contains($joined, 'ma cham cong');
            $hasRest = str_contains($joined, 'nhà hàng') || str_contains($joined, 'nha hang');

            if ($hasAtt && $hasRest) {
                $headerRow = $r;
                foreach ($rowVals as $c => $label) {
                    $tl = mb_strtolower($label);
                    if (str_contains($tl, 'mã chấm công') || str_contains($tl, 'ma cham cong')) {
                        $colMap['att_code'] = $c;
                    } elseif (str_contains($tl, 'mã nhân viên') || str_contains($tl, 'ma nhan vien')) {
                        $colMap['emp_code'] = $c;
                    } elseif (str_contains($tl, 'họ tên') || str_contains($tl, 'ho ten') || str_contains($tl, 'họ và tên')) {
                        $colMap['full_name'] = $c;
                    } elseif (str_contains($tl, 'nhà hàng') || str_contains($tl, 'nha hang')) {
                        $colMap['restaurant'] = $c;
                    } elseif (preg_match('/^\d{1,2}$/', $label)) {
                        $day = (int) $label;
                        if ($day >= 1 && $day <= 31) {
                            $dayColumns[$day] = $c;
                        }
                    }
                }
                break;
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if ($headerRow === null || empty($dayColumns)) {
            throw new RuntimeException('Không nhận diện được dòng tiêu đề hợp lệ (cần các cột "Mã chấm công", "Họ tên", "Nhà hàng" và các cột ngày 1–31).');
        }

        return [
            'sheet_name' => $targetSheet,
            'header_row' => $headerRow,
            'col_map' => $colMap,
            'day_columns' => $dayColumns,
        ];
    }

    /**
     * Duyet tung dong du lieu theo chunk 250 dong de tiet kiem RAM tren XAMPP Windows.
     */
    public function iterateDataRows(string $absolutePath, array $meta, callable $callback, int $chunkSize = 250): void
    {
        $readerInfo = IOFactory::createReader('Xlsx');
        $readerInfo->setReadDataOnly(true);
        $infoList = $readerInfo->listWorksheetInfo($absolutePath);

        $totalRows = 0;
        foreach ($infoList as $info) {
            if ($info['worksheetName'] === $meta['sheet_name']) {
                $totalRows = (int) $info['totalRows'];
                break;
            }
        }

        if ($totalRows <= $meta['header_row']) {
            return;
        }

        $attCol = $meta['col_map']['att_code'] ?? 1;
        $empCol = $meta['col_map']['emp_code'] ?? 2;
        $nameCol = $meta['col_map']['full_name'] ?? 3;
        $restCol = $meta['col_map']['restaurant'] ?? 4;
        $dayCols = $meta['day_columns'];

        for ($start = $meta['header_row'] + 1; $start <= $totalRows; $start += $chunkSize) {
            $end = min($start + $chunkSize - 1, $totalRows);

            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly([$meta['sheet_name']]);

            $filter = new ExcelChunkReadFilter();
            $filter->setRows($start, $chunkSize);
            $reader->setReadFilter($filter);

            $spreadsheet = $reader->load($absolutePath);
            $sheet = $spreadsheet->getActiveSheet();

            for ($r = $start; $r <= $end; $r++) {
                $attVal = $this->readScalar($sheet, $attCol, $r);
                $empVal = $empCol ? $this->readScalar($sheet, $empCol, $r) : '';
                $nameVal = $this->readScalar($sheet, $nameCol, $r);
                $restVal = $this->readScalar($sheet, $restCol, $r);

                // Bo qua dong hoan toan trong
                if ($attVal === '' && $empVal === '' && $nameVal === '' && $restVal === '') {
                    continue;
                }

                // Loc dong loi Excel (#N/A, #REF!, ...) hoac dong cong thuc rac thieu ten/nha hang
                if (
                    $this->isExcelError($attVal)
                    || $this->isExcelError($empVal)
                    || $this->isExcelError($nameVal)
                    || $this->isExcelError($restVal)
                ) {
                    $callback([
                        'row_num' => $r,
                        'error' => "Dòng {$r} chứa giá trị lỗi Excel (#N/A, #REF!...) nên đã tự động bỏ qua.",
                    ]);
                    continue;
                }

                if ($attVal === '' || $nameVal === '' || $restVal === '') {
                    $callback([
                        'row_num' => $r,
                        'error' => "Dòng {$r} thiếu thông tin bắt buộc (Mã chấm công / Họ tên / Nhà hàng) nên đã bỏ qua.",
                    ]);
                    continue;
                }

                $shifts = [];
                foreach ($dayCols as $day => $colIdx) {
                    $code = $this->readScalar($sheet, $colIdx, $r);
                    if ($code === '' || $this->isExcelError($code)) {
                        continue;
                    }
                    $shifts[$day] = [
                        'code' => mb_substr($code, 0, 20),
                        'src_row' => $r,
                        'src_col' => $colIdx,
                    ];
                }

                $callback([
                    'row_num' => $r,
                    'error' => null,
                    'att_code' => mb_substr($attVal, 0, 30),
                    'emp_code' => $empVal !== '' ? mb_substr($empVal, 0, 30) : null,
                    'full_name' => mb_substr($nameVal, 0, 190),
                    'restaurant_code' => strtoupper(mb_substr($restVal, 0, 60)),
                    'shifts' => $shifts,
                ]);
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }
    }

    private function readScalar($sheet, int $colIdx, int $row): string
    {
        $cellRef = Coordinate::stringFromColumnIndex($colIdx) . $row;
        $cell = $sheet->getCell($cellRef);
        $val = $cell->getValue();

        if ($val === null) {
            return '';
        }

        $str = trim((string) $val);
        // Neu o la cong thuc chua tinh trong che do readDataOnly, dung getOldCalculatedValue neu co
        if (str_starts_with($str, '=')) {
            $calc = $cell->getOldCalculatedValue();

            return $calc !== null ? trim((string) $calc) : '';
        }

        return $str;
    }

    private function isExcelError(string $value): bool
    {
        $upper = strtoupper(trim($value));
        foreach (self::EXCEL_ERROR_PREFIXES as $prefix) {
            if ($upper === $prefix || str_starts_with($upper, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Goi y khoang ngay date_from -> date_to tu ten file (vd: DLVT_tu_1_11_den_het_17_11.xlsx).
     *
     * @param array<int, int> $daysWithData
     * @return array{0: ?string, 1: ?string}
     */
    public function suggestDateRange(string $fileName, array $daysWithData): array
    {
        $year = (int) now()->format('Y');
        if (preg_match('/(20\d{2})/', $fileName, $ym)) {
            $year = (int) $ym[1];
        }

        if (preg_match('/(\d{1,2})[_\-\/](\d{1,2})\D+(\d{1,2})[_\-\/](\d{1,2})/u', $fileName, $m)) {
            $d1 = (int) $m[1];
            $m1 = (int) $m[2];
            $d2 = (int) $m[3];
            $m2 = (int) $m[4];

            if (checkdate($m1, $d1, $year) && checkdate($m2, $d2, $year)) {
                $from = Carbon::create($year, $m1, $d1);
                $toYear = $m2 < $m1 ? $year + 1 : $year;
                $to = Carbon::create($toYear, $m2, $d2);

                return [$from->format('Y-m-d'), $to->format('Y-m-d')];
            }
        }

        if (!empty($daysWithData)) {
            $month = (int) now()->format('m');
            $minDay = min($daysWithData);
            $maxDay = min(max($daysWithData), Carbon::create($year, $month, 1)->daysInMonth);
            if (checkdate($month, $minDay, $year) && checkdate($month, $maxDay, $year)) {
                return [
                    Carbon::create($year, $month, $minDay)->format('Y-m-d'),
                    Carbon::create($year, $month, $maxDay)->format('Y-m-d'),
                ];
            }
        }

        return [now()->startOfMonth()->format('Y-m-d'), now()->format('Y-m-d')];
    }
}
