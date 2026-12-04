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

                <div class="col-md-4 col-lg-3">
                    <label class="form-label small fw-semibold mb-1">Tìm nhân viên</label>
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Họ tên, mã chấm công, mã NV...">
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

                <div class="col-6 col-md-3 col-lg-1">
                    <div class="form-check pt-2">
                        <input class="form-check-input" type="checkbox" id="onlyChanged" wire:model.live="onlyChanged">
                        <label class="form-check-label small" for="onlyChanged">Đã giải trình</label>
                    </div>
                </div>
            </div>

            @if($period)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top small">
                    <div>
                        <span class="text-muted">Khoảng ngày:</span>
                        <strong>{{ $period->date_from->format('d/m/Y') }} – {{ $period->date_to->format('d/m/Y') }}</strong>
                        &nbsp;•&nbsp;
                        <span class="badge {{ $period->status === 'open' ? 'bg-success' : 'bg-secondary' }}">{{ $period->statusLabel() }}</span>
                        &nbsp;•&nbsp;
                        <span class="text-muted">Hiển thị <strong>{{ count($employeeRows) }}</strong> nhân viên</span>
                    </div>
                    @if($effectiveDeadline)
                        <div class="{{ $effectiveDeadline->isPast() ? 'text-danger' : 'text-primary' }} fw-semibold">
                            <i class="bi bi-clock me-1"></i>
                            Hạn giải trình: {{ $effectiveDeadline->format('d/m/Y H:i') }}
                            ({{ $effectiveDeadline->isFuture() ? 'còn ' . now()->diffForHumans($effectiveDeadline, true) : 'đã hết hạn' }})
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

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
                                    <td class="{{ $d['is_weekend'] ? 'weekend-col' : '' }}">
                                        @if(!$cell || $cell->isEmptyCell())
                                            <button type="button" class="shift-cell-btn status-empty" disabled title="Ô trống — không được giải trình">
                                                ---
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="selectCell({{ $cell->id }})"
                                                class="shift-cell-btn status-{{ $cell->status }}"
                                                title="Ngày {{ $d['full'] }} • Ca hiện tại: {{ $cell->current_code }}"
                                            >
                                                <span>
                                                    @if($cell->status === 'pending')⏳@elseif($cell->status === 'rejected')❗@elseif($cell->status === 'approved')✔@elseif($cell->status === 'expired')🔒@endif
                                                    {{ $cell->current_code }}
                                                </span>
                                                @if($cell->original_code !== $cell->current_code)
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
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-bold">{{ $row['employee']->full_name }}</div>
                                <div class="small text-muted">
                                    Mã CC: {{ $row['employee']->att_code }}
                                    @if($isMultiRestaurantView)
                                        • <span class="badge bg-light text-dark border">{{ $row['restaurant']->code }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mobile-day-strip">
                            @foreach($dates as $d)
                                @php($cell = $row['cells'][$d['date']] ?? null)
                                <div class="mobile-day-item">
                                    <div class="small text-muted mb-1" style="font-size:11px;">{{ $d['label'] }} ({{ $d['weekday'] }})</div>
                                    @if(!$cell || $cell->isEmptyCell())
                                        <button type="button" class="shift-cell-btn status-empty" disabled>---</button>
                                    @else
                                        <button type="button" wire:click="selectCell({{ $cell->id }})" class="shift-cell-btn status-{{ $cell->status }}">
                                            <span>{{ $cell->current_code }}</span>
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
            <span><span class="badge badge-status-rejected">❗ Từ chối</span></span>
            <span><span class="badge badge-status-approved">✔ Đã duyệt</span></span>
            <span><span class="badge badge-status-expired">🔒 Quá hạn</span></span>
            <span><span class="badge bg-light text-muted border">---</span> Ô trống (không giải trình)</span>
        </div>
    @endif

    <!-- Side Sheet (PC) / Bottom Sheet (Mobile) chi tiet o ca -->
    @if($selectedRecord)
        <div class="offcanvas-backdrop fade show" wire:click="closeDrawer"></div>
        <div class="offcanvas offcanvas-end show" tabindex="-1" style="visibility: visible; width: 420px; max-width: 100%;">
            <div class="offcanvas-header border-bottom">
                <h5 class="offcanvas-title fw-bold">Chi tiết ô ca làm việc</h5>
                <button type="button" class="btn-close" wire:click="closeDrawer"></button>
            </div>
            <div class="offcanvas-body">
                <div class="p-3 bg-light rounded border mb-3">
                    <div class="fw-bold fs-6">{{ $selectedRecord->employee->full_name }}</div>
                    <div class="small text-muted">
                        Mã chấm công: <strong>{{ $selectedRecord->employee->att_code }}</strong>
                        @if($selectedRecord->employee->emp_code)
                            • Mã NV: <strong>{{ $selectedRecord->employee->emp_code }}</strong>
                        @endif
                    </div>
                    <div class="small text-muted mt-1">
                        Nhà hàng: <strong>{{ $selectedRecord->restaurant->code }}</strong> — {{ $selectedRecord->restaurant->name }}
                    </div>
                    <div class="small text-muted mt-1">
                        Ngày làm việc: <strong>{{ $selectedRecord->work_date->format('d/m/Y') }}</strong>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-3 border rounded text-center">
                            <div class="small text-muted">Ca gốc (bất biến)</div>
                            <div class="fs-4 fw-bold">{{ $selectedRecord->original_code }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 border rounded text-center">
                            <div class="small text-muted">Ca hiện hành</div>
                            <div class="fs-4 fw-bold text-primary">{{ $selectedRecord->current_code }}</div>
                        </div>
                    </div>
                </div>

                <div class="mb-3 small">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="badge badge-status-{{ $selectedRecord->status }}">{{ strtoupper($selectedRecord->status) }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Vị trí file Excel gốc:</span>
                        <code>Dòng {{ $selectedRecord->src_row }}, Cột {{ $selectedRecord->src_col }}</code>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Phiên bản bản ghi (khóa lạc quan):</span>
                        <code>v{{ $selectedRecord->version }}</code>
                    </div>
                </div>

                <div class="alert alert-info small mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>Giai đoạn 1 (`v0.1.0`):</strong> Đã hoàn thiện dữ liệu nền tảng, phân quyền theo nhà hàng và hiển thị lịch ca. Biểu mẫu gửi giải trình + đính kèm ảnh bằng chứng sẽ được kích hoạt ngay tại <strong>Giai đoạn 2 (`v0.2.0`)</strong>.
                </div>
            </div>
            <div class="p-3 border-top text-end">
                <button type="button" class="btn btn-secondary btn-touch" wire:click="closeDrawer">Đóng</button>
            </div>
        </div>
    @endif
</div>
