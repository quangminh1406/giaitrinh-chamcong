<?php

namespace Database\Seeders;

use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\User;
use App\Modules\Import\Services\ExcelImportService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Chi dung cho moi truong local dev (localhost:6600) de co ngay 1 ky du lieu mau 50 nhan vien.
 * KHONG chay seeder nay tren may chu production!
 */
class DemoPeriodSeeder extends Seeder
{
    public function run(): void
    {
        if (Period::query()->exists()) {
            return;
        }

        $fixturePath = base_path('poc/excel-patch/input/sample_DLVT_realistic.xlsx');
        if (!is_file($fixturePath)) {
            return;
        }

        $hr = User::query()->where('role', User::ROLE_HR)->first()
            ?? User::query()->where('role', User::ROLE_ADMIN)->first();

        if (!$hr) {
            return;
        }

        $service = app(ExcelImportService::class);
        $uploaded = new UploadedFile(
            $fixturePath,
            'DLVT_từ_1_11_đến_hết_17_11.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $batch = $service->analyzeUpload($uploaded, $hr);

        $period = Period::query()->create([
            'name' => 'Vân tay 01/11 – 17/11/2026 (Dữ liệu mẫu local)',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-17',
            'status' => Period::STATUS_DRAFT,
            'default_deadline' => now()->addDays(3)->setTime(23, 59),
            'created_by' => $hr->id,
        ]);

        $service->executeImport($batch, $period, ImportBatch::OVERLAP_SKIP);
    }
}
