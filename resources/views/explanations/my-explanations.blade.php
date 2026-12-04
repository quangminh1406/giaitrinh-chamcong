@extends('layouts.app')
@section('title', 'Giải trình của tôi')
@section('page_title', 'Danh sách giải trình ca làm việc')

@section('content')
    <!-- Bo loc nhanh theo trang thai -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        @php($curr = $filters['status'])
        <a href="{{ route('explanations.mine') }}" class="btn btn-sm {{ $curr === '' ? 'btn-dark' : 'btn-outline-secondary' }}">
            Tất cả ({{ array_sum($statusCounts) }})
        </a>
        <a href="{{ route('explanations.mine', array_merge($filters, ['status' => 'pending'])) }}" class="btn btn-sm {{ $curr === 'pending' ? 'btn-warning' : 'btn-outline-warning text-dark' }}">
            ⏳ Chờ duyệt ({{ $statusCounts['pending'] ?? 0 }})
        </a>
        <a href="{{ route('explanations.mine', array_merge($filters, ['status' => 'rejected'])) }}" class="btn btn-sm {{ $curr === 'rejected' ? 'btn-danger' : 'btn-outline-danger' }}">
            ❗ Bị từ chối ({{ $statusCounts['rejected'] ?? 0 }})
        </a>
        <a href="{{ route('explanations.mine', array_merge($filters, ['status' => 'approved'])) }}" class="btn btn-sm {{ $curr === 'approved' ? 'btn-success' : 'btn-outline-success' }}">
            ✔ Đã duyệt ({{ $statusCounts['approved'] ?? 0 }})
        </a>
        <a href="{{ route('explanations.mine', array_merge($filters, ['status' => 'withdrawn'])) }}" class="btn btn-sm {{ $curr === 'withdrawn' ? 'btn-secondary' : 'btn-outline-secondary' }}">
            Đã rút ({{ $statusCounts['withdrawn'] ?? 0 }})
        </a>
        <a href="{{ route('explanations.mine', array_merge($filters, ['status' => 'expired'])) }}" class="btn btn-sm {{ $curr === 'expired' ? 'btn-secondary' : 'btn-outline-secondary' }}">
            🔒 Quá hạn ({{ $statusCounts['expired'] ?? 0 }})
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Kỳ dữ liệu</label>
                    <select name="period" class="form-select form-select-sm">
                        <option value="">Tất cả các kỳ</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((string) $filters['period'] === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Nhà hàng</label>
                    <select name="restaurant" class="form-select form-select-sm">
                        <option value="">Tất cả nhà hàng được gán</option>
                        @foreach($restaurants as $r)
                            <option value="{{ $r->id }}" @selected((string) $filters['restaurant'] === (string) $r->id)>{{ $r->code }} — {{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Tìm nhân viên</label>
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Tên hoặc mã chấm công...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Lọc</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nhân viên / Nhà hàng</th>
                        <th>Ngày ca</th>
                        <th>Đề nghị đổi</th>
                        <th>Vòng</th>
                        <th>Lý do gần nhất</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($explanations as $exp)
                        @php($rec = $exp->shiftRecord)
                        @php($lr = $exp->latestRound)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $rec->employee->full_name }}</div>
                                <small class="text-muted">{{ $rec->employee->att_code }} • {{ $rec->restaurant->code }}</small>
                            </td>
                            <td class="text-nowrap">{{ $rec->work_date->format('d/m/Y') }}</td>
                            <td class="text-nowrap">
                                <code>{{ $rec->original_code }}</code> → <strong class="text-primary">{{ $exp->requested_code }}</strong>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">Vòng {{ $exp->current_round }}</span>
                                @if($lr && $lr->evidenceFiles->isNotEmpty())
                                    <span class="badge bg-info text-dark" title="Số ảnh đính kèm"><i class="bi bi-paperclip"></i> {{ $lr->evidenceFiles->count() }}</span>
                                @endif
                            </td>
                            <td style="max-width: 280px;">
                                <div class="small text-truncate" title="{{ $lr?->reason }}">{{ $lr?->reason }}</div>
                                @if($exp->status === 'rejected' && $lr?->decision_reason)
                                    <div class="small text-danger fw-semibold text-truncate" title="{{ $lr->decision_reason }}">
                                        HR từ chối: {{ $lr->decision_reason }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-status-{{ $exp->status === 'withdrawn' ? 'expired' : $exp->status }}">
                                    {{ $exp->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('explanations.show', $exp) }}" class="btn btn-outline-primary btn-sm">
                                    {{ $exp->status === 'rejected' ? 'Xem & Bổ sung' : 'Chi tiết' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Chưa có giải trình nào khớp bộ lọc. Vào <a href="{{ route('roster.index') }}">Lịch ca làm việc</a> và bấm vào ô ca cần điều chỉnh để gửi giải trình.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($explanations->hasPages())
            <div class="card-footer bg-white">{{ $explanations->links() }}</div>
        @endif
    </div>
@endsection
