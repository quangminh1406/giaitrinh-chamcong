<?php

namespace App\Console\Commands;

use App\Models\EvidenceFile;
use App\Models\ExportLog;
use App\Models\ImportBatch;
use App\Models\Setting;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Tac vu dinh ky don dep file tam, file xuat cu va anh qua han luu tru (PLAN.md §8.4).
 * TUYET DOI KHONG xoa file Excel goc da import thanh cong (status = imported).
 */
class CleanupStorageCommand extends Command
{
    protected $signature = 'shift:cleanup-storage
                            {--dry-run : Chỉ thống kê số file sẽ dọn, không xóa thật}
                            {--prune-evidence : Dọn thêm ảnh bằng chứng đã vượt quá hạn lưu trữ cấu hình}';

    protected $description = 'Dọn dẹp batch upload lỗi/bỏ dở, file xuất Excel cũ quá hạn và ảnh bằng chứng quá thời hạn lưu trữ';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $pruneEvidence = (bool) $this->option('prune-evidence');
        $disk = Storage::disk('local');

        $exportRetentionDays = max(7, (int) config('shift.export_retention_days', 90));
        $evidenceMonths = max(6, (int) Setting::getValue('evidence_retention_months', config('shift.evidence_retention_months', 18)));

        $stats = [
            'dry_run' => $dryRun,
            'abandoned_batches' => 0,
            'expired_exports' => 0,
            'expired_evidence' => 0,
            'freed_bytes' => 0,
        ];

        // 1. Don batch upload bo do / loi qua 7 ngay (KHONG cham batch imported)
        $abandoned = ImportBatch::query()
            ->whereIn('status', [ImportBatch::STATUS_UPLOADED, ImportBatch::STATUS_PREVIEWED, ImportBatch::STATUS_FAILED])
            ->where('created_at', '<', now()->subDays(7))
            ->get();

        foreach ($abandoned as $batch) {
            if ($batch->stored_path && $disk->exists($batch->stored_path)) {
                $stats['freed_bytes'] += (int) $disk->size($batch->stored_path);
                if (!$dryRun) {
                    $disk->delete($batch->stored_path);
                }
            }
            if (!$dryRun) {
                $batch->delete();
            }
            $stats['abandoned_batches']++;
        }

        // 2. Don file Excel da xuat (export_logs) cu hon export_retention_days (giu ban ghi log, chi xoa file tren dia)
        $oldExports = ExportLog::query()
            ->where('created_at', '<', now()->subDays($exportRetentionDays))
            ->get();

        foreach ($oldExports as $log) {
            if ($log->stored_path && $disk->exists($log->stored_path)) {
                $stats['freed_bytes'] += (int) $disk->size($log->stored_path);
                if (!$dryRun) {
                    $disk->delete($log->stored_path);
                }
                $stats['expired_exports']++;
            }
        }

        // 3. Tuy chon: Don anh bang chung vuot han luu tru (mac dinh 18 thang)
        if ($pruneEvidence) {
            $cutoff = now()->subMonths($evidenceMonths);
            $oldEvidence = EvidenceFile::query()
                ->where('created_at', '<', $cutoff)
                ->get();

            foreach ($oldEvidence as $ev) {
                foreach ([$ev->path, $ev->thumb_path] as $p) {
                    if ($p && $disk->exists($p)) {
                        $stats['freed_bytes'] += (int) $disk->size($p);
                        if (!$dryRun) {
                            $disk->delete($p);
                        }
                    }
                }
                if (!$dryRun) {
                    $ev->delete();
                }
                $stats['expired_evidence']++;
            }
        }

        if (!$dryRun && ($stats['abandoned_batches'] > 0 || $stats['expired_exports'] > 0 || $stats['expired_evidence'] > 0)) {
            AuditLogger::log('system.cleanup_storage', 'System', null, null, $stats);
        }

        $freedMb = round($stats['freed_bytes'] / 1048576, 2);
        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info(sprintf(
            '%sDọn dẹp hoàn tất: %d batch bỏ dở, %d file xuất cũ, %d ảnh quá hạn (~%.2f MB).',
            $prefix,
            $stats['abandoned_batches'],
            $stats['expired_exports'],
            $stats['expired_evidence'],
            $freedMb
        ));

        return self::SUCCESS;
    }
}
