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
                    <a href="{{ route('roster.index') }}" class="btn btn-outline-primary btn-touch text-start">
                        <i class="bi bi-table me-2"></i>Xem lịch ca theo nhà hàng
                    </a>
                    @if($user->isAdmin())
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-dark btn-touch text-start">
                            <i class="bi bi-person-plus me-2"></i>Quản lý tài khoản & Gán nhà hàng
                        </a>
                    @endif
                    <a href="{{ route('admin.audit.index') }}" class="btn btn-outline-secondary btn-touch text-start">
                        <i class="bi bi-journal-text me-2"></i>Xem nhật ký thao tác hệ thống
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
