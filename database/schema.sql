-- ============================================================================
-- SCHEMA DATABASE: WEBSITE QUAN LY VA GIAI TRINH CA LAM VIEC (v1.0.0)
-- Tuong thich: MySQL 5.7 / 8.0 / 8.4 & MariaDB 10.3 / 10.4+ (XAMPP)
-- Dac diem:
--   * Su dung CREATE TABLE IF NOT EXISTS (KHONG chua lenh DROP / DELETE / TRUNCATE)
--   * Chi chua cau truc bang + khoa chinh/ngoai/index + du lieu danh muc mac dinh
--   * KHONG chua tai khoan nguoi dung, mat khau hay du lieu nghiep vu thuc te
--   * Import truc tiep qua phpMyAdmin hoac mysql CLI vao DB rieng giaitrinh_chamcong
-- ============================================================================

SET NAMES utf8mb4;
SET TIME_ZONE = '+07:00';
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- Table structure for `migrations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `users`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `username` varchar(60) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'restaurant',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_confirmed_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `notify_email` tinyint(1) NOT NULL DEFAULT 1,
  `notify_inapp` tinyint(1) NOT NULL DEFAULT 1,
  `notify_email_digest` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_role_index` (`role`),
  KEY `users_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `password_reset_tokens`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(190) NOT NULL,
  `token` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `sessions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(190) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `cache`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(191) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `cache_locks`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(191) NOT NULL,
  `owner` varchar(191) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `jobs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(191) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `job_batches`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(191) NOT NULL,
  `name` varchar(191) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `failed_jobs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(191) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `restaurants`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `restaurants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(60) NOT NULL,
  `name` varchar(190) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `restaurants_code_unique` (`code`),
  KEY `restaurants_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `restaurant_user`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `restaurant_user` (
  `user_id` bigint(20) unsigned NOT NULL,
  `restaurant_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`,`restaurant_id`),
  KEY `restaurant_user_restaurant_id_foreign` (`restaurant_id`),
  CONSTRAINT `restaurant_user_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `restaurant_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `employees`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `att_code` varchar(30) NOT NULL,
  `emp_code` varchar(30) DEFAULT NULL,
  `full_name` varchar(190) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_att_code_unique` (`att_code`),
  KEY `employees_emp_code_index` (`emp_code`),
  KEY `employees_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `shift_codes`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `shift_codes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `label` varchar(190) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 100,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `auto_created` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shift_codes_code_unique` (`code`),
  KEY `shift_codes_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `periods`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `periods` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(190) NOT NULL,
  `date_from` date NOT NULL,
  `date_to` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `default_deadline` datetime DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `locked_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `periods_created_by_foreign` (`created_by`),
  KEY `periods_date_from_index` (`date_from`),
  KEY `periods_date_to_index` (`date_to`),
  KEY `periods_status_index` (`status`),
  CONSTRAINT `periods_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `period_restaurants`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `period_restaurants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `period_id` bigint(20) unsigned NOT NULL,
  `restaurant_id` bigint(20) unsigned NOT NULL,
  `deadline` datetime DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'not_started',
  `reminded_2d_at` datetime DEFAULT NULL,
  `reminded_1d_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `period_restaurants_period_id_restaurant_id_unique` (`period_id`,`restaurant_id`),
  KEY `period_restaurants_restaurant_id_foreign` (`restaurant_id`),
  KEY `period_restaurants_status_index` (`status`),
  CONSTRAINT `period_restaurants_period_id_foreign` FOREIGN KEY (`period_id`) REFERENCES `periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `period_restaurants_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `import_batches`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `import_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `period_id` bigint(20) unsigned DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_hash` char(64) NOT NULL,
  `stored_path` varchar(500) NOT NULL,
  `sheet_name` varchar(100) DEFAULT NULL,
  `header_row` int(11) DEFAULT NULL,
  `row_count` int(10) unsigned NOT NULL DEFAULT 0,
  `cell_count` int(10) unsigned NOT NULL DEFAULT 0,
  `overlap_policy` varchar(20) NOT NULL DEFAULT 'skip',
  `warnings` longtext DEFAULT NULL,
  `errors` longtext DEFAULT NULL,
  `preview_meta` longtext DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'uploaded',
  `progress_percent` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `import_batches_period_id_foreign` (`period_id`),
  KEY `import_batches_uploaded_by_foreign` (`uploaded_by`),
  KEY `import_batches_file_hash_index` (`file_hash`),
  KEY `import_batches_status_index` (`status`),
  CONSTRAINT `import_batches_period_id_foreign` FOREIGN KEY (`period_id`) REFERENCES `periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `import_batches_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `shift_records`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `shift_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `period_id` bigint(20) unsigned NOT NULL,
  `import_batch_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `restaurant_id` bigint(20) unsigned NOT NULL,
  `work_date` date NOT NULL,
  `original_code` varchar(20) DEFAULT NULL,
  `current_code` varchar(20) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'ok',
  `change_source` varchar(20) NOT NULL DEFAULT 'none',
  `src_row` int(10) unsigned NOT NULL,
  `src_col` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shift_period_emp_date` (`period_id`,`employee_id`,`work_date`),
  KEY `shift_records_import_batch_id_foreign` (`import_batch_id`),
  KEY `shift_records_restaurant_id_foreign` (`restaurant_id`),
  KEY `idx_shift_period_rest` (`period_id`,`restaurant_id`),
  KEY `idx_shift_emp_date` (`employee_id`,`work_date`),
  KEY `shift_records_work_date_index` (`work_date`),
  KEY `shift_records_status_index` (`status`),
  KEY `idx_shift_period_status` (`period_id`,`status`),
  KEY `idx_shift_period_rest_status` (`period_id`,`restaurant_id`,`status`),
  KEY `idx_shift_export_order` (`period_id`,`import_batch_id`,`src_row`,`src_col`),
  CONSTRAINT `shift_records_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `shift_records_import_batch_id_foreign` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`),
  CONSTRAINT `shift_records_period_id_foreign` FOREIGN KEY (`period_id`) REFERENCES `periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `shift_records_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `explanations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `explanations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shift_record_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `current_round` int(10) unsigned NOT NULL DEFAULT 1,
  `requested_code` varchar(20) NOT NULL,
  `group_key` char(26) DEFAULT NULL,
  `hr_internal_note` text DEFAULT NULL,
  `open_lock_key` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_explanation_open_cell` (`open_lock_key`),
  KEY `idx_explanations_status_updated` (`status`,`updated_at`),
  KEY `explanations_status_index` (`status`),
  KEY `explanations_group_key_index` (`group_key`),
  KEY `idx_exp_record_status` (`shift_record_id`,`status`),
  KEY `idx_exp_creator_status` (`created_by`,`status`),
  CONSTRAINT `explanations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `explanations_shift_record_id_foreign` FOREIGN KEY (`shift_record_id`) REFERENCES `shift_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `explanation_rounds`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `explanation_rounds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `explanation_id` bigint(20) unsigned NOT NULL,
  `round_no` int(10) unsigned NOT NULL,
  `requested_code` varchar(20) NOT NULL,
  `reason` text NOT NULL,
  `submitted_by` bigint(20) unsigned NOT NULL,
  `submitted_at` datetime NOT NULL,
  `decision` varchar(20) NOT NULL DEFAULT 'pending',
  `decision_reason` text DEFAULT NULL,
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_explanation_round_no` (`explanation_id`,`round_no`),
  KEY `explanation_rounds_submitted_by_foreign` (`submitted_by`),
  KEY `explanation_rounds_decided_by_foreign` (`decided_by`),
  KEY `explanation_rounds_decision_index` (`decision`),
  CONSTRAINT `explanation_rounds_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `explanation_rounds_explanation_id_foreign` FOREIGN KEY (`explanation_id`) REFERENCES `explanations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `explanation_rounds_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `evidence_files`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `evidence_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `round_id` bigint(20) unsigned NOT NULL,
  `path` varchar(500) NOT NULL,
  `thumb_path` varchar(500) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `original_size` int(10) unsigned NOT NULL DEFAULT 0,
  `stored_size` int(10) unsigned NOT NULL DEFAULT 0,
  `mime` varchar(60) NOT NULL,
  `width` int(10) unsigned NOT NULL DEFAULT 0,
  `height` int(10) unsigned NOT NULL DEFAULT 0,
  `sha256` char(64) NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `evidence_files_round_id_foreign` (`round_id`),
  KEY `evidence_files_uploaded_by_foreign` (`uploaded_by`),
  KEY `evidence_files_sha256_index` (`sha256`),
  CONSTRAINT `evidence_files_round_id_foreign` FOREIGN KEY (`round_id`) REFERENCES `explanation_rounds` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evidence_files_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `export_logs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `export_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `period_id` bigint(20) unsigned NOT NULL,
  `import_batch_id` bigint(20) unsigned NOT NULL,
  `restaurant_id` bigint(20) unsigned DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `stored_path` varchar(500) NOT NULL,
  `is_provisional` tinyint(1) NOT NULL DEFAULT 0,
  `options` longtext DEFAULT NULL,
  `patched_cell_count` int(10) unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'completed',
  `error_message` text DEFAULT NULL,
  `exported_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `export_logs_import_batch_id_foreign` (`import_batch_id`),
  KEY `export_logs_restaurant_id_foreign` (`restaurant_id`),
  KEY `export_logs_exported_by_foreign` (`exported_by`),
  KEY `export_logs_status_index` (`status`),
  KEY `idx_export_period_created` (`period_id`,`created_at`),
  CONSTRAINT `export_logs_exported_by_foreign` FOREIGN KEY (`exported_by`) REFERENCES `users` (`id`),
  CONSTRAINT `export_logs_import_batch_id_foreign` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`),
  CONSTRAINT `export_logs_period_id_foreign` FOREIGN KEY (`period_id`) REFERENCES `periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `export_logs_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `audit_logs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `entity_type` varchar(80) NOT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext DEFAULT NULL,
  `new_values` longtext DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  KEY `audit_logs_user_id_index` (`user_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  KEY `idx_audit_entity_timeline` (`entity_type`,`entity_id`,`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `notifications`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(190) NOT NULL,
  `notifiable_type` varchar(191) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` longtext NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `notification_digests`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notification_digests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `event_type` varchar(60) NOT NULL,
  `title` varchar(190) NOT NULL,
  `body` text NOT NULL,
  `url` varchar(500) DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `notification_digests_user_id_foreign` (`user_id`),
  KEY `notification_digests_event_type_index` (`event_type`),
  KEY `notification_digests_sent_at_index` (`sent_at`),
  KEY `notification_digests_created_at_index` (`created_at`),
  CONSTRAINT `notification_digests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `settings`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `key` varchar(100) NOT NULL,
  `value` longtext DEFAULT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'string',
  `group` varchar(50) NOT NULL DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`),
  KEY `settings_updated_by_foreign` (`updated_by`),
  KEY `settings_group_index` (`group`),
  CONSTRAINT `settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DU LIEU KHOI TAO MAC DINH (KHONG CHUA TAI KHOAN NGUOI DUNG / MAT KHAU)
-- ============================================================================

-- 1. Tham so cau hinh he thong mac dinh (`settings`)
INSERT IGNORE INTO `settings` (`key`, `value`, `type`, `group`, `description`, `updated_by`, `updated_at`) VALUES ('evidence_retention_months', '18', 'int', 'evidence', 'Thời gian lưu trữ ảnh bằng chứng (tháng)', NULL, NOW());
INSERT IGNORE INTO `settings` (`key`, `value`, `type`, `group`, `description`, `updated_by`, `updated_at`) VALUES ('max_evidence_files', '5', 'int', 'evidence', 'Số ảnh bằng chứng tối đa mỗi lần gửi giải trình', NULL, NOW());
INSERT IGNORE INTO `settings` (`key`, `value`, `type`, `group`, `description`, `updated_by`, `updated_at`) VALUES ('max_evidence_mb', '5', 'int', 'evidence', 'Dung lượng ảnh tối đa trước khi nén (MB)', NULL, NOW());
INSERT IGNORE INTO `settings` (`key`, `value`, `type`, `group`, `description`, `updated_by`, `updated_at`) VALUES ('reason_templates', '[\"Quên chấm vân tay lúc vào\\/ra ca\",\"Máy vân tay lỗi không nhận\",\"Đổi ca đột xuất có xác nhận quản lý\",\"Đi hỗ trợ nhà hàng khác\"]', 'json', 'explanation', 'Danh sách lý do giải trình gợi ý nhanh', NULL, NOW());
INSERT IGNORE INTO `settings` (`key`, `value`, `type`, `group`, `description`, `updated_by`, `updated_at`) VALUES ('excel_export_mode', 'full_with_comments', 'string', 'export', 'Chế độ xuất Excel mặc định (full_with_comments hoặc highlight_with_audit_sheet)', NULL, NOW());
INSERT IGNORE INTO `settings` (`key`, `value`, `type`, `group`, `description`, `updated_by`, `updated_at`) VALUES ('reminder_days_before', '[2,1]', 'json', 'notification', 'Các mốc ngày gửi nhắc hạn trước deadline', NULL, NOW());
INSERT IGNORE INTO `settings` (`key`, `value`, `type`, `group`, `description`, `updated_by`, `updated_at`) VALUES ('default_deadline_days', '3', 'int', 'period', 'Số ngày hạn giải trình mặc định sau khi mở kỳ', NULL, NOW());
INSERT IGNORE INTO `settings` (`key`, `value`, `type`, `group`, `description`, `updated_by`, `updated_at`) VALUES ('session_idle_minutes', '60', 'int', 'security', 'Thời gian tự đăng xuất khi không hoạt động (phút)', NULL, NOW());

-- 2. Danh muc ma ca co ban mac dinh (`shift_codes`, danh muc mo co the bo sung trong app)
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('S6', NULL, 10, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('S7', NULL, 20, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('S8', NULL, 30, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('S9', NULL, 40, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('S10', NULL, 50, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('S11', NULL, 60, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('S12', NULL, 70, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('P2', NULL, 80, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('P4', NULL, 90, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('P5', NULL, 100, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('P8', NULL, 110, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('P10', NULL, 120, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('N8', NULL, 130, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('N9', NULL, 140, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('N10', NULL, 150, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('N11', NULL, 160, 1, 0, NOW(), NOW());
INSERT IGNORE INTO `shift_codes` (`code`, `label`, `sort_order`, `is_active`, `auto_created`, `created_at`, `updated_at`) VALUES ('T', NULL, 170, 1, 0, NOW(), NOW());

-- 3. Lich su migration Laravel (`migrations`) de tuong thich khi cap nhat phien ban sau
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (1, '0001_01_01_000000_create_users_table', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (2, '0001_01_01_000001_create_cache_table', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (3, '0001_01_01_000002_create_jobs_table', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (4, '2026_12_04_000001_create_catalog_tables', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (5, '2026_12_04_000002_create_periods_and_import_tables', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (6, '2026_12_04_000003_create_audit_notifications_settings_tables', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (7, '2026_12_04_000004_create_explanations_and_evidence_tables', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (8, '2026_12_04_000005_create_notification_digests_table', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (9, '2026_12_05_000001_create_export_logs_table', 1);
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES (10, '2026_12_05_000002_add_performance_indexes', 1);

SET FOREIGN_KEY_CHECKS = 1;
