@extends('layouts.app')
@section('title', 'Quản lý kỳ dữ liệu & Upload Excel')
@section('page_title', 'Kỳ dữ liệu & Upload file Excel vân tay')

@section('content')
    <!-- Upload box -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-file-earmark-arrow-up text-primary me-2"></i>Upload file Excel dữ liệu vân tay (.xlsx)
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('periods.upload') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Chọn file Excel (.xlsx, tối đa {{ config('shift.max_excel_upload_mb') }} MB)</label>
                    <input type="file" name="excel_file" accept=".xlsx" class="form-control" required>
                    <div class="form-text">Hệ thống sẽ lưu nguyên bản file gốc ngoài thư mục public, nhận diện dòng tiêu đề động, lọc dòng lỗi (#N/A) và hiển thị bản xem trước trước khi nhập.</div>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-touch w-100">
                        <i class="bi bi-search me-1"></i> Phân tích & Xem trước
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($pendingBatches->isNotEmpty())
        <div class="card border-warning shadow-sm mb-4">
            <div class="card-header bg-warning bg-opacity-10 fw-bold py-2">
                <i class="bi bi-hourglass-split me-1"></i>File đã phân tích đang chờ xác nhận nhập
            </div>
            <div class="list-group list-group-flush">
                @foreach($pendingBatches as $b)
                    <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold">{{ $b->file_name }}</div>
                            <small class="text-muted">Sheet: {{ $b->sheet_name }} • {{ $b->row_count }} dòng NV • {{ number_format($b->cell_count) }} ô ca • Tải lên lúc {{ $b->created_at->format('d/m/Y H:i') }}</small>
                        </div>
                        <a href="{{ route('periods.preview', $b) }}" class="btn btn-warning btn-sm fw-semibold">Tiếp tục xem trước & Xác nhận</a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Danh sach ky -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold py-3">Danh sách kỳ dữ liệu</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tên kỳ</th>
                        <th>Khoảng ngày</th>
                        <th>Hạn mặc định</th>
                        <th>Nhà hàng</th>
                        <th>Số ô ca</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periods as $p)
                        <tr>
                            <td class="fw-semibold">{{ $p->name }}</td>
                            <td>{{ $p->date_from->format('d/m/Y') }} – {{ $p->date_to->format('d/m/Y') }}</td>
                            <td>{{ $p->default_deadline?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $p->period_restaurants_count }}</td>
                            <td>{{ number_format($p->shift_records_count) }}</td>
                            <td>
                                <span class="badge {{ $p->status === 'open' ? 'bg-success' : ($p->status === 'locked' ? 'bg-secondary' : 'bg-warning text-dark') }}">
                                    {{ $p->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('roster.index', ['period' => $p->id]) }}" class="btn btn-outline-primary btn-sm">Lịch ca</a>
                                <a href="{{ route('periods.show', $p) }}" class="btn btn-outline-dark btn-sm">Chi tiết / Gia hạn</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Chưa có kỳ dữ liệu nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($periods->hasPages())
            <div class="card-footer bg-white">{{ $periods->links() }}</div>
        @endif
    </div>
@endsection
