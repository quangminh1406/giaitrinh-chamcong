<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $templates = Setting::getValue('reason_templates', []);

        return view('admin.settings.index', [
            'defaultDeadlineDays' => (int) Setting::getValue('default_deadline_days', 3),
            'maxEvidenceFiles' => (int) Setting::getValue('max_evidence_files', 5),
            'maxEvidenceMb' => (int) Setting::getValue('max_evidence_mb', 5),
            'sessionIdleMinutes' => (int) Setting::getValue('session_idle_minutes', config('shift.session_idle_minutes', 60)),
            'evidenceRetentionMonths' => (int) Setting::getValue('evidence_retention_months', config('shift.evidence_retention_months', 18)),
            'excelExportMode' => (string) Setting::getValue('excel_export_mode', 'full_with_comments'),
            'reasonTemplatesText' => implode("\n", is_array($templates) ? $templates : []),
            'mailHost' => config('mail.mailers.smtp.host'),
            'mailPort' => config('mail.mailers.smtp.port'),
            'mailFrom' => config('mail.from.address'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'default_deadline_days' => ['required', 'integer', 'min:1', 'max:60'],
            'max_evidence_files' => ['required', 'integer', 'min:1', 'max:10'],
            'max_evidence_mb' => ['required', 'integer', 'min:1', 'max:20'],
            'session_idle_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'evidence_retention_months' => ['nullable', 'integer', 'min:6', 'max:60'],
            'excel_export_mode' => ['required', Rule::in(['full_with_comments', 'highlight_with_audit_sheet'])],
            'reason_templates_text' => ['nullable', 'string', 'max:3000'],
        ]);

        $templates = collect(preg_split('/\r\n|\r|\n/', (string) ($data['reason_templates_text'] ?? '')))
            ->map(fn ($line) => trim($line))
            ->filter(fn ($line) => $line !== '')
            ->values()
            ->all();

        $old = [
            'default_deadline_days' => Setting::getValue('default_deadline_days'),
            'max_evidence_files' => Setting::getValue('max_evidence_files'),
            'max_evidence_mb' => Setting::getValue('max_evidence_mb'),
            'session_idle_minutes' => Setting::getValue('session_idle_minutes'),
            'evidence_retention_months' => Setting::getValue('evidence_retention_months'),
            'excel_export_mode' => Setting::getValue('excel_export_mode'),
        ];

        $uid = $request->user()->id;
        Setting::setValue('default_deadline_days', $data['default_deadline_days'], 'int', 'period', 'Số ngày hạn giải trình mặc định', $uid);
        Setting::setValue('max_evidence_files', $data['max_evidence_files'], 'int', 'evidence', 'Số ảnh tối đa mỗi lần gửi', $uid);
        Setting::setValue('max_evidence_mb', $data['max_evidence_mb'], 'int', 'evidence', 'Dung lượng tối đa mỗi ảnh (MB)', $uid);
        if (isset($data['session_idle_minutes'])) {
            Setting::setValue('session_idle_minutes', $data['session_idle_minutes'], 'int', 'security', 'Tự đăng xuất khi không hoạt động (phút)', $uid);
        }
        if (isset($data['evidence_retention_months'])) {
            Setting::setValue('evidence_retention_months', $data['evidence_retention_months'], 'int', 'evidence', 'Thời gian lưu trữ ảnh bằng chứng (tháng)', $uid);
        }
        Setting::setValue('excel_export_mode', $data['excel_export_mode'], 'string', 'export', 'Chế độ xuất Excel mặc định', $uid);
        Setting::setValue('reason_templates', $templates, 'json', 'explanation', 'Danh sách lý do gợi ý nhanh', $uid);

        AuditLogger::log('settings.update', 'Setting', null, $old, [
            'default_deadline_days' => $data['default_deadline_days'],
            'max_evidence_files' => $data['max_evidence_files'],
            'max_evidence_mb' => $data['max_evidence_mb'],
            'session_idle_minutes' => $data['session_idle_minutes'] ?? Setting::getValue('session_idle_minutes'),
            'evidence_retention_months' => $data['evidence_retention_months'] ?? Setting::getValue('evidence_retention_months'),
            'excel_export_mode' => $data['excel_export_mode'],
            'reason_templates_count' => count($templates),
        ], $uid);

        return back()->with('success', 'Đã lưu cấu hình hệ thống thành công.');
    }
}
