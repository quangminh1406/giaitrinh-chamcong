<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\ShiftCode;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SystemHealthController extends Controller
{
    public function index(): View
    {
        $storageRoot = storage_path();
        $diskFree = @disk_free_space($storageRoot) ?: 0;
        $diskTotal = @disk_total_space($storageRoot) ?: 1;
        $diskUsedPercent = round((1 - ($diskFree / $diskTotal)) * 100, 1);

        $pendingJobsCount = DB::table('jobs')->count();
        $failedJobs = DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->limit(20)
            ->get();

        $storageSizes = [
            'excel_originals' => $this->dirSizeBytes(Storage::disk('local')->path(config('shift.private_excel_dir', 'private/excel_originals'))),
            'excel_exports' => $this->dirSizeBytes(Storage::disk('local')->path(config('shift.private_export_dir', 'private/excel_exports'))),
            'evidence' => $this->dirSizeBytes(Storage::disk('local')->path(config('shift.private_evidence_dir', 'private/evidence'))),
            'logs' => $this->dirSizeBytes(storage_path('logs')),
        ];

        $latestBackups = $this->scanRecentBackups(base_path('backups'));

        $securityChecklist = [
            [
                'label' => 'Chế độ production (APP_DEBUG = false)',
                'ok' => !config('app.debug'),
                'detail' => config('app.debug') ? 'Đang bật DEBUG (chỉ dùng cho máy local)' : 'Đã tắt DEBUG an toàn',
            ],
            [
                'label' => 'Bắt buộc 2FA cho Admin & HR',
                'ok' => (bool) config('shift.require_2fa_for_admin_hr', true),
                'detail' => config('shift.require_2fa_for_admin_hr') ? 'Đang bật' : 'Đang tắt (nên bật trên Production)',
            ],
            [
                'label' => 'Tự đăng xuất khi không hoạt động',
                'ok' => ((int) Setting::getValue('session_idle_minutes', config('shift.session_idle_minutes', 60))) > 0,
                'detail' => Setting::getValue('session_idle_minutes', config('shift.session_idle_minutes', 60)) . ' phút',
            ],
            [
                'label' => 'Cookie phiên HttpOnly & SameSite',
                'ok' => (bool) config('session.http_only', true),
                'detail' => 'HttpOnly=' . (config('session.http_only') ? 'ON' : 'OFF') . ', SameSite=' . config('session.same_site', 'lax'),
            ],
            [
                'label' => 'Kết nối HTTPS (bắt buộc cho Camera/PWA Production)',
                'ok' => request()->isSecure(),
                'detail' => request()->isSecure() ? 'Đang chạy HTTPS' : 'Đang chạy HTTP (bình thường trên localhost)',
            ],
            [
                'label' => 'Tài nguyên PWA (manifest.json + sw.js + icons)',
                'ok' => is_file(public_path('manifest.json')) && is_file(public_path('sw.js')) && is_file(public_path('icons/icon-192.png')),
                'detail' => 'Sẵn sàng cài lên màn hình chính (iOS/Android/PC)',
            ],
        ];

        return view('admin.health.index', [
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'dbDriver' => config('database.default'),
            'queueDriver' => config('queue.default'),
            'diskFreeGb' => round($diskFree / 1073741824, 2),
            'diskTotalGb' => round($diskTotal / 1073741824, 2),
            'diskUsedPercent' => $diskUsedPercent,
            'pendingJobsCount' => $pendingJobsCount,
            'failedJobs' => $failedJobs,
            'storageSizes' => $storageSizes,
            'latestBackups' => $latestBackups,
            'securityChecklist' => $securityChecklist,
        ]);
    }

    public function retryFailedJob(Request $request, string $uuid): RedirectResponse
    {
        $exists = DB::table('failed_jobs')->where('uuid', $uuid)->exists();
        if (!$exists) {
            return back()->withErrors(['job' => 'Không tìm thấy tác vụ lỗi tương ứng.']);
        }

        Artisan::call('queue:retry', ['id' => [$uuid]]);
        AuditLogger::log('system.queue_retry', 'FailedJob', null, null, ['uuid' => $uuid], $request->user()->id);

        return back()->with('success', "Đã đưa tác vụ lỗi ({$uuid}) trở lại hàng đợi xử lý.");
    }

    public function deleteFailedJob(Request $request, string $uuid): RedirectResponse
    {
        DB::table('failed_jobs')->where('uuid', $uuid)->delete();
        AuditLogger::log('system.queue_forget', 'FailedJob', null, null, ['uuid' => $uuid], $request->user()->id);

        return back()->with('success', 'Đã xóa bản ghi tác vụ lỗi.');
    }

    public function clearAppCache(Request $request): RedirectResponse
    {
        Setting::clearCache();
        Cache::forget(ShiftCode::ACTIVE_CACHE_KEY);
        AuditLogger::log('system.cache_clear', 'System', null, null, ['scope' => 'settings_and_catalog'], $request->user()->id);

        return back()->with('success', 'Đã làm mới bộ nhớ đệm cấu hình & danh mục.');
    }

    public function runCleanup(Request $request): RedirectResponse
    {
        $dryRun = $request->boolean('dry_run', true);
        Artisan::call('shift:cleanup-storage', $dryRun ? ['--dry-run' => true] : []);
        $output = trim(Artisan::output());

        return back()->with('success', $output !== '' ? $output : 'Đã chạy kiểm tra dọn dẹp lưu trữ.');
    }

    private function dirSizeBytes(string $path): int
    {
        if (!is_dir($path)) {
            return 0;
        }
        $bytes = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $bytes += $file->getSize();
            }
        }

        return $bytes;
    }

    /**
     * @return array<int, array{name: string, created_at: string, size_mb: float}>
     */
    private function scanRecentBackups(string $backupRoot): array
    {
        if (!is_dir($backupRoot)) {
            return [];
        }

        $entries = [];
        foreach (scandir($backupRoot) ?: [] as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $full = $backupRoot . DIRECTORY_SEPARATOR . $name;
            if (!is_dir($full) && !str_ends_with(strtolower($name), '.zip')) {
                continue;
            }
            $size = is_dir($full) ? $this->dirSizeBytes($full) : (@filesize($full) ?: 0);
            $entries[] = [
                'name' => $name,
                'mtime' => @filemtime($full) ?: 0,
                'created_at' => date('d/m/Y H:i', @filemtime($full) ?: time()),
                'size_mb' => round($size / 1048576, 2),
            ];
        }

        usort($entries, static fn ($a, $b) => $b['mtime'] <=> $a['mtime']);

        return array_slice($entries, 0, 10);
    }
}
