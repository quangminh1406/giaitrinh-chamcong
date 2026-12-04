@extends('layouts.app')
@section('title', 'Trang chủ HR / Admin')
@section('page_title', 'Tổng quan hệ thống')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="text-muted small">Kỳ đang mở</div>
                <div class="fs-3 fw-bold text-primary mt-1">{{ $stats['open_periods'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="text-muted small">Nhà hàng hoạt động</div>
                <div class="fs-3 fw-bold text-dark mt-1">{{ $stats['restaurants'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="text-muted small">Nhân viên</div>
                <div class="fs-3 fw-bold text-dark mt-1">{{ number_format($stats['employees']) }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('approvals.index') }}" class="text-decoration-none">
                <div class="kpi-card {{ ($stats['pending_approvals'] ?? 0) > 0 ? 'border-warning bg-warning bg-opacity-10' : '' }}">
                    <div class="text-muted small">Giải trình chờ duyệt</div>
                    <div class="fs-3 fw-bold text-warning mt-1">{{ $stats['pending_approvals'] ?? 0 }}</div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <span class="fw-bold"><i class="bi bi-calendar-range me-2 text-primary"></i>Các kỳ dữ liệu gần đây</span>
                    <a href="{{ route('periods.index') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-cloud-upload me-1"></i>Upload Excel mới
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tên kỳ</th>
                                <th>Khoảng ngày</th>
                                <th>Hạn mặc định</th>
                                <th>Trạng thái</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPeriods as $p)
                                <tr>
                                    <td class="fw-semibold">{{ $p->name }}</td>
                                    <td>{{ $p->date_from->format('d/m/Y') }} – {{ $p->date_to->format('d/m/Y') }}</td>
                                    <td>{{ $p->default_deadline?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td>
                                        <span class="badge {{ $p->status === 'open' ? 'bg-success' : ($p->status === 'locked' ? 'bg-secondary' : 'bg-warning text-dark') }}">
                                            {{ $p->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('roster.index', ['period' => $p->id]) }}" class="btn btn-outline-primary btn-sm">Lịch ca</a>
                                        <a href="{{ route('periods.show', $p) }}" class="btn btn-outline-secondary btn-sm">Quản lý</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Chưa có kỳ dữ liệu nào. Bấm <strong>Upload Excel mới</strong> để nhập dữ liệu vân tay đầu tiên.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-lightning-charge me-2 text-warning"></i>Thao tác nhanh
                </div>
                <div class="card-body d-grid gap-2">
                    <a href="{{ route('periods.index') }}" class="btn btn-primary btn-touch text-start">
                        <i class="bi bi-file-earmark-arrow-up me-2"></i>Upload & Xem trước Excel vân tay
                    </a>
                    <a href="{{ route('approvals.index') }}" class="btn btn-warning btn-touch text-start fw-semibold">
                        <i class="bi bi-check2-square me-2"></i>Hàng đợi duyệt ({{ $stats['pending_approvals'] ?? 0 }} chờ duyệt)
                    </a>
                    <a href="{{ route('exports.index') }}" class="btn btn-success btn-touch text-start">
                        <i class="bi bi-file-earmark-spreadsheet me-2"></i>Xuất Excel giữ nguyên form gốc
                    </a>
                    <a href="{{ route('reports.index') }}" class="btn btn-outline-primary btn-touch text-start">
                        <i class="bi bi-bar-chart-line me-2"></i>Báo cáo & Thống kê điều chỉnh ca
                    </a>
                    <a href="{{ route('roster.index') }}" class="btn btn-outline-secondary btn-touch text-start">
                        <i class="bi bi-table me-2"></i>Xem lịch ca theo nhà hàng
                    </a>
                    @if($user->isAdmin())
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-dark btn-touch text-start">
                            <i class="bi bi-person-plus me-2"></i>Quản lý tài khoản & Gán nhà hàng
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($activePeriod && isset($restaurantProgress) && $restaurantProgress->isNotEmpty())
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-bold"><i class="bi bi-graph-up me-2 text-primary"></i>Tiến độ theo nhà hàng — {{ $activePeriod->name }}</span>
                    @if(($overdueCount ?? 0) > 0)
                        <span class="badge bg-danger ms-2">{{ $overdueCount }} nhà hàng trễ hạn</span>
                    @endif
                </div>
                <a href="{{ route('exports.index', ['period' => $activePeriod->id]) }}" class="btn btn-outline-success btn-sm">
                    Xuất Excel kỳ này →
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Nhà hàng</th>
                            <th>Hạn giải trình</th>
                            <th>Chờ duyệt</th>
                            <th>Từ chối</th>
                            <th>Đã duyệt</th>
                            <th>HR trực tiếp</th>
                            <th style="width: 180px;">Tiến độ xử lý</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($restaurantProgress as $row)
                            <tr class="{{ $row['is_overdue'] ? 'table-danger' : '' }}">
                                <td>
                                    <div class="fw-bold">{{ $row['restaurant']->code }}</div>
                                    <div class="text-muted">{{ $row['restaurant']->name }}</div>
                                </td>
                                <td class="text-nowrap">
                                    {{ $row['deadline']?->format('d/m/Y H:i') ?? '—' }}
                                    @if($row['is_overdue'])
                                        <span class="badge bg-danger d-block mt-1">Trễ hạn</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-warning text-dark">{{ $row['pending'] }}</span></td>
                                <td><span class="badge bg-danger">{{ $row['rejected'] }}</span></td>
                                <td><span class="badge bg-success">{{ $row['approved'] }}</span></td>
                                <td><span class="badge bg-info text-dark">{{ $row['hr_direct'] }}</span></td>
                                <td>
                                    <div class="progress" style="height: 14px;">
                                        <div class="progress-bar bg-success" style="width: {{ $row['resolved_percent'] }}%;">
                                            {{ $row['resolved_percent'] }}%
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('roster.index', ['period' => $activePeriod->id, 'restaurant' => $row['restaurant']->id]) }}" class="btn btn-outline-secondary btn-sm">Lịch ca</a>
                                    @if($row['pending'] > 0)
                                        <a href="{{ route('approvals.index', ['period' => $activePeriod->id, 'restaurant' => $row['restaurant']->id]) }}" class="btn btn-outline-primary btn-sm">Duyệt</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
