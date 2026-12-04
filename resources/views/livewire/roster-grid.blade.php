<div>
    <!-- Thanh chon ky, nha hang & bo loc -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-4 col-lg-3">
                    <label class="form-label small fw-semibold mb-1">Kỳ dữ liệu</label>
                    <select wire:model.live="periodId" class="form-select">
                        @forelse($periods as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->statusLabel() }})</option>
                        @empty
                            <option value="">-- Chưa có kỳ dữ liệu --</option>
                        @endforelse
                    </select>
                </div>

                <div class="col-md-4 col-lg-3">
                    <label class="form-label small fw-semibold mb-1">Nhà hàng</label>
                    <select wire:model.live="restaurantId" class="form-select">
                        @if($restaurants->count() > 1)
                            <option value="">Tất cả nhà hàng được gán ({{ $restaurants->count() }})</option>
                        @endif
                        @foreach($restaurants as $r)
                            <option value="{{ $r->id }}">{{ $r->code }} — {{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-lg-2">
                    <label class="form-label small fw-semibold mb-1">Tìm nhân viên</label>
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Tên, mã CC, mã NV...">
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold mb-1">Trạng thái</label>
                    <select wire:model.live="statusFilter" class="form-select">
                        <option value="">Tất cả</option>
                        <option value="ok">Bình thường (OK)</option>
                        <option value="pending">Chờ duyệt</option>
                        <option value="rejected">Bị từ chối</option>
                        <option value="approved">Đã duyệt</option>
                        <option value="expired">Quá hạn</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2 d-flex align-items-center justify-content-between gap-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="onlyChanged" wire:model.live="onlyChanged">
                        <label class="form-check-label small" for="onlyChanged">Có giải trình</label>
                    </div>
                </div>
            </div>

            @if($period)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top small">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="text-muted">Khoảng ngày:</span>
                        <strong>{{ $period->date_from->format('d/m/Y') }} – {{ $period->date_to->format('d/m/Y') }}</strong>
                        <span class="badge {{ $period->status === 'open' ? 'bg-success' : 'bg-secondary' }}">{{ $period->statusLabel() }}</span>
                        <span class="text-muted">• <strong>{{ count($employeeRows) }}</strong> nhân viên</span>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if($effectiveDeadline)
                            <span class="{{ $effectiveDeadline->isPast() ? 'text-danger' : 'text-primary' }} fw-semibold">
                                <i class="bi bi-clock me-1"></i>
                                Hạn: {{ $effectiveDeadline->format('d/m/Y H:i') }}
                                ({{ $effectiveDeadline->isFuture() ? 'còn ' . now()->diffForHumans($effectiveDeadline, true) : 'đã hết hạn' }})
                            </span>
                        @endif

                        @if($user->isRestaurant() && $period->status === 'open')
                            <button type="button" wire:click="toggleMultiMode" class="btn btn-sm {{ $multiSelectMode ? 'btn-primary' : 'btn-outline-primary' }}">
                                <i class="bi bi-ui-checks-grid me-1"></i>
                                {{ $multiSelectMode ? 'Đang chọn nhiều ô (' . count($selectedBatchIds) . ')' : 'Chọn nhiều ô' }}
                            </button>
                            @if($multiSelectMode && count($selectedBatchIds) > 0)
                                <button type="button" wire:click="openBatchDrawer" class="btn btn-sm btn-success fw-semibold">
                                    <i class="bi bi-send me-1"></i>Giải trình {{ count($selectedBatchIds) }} ô
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($multiSelectMode)
        <div class="alert alert-primary py-2 small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <i class="bi bi-info-circle me-1"></i>
                <strong>Chế độ chọn nhiều ô:</strong> Chạm vào các ô màu trắng (OK) để chọn nhiều ngày giải trình chung 1 lý do và bộ ảnh.
            </div>
            @if(count($selectedBatchIds) > 0)
                <button type="button" wire:click="openBatchDrawer" class="btn btn-primary btn-sm fw-semibold">
                    Tiếp tục gửi ({{ count($selectedBatchIds) }} ô) →
                </button>
            @endif
        </div>
    @endif

    <div wire:loading.flex class="align-items-center gap-2 text-primary small mb-2">
        <div class="spinner-border spinner-border-sm"></div> Đang tải lịch ca...
    </div>

    @if(!$period)
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                Chưa có kỳ dữ liệu nào trong phạm vi của bạn.
            </div>
        </div>
    @elseif(empty($employeeRows))
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-search fs-1 d-block mb-2"></i>
                Không tìm thấy nhân viên nào khớp bộ lọc hiện tại.
            </div>
        </div>
    @else
        <!-- PC & iPad: Bang giong Excel goc co co dinh cot & header -->
        <div class="d-none d-md-block">
            <div class="roster-table-wrap shadow-sm">
                <table class="table roster-table">
                    <thead>
                        <tr>
                            <th class="sticky-col-1">Mã CC</th>
                            <th class="sticky-col-2">Họ tên {{ $isMultiRestaurantView ? '/ Nhà hàng' : '' }}</th>
                            @foreach($dates as $d)
                                <th class="{{ $d['is_weekend'] ? 'weekend-col' : '' }}">
                                    <div>{{ $d['label'] }}</div>
                                    <small class="text-muted fw-normal">{{ $d['weekday'] }}</small>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($employeeRows as $row)
                            <tr>
                                <td class="sticky-col-1">
                                    <div class="fw-semibold">{{ $row['employee']->att_code }}</div>
                                    @if($row['employee']->emp_code)
                                        <small class="text-muted">{{ $row['employee']->emp_code }}</small>
                                    @endif
                                </td>
                                <td class="sticky-col-2">
                                    <div class="fw-semibold text-truncate" title="{{ $row['employee']->full_name }}">{{ $row['employee']->full_name }}</div>
                                    @if($isMultiRestaurantView)
                                        <span class="badge bg-light text-dark border">{{ $row['restaurant']->code }}</span>
                                    @endif
                                </td>
                                @foreach($dates as $d)
                                    @php($cell = $row['cells'][$d['date']] ?? null)
                                    @php($isBatchSelected = $cell && in_array($cell->id, $selectedBatchIds, true))
                                    <td class="{{ $d['is_weekend'] ? 'weekend-col' : '' }}">
                                        @if(!$cell || $cell->isEmptyCell())
                                            <button type="button" class="shift-cell-btn status-empty" disabled title="Ô trống — không được giải trình">
                                                ---
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="selectCell({{ $cell->id }})"
                                                class="shift-cell-btn status-{{ $cell->status }} {{ $isBatchSelected ? 'cell-multi-selected' : '' }}"
                                                title="Ngày {{ $d['full'] }} • Ca: {{ $cell->current_code }}"
                                            >
                                                <span>
                                                    @if($isBatchSelected)☑@elseif($cell->status === 'pending')⏳@elseif($cell->status === 'rejected')❗@elseif($cell->status === 'approved')✔@elseif($cell->status === 'expired')🔒@endif
                                                    {{ $cell->current_code }}
                                                </span>
                                                @if($cell->openExplanation)
                                                    <small style="font-size:10px;">→{{ $cell->openExplanation->requested_code }}</small>
                                                @elseif($cell->original_code !== $cell->current_code)
                                                    <small style="font-size:10px;">gốc {{ $cell->original_code }}</small>
                                                @endif
                                            </button>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile (< 768px): Dang the theo nhan vien + dai ngay cuon ngang -->
        <div class="d-md-none">
            @foreach($employeeRows as $row)
                <div class="card border-0 shadow-sm mb-2">
                    <div class="card-body p-3">
                        <div class="fw-bold">{{ $row['employee']->full_name }}</div>
                        <div class="small text-muted mb-2">
                            Mã CC: {{ $row['employee']->att_code }}
                            @if($isMultiRestaurantView)
                                • <span class="badge bg-light text-dark border">{{ $row['restaurant']->code }}</span>
                            @endif
                        </div>

                        <div class="mobile-day-strip">
                            @foreach($dates as $d)
                                @php($cell = $row['cells'][$d['date']] ?? null)
                                @php($isBatchSelected = $cell && in_array($cell->id, $selectedBatchIds, true))
                                <div class="mobile-day-item">
                                    <div class="small text-muted mb-1" style="font-size:11px;">{{ $d['label'] }} ({{ $d['weekday'] }})</div>
                                    @if(!$cell || $cell->isEmptyCell())
                                        <button type="button" class="shift-cell-btn status-empty" disabled>---</button>
                                    @else
                                        <button type="button" wire:click="selectCell({{ $cell->id }})" class="shift-cell-btn status-{{ $cell->status }} {{ $isBatchSelected ? 'cell-multi-selected' : '' }}">
                                            <span>
                                                @if($isBatchSelected)☑@elseif($cell->status === 'pending')⏳@elseif($cell->status === 'rejected')❗@elseif($cell->status === 'approved')✔@endif
                                                {{ $cell->current_code }}
                                            </span>
                                            @if($cell->openExplanation)
                                                <small style="font-size:10px;">→{{ $cell->openExplanation->requested_code }}</small>
                                            @endif
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Chu thich mau trang thai -->
        <div class="d-flex flex-wrap gap-3 small text-muted mt-3">
            <span><span class="badge badge-status-ok">OK</span> Bình thường</span>
            <span><span class="badge badge-status-pending">⏳ Chờ duyệt</span></span>
            <span><span class="badge badge-status-rejected">❗ Từ chối (cần bổ sung)</span></span>
            <span><span class="badge badge-status-approved">✔ Đã duyệt</span></span>
            <span><span class="badge badge-status-expired">🔒 Quá hạn</span></span>
            <span><span class="badge bg-light text-muted border">---</span> Ô trống (không giải trình)</span>
        </div>
    @endif

    <!-- SIDE SHEET (PC) / BOTTOM SHEET (MOBILE): GIAI TRINH 1 O -->
    @if($selectedRecord)
        @php($exp = $selectedRecord->latestExplanation)
        <div class="offcanvas-backdrop fade show" wire:click="closeDrawer"></div>
        <div class="offcanvas offcanvas-end show roster-drawer" tabindex="-1" style="visibility: visible;">
            <div class="offcanvas-header border-bottom">
                <h5 class="offcanvas-title fw-bold">Giải trình ca làm việc</h5>
                <button type="button" class="btn-close" wire:click="closeDrawer"></button>
            </div>
            <div class="offcanvas-body">
                <div class="p-3 bg-light rounded border mb-3">
                    <div class="fw-bold fs-6">{{ $selectedRecord->employee->full_name }}</div>
                    <div class="small text-muted">
                        Mã CC: <strong>{{ $selectedRecord->employee->att_code }}</strong>
                        • Nhà hàng: <strong>{{ $selectedRecord->restaurant->code }}</strong>
                    </div>
                    <div class="small text-muted mt-1">
                        Ngày: <strong>{{ $selectedRecord->work_date->format('d/m/Y') }}</strong>
                        • Ca gốc: <code>{{ $selectedRecord->original_code }}</code>
                        • Hiện tại: <strong class="text-primary">{{ $selectedRecord->current_code }}</strong>
                        • <span class="badge badge-status-{{ $selectedRecord->status }}">{{ strtoupper($selectedRecord->status) }}</span>
                    </div>
                </div>

                {{-- Lich su cac vong truoc neu co --}}
                @if($exp && $exp->rounds->isNotEmpty())
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small text-uppercase text-muted">Lịch sử giải trình ({{ $exp->rounds->count() }} vòng)</span>
                            <a href="{{ route('explanations.show', $exp) }}" class="small">Xem trang chi tiết →</a>
                        </div>
                        @foreach($exp->rounds as $round)
                            <div class="border rounded p-2 mb-2 {{ $round->decision === 'rejected' ? 'border-danger bg-danger bg-opacity-10' : 'bg-white' }}">
                                <div class="d-flex justify-content-between small fw-semibold">
                                    <span>Vòng {{ $round->round_no }}: đề nghị <code>{{ $round->requested_code }}</code></span>
                                    <span class="text-muted">{{ $round->submitted_at->format('d/m H:i') }}</span>
                                </div>
                                <div class="small mt-1">{{ $round->reason }}</div>
                                @if($round->evidenceFiles->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        @foreach($round->evidenceFiles as $ev)
                                            <img src="{{ route('evidence.thumb', $ev) }}"
                                                 onclick="ExplanationFormHelper.openImageZoom('{{ route('evidence.show', $ev) }}', 'Vòng {{ $round->round_no }} — {{ $ev->original_name }}')"
                                                 class="border rounded" style="width:62px;height:52px;object-fit:cover;cursor:zoom-in;" alt="Bằng chứng">
                                        @endforeach
                                    </div>
                                @endif
                                @if($round->decision === 'rejected')
                                    <div class="small text-danger fw-semibold mt-2 pt-1 border-top border-danger border-opacity-25">
                                        <i class="bi bi-x-circle me-1"></i>HR từ chối: {{ $round->decision_reason }}
                                    </div>
                                @elseif($round->decision === 'approved')
                                    <div class="small text-success fw-semibold mt-2 pt-1 border-top">
                                        <i class="bi bi-check-circle me-1"></i>HR đã duyệt lúc {{ $round->decided_at?->format('d/m/Y H:i') }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Hanh dong cho vai tro NHA HANG --}}
                @if($user->isRestaurant())
                    @if($exp && $exp->status === 'pending')
                        <div class="alert alert-warning small">
                            <i class="bi bi-hourglass-split me-1"></i>
                            Giải trình vòng {{ $exp->current_round }} (đổi sang <strong>{{ $exp->requested_code }}</strong>) đang chờ HR xét duyệt.
                        </div>
                        <form method="POST" action="{{ route('explanations.withdraw', $exp) }}" onsubmit="return confirm('Xác nhận rút giải trình này? Ô ca sẽ trở về trạng thái bình thường.')">
                            @csrf
                            <input type="hidden" name="version" value="{{ $selectedRecord->version }}">
                            <button type="submit" class="btn btn-outline-danger btn-touch w-100">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Rút giải trình đang chờ duyệt
                            </button>
                        </form>
                    @elseif($selectedRecord->status === 'approved')
                        <div class="alert alert-success small mb-0">
                            <i class="bi bi-check-circle-fill me-1"></i>Ô ca này đã được HR duyệt và cập nhật thành <strong>{{ $selectedRecord->current_code }}</strong>.
                        </div>
                    @elseif($selectedDeadlineCheck && !$selectedDeadlineCheck['allowed'])
                        <div class="alert alert-secondary small mb-0">
                            <i class="bi bi-lock-fill me-1"></i>{{ $selectedDeadlineCheck['reason'] }}
                        </div>
                    @else
                        @php($isResubmit = $exp && in_array($exp->status, ['rejected', 'expired'], true))
                        <form method="POST"
                              action="{{ $isResubmit ? route('explanations.resubmit', $exp) : route('explanations.store') }}"
                              enctype="multipart/form-data"
                              data-gt-explanation-form
                              data-draft-key="gt_draft_u{{ $user->id }}_rec{{ $selectedRecord->id }}"
                              data-max-files="{{ $maxEvidenceFiles }}">
                            @csrf
                            @if($isResubmit)
                                <input type="hidden" name="version" value="{{ $selectedRecord->version }}">
                                <div class="fw-bold text-danger small mb-2">GỬI BỔ SUNG VÒNG {{ $exp->current_round + 1 }}</div>
                            @else
                                <input type="hidden" name="shift_record_ids[]" value="{{ $selectedRecord->id }}">
                                <input type="hidden" name="versions[{{ $selectedRecord->id }}]" value="{{ $selectedRecord->version }}">
                            @endif

                            <div class="alert alert-danger small py-2 d-none" data-gt-error-box></div>
                            <div class="small text-success mb-2 d-none" data-gt-draft-status></div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small mb-1">Ca đúng đề nghị (*)</label>
                                <div class="mb-1" data-gt-recent-codes></div>
                                <input type="text" class="form-control form-control-sm mb-1" placeholder="Gõ lọc mã ca (vd: S9, P4...)" data-gt-code-search>
                                <select name="requested_code" class="form-select" required data-gt-code-select>
                                    <option value="">-- Chọn mã ca đúng (khác {{ $selectedRecord->current_code }}) --</option>
                                    @foreach($shiftCodes as $sc)
                                        @if($sc->code !== $selectedRecord->current_code)
                                            <option value="{{ $sc->code }}" @selected($isResubmit && $exp->requested_code === $sc->code)>
                                                {{ $sc->code }}{{ $sc->label ? ' — ' . $sc->label : '' }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small mb-1">Lý do giải trình (*)</label>
                                @if(!empty($reasonTemplates))
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        @foreach($reasonTemplates as $tpl)
                                            <button type="button" class="btn btn-light border btn-sm py-0 px-2" style="font-size:12px;" data-gt-template="{{ $tpl }}">{{ $tpl }}</button>
                                        @endforeach
                                    </div>
                                @endif
                                <textarea name="reason" rows="3" class="form-control" required placeholder="Nhập lý do chi tiết..." data-gt-reason></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small mb-1">Ảnh bằng chứng (không bắt buộc, tối đa {{ $maxEvidenceFiles }} ảnh, tự nén)</label>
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

                            <button type="submit" class="btn btn-primary btn-touch w-100 fw-semibold" data-gt-submit-btn>
                                <i class="bi bi-send-fill me-1"></i>
                                {{ $isResubmit ? 'Gửi bổ sung vòng ' . ($exp->current_round + 1) : 'Gửi giải trình' }}
                            </button>
                        </form>
                    @endif
                @else
                    {{-- Hanh dong cho HR / Admin ngay tren Lich ca --}}
                    @if($exp && $exp->status === 'pending')
                        <a href="{{ route('approvals.show', $exp) }}" class="btn btn-primary btn-touch w-100 fw-semibold mb-3">
                            <i class="bi bi-gavel me-1"></i>Mở màn hình Xét duyệt (#{{ $exp->id }})
                        </a>
                    @endif

                    <div class="border rounded p-3 bg-light">
                        <div class="fw-bold small mb-2 text-dark">
                            <i class="bi bi-pencil-square me-1 text-primary"></i>HR sửa trực tiếp ô ca (bắt buộc ghi lý do)
                        </div>
                        <form method="POST" action="{{ route('roster.direct-edit', $selectedRecord) }}">
                            @csrf
                            <input type="hidden" name="version" value="{{ $selectedRecord->version }}">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Mã ca mới (*)</label>
                                <select name="new_code" class="form-select form-select-sm" required>
                                    <option value="">-- Chọn mã ca khác {{ $selectedRecord->current_code }} --</option>
                                    @foreach($shiftCodes as $sc)
                                        @if($sc->code !== $selectedRecord->current_code)
                                            <option value="{{ $sc->code }}">{{ $sc->code }}{{ $sc->label ? ' — ' . $sc->label : '' }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Lý do sửa trực tiếp (*)</label>
                                <textarea name="reason" rows="2" class="form-control form-control-sm" required placeholder="Ghi rõ căn cứ điều chỉnh trực tiếp (lưu Audit Log)..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100 fw-semibold"
                                    onclick="return confirm('Xác nhận HR cập nhật trực tiếp ô ca này? Ca gốc vẫn được bảo toàn.')">
                                Lưu điều chỉnh trực tiếp của HR
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- SIDE SHEET / BOTTOM SHEET: GIAI TRINH NHIEU O CUNG LUC -->
    @if($batchDrawerOpen && $batchRecords->isNotEmpty() && $user->isRestaurant())
        <div class="offcanvas-backdrop fade show" wire:click="closeDrawer"></div>
        <div class="offcanvas offcanvas-end show roster-drawer" tabindex="-1" style="visibility: visible;">
            <div class="offcanvas-header border-bottom">
                <h5 class="offcanvas-title fw-bold">Giải trình hàng loạt ({{ $batchRecords->count() }} ô)</h5>
                <button type="button" class="btn-close" wire:click="closeDrawer"></button>
            </div>
            <div class="offcanvas-body">
                <div class="p-2 bg-light border rounded mb-3" style="max-height: 150px; overflow-y: auto;">
                    @foreach($batchRecords as $br)
                        <div class="small d-flex justify-content-between py-1 border-bottom">
                            <span><strong>{{ $br->employee->full_name }}</strong> ({{ $br->work_date->format('d/m') }})</span>
                            <span>Ca hiện tại: <code>{{ $br->current_code }}</code></span>
                        </div>
                    @endforeach
                </div>

                <form method="POST"
                      action="{{ route('explanations.store') }}"
                      enctype="multipart/form-data"
                      data-gt-explanation-form
                      data-draft-key="gt_draft_u{{ $user->id }}_batch"
                      data-max-files="{{ $maxEvidenceFiles }}">
                    @csrf
                    @foreach($batchRecords as $br)
                        <input type="hidden" name="shift_record_ids[]" value="{{ $br->id }}">
                        <input type="hidden" name="versions[{{ $br->id }}]" value="{{ $br->version }}">
                    @endforeach

                    <div class="alert alert-danger small py-2 d-none" data-gt-error-box></div>
                    <div class="small text-success mb-2 d-none" data-gt-draft-status></div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small mb-1">Ca đúng đề nghị chung (*)</label>
                        <div class="mb-1" data-gt-recent-codes></div>
                        <input type="text" class="form-control form-control-sm mb-1" placeholder="Gõ lọc mã ca..." data-gt-code-search>
                        <select name="requested_code" class="form-select" required data-gt-code-select>
                            <option value="">-- Chọn mã ca đúng --</option>
                            @foreach($shiftCodes as $sc)
                                <option value="{{ $sc->code }}">{{ $sc->code }}{{ $sc->label ? ' — ' . $sc->label : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small mb-1">Lý do chung cho {{ $batchRecords->count() }} ô (*)</label>
                        @if(!empty($reasonTemplates))
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @foreach($reasonTemplates as $tpl)
                                    <button type="button" class="btn btn-light border btn-sm py-0 px-2" style="font-size:12px;" data-gt-template="{{ $tpl }}">{{ $tpl }}</button>
                                @endforeach
                            </div>
                        @endif
                        <textarea name="reason" rows="3" class="form-control" required placeholder="Nhập lý do dùng chung..." data-gt-reason></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small mb-1">Ảnh bằng chứng dùng chung (0–{{ $maxEvidenceFiles }} ảnh, không bắt buộc)</label>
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

                    <button type="submit" class="btn btn-primary btn-touch w-100 fw-semibold" data-gt-submit-btn>
                        <i class="bi bi-send-fill me-1"></i>Gửi giải trình cho {{ $batchRecords->count() }} ô
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
