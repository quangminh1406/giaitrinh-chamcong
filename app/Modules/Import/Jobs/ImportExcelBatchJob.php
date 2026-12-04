<?php

namespace App\Modules\Import\Jobs;

use App\Models\ImportBatch;
use App\Models\Period;
use App\Modules\Import\Services\ExcelImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ImportExcelBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(
        public readonly int $importBatchId,
        public readonly int $periodId,
        public readonly string $overlapPolicy = ImportBatch::OVERLAP_SKIP
    ) {
    }

    public function handle(ExcelImportService $service): void
    {
        $batch = ImportBatch::query()->findOrFail($this->importBatchId);
        $period = Period::query()->findOrFail($this->periodId);

        $service->executeImport($batch, $period, $this->overlapPolicy);
    }

    public function failed(Throwable $exception): void
    {
        $batch = ImportBatch::query()->find($this->importBatchId);
        if ($batch) {
            $errors = $batch->errors ?? [];
            $errors[] = [
                'row' => 0,
                'type' => 'import_job_failed',
                'message' => 'Lỗi xử lý nền: ' . $exception->getMessage(),
            ];
            $batch->update([
                'status' => ImportBatch::STATUS_FAILED,
                'errors' => $errors,
            ]);
        }
    }
}
