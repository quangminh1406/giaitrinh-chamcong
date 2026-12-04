# CÁC QUYẾT ĐỊNH KỸ THUẬT VÀ NGHIỆP VỤ (DECISIONS LOG)

Tài liệu ghi nhận mọi quyết định thiết kế quan trọng, đặc biệt là các điều chỉnh kỹ thuật so với `PLAN.md` để phù hợp với hạ tầng **Windows Server 2016 + XAMPP** mà **không thay đổi bất kỳ yêu cầu nghiệp vụ nào**.

---

## ADR-001: Thích ứng hạ tầng Windows Server 2016 + XAMPP thay vì Linux + Nginx + PHP-FPM
- **Ngữ cảnh:** Mục 0.4 và 8.5 của `PLAN.md` đề xuất Linux (Ubuntu LTS) + Nginx + PHP-FPM + Cron + Supervisor. Tuy nhiên, hạ tầng thực tế đã có sẵn là **Windows Server 2016 + XAMPP** đang chạy website **IC Checklist**, và yêu cầu bắt buộc là không chuyển sang Linux, không cài lại XAMPP, không ảnh hưởng IC Checklist.
- **Quyết định:**
  - Dùng **Apache VirtualHost độc lập** trên XAMPP hiện có (`DocumentRoot` trỏ riêng vào `.../giaitrinh-chamcong/current/public`), database riêng (`giaitrinh_chamcong`), user DB riêng, thư mục lưu trữ riêng.
  - Thay Linux `cron` bằng **Windows Task Scheduler** (`artisan schedule:run` mỗi 1 phút).
  - Thay Linux `supervisor` bằng **Windows Task Scheduler** (`artisan queue:work database --stop-when-empty --max-time=50`, chống chạy chồng chéo) — không cần cài thêm phần mềm bên thứ ba; có tùy chọn NSSM nếu sau này cần độ trễ queue < 3 giây.
  - Áp dụng cấu hình giới hạn PHP (`memory_limit`, `upload_max_filesize`) trong phạm vi VirtualHost riêng hoặc runtime thay vì sửa đổi làm ảnh hưởng IC Checklist.
- **Ảnh hưởng:** Triển khai đơn giản bằng copy source + CMD/PowerShell, giữ nguyên 100% sự ổn định của IC Checklist.

## ADR-002: Chốt phiên bản Laravel dựa trên phiên bản PHP thực tế của máy chủ
- **Ngữ cảnh:** Không được suy đoán thông số máy chủ production và không tự ý nâng cấp PHP của XAMPP vì có thể làm hỏng IC Checklist.
- **Quyết định:**
  - Chạy script `scripts/check-server-env.bat` (chỉ đọc) trước khi khởi tạo mã nguồn Giai đoạn 1.
  - Nếu máy chủ chạy **PHP 8.2 / 8.3**: chọn **Laravel 12.x** (hoặc **11.x**, ưu tiên 12.x vì hỗ trợ PHP 8.2 và có hỗ trợ bảo mật tới 02/2027) + **Livewire 3.x**.
  - Nếu máy chủ chạy **PHP 8.1**: chọn **Laravel 10.x** + **Livewire 3.x**.
  - Nếu máy chủ chạy **PHP < 8.1**: không nâng cấp PHP chung của XAMPP; trình bày phương án cấu hình PHP 8.2 portable chạy riêng qua `mod_fcgid` cho riêng VirtualHost mới để người dùng phê duyệt.

## ADR-003: Chọn Bootstrap 5.3 (Local Assets) + Livewire 3 + Alpine.js cho Frontend
- **Ngữ cảnh:** `PLAN.md` cho phép chọn **Bootstrap 5 hoặc Tailwind**. Máy chủ triển khai là Windows Server 2016 dùng hình thức copy source code, không nên bắt buộc cài Node.js/NPM trên máy chủ.
- **Quyết định:** Chọn **Bootstrap 5.3 (bản biên dịch sẵn lưu local trong `public/vendor/`) + Bootstrap Icons + Livewire 3 (tích hợp sẵn Alpine.js 3) + Custom CSS** theo phong cách gọn, sạch, thao tác nhanh của IC Checklist.
- **Lý do:**
  - Triển khai copy-paste cực kỳ đơn giản, không cần bước build Node trên máy chủ.
  - Không phụ thuộc CDN Internet (hoạt động tốt cả trong mạng nội bộ).
  - Hỗ trợ tự nhiên `Offcanvas` (Side Sheet trên PC / Bottom Sheet trên Mobile), responsive table, sticky header, modal, badge.

## ADR-004: Kiến trúc xuất Excel bằng vá XML trực tiếp (`ZipArchive` + `DOMDocument`) + VML Merge an toàn
- **Ngữ cảnh:** File mẫu Phụ lục A chứa Form Control (`ctrlProps`, `vmlDrawing1.vml`), Power Query (`connections.xml`), `customXml`, `calcChain`. Việc dùng PhpSpreadsheet để đọc rồi ghi lại toàn bộ workbook sẽ phá hủy các thành phần này.
- **Quyết định:**
  - Dùng PhpSpreadsheet **chỉ để đọc (import)** theo chunk (`setReadDataOnly(true)`).
  - Dùng `ExcelXmlPatcher` thuần PHP (`ZipArchive` + `DOMDocument`) **để xuất (export)**:
    - Copy file gốc byte-for-byte, chỉ chỉnh sửa `sheetN.xml`, `sharedStrings.xml`, `styles.xml`.
    - Tô màu bằng cách **nhân bản `<xf>` gốc + gắn `<fill>` mới**, đảm bảo font/viền/căn lề của ô sửa và mọi ô khác giữ nguyên 100%.
    - Khi chèn ghi chú ô (`commentsN.xml`), phát hiện `<legacyDrawing>` hiện có để **hợp nhất shape `Note` vào đúng file `vmlDrawing1.vml` sẵn có** (không tạo `<legacyDrawing>` thứ hai và không ghi đè Form Control Button), đồng thời chèn thẻ đúng thứ tự ECMA-376.
    - Luôn giữ sẵn **chế độ dự phòng** (`enable_comments = false` + tùy chọn sheet phụ `Lịch sử điều chỉnh`) trong trường hợp gặp file Excel nguồn có cấu trúc VML dị biệt.
- **Kết quả kiểm chứng GĐ 0:** POC đạt 22/22 PASS trên file mẫu mô phỏng Phụ lục A (~55 ms).

## ADR-005: Cột `open_lock_key` trên bảng `explanations` để khóa cứng tối đa 1 giải trình đang mở ở tầng DB
- **Ngữ cảnh:** Quy tắc bất biến: *"Một ô chỉ có tối đa một giải trình đang mở (`draft`, `pending`, `rejected`)"*. MariaDB 10.4 và MySQL không hỗ trợ partial unique index (`WHERE status IN (...)`).
- **Quyết định:** Thêm cột `open_lock_key BIGINT UNSIGNED NULL UNIQUE` trên bảng `explanations`:
  - Khi giải trình đang mở (`draft`, `pending`, `rejected`), gán `open_lock_key = shift_record_id`.
  - Khi giải trình kết thúc (`approved`, `withdrawn`, `expired`), gán `open_lock_key = NULL`.
  - Kết hợp `SELECT ... FOR UPDATE` trong transaction.
- **Lý do:** Tương thích 100% MariaDB 10.4 và MySQL 8.0, loại trừ hoàn toàn nguy cơ tạo 2 giải trình mở trùng nhau do double-click hoặc gửi đồng thời.

## ADR-006: Dùng `LONGTEXT` cho cột lưu JSON để tương thích MariaDB 10.4+
- **Ngữ cảnh:** Trong MariaDB 10.4, kiểu `JSON` thực chất là alias của `LONGTEXT` kèm constraint `CHECK (json_valid(...))`, đôi khi gây khác biệt khi migrate/backup giữa các phiên bản MariaDB/MySQL.
- **Quyết định:** Khai báo cột lưu dữ liệu cấu trúc (`warnings`, `errors`, `old_values`, `new_values`, `data`, `options`) là `LONGTEXT` (hoặc `json` của Laravel được kiểm thử trên đúng phiên bản MariaDB thực tế) và ép kiểu `'array'` ở tầng Eloquent Model.

## ADR-007: Lưu trữ file ngoài `public/` và chuẩn hóa tên file bằng UUID
- **Ngữ cảnh:** Windows có giới hạn độ dài đường dẫn và dễ gặp lỗi mã hóa tên file tiếng Việt có dấu khi sao lưu/di chuyển; đồng thời yêu cầu bảo mật không cho truy cập ảnh bằng chứng và file Excel gốc qua URL tĩnh.
- **Quyết định:** Mọi file upload (Excel gốc, Excel xuất, ảnh bằng chứng + thumbnail) lưu trong `storage/app/private/.../YYYY/MM/<uuid>.<ext>`. Tên file gốc tiếng Việt được lưu trong database để hiển thị và đặt tên khi tải xuống.

## ADR-008: Đặt thư mục triển khai tại `C:\xampp\htdocs\giaitrinh-chamcong\` kèm lớp bảo vệ kép + Chạy thử local `localhost:6600`
- **Ngữ cảnh:** Người dùng muốn triển khai vào thư mục riêng `C:\xampp\htdocs\giaitrinh-chamcong\` (độc lập với `iccheck` và `eContract`), chạy thử từng bước trên máy cục bộ tại `http://localhost:6600` bằng file `.bat`, và quản lý/triển khai mã nguồn từ GitHub (`https://github.com/quangminh1406/giaitrinh-chamcong.git`) qua `DEPLOY_FULL.bat` và `DEPLOY_UPDATE.bat`.
- **Quyết định:**
  - Triển khai vào `C:\xampp\htdocs\giaitrinh-chamcong\` (hoàn toàn tách biệt với `iccheck` và `eContract`), đặt mọi thư mục backup & script vận hành **ngoài `htdocs`** (`C:\xampp\giaitrinh-ops\`).
  - Áp dụng **2 lớp bảo vệ** cho đường dẫn trong `htdocs`: (1) khuyến nghị VirtualHost trỏ `DocumentRoot` thẳng vào `.../giaitrinh-chamcong/public`, và (2) luôn đóng gói kèm file `.htaccess` gốc chặn `403` mọi truy cập trực tiếp vào `.env`, `storage/`, `vendor/`, `app/`, `.git/`, `deploy_logs/` kèm `storage/app/private/.htaccess` (`Require all denied`).
  - Chuẩn hóa file `start-local.bat` chạy trên `http://localhost:6600` xuyên suốt các giai đoạn, kèm `DEPLOY_FULL.bat` và `DEPLOY_UPDATE.bat` an toàn (không ghi đè `.env`, `storage/app/private`, dữ liệu cục bộ; không tự động chạy migration).
