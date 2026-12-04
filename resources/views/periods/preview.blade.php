@extends('layouts.app')
@section('title', 'Xem trước Excel trước khi nhập')
@section('page_title', 'Xem trước dữ liệu Excel & Xác nhận kỳ')

@section('content')
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">{{ $batch->file_name }}</h2>
                    <div class="small text-muted">
                        Sheet: <strong>{{ $batch->sheet_name }}</strong> • Dòng tiêu đề: <strong>{{ $batch->header_row }}</strong> • SHA-256: <code>{{ substr($batch->file_hash, 0, 16) }}…</code>
                    </div>
                </div>
                @if(!empty($batch->errors) || !empty($batch->warnings))
                    <a href="{{ route('periods.batch.errors', $batch) }}" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-download me-1"></i>Tải báo cáo lỗi/cảnh báo (CSV)
                    </a>
                @endif
            </div>

            <div class="row g-2">
                <div class="col-6 col-md-3">
                    <div class="p-3 bg-light rounded border">
                        <div class="small text-muted">Nhà hàng</div>
                        <div class="fs-4 fw-bold">{{ count($meta['restaurants_found'] ?? []) }}</div>
                        @if(!empty($meta['new_restaurants']))
                            <small class="text-primary">+{{ count($meta['new_restaurants']) }} nhà hàng mới</small>
                        @endif
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 bg-light rounded border">
                        <div class="small text-muted">Dòng nhân viên hợp lệ</div>
                        <div class="fs-4 fw-bold">{{ number_format($batch->row_count) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 bg-light rounded border">
                        <div class="small text-muted">Tổng ô có dữ liệu ca</div>
                        <div class="fs-4 fw-bold text-success">{{ number_format($batch->cell_count) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 bg-light rounded border">
                        <div class="small text-muted">Dòng lỗi tự lọc bỏ</div>
                        <div class="fs-4 fw-bold {{ count($batch->errors ?? []) > 0 ? 'text-danger' : 'text-secondary' }}">{{ count($batch->errors ?? []) }}</div>
                    </div>
                </div>
            </div>

            @if(!empty($meta['new_shift_codes']))
                <div class="alert alert-info small mt-3 mb-0">
                    <strong>Mã ca mới phát hiện (sẽ tự thêm vào danh mục mở):</strong>
                    @foreach($meta['new_shift_codes'] as $code)
                        <span class="badge bg-primary me-1">{{ $code }}</span>
                    @endforeach
                </div>
            @endif

            @if(!empty($batch->warnings))
                <div class="alert alert-warning small mt-3 mb-0">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Cảnh báo ({{ count($batch->warnings) }}):</div>
                    <ul class="mb-0 ps-3">
                        @foreach(array_slice($batch->warnings, 0, 8) as $w)
                            <li>{{ $w['message'] ?? '' }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(!empty($batch->errors))
                <div class="alert alert-danger small mt-3 mb-0">
                    <div class="fw-bold mb-1"><i class="bi bi-x-octagon me-1"></i>Dòng lỗi đã lọc bỏ ({{ count($batch->errors) }}):</div>
                    <ul class="mb-0 ps-3">
                        @foreach(array_slice($batch->errors, 0, 8) as $e)
                            <li>{{ $e['message'] ?? '' }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <!-- Form xac nhan khoang ngay, han va chong lan -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-bold py-3">Thiết lập kỳ dữ liệu & Xác nhận nhập</div>
        <div class="card-body">
            <form method="GET" action="{{ route('periods.preview', $batch) }}" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kiểm tra chồng lấn theo khoảng ngày: Từ</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Đến ngày</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-secondary w-100">Kiểm tra lại chồng lấn</button>
                </div>
            </form>

            <form method="POST" action="{{ route('periods.confirm', $batch) }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tên kỳ dữ liệu (*)</label>
                        <input type="text" name="name" value="{{ old('name', $suggestedName) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Từ ngày (*)</label>
                        <input type="date" name="date_from" value="{{ old('date_from', $dateFrom) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Đến ngày (*)</label>
                        <input type="date" name="date_to" value="{{ old('date_to', $dateTo) }}" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Hạn giải trình mặc định (*)</label>
                        <input type="datetime-local" name="default_deadline" value="{{ old('default_deadline', $defaultDeadline) }}" class="form-control" required>
                        <div class="form-text">Sau khi tạo kỳ, bạn có thể gia hạn riêng cho từng nhà hàng.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Xử lý khi trùng ngày với kỳ trước</label>
                        @if($overlaps['total'] > 0)
                            <div class="alert alert-warning small py-2 mb-2">
                                Phát hiện <strong>{{ $overlaps['total'] }} ô trùng</strong> (gồm {{ $overlaps['ok_count'] }} ô OK chưa giải trình và <strong>{{ $overlaps['protected_count'] }} ô đang/đã duyệt — luôn được bảo vệ</strong>).
                            </div>
                        @else
                            <div class="small text-success mb-2"><i class="bi bi-check-circle me-1"></i>Không phát hiện ô trùng với kỳ trước trong khoảng ngày này.</div>
                        @endif

                        <select name="overlap_policy" class="form-select">
                            <option value="skip" selected>Bỏ qua ô đã tồn tại (mặc định — chỉ thêm ô mới)</option>
                            <option value="update_ok">Cập nhật ô chưa giải trình (OK); tuyệt đối không ghi đè ô đã duyệt/đang chờ</option>
                            <option value="cancel">Hủy không nhập</option>
                        </select>
                    </div>
                </div>

                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" id="run_immediately" name="run_immediately" value="1" checked>
                    <label class="form-check-label small" for="run_immediately">
                        Thực hiện nhập ngay và mở kỳ (bỏ tick để đẩy vào hàng đợi nền Queue Worker)
                    </label>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('periods.index') }}" class="btn btn-outline-secondary btn-touch">Quay lại</a>
                    <button type="submit" class="btn btn-primary btn-touch fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Xác nhận nhập dữ liệu & Mở kỳ
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Mau 12 dong dau tien -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold py-3">Xem trước 12 dòng đầu tiên hợp lệ</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Dòng Excel</th>
                        <th>Mã chấm công</th>
                        <th>Mã NV</th>
                        <th>Họ tên</th>
                        <th>Nhà hàng</th>
                        <th>Số ô có ca</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($meta['sample_rows'] ?? [] as $sr)
                        <tr>
                            <td>{{ $sr['row_num'] }}</td>
                            <td><code>{{ $sr['att_code'] }}</code></td>
                            <td>{{ $sr['emp_code'] ?? '—' }}</td>
                            <td>{{ $sr['full_name'] }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $sr['restaurant_code'] }}</span></td>
                            <td>{{ $sr['shift_count'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
