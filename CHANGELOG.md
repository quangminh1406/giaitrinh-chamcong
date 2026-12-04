# CHANGELOG

Mọi thay đổi đáng chú ý của dự án được ghi nhận tại đây theo quy ước Semantic Versioning (`v0.x.0`).

---

## [v0.1.1] - 2026-12-04 (Chuyển cổng local 6600 & Bổ sung bộ BAT triển khai an toàn từ GitHub)

### Thay đổi & Bổ sung
- **Chuyển toàn bộ cổng chạy thử local từ `8800` sang `6600` (`http://localhost:6600`):**
  - Cập nhật đồng bộ `.env`, `start-local.bat` (bổ sung kiểm tra xung đột cổng `6600` trước khi khởi động), `docs/prototype/index.html`, `README.md`, `DEPLOYMENT.md`, `ROADMAP.md`, `docs/DECISIONS.md`.
- **Tạo 2 file BAT triển khai an toàn tại thư mục gốc:**
  - `DEPLOY_FULL.bat`: Tải toàn bộ mã nguồn mới nhất từ `https://github.com/quangminh1406/giaitrinh-chamcong.git` vào đúng thư mục chứa file BAT; kiểm tra Git & kết nối trước khi thao tác; clone qua thư mục tạm + sao lưu `.env` + copy không xóa dữ liệu cục bộ (`storage\app\private\`, `vendor\`, `.env`, `*.sqlite`, `*.log`); không tự chạy migration; ghi log tại `deploy_logs\`.
  - `DEPLOY_UPDATE.bat`: Chỉ cập nhật các thay đổi mới nhất (`git fetch` + `git pull --ff-only`); chặn và cảnh báo khi có file tracked bị sửa cục bộ; sao lưu `.env`; liệt kê chi tiết file thay đổi & tự phát hiện migration mới để nhắc chạy thủ công; ghi log tại `deploy_logs\`.
- **Cấu hình an toàn đi kèm:**
  - Cập nhật `.gitignore` loại trừ `/deploy_logs/`.
  - Cập nhật `.htaccess` gốc chặn truy cập trực tiếp `deploy_logs/`, `DEPLOY_FULL.bat`, `DEPLOY_UPDATE.bat`, `start-local*.bat` qua HTTP.
  - Cập nhật `.gitattributes` ép chuẩn dòng `CRLF` cho `*.bat` / `*.cmd` để tương thích tuyệt đối với Windows Server 2016 CMD.

### Database migration mới
- Không có thay đổi schema CSDL.

---

## [v0.1.0] - 2026-12-04 (Giai đoạn 1: Nền tảng, Xác thực, Phân quyền, Danh mục, Upload Excel & Lịch ca)

### Chức năng mới
- **Nền tảng Laravel 12.75 + Livewire 3.8 + Alpine.js 3 + Bootstrap 5.3 (local assets, không cần Node.js trên server).**
- **Module M1 — Xác thực & Tài khoản:**
  - Đăng nhập bằng email hoặc username, kiểm tra khóa tài khoản (`is_active`), giới hạn đăng nhập sai (khóa tạm 15 phút sau 5 lần sai).
  - Bắt buộc đổi mật khẩu lần đầu (`must_change_password`), đổi mật khẩu chuẩn mạnh (≥ 8 ký tự gồm chữ & số).
  - Xác thực 2 lớp **2FA (TOTP RFC 6238)** kèm mã QR SVG & 8 mã khôi phục 1 lần (bắt buộc Admin/HR trên production, cấu hình qua `SHIFT_REQUIRE_2FA_ADMIN_HR`, tùy chọn cho Nhà hàng).
  - Cài đặt kênh nhận thông báo cá nhân (Email / Trong app / Gửi gộp Digest / Tắt tất cả).
- **Module M2 — Phân quyền & Chống IDOR:**
  - 3 vai trò (`admin`, `hr`, `restaurant`), gán 1 hoặc nhiều nhà hàng (`restaurant_user`), Policy + Query Scope `accessibleBy($user)` chặn truy cập chéo nhà hàng qua URL.
- **Module M3 — Danh mục:** Quản lý Nhà hàng, Nhân viên, Loại ca (danh mục mở, tự nạp khi import, cho phép thêm mô tả / ẩn / sắp thứ tự).
- **Module M4 — Kỳ dữ liệu & Upload Excel:**
  - Upload `.xlsx`, lưu file gốc ngoài `public/` (`storage/app/private/excel_originals/`), tính SHA-256 phát hiện file trùng.
  - Đọc chunked bằng `PhpSpreadsheet` (`setReadDataOnly(true)`), nhận diện header động, lọc dòng lỗi `#N/A` & dòng thiếu cột bắt buộc, xuất báo cáo lỗi CSV có UTF-8 BOM.
  - Màn hình Xem trước: gợi ý khoảng ngày từ tên file, kiểm tra kỳ chồng lấn (`skip` / `update_ok` / `cancel`) và **tuyệt đối không ghi đè ô `approved`**.
  - Import nền qua `ImportExcelBatchJob` (Queue `database`) với thanh tiến độ; hỗ trợ gia hạn riêng từng nhà hàng, khóa/mở lại kỳ.
- **Module M5 — Lịch ca làm việc (`Livewire RosterGrid`):**
  - Bảng giống Excel trên PC/iPad (cố định cột Mã CC & Họ tên + hàng tiêu đề ngày/thứ), chuyển sang dạng thẻ trên điện thoại, lọc nhân viên/trạng thái/đã giải trình, hỗ trợ chọn 1 nhà hàng hoặc xem gộp nhiều nhà hàng, Side/Bottom Sheet xem chi tiết ô ca.
- **Module M11 — Nhật ký thao tác (`AuditLog`):** Append-only bất biến (chặn update/delete ở tầng model) kèm màn hình tra cứu cho Admin/HR.
- **Đóng gói triển khai:** `releases/v0.1.0/` sạch (không `.git`, `.env`, `tests/`), kèm `.htaccess` bảo vệ kép cho `C:\xampp\htdocs\giaitrinh-chamcong\`.

### Database migration mới
- `0001_01_01_000000_create_users_table.php` (mở rộng cột role, 2FA, notification preferences, soft deletes)
- `0001_01_01_000001_create_cache_table.php`
- `0001_01_01_000002_create_jobs_table.php`
- `2026_12_04_000001_create_catalog_tables.php` (`restaurants`, `restaurant_user`, `employees`, `shift_codes`)
- `2026_12_04_000002_create_periods_and_import_tables.php` (`periods`, `period_restaurants`, `import_batches`, `shift_records`)
- `2026_12_04_000003_create_audit_notifications_settings_tables.php` (`audit_logs`, `notifications`, `settings`)

### Kết quả kiểm thử
- PHPUnit: **13/13 PASS (92 assertions, 0 FAIL)**.

---

## [v0.0.1-phase0] - 2026-12-04 (Giai đoạn 0: Chốt yêu cầu, thiết kế & POC Excel)

### Nội dung bàn giao
- Phân tích toàn diện tài liệu `PLAN.md` và đối chiếu tính tương thích với hạ tầng thực tế **Windows Server 2016 + XAMPP**.
- Tạo bộ tài liệu dự án chuẩn:
  - `README.md`, `CHANGELOG.md`, `REQUIREMENTS.md`, `ARCHITECTURE.md`, `DATABASE.md`, `DEPLOYMENT.md`, `ROADMAP.md`, `TESTING.md`, `docs/DECISIONS.md`, `docs/KNOWN_ISSUES.md`, `docs/WIREFRAMES.md`.
- Tạo bộ script kiểm tra môi trường máy chủ chỉ đọc (`scripts/check-server-env.ps1`, `scripts/check-server-env.bat`) nhằm thu thập chính xác thông số Windows Server 2016, XAMPP, PHP, Apache, MariaDB/MySQL và các port đang sử dụng mà không làm ảnh hưởng hệ thống đang chạy.
- Xây dựng và kiểm chứng thành công **POC xử lý Excel bằng vá XML trực tiếp (`ZipArchive` + `DOMDocument`)** trong `poc/excel-patch/`:
  - Đọc động header, cột ngày 1–31 và lọc dòng lỗi `#N/A`.
  - Vá trực tiếp giá trị ô + nhân bản style gốc để tô màu theo trạng thái (`approved`, `direct_edit`, `pending`) mà không ảnh hưởng ô khác.
  - Chèn comment hợp nhất an toàn vào `vmlDrawing1.vml` sẵn có, bảo toàn nguyên vẹn Form Control (`ObjectType="Button"`), `connections.xml`, `customXml`, `ctrlProps` và thứ tự thẻ ECMA-376.
  - Cung cấp chế độ dự phòng (tô màu + thêm sheet `Lịch sử điều chỉnh`, không chỉnh sửa VML).
  - Kết quả kiểm chứng tự động: **22/22 PASS** trên file mẫu mô phỏng Phụ lục A.
- Bổ sung bộ công cụ vận hành dev & GitHub:
  - `.gitignore` chuẩn bảo vệ `.env`, dữ liệu thật, file backup & báo cáo máy chủ.
  - `start-local.bat` & `start-local-worker.bat` chạy thử dịch vụ tại `http://localhost:8800` (tự động hỗ trợ cả GĐ 0 Prototype lẫn GĐ 1+ Laravel).
  - Trang Prototype tương tác `docs/prototype/index.html` xem trước giao diện IC Checklist-style ngay tại `http://localhost:8800`.
  - Cập nhật `DEPLOYMENT.md` & `docs/DECISIONS.md` cho phương án copy source vào `C:\xampp\htdocs\giaitrinh-chamcong\` (ngang hàng `iccheck`, kèm bảo vệ `.htaccess` kép và đặt backup ngoài `htdocs`).
  - Script `scripts/git-push.bat` chuẩn bị đẩy mã nguồn lên `https://github.com/quangminh1406/giaitrinh-chamcong.git`.

### Database migration
- Chưa có (bắt đầu từ `v0.1.0` — Giai đoạn 1).

### Ghi chú triển khai & Rollback
- Giai đoạn 0 chưa triển khai ứng dụng lên máy chủ production; chỉ chạy script kiểm tra môi trường read-only và chạy thử POC Excel trên file mẫu thực tế bằng Microsoft Excel.
