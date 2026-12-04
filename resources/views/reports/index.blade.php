@extends('layouts.app')
@section('title', 'Báo cáo & Thống kê điều chỉnh ca')
@section('page_title', 'Báo cáo & Thống kê ca làm việc')

@section('content')
    <!-- KPI Thong ke -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="kpi-card">
                <div class="text-muted small">Tổng ca lệch / sửa</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($summary['total']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="kpi-card">
                <div class="text-muted small">Đã duyệt (Giải trình)</div>
                <div class="fs-4 fw-bold text-success">{{ number_format($summary['approved_explanation']) }}</div>
                <div class="small text-muted">Tỷ lệ duyệt: {{ $summary['approval_rate'] }}%</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="kpi-card">
                <div class="text-muted small">HR sửa trực tiếp</div>
                <div class="fs-4 fw-bold text-primary">{{ number_format($summary['hr_direct']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="kpi-card">
                <div class="text-muted small">Đang chờ duyệt</div>
                <div class="fs-4 fw-bold text-warning">{{ number_format($summary['pending']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="kpi-card">
                <div class="text-muted small">Bị từ chối</div>
                <div class="fs-4 fw-bold text-danger">{{ number_format($summary['rejected']) }}</div>
                <div class="small text-muted">Tỷ lệ từ chối: {{ $summary['rejection_rate'] }}%</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="kpi-card">
                <div class="text-muted small">Quá hạn</div>
                <div class="fs-4 fw-bold text-secondary">{{ number_format($summary['expired']) }}</div>
            </div>
        </div>
    </div>

    <!-- Bo loc da chieu -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Kỳ dữ liệu</label>
                    <select name="period" class="form-select form-select-sm">
                        <option value="">Tất cả kỳ</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((string) ($filters['period'] ?? '') === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Nhà hàng</label>
                    <select name="restaurant" class="form-select form-select-sm">
                        <option value="">Tất cả nhà hàng được phép</option>
                        @foreach($restaurants as $r)
                            <option value="{{ $r->id }}" @selected((string) ($filters['restaurant'] ?? '') === (string) $r->id)>{{ $r->code }} — {{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Từ ngày</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Đến ngày</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Loại ca (gốc/mới)</label>
                    <select name="shift_code" class="form-select form-select-sm">
                        <option value="">Tất cả mã ca</option>
                        @foreach($shiftCodes as $sc)
                            <option value="{{ $sc->code }}" @selected(($filters['shift_code'] ?? '') === $sc->code)>{{ $sc->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Trạng thái / Nguồn</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Tất cả</option>
                        <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Đã duyệt</option>
                        <option value="hr_direct" @selected(($filters['status'] ?? '') === 'hr_direct')>HR sửa trực tiếp</option>
                        <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Đang chờ duyệt</option>
                        <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Bị từ chối</option>
                        <option value="expired" @selected(($filters['status'] ?? '') === 'expired')>Quá hạn</option>
                    </select>
                </div>
                @if($users->isNotEmpty())
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Người gửi / duyệt</label>
                        <select name="user_id" class="form-select form-select-sm">
                            <option value="">Tất cả tài khoản</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $u->id)>{{ $u->name }} ({{ $u->role }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Nhân viên</label>
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Tên, mã chấm công, mã NV...">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">Lọc báo cáo</button>
                    <a href="{{ route('reports.export', array_filter($filters)) }}" class="btn btn-success btn-sm flex-fill">
                        <i class="bi bi-file-earmark-excel me-1"></i>Xuất bảng Excel
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Bang chi tiet -->
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Nhà hàng</th>
                        <th>Nhân viên</th>
                        <th>Ngày</th>
                        <th>Ca gốc → Hiện hành</th>
                        <th>Trạng thái / Nguồn</th>
                        <th>Vòng</th>
                        <th>Người gửi / Duyệt</th>
                        <th>Lý do</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $rec)
                        @php($exp = $rec->latestExplanation)
                        @php($round = $exp?->latestRound)
                        <tr>
                            <td><span class="badge bg-light text-dark border">{{ $rec->restaurant->code }}</span></td>
                            <td>
                                <div class="fw-semibold">{{ $rec->employee->full_name }}</div>
                                <div class="text-muted">{{ $rec->employee->att_code }}</div>
                            </td>
                            <td class="text-nowrap">{{ $rec->work_date->format('d/m/Y') }}</td>
                            <td class="text-nowrap">
                                <code>{{ $rec->original_code }}</code> →
                                <strong class="{{ $rec->original_code !== $rec->current_code ? 'text-primary' : 'text-dark' }}">{{ $rec->current_code }}</strong>
                            </td>
                            <td>
                                <span class="badge badge-status-{{ $rec->status }}">{{ strtoupper($rec->status) }}</span>
                                @if($rec->change_source === 'hr_direct')
                                    <span class="badge bg-info text-dark">HR trực tiếp</span>
                                @endif
                            </td>
                            <td>{{ $exp ? 'Vòng ' . $exp->current_round : '—' }}</td>
                            <td>
                                @if($round?->submitter)
                                    <div>Gửi: {{ $round->submitter->name }}</div>
                                @endif
                                @if($round?->decider)
                                    <div class="text-muted">Duyệt: {{ $round->decider->name }}</div>
                                @endif
                            </td>
                            <td style="max-width: 240px;">
                                <div class="text-truncate" title="{{ $round?->reason }}">{{ $round?->reason ?? '—' }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">Chưa có bản ghi điều chỉnh nào khớp bộ lọc hiện tại.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="card-footer bg-white">{{ $records->links() }}</div>
        @endif
    </div>
@endsection
