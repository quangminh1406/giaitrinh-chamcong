@extends('layouts.app')
@section('title', 'Trang chủ Nhà hàng')
@section('page_title', 'Tổng quan nhà hàng')

@section('content')
    @if($assignedRestaurants->isEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Tài khoản của bạn chưa được gán nhà hàng nào. Vui lòng liên hệ Admin để được phân quyền phạm vi nhà hàng.
        </div>
    @else
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="text-muted small">Kỳ đang mở hiện tại</div>
                    <h2 class="h5 fw-bold mb-1">
                        {{ $activePeriod ? $activePeriod->name : 'Chưa có kỳ dữ liệu nào đang mở' }}
                    </h2>
                    @if($activePeriod)
                        <div class="small text-muted">
                            Khoảng ngày: <strong>{{ $activePeriod->date_from->format('d/m/Y') }} – {{ $activePeriod->date_to->format('d/m/Y') }}</strong>
                            @if($activePeriod->default_deadline)
                                &nbsp;•&nbsp; Hạn mặc định: <strong class="text-danger">{{ $activePeriod->default_deadline->format('d/m/Y H:i') }}</strong>
                                ({{ $activePeriod->default_deadline->isFuture() ? 'còn ' . now()->diffForHumans($activePeriod->default_deadline, true) : 'đã quá hạn' }})
                            @endif
                        </div>
                    @endif
                </div>
                @if($activePeriod)
                    <a href="{{ route('roster.index', ['period' => $activePeriod->id]) }}" class="btn btn-primary btn-touch">
                        <i class="bi bi-table me-1"></i> Mở lịch ca ngay
                    </a>
                @endif
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="kpi-card">
                    <div class="text-muted small">Nhà hàng phụ trách</div>
                    <div class="fs-3 fw-bold text-primary">{{ $assignedRestaurants->count() }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('explanations.mine', ['status' => 'pending']) }}" class="text-decoration-none">
                    <div class="kpi-card">
                        <div class="text-muted small">Ô chờ HR duyệt</div>
                        <div class="fs-3 fw-bold text-warning">{{ $shiftStats['pending'] ?? 0 }}</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('explanations.mine', ['status' => 'rejected']) }}" class="text-decoration-none">
                    <div class="kpi-card {{ ($shiftStats['rejected'] ?? 0) > 0 ? 'border-danger bg-danger bg-opacity-10' : '' }}">
                        <div class="text-muted small">Bị từ chối cần bổ sung</div>
                        <div class="fs-3 fw-bold text-danger">{{ $shiftStats['rejected'] ?? 0 }}</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('explanations.mine', ['status' => 'approved']) }}" class="text-decoration-none">
                    <div class="kpi-card">
                        <div class="text-muted small">Đã duyệt</div>
                        <div class="fs-3 fw-bold text-success">{{ $shiftStats['approved'] ?? 0 }}</div>
                    </div>
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-shop me-2 text-primary"></i>Nhà hàng thuộc phạm vi của bạn</span>
                @if($activePeriod && $assignedRestaurants->count() > 1)
                    <a href="{{ route('roster.index', ['period' => $activePeriod->id, 'restaurant' => 'all']) }}" class="btn btn-outline-primary btn-sm">
                        Xem gộp tất cả nhà hàng
                    </a>
                @endif
            </div>
            <div class="list-group list-group-flush">
                @foreach($assignedRestaurants as $rest)
                    @php($pr = $periodRestaurants->firstWhere('restaurant_id', $rest->id))
                    @php($deadline = $pr?->effectiveDeadline() ?? $activePeriod?->default_deadline)
                    <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                        <div>
                            <div class="fw-bold">{{ $rest->code }} — {{ $rest->name }}</div>
                            @if($deadline)
                                <div class="small text-muted">
                                    Hạn giải trình: <strong>{{ $deadline->format('d/m/Y H:i') }}</strong>
                                    @if($pr?->deadline)
                                        <span class="badge bg-info text-dark ms-1">Hạn gia hạn riêng</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                        @if($activePeriod)
                            <a href="{{ route('roster.index', ['period' => $activePeriod->id, 'restaurant' => $rest->id]) }}" class="btn btn-outline-primary btn-touch">
                                Xem lịch ca <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
