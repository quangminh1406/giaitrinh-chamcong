@extends('layouts.app')
@section('title', 'Giám sát hệ thống')
@section('page_title', 'Giám sát sức khỏe, Hàng đợi & Sao lưu (Admin)')

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted">Môi trường chạy</div>
                    <div class="fw-bold fs-6 mt-1">PHP {{ $phpVersion }}</div>
                    <div class="small text-muted">Laravel {{ $laravelVersion }} · DB: <code>{{ $dbDriver }}</code></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted">Dung lượng ổ đĩa trống</div>
                    <div class="fw-bold fs-5 mt-1 {{ $diskUsedPercent >= 90 ? 'text-danger' : 'text-success' }}">
                        {{ $diskFreeGb }} GB <span class="fs-6 fw-normal text-muted">/ {{ $diskTotalGb }} GB</span>
                    </div>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar {{ $diskUsedPercent >= 90 ? 'bg-danger' : ($diskUsedPercent >= 75 ? 'bg-warning' : 'bg-success') }}"
                             style="width: {{ min(100, $diskUsedPercent) }}%"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted">Hàng đợi nền ({{ $queueDriver }})</div>
                    <div class="fw-bold fs-5 mt-1">{{ $pendingJobsCount }} <span class="fs-6 fw-normal text-muted">đang chờ</span></div>
                    <div class="small {{ count($failedJobs) > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                        {{ count($failedJobs) }} tác vụ lỗi (failed_jobs)
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted">Bản sao lưu gần nhất</div>
                    @if(!empty($latestBackups))
                        <div class="fw-bold fs-6 mt-1 text-success">{{ $latestBackups[0]['created_at'] }}</div>
                        <div class="small text-muted text-truncate" title="{{ $latestBackups[0]['name'] }}">{{ $latestBackups[0]['size_mb'] }} MB · {{ $latestBackups[0]['name'] }}</div>
                    @else
                        <div class="fw-bold fs-6 mt-1 text-warning">Chưa có bản sao lưu cục bộ</div>
                        <div class="small text-muted">Chạy <code>scripts\backup-system.bat</code></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <!-- Checklist bao mat -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-shield-check text-primary me-1"></i>Checklist bảo mật & PWA</span>
                    <form method="POST" action="{{ route('admin.health.cache-clear') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-clockwise me-1"></i>Xóa cache danh mục
                        </button>
                    </form>
                </div>
                <div class="list-group list-group-flush">
                    @foreach($securityChecklist as $item)
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold small">{{ $item['label'] }}</div>
                                <div class="text-muted" style="font-size: 12px;">{{ $item['detail'] }}</div>
                            </div>
                            @if($item['ok'])
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Đạt</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Lưu ý</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Dung luong luu tru & Don dep -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-hdd text-primary me-1"></i>Dung lượng kho tệp riêng (ngoài public)</span>
                    <div class="d-flex gap-1">
                        <form method="POST" action="{{ route('admin.health.cleanup') }}">
                            @csrf
                            <input type="hidden" name="dry_run" value="1">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Quét thử</button>
                        </form>
                        <form method="POST" action="{{ route('admin.health.cleanup') }}" onsubmit="return confirm('Xác nhận dọn dẹp các batch lỗi bỏ dở và file xuất quá hạn? (File Excel gốc không bị ảnh hưởng)');">
                            @csrf
                            <input type="hidden" name="dry_run" value="0">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Dọn ngay</button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <table class="table table-sm mb-0 align-middle">
                        <tbody>
                            <tr>
                                <td>File Excel gốc (<code>private/excel_originals</code>)</td>
                                <td class="text-end fw-semibold">{{ number_format($storageSizes['excel_originals'] / 1048576, 2) }} MB</td>
                            </tr>
                            <tr>
                                <td>File Excel đã xuất (<code>private/excel_exports</code>)</td>
                                <td class="text-end fw-semibold">{{ number_format($storageSizes['excel_exports'] / 1048576, 2) }} MB</td>
                            </tr>
                            <tr>
                                <td>Ảnh bằng chứng (<code>private/evidence</code>)</td>
                                <td class="text-end fw-semibold">{{ number_format($storageSizes['evidence'] / 1048576, 2) }} MB</td>
                            </tr>
                            <tr>
                                <td>Nhật ký ứng dụng (<code>storage/logs</code>)</td>
                                <td class="text-end fw-semibold">{{ number_format($storageSizes['logs'] / 1048576, 2) }} MB</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="alert alert-light border small mt-3 mb-0">
                        <i class="bi bi-info-circle text-primary me-1"></i>
                        Tác vụ dọn dẹp tự động chạy hàng tuần (<code>shift:cleanup-storage</code>) và <strong>không bao giờ xóa</strong> file Excel gốc đã import thành công.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tac vu loi (Failed Jobs) -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-exclamation-octagon text-danger me-1"></i>Tác vụ nền bị lỗi gần đây (<code>failed_jobs</code>)
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Thời điểm</th>
                        <th>Hàng đợi</th>
                        <th>Chi tiết lỗi</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($failedJobs as $job)
                        <tr>
                            <td class="text-nowrap small">{{ $job->failed_at }}</td>
                            <td><span class="badge bg-secondary">{{ $job->queue }}</span></td>
                            <td class="small text-danger" style="max-width: 520px;">
                                <div class="text-truncate" title="{{ $job->exception }}">{{ \Illuminate\Support\Str::limit($job->exception, 160) }}</div>
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('admin.health.jobs.retry', $job->uuid) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Chạy lại</button>
                                </form>
                                <form method="POST" action="{{ route('admin.health.jobs.delete', $job->uuid) }}" class="d-inline" onsubmit="return confirm('Xóa bản ghi job lỗi này?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">
                                <i class="bi bi-check-circle text-success me-1"></i>Không có tác vụ nền bị lỗi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Danh sach ban sao luu -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-archive text-primary me-1"></i>Lịch sử sao lưu gần đây (<code>backups/</code>)
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tên gói sao lưu</th>
                        <th>Thời điểm tạo</th>
                        <th class="text-end">Dung lượng</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($latestBackups as $b)
                        <tr>
                            <td><code>{{ $b['name'] }}</code></td>
                            <td class="small">{{ $b['created_at'] }}</td>
                            <td class="text-end fw-semibold">{{ number_format($b['size_mb'], 2) }} MB</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">
                                Chưa có gói sao lưu trong <code>backups/</code>. Thiết lập Task Scheduler chạy hằng ngày <code>scripts\backup-system.bat</code>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
