@extends('layouts.app')
@section('title', 'Xuất Excel giữ nguyên định dạng gốc')
@section('page_title', 'Xuất Excel giữ nguyên form gốc (Vá XML trực tiếp)')

@section('content')
    @if(session('latest_export_id'))
        <div class="alert alert-primary d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div><i class="bi bi-file-earmark-check-fill me-2"></i>File Excel vừa xuất đã sẵn sàng tải xuống!</div>
            <a href="{{ route('exports.download', session('latest_export_id')) }}" class="btn btn-primary btn-sm fw-bold">
                <i class="bi bi-download me-1"></i>Tải file ngay
            </a>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-file-earmark-spreadsheet text-success me-2"></i>Tùy chọn xuất file Excel gốc
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('exports.index') }}" class="mb-3">
                        <label class="form-label small fw-semibold">Chọn kỳ dữ liệu cần xuất</label>
                        <select name="period" class="form-select" onchange="this.form.submit()">
                            @forelse($periods as $p)
                                <option value="{{ $p->id }}" @selected($selectedPeriod && $selectedPeriod->id === $p->id)>
                                    {{ $p->name }} ({{ $p->date_from->format('d/m/Y') }} – {{ $p->date_to->format('d/m/Y') }})
                                </option>
                            @empty
                                <option value="">-- Chưa có kỳ dữ liệu --</option>
                            @endforelse
                        </select>
                    </form>

                    @if($selectedPeriod)
                        @if($periodStats['pending'] > 0)
                            <div class="alert alert-warning small">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                <strong>Cảnh báo xuất sớm:</strong> Kỳ này vẫn còn <strong>{{ $periodStats['pending'] }} giải trình đang CHỜ DUYỆT</strong>.
                                Nếu xuất ngay, file tải xuống sẽ được đánh dấu là <strong>BẢN TẠM (<code>_BAN_TAM</code>)</strong>.
                            </div>
                        @else
                            <div class="alert alert-success small">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Không còn giải trình chờ duyệt. Sẵn sàng xuất bản chính thức!
                            </div>
                        @endif

                        <div class="row g-2 mb-3 text-center small">
                            <div class="col-4">
                                <div class="p-2 rounded border" style="background:#fff3cd;">
                                    <div class="text-muted">Đã duyệt (Vàng)</div>
                                    <div class="fs-5 fw-bold">{{ $periodStats['approved_exp'] }}</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded border" style="background:#cfe2ff;">
                                    <div class="text-muted">HR sửa (Xanh)</div>
                                    <div class="fs-5 fw-bold">{{ $periodStats['hr_direct'] }}</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded border" style="background:#ffe5d0;">
                                    <div class="text-muted">Chờ duyệt (Cam)</div>
                                    <div class="fs-5 fw-bold">{{ $periodStats['pending'] }}</div>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('periods.export-excel', $selectedPeriod) }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Phạm vi ô cần vá</label>
                                <select name="restaurant_id" class="form-select">
                                    <option value="">Toàn bộ kỳ ({{ $periodRestaurants->count() }} nhà hàng)</option>
                                    @foreach($periodRestaurants as $r)
                                        <option value="{{ $r->id }}">Chỉ áp dụng ô sửa của nhà hàng {{ $r->code }} — {{ $r->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="include_pending" name="include_pending" value="1">
                                <label class="form-check-label small" for="include_pending">
                                    Gồm cả ô <strong>Đang chờ duyệt</strong> (tô cam nhạt, <em>giữ nguyên ca gốc</em> + ghi chú đề nghị)
                                </label>
                            </div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="enable_comments" name="enable_comments" value="1" @checked($defaultEnableComments)>
                                <label class="form-check-label small" for="enable_comments">
                                    Chèn ghi chú ô (<strong>Comment</strong> hợp nhất VML bảo toàn Form Control gốc)
                                </label>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="add_audit_sheet" name="add_audit_sheet" value="1" @checked($defaultAddAuditSheet)>
                                <label class="form-check-label small" for="add_audit_sheet">
                                    Thêm sheet phụ <strong>"Lịch sử điều chỉnh"</strong> (tắt mặc định để giữ đúng số sheet gốc; dùng làm phương án dự phòng)
                                </label>
                            </div>

                            <button type="submit" class="btn btn-success btn-touch w-100 fw-bold">
                                <i class="bi bi-file-earmark-arrow-down-fill me-1"></i>
                                {{ $periodStats['pending'] > 0 ? 'Xuất Excel (Bản tạm)' : 'Xuất Excel giữ nguyên định dạng gốc' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">Lịch sử các file đã xuất</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Thời gian</th>
                                <th>Kỳ / Phạm vi</th>
                                <th>Số ô vá</th>
                                <th>Loại</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($history as $item)
                                <tr>
                                    <td class="text-nowrap">{{ $item->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->period?->name }}</div>
                                        <div class="text-muted">
                                            {{ $item->restaurant ? $item->restaurant->code : 'Toàn kỳ' }} • {{ $item->exporter?->name }}
                                        </div>
                                    </td>
                                    <td><strong>{{ $item->patched_cell_count }}</strong></td>
                                    <td>
                                        @if($item->is_provisional)
                                            <span class="badge bg-warning text-dark">Bản tạm</span>
                                        @else
                                            <span class="badge bg-success">Chính thức</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('exports.download', $item) }}" class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Chưa có lần xuất Excel nào.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($history->hasPages())
                    <div class="card-footer bg-white">{{ $history->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
