<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class DefaultSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['default_deadline_days', '3', 'int', 'period', 'Số ngày hạn giải trình mặc định sau khi mở kỳ'],
            ['max_evidence_files', '5', 'int', 'evidence', 'Số ảnh bằng chứng tối đa mỗi lần gửi giải trình'],
            ['max_evidence_mb', '5', 'int', 'evidence', 'Dung lượng ảnh tối đa trước khi nén (MB)'],
            ['reminder_days_before', '[2,1]', 'json', 'notification', 'Các mốc ngày gửi nhắc hạn trước deadline'],
            ['reason_templates', '["Quên chấm vân tay lúc vào/ra ca","Máy vân tay lỗi không nhận","Đổi ca đột xuất có xác nhận quản lý","Đi hỗ trợ nhà hàng khác"]', 'json', 'explanation', 'Danh sách lý do giải trình gợi ý nhanh'],
            ['excel_export_mode', 'full_with_comments', 'string', 'export', 'Chế độ xuất Excel mặc định (full_with_comments hoặc highlight_with_audit_sheet)'],
            ['session_idle_minutes', '60', 'int', 'security', 'Thời gian tự đăng xuất khi không hoạt động (phút)'],
            ['evidence_retention_months', '18', 'int', 'evidence', 'Thời gian lưu trữ ảnh bằng chứng (tháng)'],
        ];

        foreach ($defaults as [$key, $val, $type, $group, $desc]) {
            if (!Setting::query()->where('key', $key)->exists()) {
                Setting::setValue($key, $type === 'json' ? json_decode($val, true) : $val, $type, $group, $desc);
            }
        }
    }
}
