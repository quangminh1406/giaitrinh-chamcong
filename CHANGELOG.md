# CHANGELOG

Mọi thay đổi đáng chú ý của dự án được ghi nhận tại đây theo quy ước Semantic Versioning (`v0.x.0`).

---

## [v1.0.1] - 2026-12-05 (Triển khai Database MySQL XAMPP cục bộ & Bổ sung `database/schema.sql` triển khai server)

### Thay đổi & Bổ sung
- **Chuẩn hóa cấu hình MySQL/MariaDB (`config/database.php`, `.env.example`):**
  - Đặt tường minh `'engine' => 'InnoDB'` cho cả kết nối `mysql` và `mariadb` nhằm đảm bảo khóa ngoại và khóa dòng (`FOR UPDATE`) luôn hoạt động trên mọi phiên bản MySQL/MariaDB.
  - Bổ sung `DB_CHARSET=utf8mb4`, `DB_COLLATION=utf8mb4_unicode_ci`, `SHIFT_SESSION_IDLE_MINUTES`, `SHIFT_EVIDENCE_RETENTION_MONTHS` vào `.env.example` (không chứa mật khẩu thật).
  - Bổ sung 2 tham số mặc định (`session_idle_minutes`, `evidence_retention_months`) vào `DefaultSettingsSeeder`.
- **Triển khai MySQL cục bộ (`giaitrinh_chamcong` trên XAMPP `127.0.0.1:3306`):**
  - Tạo database độc lập `giaitrinh_chamcong` (`utf8mb4_unicode_ci`), hoàn toàn tách biệt với `ic_checklist` và các database khác trong XAMPP.
  - Cấu hình `.env` cục bộ (được bảo vệ bởi `.gitignore`) kết nối trực tiếp MySQL XAMPP và chạy toàn bộ 10 migration + seed dữ liệu mẫu.
- **Tạo & kiểm chứng `database/schema.sql`:**
  - Chứa đầy đủ 25 bảng, khóa chính, 25 khóa ngoại, 115 cột index và dữ liệu khởi tạo mặc định (`settings`, `shift_codes`, `migrations`) dùng `CREATE TABLE IF NOT EXISTS` & `INSERT IGNORE`.
  - Không chứa lệnh `DROP`/`DELETE`/`TRUNCATE`, không chứa tài khoản người dùng hay mật khẩu.
  - Kiểm thử import thực tế bằng `mysql.exe` vào database mới hoàn toàn (bao gồm kiểm chứng import lặp lần 2 an toàn): đạt 100% (25/25 bảng, 25/25 FK, 115/115 index).
- **Cập nhật tài liệu:** Bổ sung hướng dẫn cấu hình MySQL và import `database/schema.sql` trong `README.md`.

---

## [v1.0.0] - 2026-12-05 (Giai đoạn 5: Hoàn thiện PWA, Bảo mật toàn diện, Tối ưu hiệu năng, Giám sát, Sao lưu/Khôi phục & Sẵn sàng Go-live)

### Chức năng & Cải tiến mới
- **Hoàn thiện PWA (Progressive Web App):**
  - Sinh bộ biểu tượng PNG chuẩn nội bộ (`public/icons/icon-192.png`, `icon-512.png`, `apple-touch-icon.png`), nâng cấp `public/manifest.json` kèm phím tắt nhanh (`Lịch ca`, `Giải trình`).
  - Triển khai Service Worker (`public/sw.js`): cache tài nguyên tĩnh cục bộ (`/vendor/`, `/css/`, `/js/`, `/icons/`), **tuyệt đối không cache** endpoint nhạy cảm (`/evidence`, `/exports`, `/livewire`, `/reports/export`), fallback về trang `public/offline.html` khi mất mạng di động.
  - Bổ sung `public/js/pwa-init.js`, nút **Cài ứng dụng** (`beforeinstallprompt`) và thanh cảnh báo mất mạng trực quan (nhắc nháp giải trình vẫn được lưu trên thiết bị).
- **Tăng cường Bảo mật toàn diện:**
  - Middleware `SecurityHeaders` áp dụng đồng bộ cả local lẫn Apache/XAMPP: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` (chỉ cho phép `camera=(self)`), `Content-Security-Policy`, `Strict-Transport-Security` (khi chạy HTTPS) và `Cache-Control: no-store` cho trang HTML đã đăng nhập.
  - Middleware `EnforceSessionIdleTimeout`: tự động đăng xuất khi không hoạt động vượt ngưỡng cấu hình (`session_idle_minutes`, mặc định 60 phút, chỉnh được tại `/admin/settings`) và ghi nhận `AuditLog` (`auth.idle_logout`).
  - Chặn truy cập thư mục `backups/` trong `.htaccess` gốc và loại trừ khỏi Git trong `.gitignore`.
- **Tối ưu Hiệu năng & Lưu trữ:**
  - Migration `2026_12_05_000002_add_performance_indexes.php`: thêm 7 composite index cho `shift_records`, `explanations`, `audit_logs`, `export_logs`.
  - Bổ sung cache thông minh cho `Setting::allCached()` và `ShiftCode::activeCached()` (tự động xóa cache ngay khi có cập nhật).
- **Giám sát hệ thống, Dọn dẹp định kỳ & Sao lưu/Khôi phục:**
  - Trang **Giám sát sức khỏe hệ thống** (`/admin/system-health`, chỉ Admin): hiển thị PHP/Laravel/DB, dung lượng ổ đĩa, dung lượng kho tệp riêng (`excel_originals`, `excel_exports`, `evidence`, `logs`), checklist bảo mật & PWA, hàng đợi `jobs`/`failed_jobs` (có nút **Chạy lại** / **Xóa** job lỗi), nút xóa cache, quét/dọn dẹp lưu trữ và lịch sử sao lưu.
  - Lệnh `php artisan shift:cleanup-storage` (`--dry-run`, `--prune-evidence`) chạy tự động hằng tuần qua Scheduler — dọn batch lỗi bỏ dở > 7 ngày & file xuất cũ, **tuyệt đối không xóa file Excel gốc đã import**.
  - Bộ script Windows Server 2016 + XAMPP độc lập hoàn toàn với IC Checklist & eContract:
    - `scripts/backup-system.ps1` + `.bat`: sao lưu riêng DB `giaitrinh_chamcong` (MySQL/MariaDB hoặc SQLite) + `storage/app/private` + `.env` + `SHA256SUMS.txt`, hỗ trợ đồng bộ ngoài máy chủ (`-OffsiteDir`) và xoay vòng giữ 30 ngày.
    - `scripts/restore-drill.ps1` + `.bat`: diễn tập kiểm chứng khôi phục trong sandbox tạm (kiểm tra SHA-256, giải nén kho tệp, kiểm tra toàn vẹn CSDL, xuất biên bản `restore-drill-report.txt`) **không ảnh hưởng hệ thống đang chạy**.
- **Tài liệu HDSD & Go-live:**
  - Tạo [docs/USER_GUIDE.md](file:///D:/giaitrinh-chamcong/docs/USER_GUIDE.md) (3 phần: Nhà hàng / HR / Admin-IT), [docs/PILOT_UAT_CHECKLIST.md](file:///D:/giaitrinh-chamcong/docs/PILOT_UAT_CHECKLIST.md) và gói bàn giao `releases/v1.0.0/`.

### Database migration mới
- `2026_12_05_000002_add_performance_indexes.php` (chỉ thêm index tối ưu truy vấn — không đổi cấu trúc dữ liệu).

### Kết quả kiểm thử
- PHPUnit toàn hệ thống: **34/34 PASS (1.212 assertions, 0 FAIL, 9.31s)**.
- Diễn tập sao lưu & khôi phục trực tiếp trên Windows (`scripts\backup-system.bat` → `scripts\restore-drill.bat`): **PASS 100%** (SHA-256 3/3 khớp, giải nén 21 tệp, `SQLite PRAGMA integrity_check = ok`, 21.923 bản ghi ca).

---

## [v0.4.1] - 2026-12-05 (Khắc phục triệt để lỗi VML/XML khi xuất Excel giữ nguyên định dạng gốc trên file Excel thật)

### Nguyên nhân & Khắc phục
- **Khắc phục lỗi `Kiểm chứng sau xuất thất bại: XML không hợp lệ tại xl/drawings/vmlDrawing1.vml` (`ExcelXmlPatcher`):**
  - File `.xlsx` thật của Microsoft Excel chứa Form Control (`Button 2` trong `xl/drawings/vmlDrawing1.vml`) có thẻ HTML4 không tự đóng `<br>` bên trong `<v:textbox>` (khiến ngay cả file VML gốc cũng không vượt qua kiểm chứng XML 1.0 nghiêm ngặt của `DOMDocument::loadXML()`).
  - Bổ sung `normalizeVmlXml()` chuẩn hóa an toàn các thẻ HTML void không đóng (`<br>`, `<hr>`, `<img>`, ...) thành tự đóng chuẩn XML/XHTML (`<br/>`, `<hr/>`, ...) và chuyển HTML named entities (`&nbsp;`, ...) sang numeric entities (`&#160;`) trong khi bảo toàn nguyên vẹn Form Control gốc và tương thích 100% với Microsoft Excel.
  - Bổ sung `normalizeInvalidVmlEntries()` xử lý cả các file `.vml` không chèn comment (khi tắt tùy chọn Comment hoặc ở sheet khác), chỉ ghi đè khi bản gốc không parse được XML và bản chuẩn hóa hợp lệ 100% — **tuyệt đối giữ nguyên cơ chế kiểm chứng XML nghiêm ngặt `verifyWellFormedZip()`** và bổ sung chi tiết dòng/cột lỗi từ `libxml`.
  - Nâng cấp `mergeVmlXml()`: chuyển phát hiện trùng tọa độ Note sang `DOMDocument`/`DOMXPath` (`extractExistingVmlNoteCoords`) để loại bỏ nguy cơ regex khớp chéo giữa 2 khối `<x:ClientData>` khác nhau; tôn trọng block `o:idmap` (`data="3"` → `_x0000_s3075+`); tự tăng `z-index` tránh đè lên Form Control; bảo đảm đủ namespace `v`/`o`/`x` và lọc ký tự điều khiển cấm trong XML 1.0.

### Kết quả kiểm thử
- Mở kiểm chứng trực tiếp bằng **Microsoft Excel (Office 16/365)** trên file công ty thật `DLVT từ 1.11 đến hết 17.11.xlsx` (cả 3 chế độ: Có Comment, Tắt Comment, Kèm sheet `Lịch sử điều chỉnh`): mở mượt **không hiện hộp thoại sửa file**, bảo toàn `Button 2` (Form Control), `E1:U1`, `connections.xml`, màu tô 3 trạng thái và toàn bộ nội dung Comment tiếng Việt.
- PHPUnit toàn hệ thống: **29/29 PASS (1.166 assertions, 0 FAIL)** — bổ sung 3 test hồi quy VML/XML trong `ExcelImportExportRoundTripTest`.

---

## [v0.4.0] - 2026-12-05 (Giai đoạn 4: Báo cáo, Thống kê, Dashboard tiến độ HR & Xuất Excel giữ nguyên định dạng gốc)

### Chức năng mới
- **Module M9 — Báo cáo & Thống kê đa chiều (`ReportService`, `ReportController`):**
  - Trang Báo cáo (`/reports`) cho Admin/HR (toàn hệ thống) và Nhà hàng (chỉ phạm vi được phân quyền, chặn IDOR `403` khi đổi `restaurant` trên URL).
  - Bộ lọc đầy đủ theo: kỳ dữ liệu, nhà hàng, khoảng ngày (`date_from → date_to`), loại ca (gốc/mới), trạng thái/nguồn điều chỉnh (`approved`, `hr_direct`, `pending`, `rejected`, `expired`), người gửi/duyệt, và tìm nhân viên.
  - 6 thẻ KPI tổng quan: Tổng ca lệch/sửa, Đã duyệt (+ tỷ lệ %), HR sửa trực tiếp, Đang chờ duyệt, Bị từ chối (+ tỷ lệ %), Quá hạn.
  - **Xuất báo cáo dạng bảng `.xlsx`** (`/reports/export`) định dạng gọn đẹp, cố định dòng tiêu đề, tự co giãn cột, tuân thủ phạm vi quyền user.
  - **Dashboard HR nâng cấp:** bảng **Tiến độ theo từng nhà hàng** (số ô chờ duyệt / từ chối / đã duyệt / HR trực tiếp, thanh % tiến độ xử lý, tự động gắn nhãn đỏ **Trễ hạn** cho nhà hàng quá hạn còn tồn đọng).
- **Module M10 — Xuất Excel giữ nguyên định dạng gốc (`ExcelXmlPatcher`, `ExportExcelService`, `ExportController`):**
  - Tích hợp trọn vẹn bộ vá XML trực tiếp (`ZipArchive` + `DOMDocument`) vào Laravel tại `/exports` & `POST /periods/{period}/export-excel`.
  - Copy byte-for-byte file gốc trong `storage/app/private/excel_originals/` (không bao giờ ghi đè file gốc), vá đúng ô theo `(src_row, src_col)`:
    - Đã duyệt giải trình: đổi giá trị + tô **vàng nhạt (`#FFF3CD`)** + ghi chú ô.
    - HR sửa trực tiếp: đổi giá trị + tô **xanh dương nhạt (`#CFE2FF`)** + ghi chú ô.
    - Tùy chọn ô đang chờ duyệt: **giữ nguyên ca gốc** + tô **cam nhạt (`#FFE5D0`)** + ghi chú ô.
  - Bảo toàn tuyệt đối Form Control (`ObjectType="Button"` trong `vmlDrawing1.vml`), Power Query (`connections.xml`), `customXml`, `ctrlProps`, `calcChain`, merge cells và freeze pane gốc; tự động kiểm chứng XML well-formed sau khi đóng gói ZIP.
  - Hỗ trợ phạm vi **toàn kỳ** hoặc **1 nhà hàng**, **cảnh báo xuất sớm** tự đánh dấu `_BAN_TAM` (`is_provisional=1`) khi còn ô chờ duyệt, **chế độ dự phòng** (tắt sửa VML + tùy chọn thêm sheet phụ `"Lịch sử điều chỉnh"`), lưu lịch sử xuất (`export_logs`) và tải xuống bảo mật (`/exports/{id}/download`).

### Database migration mới
- `2026_12_05_000001_create_export_logs_table.php` (`export_logs`).

### Kết quả kiểm thử
- PHPUnit toàn hệ thống: **26/26 PASS (1.141 assertions, 0 FAIL, 8.14s)** — bao gồm kiểm thử Round-Trip Nhập → Giải trình → Duyệt → HR sửa trực tiếp → Xuất Excel so sánh từng ô & SHA-256 từng thành phần OOXML.

---

## [v0.3.0] - 2026-12-04 (Giai đoạn 3: Xét duyệt nhiều vòng, Sửa trực tiếp HR, Thông báo Email/In-App, Nhắc hạn & Cấu hình hệ thống)

### Chức năng mới
- **Module M7 — Xét duyệt giải trình & HR sửa trực tiếp (`ApprovalService`, `ApprovalController`):**
  - Hàng đợi xét duyệt HR (`/approvals`) sắp xếp FIFO, lọc theo kỳ, nhà hàng, số vòng (vòng 1 / vòng 2+), trạng thái, nhân viên; badge đếm số chờ duyệt trên Sidebar & Dashboard HR.
  - Màn hình Chi tiết xét duyệt (`/approvals/{id}`): đối chiếu trực quan `Ca gốc → Ca hiện hành → Ca đề nghị`, dòng thời gian nhiều vòng, bộ ảnh zoom, **Ghi chú nội bộ HR** (nhà hàng không nhìn thấy), nút **Đồng ý duyệt** (tự cập nhật `current_code` ngay trong cùng transaction DB, bảo toàn `original_code`), nút **Từ chối** (bắt buộc nhập lý do), nút duyệt xong tự chuyển sang mục kế tiếp, hiển thị Audit Log riêng của ô.
  - **Duyệt & Từ chối hàng loạt** (`/approvals/bulk`, từ chối hàng loạt bắt buộc lý do chung).
  - **HR sửa trực tiếp ô ca** (`/roster/{record}/direct-edit`) ngay từ Side Sheet trên Lịch ca (bắt buộc ghi lý do, không sửa `original_code`, gắn `change_source = hr_direct` để phân biệt màu xanh dương khi xuất Excel).
  - Chống race condition (`SELECT ... FOR UPDATE` + `version`): nếu nhà hàng vừa rút giải trình thì HR không thể duyệt đè.
- **Module M8 — Thông báo Email & Trong ứng dụng theo lựa chọn từng user:**
  - Tôn trọng tuyệt đối cài đặt cá nhân (`notify_inapp`, `notify_email`, `notify_email_digest` — hỗ trợ tắt cả hai = không nhận).
  - Tự động kích hoạt thông báo cho 6 sự kiện: mở kỳ mới, có giải trình mới/bổ sung, giải trình được duyệt, giải trình bị từ chối (+ lý do), nhắc hạn (2 ngày / 1 ngày), hết hạn hoặc HR gia hạn.
  - Biểu tượng **Chuông thông báo** đếm chưa đọc trên thanh đầu trang + màn hình `/notifications` (mở xem & tự đánh dấu đã đọc, đánh dấu tất cả đã đọc).
  - 2 lệnh Scheduler mới trong `routes/console.php`: `shift:send-deadline-reminders` (chống gửi trùng bằng `reminded_2d_at`/`reminded_1d_at`) và `shift:send-email-digests` (gửi gộp email `DigestSummaryMail`).
- **Module M12 — Cấu hình hệ thống (`/admin/settings`, chỉ Admin):**
  - Quản lý hạn mặc định (ngày), số ảnh tối đa/lần gửi, dung lượng ảnh tối đa (MB), chế độ xuất Excel mặc định, danh sách mẫu lý do gợi ý nhanh, hiển thị trạng thái SMTP đọc từ `.env` (không lộ mật khẩu), ghi đầy đủ Audit Log.

### Database migration mới
- `2026_12_04_000005_create_notification_digests_table.php` (`notification_digests`).

### Kết quả kiểm thử
- PHPUnit toàn hệ thống: **24/24 PASS (215 assertions, 0 FAIL)**.

---

## [v0.2.0] - 2026-12-04 (Giai đoạn 2: Giải trình 1 & nhiều ô, Ảnh bằng chứng 2 lớp, Hạn giải trình, Rút/Gửi lại & Lưu nháp)

### Chức năng mới
- **Module M6 — Giải trình ca làm việc:**
  - Side Sheet trên PC (`440px`) tự chuyển sang Bottom Sheet trên Điện thoại (`88vh`) ngay trên màn hình Lịch ca.
  - Chọn mã ca đúng với ô tìm kiếm nhanh + **gợi ý các mã ca dùng gần đây** (`localStorage`), danh mục mở lấy từ `shift_codes`.
  - Nhập lý do kèm **mẫu lý do gợi ý nhanh** lấy từ bảng `settings`.
  - **Chế độ Chọn nhiều ô:** cho phép nhà hàng chọn nhiều ô `OK` cùng lúc để gửi chung 1 lý do và bộ ảnh bằng chứng (gom nhóm bằng `group_key` ULID).
  - **Lưu nháp tự động (`localStorage`):** tự khôi phục nội dung đang nhập nếu mất mạng hoặc đóng nhầm, xóa nháp sau khi gửi thành công.
  - **Rút giải trình** khi đang `pending` (ô trở về `ok`, mở khóa `open_lock_key = null`).
  - **Gửi bổ sung nhiều vòng (`resubmit`):** tạo vòng `n+1` mới trong `explanation_rounds`, bảo toàn nguyên vẹn lịch sử vòng cũ và lý do từ chối của HR.
  - **Khóa đồng thời & toàn vẹn:** `SELECT ... FOR UPDATE` + khóa lạc quan (`version`) + ràng buộc tầng DB `open_lock_key UNIQUE` đảm bảo mỗi ô có tối đa 1 giải trình đang mở; chặn giải trình ô trống và chặn `ca mới == ca hiện tại`.
- **Xử lý ảnh bằng chứng 2 lớp (không bắt buộc, 0–5 ảnh):**
  - Phía trình duyệt (`public/js/explanation-helper.js`): hỗ trợ chụp trực tiếp (`capture="environment"`) hoặc chọn thư viện, nén tự động bằng HTML5 Canvas (≤ 1600px, JPEG 75%), hiển thị dung lượng trước/sau nén, thanh tiến độ upload XHR.
  - Phía máy chủ (`EvidenceImageService`): kiểm tra MIME thật bằng `finfo::buffer()` (chặn file giả mạo đuôi), xoay đúng chiều theo EXIF rồi mã hóa lại bằng PHP GD để **xóa sạch EXIF**, tạo thumbnail `320px`, lưu **ngoài `public/`** (`storage/app/private/evidence/YYYY/MM/<uuid>`).
  - Phục vụ ảnh bảo mật qua `GET /evidence/{id}` & `/thumb` có kiểm tra `EvidenceFilePolicy` (chống IDOR) và ghi `AuditLog`, kèm hộp thoại phóng to ảnh (Zoom Modal).
- **Hạn giải trình & Tự động đóng hạn:**
  - `DeadlineGuardService` kiểm tra hạn theo nhà hàng (`period_restaurants.deadline ?? periods.default_deadline`) và trạng thái kỳ/nhà hàng.
  - Lệnh định kỳ `php artisan shift:expire-overdue` (chạy mỗi 5 phút qua `routes/console.php` Scheduler) tự động chuyển giải trình quá hạn sang `expired` và khóa nhà hàng quá hạn; hỗ trợ gửi lại ngay khi HR gia hạn riêng.
- **Giao diện Nhà hàng nâng cấp:**
  - Trang **Giải trình của tôi** (`/my-explanations`) có lọc theo trạng thái, kỳ, nhà hàng, nhân viên.
  - Trang **Chi tiết giải trình** (`/explanations/{id}`) hiển thị dòng thời gian nhiều vòng, bộ ảnh zoom, danh sách các ô gửi chung nhóm (`group_key`), thao tác rút/bổ sung trực tiếp.
  - Dashboard Nhà hàng liên kết thẳng tới danh sách *Chờ duyệt / Bị từ chối cần bổ sung / Đã duyệt*.

### Database migration mới
- `2026_12_04_000004_create_explanations_and_evidence_tables.php` (`explanations` có cột `open_lock_key UNIQUE`, `explanation_rounds`, `evidence_files`).

### Kết quả kiểm thử
- PHPUnit toàn hệ thống: **17/17 PASS (150 assertions, 0 FAIL)**.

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
