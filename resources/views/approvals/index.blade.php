@extends('layouts.app')
@section('title', 'Hàng đợi xét duyệt giải trình')
@section('page_title', 'Hàng đợi xét duyệt (HR)')

@section('content')
    @php($curr = $filters['status'])
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('approvals.index', ['status' => 'pending']) }}" class="btn btn-sm {{ $curr === 'pending' ? 'btn-warning fw-bold' : 'btn-outline-warning text-dark' }}">
            ⏳ Chờ duyệt ({{ $counts['pending'] ?? 0 }})
        </a>
        <a href="{{ route('approvals.index', ['status' => 'rejected']) }}" class="btn btn-sm {{ $curr === 'rejected' ? 'btn-danger' : 'btn-outline-danger' }}">
            ❗ Đã từ chối ({{ $counts['rejected'] ?? 0 }})
        </a>
        <a href="{{ route('approvals.index', ['status' => 'approved']) }}" class="btn btn-sm {{ $curr === 'approved' ? 'btn-success' : 'btn-outline-success' }}">
            ✔ Đã duyệt ({{ $counts['approved'] ?? 0 }})
        </a>
        <a href="{{ route('approvals.index', ['status' => 'expired']) }}" class="btn btn-sm {{ $curr === 'expired' ? 'btn-secondary' : 'btn-outline-secondary' }}">
            🔒 Quá hạn ({{ $counts['expired'] ?? 0 }})
        </a>
        <a href="{{ route('approvals.index', ['status' => 'all']) }}" class="btn btn-sm {{ $curr === 'all' ? 'btn-dark' : 'btn-outline-dark' }}">
            Tất cả ({{ array_sum($counts) }})
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="status" value="{{ $curr }}">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Kỳ dữ liệu</label>
                    <select name="period" class="form-select form-select-sm">
                        <option value="">Tất cả kỳ</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((string) $filters['period'] === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Nhà hàng</label>
                    <select name="restaurant" class="form-select form-select-sm">
                        <option value="">Tất cả nhà hàng</option>
                        @foreach($restaurants as $r)
                            <option value="{{ $r->id }}" @selected((string) $filters['restaurant'] === (string) $r->id)>{{ $r->code }} — {{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Vòng</label>
                    <select name="round" class="form-select form-select-sm">
                        <option value="">Tất cả</option>
                        <option value="1" @selected($filters['round'] === '1')>Vòng 1</option>
                        <option value="2+" @selected($filters['round'] === '2+')>Vòng 2+ (Bổ sung)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Nhân viên</label>
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Tên, mã CC, mã NV...">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Lọc</button>
                </div>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('approvals.bulk') }}" id="bulkApprovalForm">
        @csrf
        <input type="hidden" name="action" id="bulkActionInput" value="approve">
        <input type="hidden" name="decision_reason" id="bulkRejectReasonHidden" value="">

        <div class="card border-0 shadow-sm">
            @if($curr === 'pending' && $explanations->isNotEmpty())
                <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="small text-muted">Sắp xếp theo thứ tự gửi trước xử lý trước (FIFO). Tích chọn nhiều dòng để duyệt hàng loạt.</div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-success btn-sm fw-semibold" onclick="submitBulkApprove()">
                            <i class="bi bi-check2-all me-1"></i>Duyệt đã chọn
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#bulkRejectModal">
                            <i class="bi bi-x-circle me-1"></i>Từ chối đã chọn
                        </button>
                    </div>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            @if($curr === 'pending')
                                <th style="width: 36px;"><input type="checkbox" class="form-check-input" onclick="toggleAllChecks(this)"></th>
                            @endif
                            <th>Nhà hàng</th>
                            <th>Nhân viên</th>
                            <th>Ngày ca</th>
                            <th>Ca hiện tại → Đề nghị</th>
                            <th>Vòng / Ảnh</th>
                            <th>Lý do gửi</th>
                            <th>Thời gian gửi</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($explanations as $exp)
                            @php($rec = $exp->shiftRecord)
                            @php($lr = $exp->latestRound)
                            <tr>
                                @if($curr === 'pending')
                                    <td>
                                        <input type="checkbox" name="explanation_ids[]" value="{{ $exp->id }}" class="form-check-input bulk-item-check">
                                    </td>
                                @endif
                                <td><span class="badge bg-light text-dark border">{{ $rec->restaurant->code }}</span></td>
                                <td>
                                    <div class="fw-semibold">{{ $rec->employee->full_name }}</div>
                                    <small class="text-muted">{{ $rec->employee->att_code }}</small>
                                </td>
                                <td class="text-nowrap">{{ $rec->work_date->format('d/m/Y') }}</td>
                                <td class="text-nowrap">
                                    <code>{{ $rec->current_code }}</code> → <strong class="text-primary fs-6">{{ $exp->requested_code }}</strong>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge {{ $exp->current_round > 1 ? 'bg-danger' : 'bg-light text-dark border' }}">Vòng {{ $exp->current_round }}</span>
                                    @if($lr && $lr->evidenceFiles->isNotEmpty())
                                        <span class="badge bg-info text-dark"><i class="bi bi-paperclip"></i> {{ $lr->evidenceFiles->count() }}</span>
                                    @endif
                                </td>
                                <td style="max-width: 240px;">
                                    <div class="small text-truncate" title="{{ $lr?->reason }}">{{ $lr?->reason }}</div>
                                </td>
                                <td class="small text-muted text-nowrap">{{ $lr?->submitted_at?->format('d/m H:i') }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('approvals.show', $exp) }}" class="btn btn-primary btn-sm">
                                        {{ $exp->status === 'pending' ? 'Xem & Duyệt' : 'Chi tiết' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $curr === 'pending' ? 9 : 8 }}" class="text-center text-muted py-5">
                                    <i class="bi bi-check2-circle fs-2 d-block mb-2 text-success"></i>
                                    Không có giải trình nào trong hàng đợi này.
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
    </form>

    <!-- Modal Tu choi hang loat (bat buoc ly do chung) -->
    <div class="modal fade" id="bulkRejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-danger">Từ chối hàng loạt (Bắt buộc nhập lý do chung)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small fw-semibold">Lý do từ chối gửi tới các nhà hàng (*)</label>
                    <textarea id="bulkRejectReasonText" rows="3" class="form-control" placeholder="VD: Thiếu bảng phân ca có chữ ký quản lý..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="button" class="btn btn-danger btn-sm fw-semibold" onclick="submitBulkReject()">Xác nhận từ chối đã chọn</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleAllChecks(master) {
            document.querySelectorAll('.bulk-item-check').forEach(cb => cb.checked = master.checked);
        }
        function getSelectedCount() {
            return document.querySelectorAll('.bulk-item-check:checked').length;
        }
        function submitBulkApprove() {
            const c = getSelectedCount();
            if (c === 0) { alert('Vui lòng tích chọn ít nhất 1 giải trình.'); return; }
            if (!confirm('Xác nhận ĐỒNG Ý DUYỆT ' + c + ' giải trình đã chọn? Ca hiện hành sẽ tự động cập nhật ngay.')) return;
            document.getElementById('bulkActionInput').value = 'approve';
            document.getElementById('bulkApprovalForm').submit();
        }
        function submitBulkReject() {
            const c = getSelectedCount();
            if (c === 0) { alert('Vui lòng tích chọn ít nhất 1 giải trình.'); return; }
            const reason = (document.getElementById('bulkRejectReasonText').value || '').trim();
            if (reason.length < 3) { alert('Bắt buộc nhập lý do từ chối chung (tối thiểu 3 ký tự).'); return; }
            document.getElementById('bulkActionInput').value = 'reject';
            document.getElementById('bulkRejectReasonHidden').value = reason;
            document.getElementById('bulkApprovalForm').submit();
        }
    </script>
@endsection
