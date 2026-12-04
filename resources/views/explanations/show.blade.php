@extends('layouts.app')
@section('title', 'Chi tiết giải trình #' . $explanation->id)
@section('page_title', 'Chi tiết giải trình #' . $explanation->id)

@section('content')
    @php($rec = $explanation->shiftRecord)
    @php($user = auth()->user())

    <div class="mb-3">
        <a href="{{ route('explanations.mine') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách giải trình
        </a>
        <a href="{{ route('roster.index', ['period' => $rec->period_id, 'restaurant' => $rec->restaurant_id]) }}" class="btn btn-outline-primary btn-sm ms-1">
            <i class="bi bi-table me-1"></i>Mở lịch ca
        </a>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span>Thông tin ô ca</span>
                    <span class="badge badge-status-{{ $explanation->status === 'withdrawn' ? 'expired' : $explanation->status }}">
                        {{ $explanation->statusLabel() }}
                    </span>
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">Nhân viên</dt>
                        <dd class="col-7 fw-bold">{{ $rec->employee->full_name }} ({{ $rec->employee->att_code }})</dd>
                        <dt class="col-5 text-muted">Nhà hàng</dt>
                        <dd class="col-7">{{ $rec->restaurant->code }} — {{ $rec->restaurant->name }}</dd>
                        <dt class="col-5 text-muted">Kỳ dữ liệu</dt>
                        <dd class="col-7">{{ $rec->period->name }}</dd>
                        <dt class="col-5 text-muted">Ngày làm việc</dt>
                        <dd class="col-7 fw-semibold">{{ $rec->work_date->format('d/m/Y') }}</dd>
                        <dt class="col-5 text-muted">Ca gốc → Hiện tại</dt>
                        <dd class="col-7"><code>{{ $rec->original_code }}</code> → <strong>{{ $rec->current_code }}</strong></dd>
                        <dt class="col-5 text-muted">Ca đang đề nghị</dt>
                        <dd class="col-7"><span class="badge bg-primary fs-6">{{ $explanation->requested_code }}</span></dd>
                        <dt class="col-5 text-muted">Số vòng</dt>
                        <dd class="col-7">Vòng {{ $explanation->current_round }}</dd>
                    </dl>

                    @if($user->isRestaurant() && $explanation->status === 'pending')
                        <hr>
                        <form method="POST" action="{{ route('explanations.withdraw', $explanation) }}" onsubmit="return confirm('Xác nhận rút giải trình này?')">
                            @csrf
                            <input type="hidden" name="version" value="{{ $rec->version }}">
                            <button type="submit" class="btn btn-outline-danger btn-touch w-100">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Rút giải trình đang chờ duyệt
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if($groupSiblings->isNotEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold py-2 small">
                        Các ô cùng gửi trong 1 lần ({{ $groupSiblings->count() + 1 }} ô)
                    </div>
                    <div class="list-group list-group-flush small">
                        @foreach($groupSiblings as $sib)
                            <a href="{{ route('explanations.show', $sib) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                                <span>{{ $sib->shiftRecord->employee->full_name }} ({{ $sib->shiftRecord->work_date->format('d/m/Y') }})</span>
                                <span class="badge badge-status-{{ $sib->status === 'withdrawn' ? 'expired' : $sib->status }}">{{ $sib->statusLabel() }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-7">
            <!-- Dong thoi gian cac vong -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold py-3">Dòng thời gian trao đổi ({{ $explanation->rounds->count() }} vòng)</div>
                <div class="card-body">
                    @foreach($explanation->rounds as $round)
                        <div class="border rounded p-3 mb-3 {{ $round->decision === 'rejected' ? 'border-danger' : ($round->decision === 'approved' ? 'border-success' : '') }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold">Vòng {{ $round->round_no }} — Đề nghị đổi sang <code>{{ $round->requested_code }}</code></span>
                                <small class="text-muted">{{ $round->submitted_at->format('d/m/Y H:i') }}</small>
                            </div>
                            <div class="small text-muted mb-1">Người gửi: {{ $round->submitter?->name }}</div>
                            <div class="p-2 bg-light rounded mb-2">{{ $round->reason }}</div>

                            @if($round->evidenceFiles->isNotEmpty())
                                <div class="small fw-semibold text-muted mb-1">Ảnh bằng chứng ({{ $round->evidenceFiles->count() }}):</div>
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    @foreach($round->evidenceFiles as $ev)
                                        <div class="text-center">
                                            <img src="{{ route('evidence.thumb', $ev) }}"
                                                 onclick="ExplanationFormHelper.openImageZoom('{{ route('evidence.show', $ev) }}', 'Vòng {{ $round->round_no }} — {{ $ev->original_name }} ({{ $ev->storedSizeKb() }})')"
                                                 class="border rounded shadow-sm" style="width:92px;height:74px;object-fit:cover;cursor:zoom-in;" alt="Ảnh bằng chứng">
                                            <div class="text-muted" style="font-size:10px;">{{ $ev->storedSizeKb() }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pt-2 border-top small">
                                @if($round->decision === 'rejected')
                                    <div class="text-danger fw-bold">
                                        <i class="bi bi-x-circle-fill me-1"></i>HR từ chối ({{ $round->decided_at?->format('d/m/Y H:i') }} — {{ $round->decider?->name }}):
                                    </div>
                                    <div class="text-danger mt-1">{{ $round->decision_reason }}</div>
                                @elseif($round->decision === 'approved')
                                    <div class="text-success fw-bold">
                                        <i class="bi bi-check-circle-fill me-1"></i>HR đồng ý duyệt ({{ $round->decided_at?->format('d/m/Y H:i') }} — {{ $round->decider?->name }})
                                    </div>
                                @else
                                    <span class="text-warning fw-semibold"><i class="bi bi-hourglass-split me-1"></i>Đang chờ HR xét duyệt</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Form gui bo sung neu bi tu choi (hoac HR mo lai sau qua han) -->
            @if($user->isRestaurant() && in_array($explanation->status, ['rejected', 'expired'], true))
                <div class="card border-danger shadow-sm">
                    <div class="card-header bg-danger bg-opacity-10 text-danger fw-bold py-3">
                        Gửi giải trình bổ sung — Vòng {{ $explanation->current_round + 1 }}
                    </div>
                    <div class="card-body">
                        @if(!$deadlineCheck['allowed'])
                            <div class="alert alert-secondary small mb-0">{{ $deadlineCheck['reason'] }}</div>
                        @else
                            <form method="POST"
                                  action="{{ route('explanations.resubmit', $explanation) }}"
                                  enctype="multipart/form-data"
                                  data-gt-explanation-form
                                  data-draft-key="gt_draft_resubmit_exp{{ $explanation->id }}"
                                  data-max-files="{{ $maxEvidenceFiles }}">
                                @csrf
                                <input type="hidden" name="version" value="{{ $rec->version }}">
                                <div class="alert alert-danger small py-2 d-none" data-gt-error-box></div>
                                <div class="small text-success mb-2 d-none" data-gt-draft-status></div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Ca đúng đề nghị (*)</label>
                                    <div class="mb-1" data-gt-recent-codes></div>
                                    <select name="requested_code" class="form-select" required data-gt-code-select>
                                        @foreach($shiftCodes as $sc)
                                            @if($sc->code !== $rec->current_code)
                                                <option value="{{ $sc->code }}" @selected($explanation->requested_code === $sc->code)>
                                                    {{ $sc->code }}{{ $sc->label ? ' — ' . $sc->label : '' }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Lý do bổ sung (*)</label>
                                    @if(!empty($reasonTemplates))
                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                            @foreach($reasonTemplates as $tpl)
                                                <button type="button" class="btn btn-light border btn-sm py-0 px-2" style="font-size:12px;" data-gt-template="{{ $tpl }}">{{ $tpl }}</button>
                                            @endforeach
                                        </div>
                                    @endif
                                    <textarea name="reason" rows="3" class="form-control" required placeholder="Giải trình bổ sung theo phản hồi của HR..." data-gt-reason></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Đính kèm thêm ảnh (0–{{ $maxEvidenceFiles }} ảnh, không bắt buộc)</label>
                                    <div class="d-flex gap-2 mb-2">
                                        <label class="btn btn-outline-secondary btn-touch flex-fill d-flex align-items-center justify-content-center gap-1 mb-0" style="cursor:pointer;">
                                            <i class="bi bi-camera"></i> Chụp ảnh
                                            <input type="file" accept="image/*" capture="environment" class="d-none" data-gt-file-input>
                                        </label>
                                        <label class="btn btn-outline-secondary btn-touch flex-fill d-flex align-items-center justify-content-center gap-1 mb-0" style="cursor:pointer;">
                                            <i class="bi bi-images"></i> Thư viện
                                            <input type="file" accept="image/*" multiple class="d-none" data-gt-file-input>
                                        </label>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2" data-gt-preview-list></div>
                                </div>

                                <div class="progress mb-3 d-none" style="height: 16px;" data-gt-progress-wrap>
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%;" data-gt-progress-bar>0%</div>
                                </div>

                                <button type="submit" class="btn btn-danger btn-touch w-100 fw-semibold" data-gt-submit-btn>
                                    <i class="bi bi-send-fill me-1"></i>Gửi bổ sung vòng {{ $explanation->current_round + 1 }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
