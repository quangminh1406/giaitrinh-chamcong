@extends('layouts.app')
@section('title', 'Chi tiết kỳ dữ liệu')
@section('page_title', 'Quản lý kỳ: ' . $period->name)

@section('content')
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">{{ $period->name }}</h2>
                    <div class="small text-muted">
                        Khoảng ngày: <strong>{{ $period->date_from->format('d/m/Y') }} – {{ $period->date_to->format('d/m/Y') }}</strong>
                        • Trạng thái:
                        <span class="badge {{ $period->status === 'open' ? 'bg-success' : 'bg-secondary' }}">{{ $period->statusLabel() }}</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('roster.index', ['period' => $period->id]) }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-table me-1"></i>Xem lịch ca
                    </a>
                    <a href="{{ route('exports.index', ['period' => $period->id]) }}" class="btn btn-success btn-sm">
                        <i class="bi bi-file-earmark-arrow-down me-1"></i>Xuất Excel gốc
                    </a>
                    @if($period->status === 'open')
                        <form method="POST" action="{{ route('periods.lock', $period) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Xác nhận khóa kỳ dữ liệu này?')">
                                <i class="bi bi-lock me-1"></i>Khóa kỳ
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('periods.reopen', $period) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-unlock me-1"></i>Mở lại kỳ
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <hr>
            <form method="POST" action="{{ route('periods.deadline', $period) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Hạn giải trình mặc định toàn kỳ</label>
                    <input type="datetime-local" name="default_deadline" value="{{ $period->default_deadline?->format('Y-m-d\TH:i') }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-outline-primary w-100">Cập nhật hạn mặc định</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tien do import batch -->
    @if($period->importBatches->isNotEmpty())
        @php($latestBatch = $period->importBatches->first())
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <strong>Lô import #{{ $latestBatch->id }}:</strong> {{ $latestBatch->file_name }}
                        <span class="badge bg-info text-dark ms-1">{{ strtoupper($latestBatch->status) }}</span>
                    </div>
                    @if($latestBatch->status === 'queued')
                        <form method="POST" action="{{ route('periods.process-queue', $period) }}">
                            @csrf
                            <button type="submit" class="btn btn-warning btn-sm fw-semibold">Chạy xử lý hàng đợi ngay</button>
                        </form>
                    @endif
                </div>
                <div class="progress" style="height: 18px;">
                    <div class="progress-bar {{ $latestBatch->status === 'failed' ? 'bg-danger' : 'bg-success' }}" style="width: {{ $latestBatch->progress_percent }}%;">
                        {{ $latestBatch->progress_percent }}%
                    </div>
                </div>
                @if(!empty($latestBatch->preview_meta['import_result']))
                    @php($res = $latestBatch->preview_meta['import_result'])
                    <div class="small text-muted mt-2">
                        Đã thêm mới: <strong>{{ number_format($res['inserted_cells']) }}</strong> ô •
                        Cập nhật ô OK: <strong>{{ number_format($res['updated_ok_cells']) }}</strong> ô •
                        Bỏ qua trùng: <strong>{{ number_format($res['skipped_overlap_cells']) }}</strong> ô •
                        Ô được bảo vệ (approved/pending): <strong>{{ number_format($res['protected_skipped_cells']) }}</strong> ô.
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Danh sach nha hang & gia han rieng -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold py-3">Danh sách nhà hàng trong kỳ ({{ $period->periodRestaurants->count() }}) & Gia hạn riêng</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nhà hàng</th>
                        <th>Nhân viên</th>
                        <th>Ô có ca</th>
                        <th>Hạn áp dụng</th>
                        <th style="width: 320px;">Gia hạn riêng</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($period->periodRestaurants as $pr)
                        @php($cnt = $recordCounts[$pr->restaurant_id] ?? null)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $pr->restaurant->code }}</div>
                                <small class="text-muted">{{ $pr->restaurant->name }}</small>
                            </td>
                            <td>{{ $cnt->employee_count ?? 0 }}</td>
                            <td>{{ number_format($cnt->total_cells ?? 0) }}</td>
                            <td>
                                {{ ($pr->deadline ?? $period->default_deadline)?->format('d/m/Y H:i') ?? '—' }}
                                @if($pr->deadline)
                                    <span class="badge bg-info text-dark">Riêng</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('periods.restaurants.extend', [$period, $pr->restaurant]) }}" class="d-flex gap-1">
                                    @csrf
                                    <input type="datetime-local" name="deadline" value="{{ ($pr->deadline ?? $period->default_deadline)?->format('Y-m-d\TH:i') }}" class="form-control form-control-sm" required>
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Lưu</button>
                                </form>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('roster.index', ['period' => $period->id, 'restaurant' => $pr->restaurant_id]) }}" class="btn btn-outline-secondary btn-sm">Lịch ca</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Chưa có nhà hàng nào được nhập.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
