<?php

return [
    'require_2fa_for_admin_hr' => (bool) env('SHIFT_REQUIRE_2FA_ADMIN_HR', true),
    'default_deadline_days' => (int) env('SHIFT_DEFAULT_DEADLINE_DAYS', 3),
    'max_excel_upload_mb' => (int) env('SHIFT_MAX_EXCEL_UPLOAD_MB', 20),
    'max_evidence_files' => (int) env('SHIFT_MAX_EVIDENCE_FILES', 5),
    'max_evidence_mb' => (int) env('SHIFT_MAX_EVIDENCE_MB', 5),
    'date_format' => 'd/m/Y',
    'datetime_format' => 'd/m/Y H:i',
    'private_excel_dir' => 'private/excel_originals',
    'private_export_dir' => 'private/excel_exports',
    'private_evidence_dir' => 'private/evidence',
];
