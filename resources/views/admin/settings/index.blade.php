@extends('layouts.app')
@section('title', 'Cấu hình hệ thống')
@section('page_title', 'Cấu hình hệ thống (Admin)')

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">Tham số vận hành nghiệp vụ</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.settings.update') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Hạn giải trình mặc định (ngày)</label>
                                <input type="number" name="default_deadline_days" value="{{ old('default_deadline_days', $defaultDeadlineDays) }}" min="1" max="60" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Số ảnh tối đa / lần gửi</label>
                                <input type="number" name="max_evidence_files" value="{{ old('max_evidence_files', $maxEvidenceFiles) }}" min="1" max="10" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Dung lượng tối đa / ảnh (MB)</label>
                                <input type="number" name="max_evidence_mb" value="{{ old('max_evidence_mb', $maxEvidenceMb) }}" min="1" max="20" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tự đăng xuất khi không hoạt động (phút)</label>
                                <input type="number" name="session_idle_minutes" value="{{ old('session_idle_minutes', $sessionIdleMinutes) }}" min="5" max="480" class="form-control" required>
                                <div class="form-text">Khuyến nghị 30–60 phút cho thiết bị dùng chung tại nhà hàng.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Thời gian lưu trữ ảnh bằng chứng (tháng)</label>
                                <input type="number" name="evidence_retention_months" value="{{ old('evidence_retention_months', $evidenceRetentionMonths) }}" min="6" max="60" class="form-control" required>
                                <div class="form-text">Khuyến nghị 12–24 tháng; tác vụ dọn dẹp chạy định kỳ hằng tuần.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Chế độ xuất Excel mặc định</label>
                                <select name="excel_export_mode" class="form-select">
                                    <option value="full_with_comments" @selected($excelExportMode === 'full_with_comments')>Đầy đủ: Giữ form gốc + Tô màu + Chèn ghi chú (Comment hợp nhất VML)</option>
                                    <option value="highlight_with_audit_sheet" @selected($excelExportMode === 'highlight_with_audit_sheet')>Dự phòng: Giữ form gốc + Tô màu + Sheet phụ "Lịch sử điều chỉnh" (không sửa VML)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Mẫu lý do giải trình gợi ý nhanh (mỗi dòng 1 mẫu)</label>
                                <textarea name="reason_templates_text" rows="5" class="form-control">{{ old('reason_templates_text', $reasonTemplatesText) }}</textarea>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary btn-touch fw-semibold">
                                <i class="bi bi-save me-1"></i>Lưu cấu hình hệ thống
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">Cấu hình Email SMTP (đọc từ `.env`)</div>
                <div class="card-body small">
                    <p class="text-muted">Vì lý do bảo mật, thông tin đăng nhập SMTP và mật khẩu chỉ lưu trong file <code>.env</code> trên máy chủ, không lưu trong CSDL hay mã nguồn.</p>
                    <dl class="row mb-0">
                        <dt class="col-5 text-muted">Mailer</dt>
                        <dd class="col-7"><code>{{ config('mail.default') }}</code></dd>
                        <dt class="col-5 text-muted">SMTP Host</dt>
                        <dd class="col-7"><code>{{ $mailHost }}</code></dd>
                        <dt class="col-5 text-muted">SMTP Port</dt>
                        <dd class="col-7"><code>{{ $mailPort }}</code></dd>
                        <dt class="col-5 text-muted">Địa chỉ gửi</dt>
                        <dd class="col-7"><code>{{ $mailFrom }}</code></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
