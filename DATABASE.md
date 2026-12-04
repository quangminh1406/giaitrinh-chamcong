# THIẾT KẾ CƠ SỞ DỮ LIỆU (DATABASE)

- **Hệ quản trị:** MariaDB 10.4+ / MySQL 8.0+ (tương thích hoàn toàn với XAMPP hiện có, không sử dụng cú pháp đặc thù chỉ có ở MySQL 8.0 như `JSON_TABLE` hay partial index PostgreSQL).
- **Tên database đề xuất:** `giaitrinh_chamcong` (độc lập hoàn toàn với database của IC Checklist).
- **Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`.
- **Storage Engine:** `InnoDB` (hỗ trợ Transaction, Foreign Key, Row-level Locking `SELECT ... FOR UPDATE`).

---

## 1. Sơ đồ quan hệ thực thể (ERD)

```mermaid
erDiagram
    users ||--o{ restaurant_user : "assigned_to"
    restaurants ||--o{ restaurant_user : "has_users"

    users ||--o{ periods : "created_by"
    periods ||--o{ period_restaurants : "tracks_deadline"
    restaurants ||--o{ period_restaurants : "in_period"

    periods ||--o{ import_batches : "imported_from"
    users ||--o{ import_batches : "uploaded_by"

    periods ||--o{ shift_records : "contains"
    import_batches ||--o{ shift_records : "source_batch"
    employees ||--o{ shift_records : "belongs_to"
    restaurants ||--o{ shift_records : "worked_at"

    shift_records ||--o{ explanations : "has_requests"
    users ||--o{ explanations : "created_by"

    explanations ||--o{ explanation_rounds : "has_rounds"
    users ||--o{ explanation_rounds : "submitted_by_or_decided_by"

    explanation_rounds ||--o{ evidence_files : "has_evidence"
    users ||--o{ evidence_files : "uploaded_by"

    periods ||--o{ export_logs : "exported_files"
    users ||--o{ export_logs : "exported_by"

    users ||--o{ notifications : "receives"
    users ||--o{ audit_logs : "performs"
```

---

## 2. Đặc tả chi tiết các bảng

### 2.1. `users` — Tài khoản người dùng
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `name` | `VARCHAR(150)` | NOT NULL | Họ tên hiển thị |
| `email` | `VARCHAR(190)` | NOT NULL, UNIQUE | Đăng nhập & nhận email thông báo |
| `username` | `VARCHAR(60)` | NULL, UNIQUE | Tùy chọn đăng nhập bằng username |
| `password` | `VARCHAR(255)` | NOT NULL | Băm bcrypt / argon2id |
| `role` | `ENUM('admin','hr','restaurant')` | NOT NULL, DEFAULT `'restaurant'` | 3 vai trò theo PLAN.md |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | Khóa/mở tài khoản |
| `must_change_password` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | Bắt buộc đổi mật khẩu lần đầu (PLAN 7.3) |
| `two_factor_secret` | `TEXT` | NULL | Mã hóa bằng Laravel Crypt (cho 2FA TOTP) |
| `two_factor_recovery_codes` | `TEXT` | NULL | Mã hóa, mã khôi phục 2FA |
| `two_factor_confirmed_at` | `DATETIME` | NULL | Thời điểm xác nhận bật 2FA |
| `last_login_at` | `DATETIME` | NULL | Lần đăng nhập gần nhất |
| `notify_email` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | Bật/tắt nhận Email thông báo |
| `notify_inapp` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | Bật/tắt nhận thông báo trong app |
| `notify_email_digest` | `TINYINT(1)` | NOT NULL, DEFAULT `0` | Gửi gộp email (digest) tránh spam |
| `remember_token` | `VARCHAR(100)` | NULL | Chuẩn Laravel Auth |
| `created_at` / `updated_at` | `DATETIME` | NULL | |
| `deleted_at` | `DATETIME` | NULL | Xóa mềm |

### 2.2. `restaurants` — Danh mục nhà hàng
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `code` | `VARCHAR(60)` | NOT NULL, UNIQUE | Mã nhà hàng trong Excel (VD: `WL05-HN.05`) |
| `name` | `VARCHAR(190)` | NOT NULL | Tên hiển thị |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | |
| `created_at` / `updated_at` | `DATETIME` | NULL | |
| `deleted_at` | `DATETIME` | NULL | Xóa mềm |

### 2.3. `restaurant_user` — Gán phạm vi nhà hàng cho tài khoản (N–N)
| Cột | Kiểu dữ liệu | Ràng buộc | Ghi chú |
|---|---|---|---|
| `user_id` | `BIGINT UNSIGNED` | FK → `users.id` | |
| `restaurant_id` | `BIGINT UNSIGNED` | FK → `restaurants.id` | |
| `created_at` | `DATETIME` | NULL | |
| **PK** | `(user_id, restaurant_id)` | | 1 user quản lý 1 hoặc nhiều nhà hàng |

### 2.4. `employees` — Danh mục nhân viên
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `att_code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã chấm công (Cột A trong Excel) |
| `emp_code` | `VARCHAR(30)` | NULL, INDEX | Mã nhân viên (Cột B trong Excel) |
| `full_name` | `VARCHAR(190)` | NOT NULL | Họ tên (Cột C) |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | |
| `created_at` / `updated_at` | `DATETIME` | NULL | |
| `deleted_at` | `DATETIME` | NULL | Xóa mềm |

### 2.5. `shift_codes` — Danh mục loại ca (Danh mục mở)
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `code` | `VARCHAR(20)` | NOT NULL, UNIQUE | `S9`, `P4`, `N10`, `T`… |
| `label` | `VARCHAR(190)` | NULL | Mô tả tùy chọn (HR bổ sung sau) |
| `sort_order` | `INT` | NOT NULL, DEFAULT `100` | Thứ tự ưu tiên khi hiển thị |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | Ẩn mã cũ khi chọn giải trình |
| `auto_created` | `TINYINT(1)` | NOT NULL, DEFAULT `0` | `1` nếu tự nạp từ Excel import |
| `created_at` / `updated_at` | `DATETIME` | NULL | |

### 2.6. `periods` — Kỳ dữ liệu (khoảng ngày tự do)
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `name` | `VARCHAR(190)` | NOT NULL | VD: `"Vân tay 01/11–17/11/2026"` |
| `date_from` | `DATE` | NOT NULL, INDEX | Ngày bắt đầu do HR nhập |
| `date_to` | `DATE` | NOT NULL, INDEX | Ngày kết thúc do HR nhập |
| `status` | `ENUM('draft','open','locked','completed')` | NOT NULL, DEFAULT `'draft'` | Vòng đời kỳ |
| `default_deadline` | `DATETIME` | NULL | Hạn giải trình mặc định |
| `created_by` | `BIGINT UNSIGNED` | FK → `users.id` | |
| `locked_at` | `DATETIME` | NULL | Thời điểm khóa kỳ |
| `completed_at` | `DATETIME` | NULL | Thời điểm hoàn tất kỳ |
| `created_at` / `updated_at` | `DATETIME` | NULL | |

### 2.7. `period_restaurants` — Trạng thái & hạn riêng từng nhà hàng trong kỳ
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `period_id` | `BIGINT UNSIGNED` | FK → `periods.id` | |
| `restaurant_id` | `BIGINT UNSIGNED` | FK → `restaurants.id` | |
| `deadline` | `DATETIME` | NULL | Hạn riêng (ghi đè `periods.default_deadline`) |
| `status` | `ENUM('not_started','in_progress','submitted','locked','completed')` | NOT NULL, DEFAULT `'not_started'` | Theo dõi tiến độ từng nhà hàng |
| `reminded_2d_at` | `DATETIME` | NULL | Đánh dấu đã nhắc trước 2 ngày (tránh gửi trùng) |
| `reminded_1d_at` | `DATETIME` | NULL | Đánh dấu đã nhắc trước 1 ngày |
| `created_at` / `updated_at` | `DATETIME` | NULL | |
| **UNIQUE** | `(period_id, restaurant_id)` | | |

### 2.8. `import_batches` — Lô nhập Excel & lưu khuôn file gốc
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `period_id` | `BIGINT UNSIGNED` | NULL, FK → `periods.id` | Có thể NULL lúc mới upload/preview trước khi xác nhận |
| `file_name` | `VARCHAR(255)` | NOT NULL | Tên file gốc hiển thị (giữ tiếng Việt) |
| `file_hash` | `CHAR(64)` | NOT NULL, INDEX | SHA-256 phát hiện upload trùng |
| `stored_path` | `VARCHAR(500)` | NOT NULL | Đường dẫn file gốc ngoài public (`YYYY/MM/<uuid>.xlsx`) |
| `sheet_name` | `VARCHAR(100)` | NULL | Sheet đã đọc (`Vân tay`) |
| `header_row` | `INT` | NULL | Dòng tiêu đề đã nhận diện |
| `row_count` | `INT` | NOT NULL, DEFAULT `0` | Tổng dòng nhân viên hợp lệ |
| `cell_count` | `INT` | NOT NULL, DEFAULT `0` | Tổng ô có ca được nhập |
| `overlap_policy` | `ENUM('skip','update_ok','cancel')` | NOT NULL, DEFAULT `'skip'` | Chính sách xử lý kỳ chồng lấn |
| `warnings` | `LONGTEXT` | NULL | JSON cảnh báo (mã ca lạ, nhà hàng mới, dòng bỏ qua) |
| `errors` | `LONGTEXT` | NULL | JSON lỗi chi tiết |
| `status` | `ENUM('uploaded','previewed','queued','importing','imported','failed')` | NOT NULL, DEFAULT `'uploaded'` | Hỗ trợ thanh tiến độ queue |
| `progress_percent` | `TINYINT UNSIGNED` | NOT NULL, DEFAULT `0` | Tiến độ 0–100% |
| `uploaded_by` | `BIGINT UNSIGNED` | FK → `users.id` | |
| `created_at` / `updated_at` | `DATETIME` | NULL | |

> **Lưu ý MariaDB 10.4:** Sử dụng `LONGTEXT` + cast `'array'` trong Laravel Model (tương thích 100% MariaDB 10.4 và MySQL 8.0 mà không gặp lỗi `json_valid` khi kiểm thử hay migrate).

### 2.9. `shift_records` — Bản ghi ca làm việc (Bảng trung tâm)
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `period_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `periods.id` | |
| `import_batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `import_batches.id` | Phục vụ truy ngược file gốc khi xuất |
| `employee_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `employees.id` | |
| `restaurant_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `restaurants.id` | Lưu theo kỳ (xử lý nhân viên chuyển nhà hàng) |
| `work_date` | `DATE` | NOT NULL | Ngày làm việc |
| `original_code` | `VARCHAR(20)` | NULL | **Bất biến**; `NULL` = ô trống (không được giải trình) |
| `current_code` | `VARCHAR(20)` | NULL | Cập nhật khi duyệt hoặc HR sửa trực tiếp |
| `status` | `ENUM('ok','pending','rejected','approved','expired')` | NOT NULL, DEFAULT `'ok'` | Trạng thái ô ca |
| `change_source` | `ENUM('none','explanation','hr_direct')` | NOT NULL, DEFAULT `'none'` | Phân biệt màu tô khi xuất Excel (vàng vs xanh dương) |
| `src_row` | `INT` | NOT NULL | Dòng trong file Excel gốc (1-based) |
| `src_col` | `INT` | NOT NULL | Cột trong file Excel gốc (1-based) |
| `version` | `INT UNSIGNED` | NOT NULL, DEFAULT `1` | Khóa lạc quan (optimistic locking) |
| `created_at` / `updated_at` | `DATETIME` | NULL | |
| **UNIQUE** | `(period_id, employee_id, work_date)` | | *(Sẽ bổ sung `restaurant_id` nếu Q2 xác nhận NV đi 2 nhà hàng trong 1 kỳ)* |
| **INDEX** | `(period_id, restaurant_id)` | | Tối ưu truy vấn màn hình Lịch ca |
| **INDEX** | `(status)` | | Tối ưu bộ lọc trạng thái |
| **INDEX** | `(work_date)` | | Tối ưu báo cáo theo ngày |

### 2.10. `explanations` — Yêu cầu giải trình
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `shift_record_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `shift_records.id` | |
| `status` | `ENUM('draft','pending','rejected','approved','withdrawn','expired')` | NOT NULL, DEFAULT `'pending'` | Máy trạng thái mục 5.1 |
| `current_round` | `INT UNSIGNED` | NOT NULL, DEFAULT `1` | Số vòng hiện tại |
| `requested_code` | `VARCHAR(20)` | NOT NULL | Mã ca đề nghị ở vòng mới nhất |
| `group_key` | `CHAR(26)` | NULL, INDEX | ULID gom các ô gửi cùng lúc |
| `hr_internal_note` | `TEXT` | NULL | Ghi chú nội bộ của HR (nhà hàng không thấy) |
| `open_lock_key` | `BIGINT UNSIGNED` | NULL, UNIQUE | **Bảo đảm tầng DB:** đặt `= shift_record_id` khi `status IN ('draft','pending','rejected')`, đặt `= NULL` khi đóng (`approved`/`withdrawn`/`expired`). Vì MariaDB/MySQL cho phép nhiều `NULL` trong `UNIQUE`, ràng buộc này khóa cứng **tối đa 1 giải trình đang mở / 1 ô** ngay cả khi có race condition! |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK → `users.id` | |
| `created_at` / `updated_at` | `DATETIME` | NULL | |
| **INDEX** | `(status, updated_at)` | | Tối ưu hàng đợi duyệt HR |

### 2.11. `explanation_rounds` — Lịch sử các vòng giải trình & phản hồi
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `explanation_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `explanations.id` | |
| `round_no` | `INT UNSIGNED` | NOT NULL | 1, 2, 3… |
| `requested_code` | `VARCHAR(20)` | NOT NULL | Mã ca nhà hàng đề nghị ở vòng này |
| `reason` | `TEXT` | NOT NULL | Lý do của nhà hàng |
| `submitted_by` | `BIGINT UNSIGNED` | NOT NULL, FK → `users.id` | |
| `submitted_at` | `DATETIME` | NOT NULL | |
| `decision` | `ENUM('pending','approved','rejected')` | NOT NULL, DEFAULT `'pending'` | |
| `decision_reason` | `TEXT` | NULL | Bắt buộc khi `decision = 'rejected'` |
| `decided_by` | `BIGINT UNSIGNED` | NULL, FK → `users.id` | |
| `decided_at` | `DATETIME` | NULL | |
| `created_at` / `updated_at` | `DATETIME` | NULL | |
| **UNIQUE** | `(explanation_id, round_no)` | | |

### 2.12. `evidence_files` — Ảnh bằng chứng (lưu ngoài public)
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `round_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `explanation_rounds.id` | Gắn vào vòng cụ thể |
| `path` | `VARCHAR(500)` | NOT NULL | Đường dẫn trong `storage/app/private/evidence/` |
| `thumb_path` | `VARCHAR(500)` | NOT NULL | Đường dẫn ảnh thu nhỏ |
| `original_name` | `VARCHAR(255)` | NULL | Tên file gốc để tham khảo |
| `original_size` | `INT UNSIGNED` | NOT NULL | Byte trước khi nén ở server |
| `stored_size` | `INT UNSIGNED` | NOT NULL | Byte sau khi nén/chuẩn hóa |
| `mime` | `VARCHAR(60)` | NOT NULL | `image/webp` hoặc `image/jpeg` |
| `width` / `height` | `INT UNSIGNED` | NOT NULL | Kích thước ảnh sau chuẩn hóa |
| `sha256` | `CHAR(64)` | NOT NULL, INDEX | Toàn vẹn & tránh lưu trùng |
| `uploaded_by` | `BIGINT UNSIGNED` | NOT NULL, FK → `users.id` | |
| `created_at` | `DATETIME` | NOT NULL | |

### 2.13. `export_logs` — Lịch sử xuất Excel (phục vụ tải lại & kiểm soát bản tạm)
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `period_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `periods.id` | |
| `import_batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `import_batches.id` | File gốc làm khuôn |
| `restaurant_id` | `BIGINT UNSIGNED` | NULL, FK → `restaurants.id` | NULL = toàn kỳ |
| `file_name` | `VARCHAR(255)` | NOT NULL | Tên file xuất tải về |
| `stored_path` | `VARCHAR(500)` | NOT NULL | Lưu ngoài public |
| `is_provisional` | `TINYINT(1)` | NOT NULL, DEFAULT `0` | `1` nếu là bản xuất tạm (còn ô chờ duyệt) |
| `options` | `LONGTEXT` | NULL | JSON tùy chọn (include_pending, audit_sheet, comments) |
| `patched_cell_count` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` | Số ô đã vá |
| `status` | `ENUM('queued','processing','completed','failed')` | NOT NULL, DEFAULT `'queued'` | |
| `error_message` | `TEXT` | NULL | |
| `exported_by` | `BIGINT UNSIGNED` | NOT NULL, FK → `users.id` | |
| `created_at` / `updated_at` | `DATETIME` | NULL | |

### 2.14. `audit_logs` — Nhật ký thao tác bất biến (Append-only)
| Cột | Kiểu dữ liệu | Ràng buộc / Mặc định | Ghi chú |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | |
| `user_id` | `BIGINT UNSIGNED` | NULL, INDEX | NULL nếu là tác vụ hệ thống/scheduler |
| `action` | `VARCHAR(60)` | NOT NULL, INDEX | `auth.login`, `period.import`, `explanation.submit`, `explanation.approve`, `roster.direct_edit`, `evidence.view`… |
| `entity_type` | `VARCHAR(80)` | NOT NULL | Tên thực thể |
| `entity_id` | `BIGINT UNSIGNED` | NULL | ID thực thể |
| `old_values` | `LONGTEXT` | NULL | JSON giá trị trước |
| `new_values` | `LONGTEXT` | NULL | JSON giá trị sau |
| `ip` | `VARCHAR(45)` | NULL | Hỗ trợ IPv4/IPv6 |
| `user_agent` | `VARCHAR(500)` | NULL | |
| `created_at` | `DATETIME` | NOT NULL, INDEX | |
| **INDEX** | `(entity_type, entity_id)` | | Tra cứu lịch sử 1 ô / 1 giải trình |

### 2.15. `notifications` — Thông báo trong ứng dụng (tương thích chuẩn Laravel)
| Cột | Kiểu dữ liệu | Ràng buộc | Ghi chú |
|---|---|---|---|
| `id` | `CHAR(36)` | PK (UUID) | |
| `type` | `VARCHAR(190)` | NOT NULL | Tên class/loại thông báo |
| `notifiable_type` | `VARCHAR(190)` | NOT NULL | `App\Models\User` |
| `notifiable_id` | `BIGINT UNSIGNED` | NOT NULL | `user_id` |
| `data` | `LONGTEXT` | NOT NULL | JSON tiêu đề, nội dung, link đích |
| `read_at` | `DATETIME` | NULL | |
| `created_at` / `updated_at` | `DATETIME` | NULL | |
| **INDEX** | `(notifiable_type, notifiable_id)` | | |

### 2.16. `settings` & các bảng hạ tầng Laravel
- `settings`: `key VARCHAR(100) PK`, `value LONGTEXT NULL`, `type VARCHAR(20)`, `group VARCHAR(50)`, `description VARCHAR(255)`, `updated_by BIGINT NULL`, `updated_at DATETIME`.
- Bảng hạ tầng chuẩn Laravel: `jobs`, `job_batches`, `failed_jobs`, `sessions`, `cache`, `cache_locks`, `password_reset_tokens`.

---

## 3. Chiến lược migration & an toàn dữ liệu trên Production

1. Mọi thay đổi schema đều đi qua Laravel Migration có kiểm soát phiên bản (không sửa tay bằng phpMyAdmin trên production).
2. Trước khi chạy `php artisan migrate --force` trên máy chủ Windows Server 2016, **bắt buộc chạy script sao lưu database `scripts/backup-db.bat`** (tạo file `.sql` riêng của database `giaitrinh_chamcong`).
3. Không dùng `migrate:fresh` hay `migrate:refresh` trên production.
4. Các migration được thiết kế tương thích ngược (additive) để hỗ trợ rollback an toàn nếu phiên bản mới gặp lỗi.
