@extends('layouts.app')
@section('title', 'Xét duyệt giải trình #' . $explanation->id)
@section('page_title', 'Xét duyệt giải trình #' . $explanation->id)

@section('content')
    @php($rec = $explanation->shiftRecord)
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <a href="{{ route('approvals.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Quay lại hàng đợi duyệt
            </a>
            <a href="{{ route('roster.index', ['period' => $rec->period_id, 'restaurant' => $rec->restaurant_id]) }}" class="btn btn-outline-primary btn-sm ms-1">
                <i class="bi bi-table me-1"></i>Xem trên lịch ca
            </a>
        </div>
        @if($nextPending)
            <a href="{{ route('approvals.show', $nextPending) }}" class="btn btn-outline-dark btn-sm">
                Giải trình chờ tiếp theo (#{{ $nextPending->id }}) →
            </a>
        @endif
    </div>

    <div class="row g-3">
        <!-- Cot trai: So sanh ca, lich su nhieu vong & anh bang chung -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">{{ $rec->employee->full_name }} <span class="text-muted fw-normal fs-6">({{ $rec->employee->att_code }})</span></h2>
                            <div class="small text-muted">
                                Nhà hàng: <strong>{{ $rec->restaurant->code }}</strong> — {{ $rec->restaurant->name }}
                                • Kỳ: <strong>{{ $rec->period->name }}</strong>
                                • Ngày: <strong class="text-dark">{{ $rec->work_date->format('d/m/Y') }}</strong>
                            </div>
                        </div>
                        <span class="badge badge-status-{{ $explanation->status === 'withdrawn' ? 'expired' : $explanation->status }} fs-6">
                            {{ $explanation->statusLabel() }}
                        </span>
                    </div>

                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-3 bg-light border rounded">
                                <div class="small text-muted">Ca gốc (Excel)</div>
                                <div class="fs-4 fw-bold">{{ $rec->original_code }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light border rounded">
                                <div class="small text-muted">Ca hiện hành</div>
                                <div class="fs-4 fw-bold text-secondary">{{ $rec->current_code }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-primary bg-opacity-10 border border-primary rounded">
                                <div class="small text-primary fw-semibold">Đề nghị đổi sang</div>
                                <div class="fs-4 fw-bold text-primary">{{ $explanation->requested_code }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dong thoi gian cac vong -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold py-3">Lịch sử trao đổi ({{ $explanation->rounds->count() }} vòng)</div>
                <div class="card-body">
                    @foreach($explanation->rounds as $round)
                        <div class="border rounded p-3 mb-3 {{ $round->decision === 'rejected' ? 'border-danger' : ($round->decision === 'approved' ? 'border-success' : 'border-warning') }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold">Vòng {{ $round->round_no }} — Đề nghị: <code>{{ $round->requested_code }}</code></span>
                                <small class="text-muted">{{ $round->submitted_at->format('d/m/Y H:i') }} ({{ $round->submitter?->name }})</small>
                            </div>
                            <div class="p-2 bg-light rounded mb-2">{{ $round->reason }}</div>

                            @if($round->evidenceFiles->isNotEmpty())
                                <div class="small fw-semibold text-muted mb-1">Ảnh bằng chứng (bấm để phóng to):</div>
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    @foreach($round->evidenceFiles as $ev)
                                        <div class="text-center">
                                            <img src="{{ route('evidence.thumb', $ev) }}"
                                                 onclick="ExplanationFormHelper.openImageZoom('{{ route('evidence.show', $ev) }}', 'Vòng {{ $round->round_no }} — {{ $ev->original_name }}')"
                                                 class="border rounded shadow-sm" style="width:104px;height:82px;object-fit:cover;cursor:zoom-in;" alt="Ảnh bằng chứng">
                                            <div class="text-muted" style="font-size:10px;">{{ $ev->width }}×{{ $ev->height }} • {{ $ev->storedSizeKb() }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="small text-muted fst-italic">Không đính kèm ảnh bằng chứng.</div>
                            @endif

                            @if($round->decision === 'rejected')
                                <div class="small text-danger fw-semibold mt-2 pt-2 border-top">
                                    <i class="bi bi-x-circle-fill me-1"></i>HR từ chối ({{ $round->decider?->name }}, {{ $round->decided_at?->format('d/m/Y H:i') }}): {{ $round->decision_reason }}
                                </div>
                            @elseif($round->decision === 'approved')
                                <div class="small text-success fw-semibold mt-2 pt-2 border-top">
                                    <i class="bi bi-check-circle-fill me-1"></i>HR đã duyệt ({{ $round->decider?->name }}, {{ $round->decided_at?->format('d/m/Y H:i') }})
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Cot phai: Quyet dinh cua HR + Ghi chu noi bo + Audit Log -->
        <div class="col-lg-5">
            @if($explanation->status === 'pending')
                <div class="card border-primary shadow-sm mb-3">
                    <div class="card-header bg-primary text-white fw-bold py-3">
                        <i class="bi bi-gavel me-1"></i>Quyết định của Nhân sự (HR)
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Ghi chú nội bộ HR (nhà hàng KHÔNG nhìn thấy — tùy chọn)</label>
                            <textarea id="hrNoteShared" rows="2" class="form-control form-control-sm" placeholder="Ghi chú nội bộ cho HR...">{{ $explanation->hr_internal_note }}</textarea>
                        </div>

                        <!-- Form DONG Y -->
                        <form method="POST" action="{{ route('approvals.approve', $explanation) }}" class="mb-3"
                              onsubmit="this.querySelector('[name=hr_internal_note]').value = document.getElementById('hrNoteShared').value;">
                            @csrf
                            <input type="hidden" name="version" value="{{ $rec->version }}">
                            <input type="hidden" name="hr_internal_note" value="">
                            <div class="d-grid gap-2">
                                <button type="submit" name="go_next" value="1" class="btn btn-success btn-touch fw-bold">
                                    <i class="bi bi-check-circle-fill me-1"></i>ĐỒNG Ý DUYỆT ({{ $rec->current_code }} → {{ $explanation->requested_code }}) & Tiếp theo
                                </button>
                                <button type="submit" name="go_next" value="0" class="btn btn-outline-success btn-sm">
                                    Đồng ý duyệt & Quay lại danh sách
                                </button>
                            </div>
                        </form>

                        <hr>

                        <!-- Form TU CHOI (bat buoc ly do) -->
                        <form method="POST" action="{{ route('approvals.reject', $explanation) }}"
                              onsubmit="this.querySelector('[name=hr_internal_note]').value = document.getElementById('hrNoteShared').value;">
                            @csrf
                            <input type="hidden" name="version" value="{{ $rec->version }}">
                            <input type="hidden" name="hr_internal_note" value="">
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-danger">Lý do từ chối (Bắt buộc — sẽ gửi cho nhà hàng) *</label>
                                <textarea name="decision_reason" rows="3" class="form-control" required placeholder="VD: Ảnh chụp bị mờ, không thấy rõ ngày và chữ ký quản lý..."></textarea>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" name="go_next" value="1" class="btn btn-danger btn-touch fw-bold">
                                    <i class="bi bi-x-circle-fill me-1"></i>TỪ CHỐI & Yêu cầu nhà hàng bổ sung
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="fw-bold mb-1">Trạng thái: {{ $explanation->statusLabel() }}</div>
                        @if($explanation->hr_internal_note)
                            <div class="small p-2 bg-warning bg-opacity-10 border rounded mt-2">
                                <strong>Ghi chú nội bộ HR:</strong> {{ $explanation->hr_internal_note }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Audit Log cua rieng o nay -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-2 small">Nhật ký thao tác của ô ca này</div>
                <div class="list-group list-group-flush small">
                    @forelse($cellAuditLogs as $log)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <code>{{ $log->action }}</code>
                                <span class="text-muted">{{ $log->created_at->format('d/m H:i') }}</span>
                            </div>
                            <div class="text-muted">{{ $log->user?->name ?? 'Hệ thống' }}</div>
                        </div>
                    @empty
                        <div class="list-group-item text-muted">Chưa có bản ghi nhật ký.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
